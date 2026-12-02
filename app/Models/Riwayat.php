<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Riwayat extends Model
{
    protected $table = 'riwayat';

    protected $guarded = [];

    protected $casts = ['tanggal' => 'date'];

    public function perpustakaan(): BelongsTo
    {
        return $this->belongsTo(Perpustakaan::class, 'perpustakaan_id');
    }
}
