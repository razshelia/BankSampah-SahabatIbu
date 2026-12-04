<?php

namespace App\Enums;

enum StatusNasabah: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Ditolak = 'ditolak';
}
