<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LowonganKerja extends Model
{
    protected $table = 'lowongan_kerja';
    protected $guarded = [];
    protected $casts = ['batas_pendaftaran' => 'date:Y-m-d'];

    public function scopeTerbuka($q)
    {
        return $q->whereDate('batas_pendaftaran', '>=', now()->toDateString())->orderBy('batas_pendaftaran');
    }
}
