<?php

namespace App\Entities;

use Mova\Database\Model;

class Product extends Model
{
    protected string $table = 'products';
    protected array $fillable = [];
}