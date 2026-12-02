<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kendala extends Model
{
    protected $table = 'kendala';

    protected $guarded = [];

    public function perpustakaan(): BelongsTo
    {
        return $this->belongsTo(Perpustakaan::class, 'perpustakaan_id');
    }
}
