<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    // ---------- Login alumni & Kaprodi (admin TIDAK bisa masuk lewat sini) ----------

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->keBeranda(Auth::user());
        }
        return view('auth.login', ['demoLogin' => config('app.demo_login')]);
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

        $berhasil = Auth::attempt([
            'nomor_induk' => trim($data['nomor_induk']),
            'password' => $data['password'],
            'is_active' => 1,
            fn ($query) => $query->where('role', '!=', 'admin'),
        ], $request->boolean('ingat'));

        if (!$berhasil) {
            return redirect()->route('login')->withInput($request->only('nomor_induk'))
                ->with('login_error', 'NIM/NIP atau password salah, atau akun nonaktif.');
        }

        $request->session()->regenerate();
        return $this->keBeranda(Auth::user());
    }

    // ---------- Sign up alumni ----------

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->keBeranda(Auth::user());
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
                'role' => 'alumni',   // sign up selalu menghasilkan alumni
                'is_active' => true,
            ]);

            if ($alumni) {
                // NIM sudah didata admin: hubungkan akun, lengkapi kontak yang masih kosong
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

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('alumni.beranda')->with('success', 'Akun berhasil dibuat. Selamat datang! Lengkapi pekerjaan dan isi kuesioner Anda.');
    }

    // ---------- Akses admin khusus ----------

    public function showAdminLogin()
    {
        if (Auth::check()) {
            return $this->keBeranda(Auth::user());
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

        $berhasil = Auth::attempt([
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

    // ---------- Demo & logout ----------

    // Masuk cepat untuk demo (alumni & kaprodi saja). Hanya aktif kalau DEMO_LOGIN=true di .env
    public function quickLogin(Request $request, string $portal): RedirectResponse
    {
        abort_unless(config('app.demo_login'), 404);
        abort_unless(in_array($portal, ['alumni', 'kaprodi'], true), 404);

        $user = User::where('role', $portal)->where('is_active', true)->orderBy('id')->first();
        if (!$user) {
            return redirect()->route('login')->with('login_error', 'Akun portal tidak ditemukan di database.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        return $this->keBeranda($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }

    private function keBeranda(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'kaprodi' => redirect()->route('kaprodi.overview'),
            default => redirect()->route('alumni.beranda'),
        };
    }
}
