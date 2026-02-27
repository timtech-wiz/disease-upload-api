<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CsvUpload extends Model
{
    protected $table = 'csv_upload';
    
    protected $fillable = [
        'user_id', 'file_name', 'file_path', 'status',
        'total_rows', 'inserted_rows', 'failed_rows', 'failed_items',
    ];

    protected $casts = ['failed_items' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
