<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StandarParameterProduk extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'diameter',
        'panjang',
        'berat_per_pcs',
        'berat_kulit',
        'berat_adonan',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}