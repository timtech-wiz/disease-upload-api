<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disease extends Model
{
    protected $fillable = [
        'cat_id',
        'grade_code',
        'disease_code',
        'name',
        'category',
        'description',
    ];
}
