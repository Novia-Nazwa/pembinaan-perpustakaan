<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tugas extends Model
{
    protected $table = 'tugas';

    protected $guarded = [];

    protected $casts = ['tenggat' => 'date', 'selesai_pada' => 'datetime'];

    public function perpustakaan(): BelongsTo
    {
        return $this->belongsTo(Perpustakaan::class, 'perpustakaan_id');
    }
}
