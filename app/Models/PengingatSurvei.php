<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatSurvei extends Model
{
    protected $table = 'pengingat_survei';
    protected $guarded = [];

    public function periode(): BelongsTo { return $this->belongsTo(PeriodeSurvei::class, 'periode_id'); }
    public function alumni(): BelongsTo { return $this->belongsTo(Alumni::class, 'alumni_id'); }
}
