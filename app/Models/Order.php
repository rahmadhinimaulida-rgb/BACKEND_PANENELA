<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS_WAITING_PAYMENT = 'Menunggu pembayaran';

    public const STATUSES = [
        self::STATUS_WAITING_PAYMENT,
        'Menunggu pengambilan',
        'Sedang disiapkan',
        'Siap diambil',
        'Selesai',
        'Dibatalkan',
    ];

    public const PAYMENT_STATUSES = [
        'Menunggu verifikasi admin',
        'Pembayaran diterima',
        'Pembayaran ditolak',
    ];

    protected $fillable = [
        'code',
        'items',
        'total',
        'status',
        'payment_status',
    ];

    protected $casts = [
        'items' => 'array',
        'total' => 'decimal:2',
    ];
}
