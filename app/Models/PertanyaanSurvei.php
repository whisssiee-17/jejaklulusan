<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PertanyaanSurvei extends Model
{
    protected $table = 'pertanyaan_survei';
    protected $guarded = [];

    public function periode(): BelongsTo { return $this->belongsTo(PeriodeSurvei::class, 'periode_id'); }
    public function jawaban(): HasMany { return $this->hasMany(JawabanSurvei::class, 'pertanyaan_id'); }

    public function daftarOpsi(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->opsi))));
    }
}
