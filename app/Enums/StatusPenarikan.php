<?php

namespace App\Enums;

enum StatusPenarikan: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Dicairkan = 'dicairkan';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';
}
