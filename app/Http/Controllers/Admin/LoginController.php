<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum cocok.',
            'password.different' => 'Pilih kata sandi yang berbeda dari kata sandi saat ini.',
        ]);

        DB::transaction(function () use ($request, $data): void {
            $admin = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($admin->canManage(), 403);
            if (! Hash::check($data['current_password'], $admin->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini salah.']);
            }
            if (strlen($data['password']) > 72) {
                throw ValidationException::withMessages(['password' => 'Kata sandi baru terlalu panjang. Gunakan maksimal 72 byte.']);
            }

            $admin->password = Hash::make($data['password']);
            $admin->remember_token = Str::random(60);
            $admin->save();
            DB::table('sessions')->where('user_id', $admin->id)->where('id', '!=', $request->session()->getId())->delete();
        }, 3);

        $request->session()->regenerate(true);

        return redirect()->route('admin.password.edit')->with('success', 'Kata sandi berhasil diubah. Sesi di perangkat lain sudah diakhiri.');
    }

    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attemptWhen($data, fn (User $user) => $user->canManage())) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi pengelola belum sesuai.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('admin.index'));
    }
}
