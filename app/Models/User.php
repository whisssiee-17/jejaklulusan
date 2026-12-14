<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const TAMU_NOMOR_INDUK = '200001';

    protected $table = 'users';

    protected $fillable = ['nomor_induk', 'nama_lengkap', 'email', 'no_whatsapp', 'password', 'role', 'jenis_dosen', 'foto_profil', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['is_active' => 'boolean', 'password' => 'hashed'];

    public function alumni(): HasOne
    {
        return $this->hasOne(Alumni::class, 'user_id')->withoutGlobalScope('tanpa_tamu');;
    }

    public function initials(): string
    {
        $huruf = '';
        foreach (preg_split('/\s+/', trim((string) $this->nama_lengkap)) ?: [] as $kata) {
            $bersih = preg_replace('/[^A-Za-z]/', '', $kata);
            if ($bersih === '' || in_array(strtolower($bersih), ['dr', 'prof', 'm', 'kom', 'pd', 'st', 'mt', 'mpd', 'mkom'], true)) continue;
            $huruf .= strtoupper($bersih[0]);
            if (strlen($huruf) >= 2) break;
        }
        return $huruf !== '' ? $huruf : strtoupper(substr((string) $this->nama_lengkap, 0, 2));
    }

    public function isKaprodi(): bool
    {
        return $this->role === 'dosen' && $this->jenis_dosen === 'kaprodi';
    }

    public function isDosenBiasa(): bool
    {
        return $this->role === 'dosen' && $this->jenis_dosen !== 'kaprodi';
    }

    public function isTamu(): bool
    {
        return $this->nomor_induk === self::TAMU_NOMOR_INDUK;
    }
}