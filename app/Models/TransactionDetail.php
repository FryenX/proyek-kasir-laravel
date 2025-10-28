<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionDetail extends Model
{
    use HasFactory;
    protected $table = 'transactions_detail';
    public $timestamps = false;
    protected $fillable = [
        'invoice',
        'barcode',
        'product_name',
        'purchase_price',
        'sell_price',
        'qty',
        'sub_total',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'barcode', 'barcode');
    }
}
