<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanSurvei extends Model
{
    protected $table = 'jawaban_survei';
    protected $guarded = [];

    public function alumni(): BelongsTo { return $this->belongsTo(Alumni::class, 'alumni_id'); }
    public function pertanyaan(): BelongsTo { return $this->belongsTo(PertanyaanSurvei::class, 'pertanyaan_id'); }
}
