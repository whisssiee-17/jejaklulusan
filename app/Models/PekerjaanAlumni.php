<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PekerjaanAlumni extends Model
{
    protected $table = 'pekerjaan_alumni';
    protected $guarded = [];
    protected $casts = ['tanggal_mulai' => 'date:Y-m-d'];

    public const KESESUAIAN = ['sesuai' => 'Sesuai', 'sebagian' => 'Sebagian', 'tidak_sesuai' => 'Tidak sesuai'];

    public function alumni(): BelongsTo { return $this->belongsTo(Alumni::class, 'alumni_id'); }
}
