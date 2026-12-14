<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alumni extends Model
{
    protected $table = 'alumni';
    protected $guarded = [];

    public const STATUS = [
        'bekerja' => 'Bekerja',
        'wirausaha' => 'Wirausaha',
        'studi_lanjut' => 'Studi lanjut',
        'mencari_kerja' => 'Mencari kerja',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function pekerjaan(): HasMany { return $this->hasMany(PekerjaanAlumni::class, 'alumni_id'); }
    public function jawaban(): HasMany { return $this->hasMany(JawabanSurvei::class, 'alumni_id'); }
    public function pengingat(): HasMany { return $this->hasMany(PengingatSurvei::class, 'alumni_id'); }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status_saat_ini] ?? $this->status_saat_ini;
    }
}
