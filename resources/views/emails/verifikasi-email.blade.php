<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Konfirmasi Alamat Email</title>
</head>
<body style="margin:0;padding:24px;background-color:#f3f5ea;color:#1e2d20;font-family:'Plus Jakarta Sans','Segoe UI',Arial,sans-serif;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#ffffff;border:1px solid #d5dec7;border-radius:18px;">
        <tr>
            <td style="padding:28px 28px 18px;border-bottom:1px solid #e7ecd9;">
                <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#1b5c34;">Bank Sampah Sahabat Ibu</p>
                <h1 style="margin:0;font-size:24px;line-height:1.25;color:#1e2d20;">Konfirmasi alamat email Ibu</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:22px 28px 28px;font-size:16px;color:#2c3d2d;">
                <p style="margin:0 0 14px;">Halo Ibu <strong>{{ $user->name }}</strong>,</p>
                <p style="margin:0 0 18px;">Kami menerima pendaftaran nasabah atas alamat email <strong>{{ $user->email }}</strong>. Tekan tombol di bawah untuk membuktikan kepemilikan email sebelum pengurus memeriksa data Ibu.</p>

                <p style="margin:0 0 22px;">
                    <a href="{{ $verificationUrl }}" style="display:inline-block;padding:14px 26px;background-color:#1b5c34;color:#ffffff;text-decoration:none;font-size:16px;font-weight:700;border-radius:999px;">Konfirmasi Email Saya</a>
                </p>

                <p style="margin:0 0 12px;font-size:14px;color:#4a5d48;">Tautan ini berlaku selama {{ $expireMinutes }} menit. Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser:</p>
                <p style="margin:0 0 18px;font-size:13px;word-break:break-all;color:#1b5c34;">{{ $verificationUrl }}</p>

                <p style="margin:0;font-size:13.5px;color:#5a6b58;">Jika Ibu tidak merasa mendaftar di Bank Sampah Sahabat Ibu, abaikan pesan ini.</p>
            </td>
        </tr>
    </table>
</body>
</html>
