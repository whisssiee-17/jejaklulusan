<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeSurvei extends Model
{
    protected $table = 'periode_survei';
    protected $guarded = [];
    protected $casts = ['tanggal_mulai' => 'date:Y-m-d', 'tanggal_selesai' => 'date:Y-m-d', 'is_aktif' => 'boolean'];

    public function pertanyaan(): HasMany { return $this->hasMany(PertanyaanSurvei::class, 'periode_id')->orderBy('urutan')->orderBy('id'); }

    public static function aktif(): ?self
    {
        return self::where('is_aktif', true)->latest('id')->first();
    }
}
