<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TempTransaction extends Model
{
    use HasFactory;
    protected $table = 'temp_transactions';
    public $timestamps = false;
    protected $fillable = [
        'invoice',
        'barcode',
        'product_name',
        'purchase_price',
        'sell_price',
        'qty',
        'sub_total',
        'user_id',
    ];
    public function product()
    {
        return $this->belongsTo(Product::class, 'barcode', 'barcode');
    }
}
