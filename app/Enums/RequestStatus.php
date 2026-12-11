<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Diajukan = 'diajukan';
    case PerluRevisi = 'perlu_revisi';
    case Diproses = 'diproses';
    case Ditolak = 'ditolak';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';
}
