<?php

namespace App\Models;

use Carbon\Carbon;

use RuntimeException;

use Illuminate\Support\Facades\DB;

use App\Models\User;

use App\Models\Nasabah;

use App\Models\LogAktivitas;

use App\Models\JenisSampah;

use App\Models\DetailSetoran;
use App\Models\PenarikanDana;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class TransaksiSetoran extends Model
{
    public const STATUS_BERHASIL = 'berhasil';
    public const STATUS_DIBATALKAN = 'dibatalkan';
    private const BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    protected $table = 'transaksi_setoran';

    // status dan kolom pembatalan diubah lewat service, bukan input langsung (BR-10, BR-17).
    protected $fillable = ['kode', 'nasabah_id', 'admin_id', 'tanggal', 'total_berat', 'total_nilai'];

    protected function casts(): array
    {
        return [
            'tanggal'         => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'total_berat'     => 'decimal:2',
            'total_nilai'     => 'decimal:2',
            'status'          => 'string',
        ];
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function detailSetoran(): HasMany
    {
        return $this->hasMany(DetailSetoran::class);
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailSetoran::class);
    }

    public function getNomorSetoranAttribute(): ?string
    {
        return $this->kode;
    }

    public static function simpanSetoran(int $nasabahId, array $items, User $admin): TransaksiSetoran
    {
        $items = array_filter($items, static function ($item) {
            if (! is_array($item) || ! array_key_exists('berat_kg', $item)) {
                return true;
            }

            $berat = $item['berat_kg'];

            return $berat !== null && (! is_string($berat) || trim($berat) !== '');
        });

        if (empty($items)) {
            throw new RuntimeException('Pilih setidaknya satu jenis sampah untuk dicatat.');
        }

        return DB::transaction(function () use ($nasabahId, $items, $admin) {
            // Lock record nasabah untuk integritas saldo
            $nasabah = Nasabah::with('user')->where('id', $nasabahId)->lockForUpdate()->firstOrFail();

            if ($nasabah->user->status !== \App\Models\User::STATUS_AKTIF) {
                throw new RuntimeException('Setoran hanya dapat dicatat untuk nasabah aktif.');
            }

            $totalBerat = '0';
            $totalNilai = '0';
            $detailList = [];

            foreach ($items as $item) {
                $jenisId = (int) $item['jenis_sampah_id'];
                $berat = $item['berat_kg'];
                if (! is_string($berat) && ! is_int($berat)) {
                    throw new RuntimeException('Berat sampah harus berupa angka desimal yang valid.');
                }
                if (! \App\Models\Nasabah::decimalFits($berat, '99999999.99', 2) || bccomp((string) $berat, '0', 2) <= 0) {
                    throw new RuntimeException('Berat sampah harus lebih dari 0.');
                }

                $beratFormatted = \App\Models\Nasabah::decimalFixed($berat, 2);

                $jenisSampah = JenisSampah::findOrFail($jenisId);
                if (! $jenisSampah->aktif) {
                    throw new RuntimeException("Jenis sampah {$jenisSampah->nama} tidak aktif.");
                }

                // Ambil harga yang berlaku saat ini (BR-03)
                $hargaBerlaku = $jenisSampah->hargaBerlaku();
                if (! $hargaBerlaku) {
                    throw new RuntimeException("Harga untuk {$jenisSampah->nama} belum tersedia. Tetapkan harga sebelum mencatat setoran.");
                }

                $hargaPerKg = (string) $hargaBerlaku->harga_per_kg;
                $subtotal = \App\Models\Nasabah::decimalRound(bcmul($beratFormatted, $hargaPerKg, 4), 2);

                $totalBerat = bcadd($totalBerat, $beratFormatted, 2);
                $totalNilai = bcadd($totalNilai, $subtotal, 2);
                if (bccomp($totalBerat, '99999999.99', 2) > 0 || bccomp($totalNilai, '999999999999.99', 2) > 0) {
                    throw new RuntimeException('Total berat atau nilai setoran melebihi batas maksimum yang dapat disimpan.');
                }

                $detailList[] = [
                    'jenis_sampah_id' => $jenisId,
                    'berat_kg' => $beratFormatted,
                    'harga_per_kg' => $hargaPerKg,
                    'subtotal' => $subtotal,
                ];
            }

            $transaksi = TransaksiSetoran::forceCreate([
                'kode' => self::generateKode(),
                'nasabah_id' => $nasabah->id,
                'admin_id' => $admin->id,
                'tanggal' => now(),
                'total_berat' => $totalBerat,
                'total_nilai' => $totalNilai,
                'status' => \App\Models\TransaksiSetoran::STATUS_BERHASIL,
            ]);

            foreach ($detailList as $detail) {
                DetailSetoran::create(array_merge($detail, [
                    'transaksi_setoran_id' => $transaksi->id,
                ]));
            }

            // Tambah saldo nasabah secara atomik (BR-06)
            $nasabah->saldo = bcadd((string) $nasabah->saldo, $totalNilai, 2);
            $nasabah->save();

            LogAktivitas::catat(
                aksi: 'transaksi_setoran_berhasil',
                objekTipe: 'TransaksiSetoran',
                objekId: $transaksi->id,
                keterangan: [
                    'kode' => $transaksi->kode,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'total_nilai' => $totalNilai,
                    'total_berat' => $totalBerat,
                ],
                user: $admin
            );

            return $transaksi;
        });
    }

    public static function batalkanSetoran(TransaksiSetoran $transaksi, string $alasan, User $admin): void
    {
        if (empty(trim($alasan))) {
            throw new RuntimeException('Isi alasan pembatalan setoran.');
        }

        DB::transaction(function () use ($transaksi, $alasan, $admin) {
            $transaksi = TransaksiSetoran::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            if ($transaksi->status !== \App\Models\TransaksiSetoran::STATUS_BERHASIL) {
                throw new RuntimeException('Hanya setoran yang berstatus Berhasil yang dapat dibatalkan.');
            }

            $pernahDicatatBatal = LogAktivitas::where('aksi', 'transaksi_setoran_dibatalkan')
                ->where('objek_tipe', 'TransaksiSetoran')
                ->where('objek_id', $transaksi->id)
                ->exists();

            if ($pernahDicatatBatal) {
                throw new RuntimeException('Pembatalan sebelumnya sudah tercatat, tetapi status transaksi belum berubah. Jangan ulangi pembatalan; saldo perlu diperiksa terlebih dahulu.');
            }

            $nasabah = Nasabah::where('id', $transaksi->nasabah_id)->lockForUpdate()->firstOrFail();

            // Aturan BR-17: Pembatalan setoran ditolak jika saldo tersedia < total nilai transaksi
            $saldoTersedia = bcsub((string) $nasabah->saldo, (string) $nasabah->saldo_ditahan, 2);
            if (bccomp($saldoTersedia, (string) $transaksi->total_nilai, 2) < 0) {
                throw new RuntimeException('Setoran tidak dapat dibatalkan karena saldo tersedia (Rp '.\App\Models\Nasabah::decimalFormat($saldoTersedia, 2, ',', '.').') kurang dari nilai setoran (Rp '.\App\Models\Nasabah::decimalFormat($transaksi->total_nilai, 2, ',', '.').').');
            }

            // Kurangi saldo nasabah
            $nasabah->saldo = bcsub((string) $nasabah->saldo, (string) $transaksi->total_nilai, 2);
            $nasabah->save();

            $transaksi->forceFill([
                'status' => \App\Models\TransaksiSetoran::STATUS_DIBATALKAN,
                'alasan_pembatalan' => $alasan,
                'dibatalkan_oleh' => $admin->id,
                'dibatalkan_pada' => now(),
            ])->save();

            LogAktivitas::catat(
                aksi: 'transaksi_setoran_dibatalkan',
                objekTipe: 'TransaksiSetoran',
                objekId: $transaksi->id,
                keterangan: [
                    'kode' => $transaksi->kode,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'total_nilai' => (string) $transaksi->total_nilai,
                    'alasan' => $alasan,
                    'dibatalkan_oleh' => $admin->email,
                ],
                user: $admin
            );
        });
    }

    public static function generateKode(): string
    {
        $datePrefix = 'STR-'.now()->format('Ymd').'-';
        $countToday = TransaksiSetoran::where('kode', 'like', $datePrefix.'%')->count() + 1;

        do {
            $kode = $datePrefix.sprintf('%04d', $countToday);
            $exists = TransaksiSetoran::where('kode', $kode)->exists();
            if ($exists) {
                $countToday++;
            }
        } while ($exists);

        return $kode;
    }

    public static function ringkasanPerBulan(?Nasabah $nasabah = null, int $jumlah = 6): array
    {
        $jumlah = max(1, min(12, $jumlah));
        $awal = now()->startOfMonth()->subMonths($jumlah - 1);

        $baris = TransaksiSetoran::query()
            ->where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->where('tanggal', '>=', $awal)
            ->when($nasabah, fn ($q) => $q->where('nasabah_id', $nasabah->id))
            ->get(['tanggal', 'total_berat', 'total_nilai']);

        $hasil = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $m = $awal->copy()->addMonths($i);
            $hasil[$m->format('Y-m')] = [
                'label' => self::BULAN[(int) $m->format('n')],
                'berat' => '0.00', 'nilai' => '0.00', 'jumlah' => 0,
            ];
        }

        foreach ($baris as $b) {
            $kunci = Carbon::parse($b->tanggal)->format('Y-m');
            if (isset($hasil[$kunci])) {
                $hasil[$kunci]['berat'] = bcadd($hasil[$kunci]['berat'], (string) $b->total_berat, 2);
                $hasil[$kunci]['nilai'] = bcadd($hasil[$kunci]['nilai'], (string) $b->total_nilai, 2);
                $hasil[$kunci]['jumlah']++;
            }
        }

        return array_values($hasil);
    }

    public static function getRekapPeriode(?string $startDate = null, ?string $endDate = null): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();
        $setoran = self::where('status', self::STATUS_BERHASIL)->whereBetween('tanggal', [$start, $end]);
        $penarikan = PenarikanDana::where('status', PenarikanDana::STATUS_DICAIRKAN)
            ->whereBetween('dicairkan_pada', [$start, $end]);
        $totalSetoran = Nasabah::decimalSum((clone $setoran)->pluck('total_nilai'), 2);
        $totalBerat = Nasabah::decimalSum((clone $setoran)->pluck('total_berat'), 2);
        $totalPenarikan = Nasabah::decimalSum((clone $penarikan)->pluck('nominal'), 2);

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_setoran' => $totalSetoran,
            'total_berat' => $totalBerat,
            'jumlah_setoran' => (clone $setoran)->count(),
            'total_penarikan' => $totalPenarikan,
            'jumlah_penarikan' => (clone $penarikan)->count(),
            'saldo_bersih' => bcsub($totalSetoran, $totalPenarikan, 2),
        ];
    }

    public static function getRekapPerJenisSampah(?string $startDate = null, ?string $endDate = null): Collection
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        return DetailSetoran::select(
            'jenis_sampah.nama as jenis_nama',
            'jenis_sampah.satuan as jenis_satuan',
            DB::raw('SUM(detail_setoran.berat_kg) as total_berat'),
            DB::raw('SUM(detail_setoran.subtotal) as total_nilai')
        )
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', self::STATUS_BERHASIL)
            ->whereBetween('transaksi_setoran.tanggal', [$start, $end])
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama', 'jenis_sampah.satuan')
            ->get()
            ->each(function ($row): void {
                $row->total_berat = Nasabah::decimalFixed((string) $row->total_berat, 2);
                $row->total_nilai = Nasabah::decimalFixed((string) $row->total_nilai, 2);
            });
    }

    public static function getRekapSetoranPerNasabah(?string $startDate = null, ?string $endDate = null): Collection
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        return DB::table('transaksi_setoran')
            ->join('nasabah', 'nasabah.id', '=', 'transaksi_setoran.nasabah_id')
            ->join('users', 'users.id', '=', 'nasabah.user_id')
            ->where('transaksi_setoran.status', self::STATUS_BERHASIL)
            ->whereBetween('transaksi_setoran.tanggal', [$start, $end])
            ->select(
                'nasabah.id as nasabah_id',
                'nasabah.nomor_nasabah',
                'users.name as nama_nasabah',
                DB::raw('COUNT(transaksi_setoran.id) as jumlah_setoran'),
                DB::raw('SUM(transaksi_setoran.total_berat) as total_berat'),
                DB::raw('SUM(transaksi_setoran.total_nilai) as total_nilai')
            )
            ->groupBy('nasabah.id', 'nasabah.nomor_nasabah', 'users.name')
            ->orderBy('users.name')
            ->get()
            ->each(function ($row): void {
                $row->total_berat = Nasabah::decimalFixed((string) $row->total_berat, 2);
                $row->total_nilai = Nasabah::decimalFixed((string) $row->total_nilai, 2);
            });
    }

    public static function exportSetoranExcel(?string $startDate = null, ?string $endDate = null): string
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();
        $transaksi = self::with('nasabah.user')
            ->where('status', self::STATUS_BERHASIL)
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('tanggal', 'desc')
            ->get();
        $rows = [];

        foreach ($transaksi as $item) {
            $rows[] = [
                ['String', (string) $item->nasabah->nomor_nasabah],
                ['String', (string) $item->nasabah->user->name],
                ['String', (string) $item->kode],
                ['String', Carbon::parse($item->tanggal)->format('d/m/Y H:i')],
                ['Number', Nasabah::decimalFixed((string) $item->total_berat, 2), 'Weight'],
                ['Number', Nasabah::decimalFixed((string) $item->total_nilai, 2), 'Currency'],
            ];
        }

        return self::spreadsheetXlsx(
            'Setoran',
            ['Nomor Nasabah', 'Nama Nasabah', 'Kode Transaksi', 'Tanggal', 'Total Berat (kg)', 'Total Nilai (Rp)'],
            $rows,
            [18, 30, 24, 20, 20, 22]
        );
    }

    public static function exportPenarikanExcel(?string $startDate = null, ?string $endDate = null): string
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();
        $penarikan = PenarikanDana::with('nasabah.user')
            ->where('status', PenarikanDana::STATUS_DICAIRKAN)
            ->whereBetween('dicairkan_pada', [$start, $end])
            ->orderBy('dicairkan_pada', 'desc')
            ->get();
        $rows = [];

        foreach ($penarikan as $item) {
            $rows[] = [
                ['String', (string) $item->nasabah->nomor_nasabah],
                ['String', (string) $item->nasabah->user->name],
                ['String', (string) $item->kode],
                ['String', Carbon::parse($item->dicairkan_pada)->format('d/m/Y H:i')],
                ['String', ucfirst($item->metode ?? 'Tunai')],
                ['Number', Nasabah::decimalFixed((string) $item->nominal, 2), 'Currency'],
                ['String', (string) ($item->catatan_referensi ?? '-')],
            ];
        }

        return self::spreadsheetXlsx(
            'Penarikan',
            ['Nomor Nasabah', 'Nama Nasabah', 'Kode Penarikan', 'Tanggal Dicairkan', 'Metode', 'Nominal (Rp)', 'Catatan Referensi'],
            $rows,
            [18, 30, 24, 22, 16, 20, 32]
        );
    }

    private static function spreadsheetXlsx(string $sheetName, array $headers, array $rows, array $widths): string
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Ekspor XLSX memerlukan ekstensi PHP ZipArchive.');
        }

        $columnCount = count($headers);
        $lastColumn = self::spreadsheetColumnName($columnCount);
        $lastRow = count($rows) + 1;
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColumn.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/><cols>';

        foreach ($widths as $index => $width) {
            $column = $index + 1;
            $sheet .= '<col min="'.$column.'" max="'.$column.'" width="'.(int) $width.'" customWidth="1"/>';
        }

        $sheet .= '</cols><sheetData><row r="1" ht="24" customHeight="1">';
        foreach ($headers as $index => $header) {
            $reference = self::spreadsheetColumnName($index + 1).'1';
            $sheet .= self::spreadsheetCell($reference, (string) $header, '1');
        }
        $sheet .= '</row>';

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 2;
            $sheet .= '<row r="'.$rowNumber.'">';
            foreach ($row as $columnIndex => $cell) {
                $reference = self::spreadsheetColumnName($columnIndex + 1).$rowNumber;
                $style = match ($cell[0]) {
                    'Number' => ($cell[2] ?? null) === 'Currency' ? '3' : (($cell[2] ?? null) === 'Weight' ? '2' : null),
                    default => null,
                };
                $sheet .= self::spreadsheetCell($reference, (string) $cell[1], $style, $cell[0] === 'Number');
            }
            $sheet .= '</row>';
        }

        $sheet .= '</sheetData><autoFilter ref="A1:'.$lastColumn.$lastRow.'"/></worksheet>';
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::escapeXml($sheetName).'" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0.00"/>'
            .'<numFmt numFmtId="165" formatCode="&quot;Rp&quot; #,##0.00"/></numFmts>'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF2D6A4F"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        $temporaryFile = tempnam(sys_get_temp_dir(), 'bank-sampah-xlsx-');
        if ($temporaryFile === false) {
            throw new RuntimeException('File sementara untuk ekspor XLSX tidak dapat dibuat.');
        }

        $archive = new \ZipArchive();
        $archiveOpened = false;
        try {
            if ($archive->open($temporaryFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Arsip XLSX tidak dapat dibuat.');
            }
            $archiveOpened = true;

            foreach ($entries as $path => $content) {
                if (! $archive->addFromString($path, $content)) {
                    throw new RuntimeException("Bagian {$path} tidak dapat ditambahkan ke arsip XLSX.");
                }
            }
            if (! $archive->close()) {
                throw new RuntimeException('Arsip XLSX tidak dapat diselesaikan.');
            }
            $archiveOpened = false;

            $xlsx = file_get_contents($temporaryFile);
            if ($xlsx === false) {
                throw new RuntimeException('File XLSX tidak dapat dibaca setelah dibuat.');
            }

            return $xlsx;
        } finally {
            if ($archiveOpened) {
                $archive->close();
            }
            unlink($temporaryFile);
        }
    }

    private static function spreadsheetCell(string $reference, string $value, ?string $style = null, bool $numeric = false): string
    {
        $styleAttribute = $style === null ? '' : ' s="'.$style.'"';

        if ($numeric) {
            return '<c r="'.$reference.'"'.$styleAttribute.'><v>'.self::escapeXml($value).'</v></c>';
        }

        return '<c r="'.$reference.'" t="inlineStr"'.$styleAttribute.'><is><t xml:space="preserve">'
            .self::escapeXml($value).'</t></is></c>';
    }

    private static function spreadsheetColumnName(int $column): string
    {
        $name = '';
        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)).$name;
            $column = intdiv($column, 26);
        }

        return $name;
    }

    private static function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
