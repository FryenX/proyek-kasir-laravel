<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $primaryKey = 'invoice';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'invoice',
        'user_id',
        'discount_percent',
        'discount_idr',
        'net_total',
        'payment_amount',
        'payment_change',
        'payment_method',
        'payment_type',
        'va_number',
        'bank',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class, 'invoice', 'invoice');
    }
}
