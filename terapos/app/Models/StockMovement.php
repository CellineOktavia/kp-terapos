<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [

        'product_id',
        'jenis',
        'qty',
        'keterangan', 'stock_before', 'stock_after', 'user_id', 'reference_number'

    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(
            Product::class
        );
    }
}
