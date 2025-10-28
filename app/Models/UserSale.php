<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSale extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'total_transactions',
        'total_sales',
        'total_discounts',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
