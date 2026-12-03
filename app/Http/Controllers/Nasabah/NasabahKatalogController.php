<?php

namespace App\Http\Controllers\Nasabah;

use App\Http\Controllers\Controller;
use App\Services\KatalogHargaService;
use App\Support\RingkasGrafik;
use Illuminate\View\View;

class NasabahKatalogController extends Controller
{
    public function __construct(
        protected KatalogHargaService $katalogService
    ) {}

    /**
     * Tampilkan katalog harga sampah berlaku bagi nasabah (F-15).
     */
    public function index(): View
    {
        $katalog = $this->katalogService->getKatalogBerlaku()->load('harga');

        foreach ($katalog as $jenis) {
            $tren = RingkasGrafik::trenHarga($jenis);
            $jenis->titik_harga = $tren['titik'];
            $jenis->selisih_harga = $tren['selisih'];
        }

        return view('nasabah.katalog.index', compact('katalog'));
    }
}
