<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'alumni' => $user->role === 'alumni' ? $user->alumni : null,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $alumni = $user->role === 'alumni' ? $user->alumni : null;

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'no_whatsapp' => ['nullable', 'string', 'max:25'],
            'status_saat_ini' => ['nullable', Rule::in(array_keys(Alumni::STATUS))],
            'password_lama' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'foto.image' => 'Foto harus berupa gambar (JPG/PNG).',
        ]);

        if (!empty($data['password'])) {
            if (!Hash::check((string) ($data['password_lama'] ?? ''), $user->password)) {
                return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.']);
            }
            $user->password = $data['password'];
        }

        if ($request->hasFile('foto')) {
            if ($user->foto_profil) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $user->foto_profil = $request->file('foto')->store('foto-profil', 'public');
        }

        $user->nama_lengkap = trim($data['nama_lengkap']);
        $user->email = ($data['email'] ?? null) ?: null;
        $user->no_whatsapp = ($data['no_whatsapp'] ?? null) ?: null;
        $user->save();

        if ($alumni) {
            // Kontak alumni disimpan di data alumni (dipakai untuk pengingat)
            $alumni->update([
                'nama_alumni' => $user->nama_lengkap,
                'email' => ($data['email'] ?? null) ?: null,
                'no_whatsapp' => ($data['no_whatsapp'] ?? null) ?: null,
                'status_saat_ini' => ($data['status_saat_ini'] ?? null) ?: $alumni->status_saat_ini,
            ]);
        }

        $portal = $request->input('portal');
        $params = in_array($portal, ['admin', 'kaprodi', 'dosen', 'alumni'], true) ? ['portal' => $portal] : [];

        return redirect()->route('profil.edit', $params)->with('success', 'Profil berhasil diperbarui.');
    }
}
