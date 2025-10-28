<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $primaryKey = 'barcode';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'barcode',
        'name',
        'unit',
        'category_id',
        'stocks',
        'purchase_price',
        'sell_price',
        'image'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
