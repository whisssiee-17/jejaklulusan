<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetPortalGuard;
use App\Models\Alumni;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin()
    {
        $sesiAktif = collect([
            'alumni' => ['label' => 'Alumni', 'route' => route('alumni.beranda')],
            'dosen' => ['label' => 'Dosen', 'route' => route('dosen.overview')],
            'kaprodi' => ['label' => 'Kaprodi', 'route' => route('kaprodi.overview')],
        ])->map(function ($info, $guard) {
            $user = Auth::guard($guard)->user();
            return $user ? (object) ['label' => $info['label'], 'nama' => $user->nama_lengkap, 'url' => $info['route']] : null;
        })->filter()->values();

        return view('auth.login', [
            'demoLogin' => config('app.demo_login'),
            'sesiAktif' => $sesiAktif,
        ]);
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nomor_induk' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'nomor_induk.required' => 'NIM atau NIP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $nomorInduk = trim($data['nomor_induk']);
        $kandidat = User::where('nomor_induk', $nomorInduk)
            ->where('is_active', 1)
            ->where('role', '!=', 'admin')
            ->first();

        $guard = $kandidat ? $this->guardUntuk($kandidat) : 'alumni';
        $berhasil = $kandidat && Auth::guard($guard)->attempt([
            'nomor_induk' => $nomorInduk,
            'password' => $data['password'],
            'is_active' => 1,
            fn ($query) => $query->where('role', '!=', 'admin'),
        ], $request->boolean('ingat'));

        if (!$berhasil) {
            return redirect()->route('login')->withInput($request->only('nomor_induk'))
                ->with('login_error', 'NIM/NIP atau password salah, atau akun nonaktif.');
        }

        $request->session()->regenerate();
        return $this->keBeranda(Auth::guard($guard)->user());
    }

    public function showRegister()
    {
        if (Auth::guard('alumni')->check()) {
            return $this->keBeranda(Auth::guard('alumni')->user());
        }
        return view('auth.register', ['hanyaTerdata' => config('app.signup_only_registered')]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('users', 'nomor_induk')],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tahun_lulus' => ['required', 'integer', 'between:1990,2100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'no_whatsapp' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.regex' => 'NIM hanya boleh berisi huruf dan angka.',
            'nim.unique' => 'NIM ini sudah memiliki akun. Silakan masuk.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'tahun_lulus.required' => 'Tahun lulus wajib diisi.',
            'tahun_lulus.between' => 'Tahun lulus tidak valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $alumni = Alumni::where('nim', $data['nim'])->first();

        if ($alumni && $alumni->user_id) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['nim' => 'NIM ini sudah memiliki akun. Silakan masuk.']);
        }
        if ($alumni && (int) $alumni->tahun_lulus !== (int) $data['tahun_lulus']) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['tahun_lulus' => 'NIM dan tahun lulus tidak cocok dengan data prodi. Periksa kembali atau hubungi staf prodi.']);
        }
        if (!$alumni && config('app.signup_only_registered')) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['nim' => 'NIM belum terdata di prodi. Hubungi staf prodi untuk didaftarkan.']);
        }

        $user = DB::transaction(function () use ($data, $alumni) {
            $user = User::create([
                'nomor_induk' => $data['nim'],
                'nama_lengkap' => $data['nama_lengkap'],
                'email' => $data['email'],
                'no_whatsapp' => $data['no_whatsapp'] ?? null,
                'password' => $data['password'],
                'role' => 'alumni',
                'is_active' => true,
            ]);

            if ($alumni) {
                $alumni->update([
                    'user_id' => $user->id,
                    'email' => $alumni->email ?: $data['email'],
                    'no_whatsapp' => $alumni->no_whatsapp ?: ($data['no_whatsapp'] ?? null),
                ]);
            } else {
                Alumni::create([
                    'user_id' => $user->id,
                    'nim' => $data['nim'],
                    'nama_alumni' => $data['nama_lengkap'],
                    'tahun_lulus' => $data['tahun_lulus'],
                    'email' => $data['email'],
                    'no_whatsapp' => $data['no_whatsapp'] ?? null,
                ]);
            }

            return $user;
        });

        Auth::guard('alumni')->login($user);
        $request->session()->regenerate();

        return redirect()->route('alumni.beranda')->with('success', 'Akun berhasil dibuat. Selamat datang! Lengkapi pekerjaan dan isi kuesioner Anda.');
    }

    public function showAdminLogin()
    {
        if (Auth::guard('admin')->check()) {
            return $this->keBeranda(Auth::guard('admin')->user());
        }
        return view('auth.admin-login', ['butuhKunci' => filled(config('app.admin_access_key'))]);
    }

    public function adminAuthenticate(Request $request): RedirectResponse
    {
        $request->validate([
            'nomor_induk' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $gagal = redirect()->route('admin.login')->withInput($request->only('nomor_induk'))
            ->with('login_error', 'Akses ditolak. Periksa kembali data Anda.');

        $kunci = config('app.admin_access_key');
        if (filled($kunci) && !hash_equals((string) $kunci, (string) $request->input('kunci_akses'))) {
            return $gagal;
        }

        $berhasil = Auth::guard('admin')->attempt([
            'nomor_induk' => trim($request->input('nomor_induk')),
            'password' => $request->input('password'),
            'is_active' => 1,
            'role' => 'admin',
        ]);
        if (!$berhasil) {
            return $gagal;
        }

        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }

    public function quickLogin(Request $request, string $portal): RedirectResponse
    {
        abort_unless(config('app.demo_login'), 404);
        abort_unless(in_array($portal, ['tamu', 'alumni', 'dosen', 'kaprodi'], true), 404);

        $user = DB::transaction(function () use ($portal) {
            if ($portal === 'dosen') {
                $dosen = User::firstOrCreate(
                    ['nomor_induk' => 'DSN001'],
                    [
                        'nama_lengkap' => 'Dosen Program Studi',
                        'email' => 'dosen@example.com',
                        'password' => 'dosen123',
                        'role' => 'dosen',
                        'jenis_dosen' => 'biasa',
                        'is_active' => true,
                    ]
                );
                if (!$dosen->is_active) {
                    $dosen->update(['is_active' => true]);
                }

                return $dosen;
            }

            if ($portal === 'kaprodi') {
                $kaprodi = User::firstOrCreate(
                    ['nomor_induk' => 'KPR001'],
                    [
                        'nama_lengkap' => 'Ketua Program Studi',
                        'email' => 'kaprodi@example.com',
                        'password' => 'kaprodi123',
                        'role' => 'dosen',
                        'jenis_dosen' => 'kaprodi',
                        'is_active' => true,
                    ]
                );
                if (!$kaprodi->is_active || $kaprodi->jenis_dosen !== 'kaprodi') {
                    $kaprodi->update(['is_active' => true, 'jenis_dosen' => 'kaprodi']);
                }

                return $kaprodi;
            }

            $tamu = User::firstOrCreate(
                ['nomor_induk' => User::TAMU_NOMOR_INDUK],
                [
                    'nama_lengkap' => 'Tamu',
                    'email' => 'tamu@example.com',
                    'password' => User::TAMU_NOMOR_INDUK,
                    'role' => 'alumni',
                    'is_active' => true,
                ]
            );
            if (!$tamu->is_active) {
                $tamu->update(['is_active' => true]);
            }

            Alumni::withoutGlobalScope('tanpa_tamu')->firstOrCreate(
                ['nim' => User::TAMU_NOMOR_INDUK],
                [
                    'user_id' => $tamu->id,
                    'nama_alumni' => $tamu->nama_lengkap ?: 'Tamu',
                    'tahun_lulus' => 2025,
                    'status_saat_ini' => 'bekerja',
                    'email' => $tamu->email ?: 'tamu@example.com',
                    'no_whatsapp' => $tamu->no_whatsapp ?: '081200000000',
                ]
            );

            return $tamu;
        });

        Auth::guard($this->guardUntuk($user))->login($user);
        $request->session()->regenerate();
        return $this->keBeranda($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $portal = $request->input('portal');
        if (is_string($portal) && in_array($portal, SetPortalGuard::PORTAL_GUARDS, true)) {
            Auth::guard($portal)->logout();

            return redirect()->route($portal === 'admin' ? 'admin.login' : 'login')
                ->with('success', 'Anda telah keluar dari portal.');
        }

        foreach (array_merge(['web'], SetPortalGuard::PORTAL_GUARDS) as $guard) {
            Auth::guard($guard)->logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }

    private function guardUntuk(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin',
            'dosen' => $user->isKaprodi() ? 'kaprodi' : 'dosen',
            default => 'alumni',
        };
    }

    private function keBeranda(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'dosen' => redirect()->route($user->isKaprodi() ? 'kaprodi.overview' : 'dosen.overview'),
            default => redirect()->route('alumni.beranda'),
        };
    }
}