@extends('layouts.admin')
@section('title', 'Ubah kata sandi')
@section('content')
<div class="admin-page-heading">
    <div>
        <span class="eyebrow">KEAMANAN AKUN</span>
        <h1>Ubah <em>kata sandi.</em></h1>
        <p>{{ auth()->user()->email }}</p>
    </div>
</div>
<form class="card admin-form" method="POST" action="{{ route('admin.password.update') }}">
    @csrf
    @method('PUT')
    <label for="current_password">Kata sandi saat ini</label>
    <div class="password-field">
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        <button type="button" data-password="current_password" aria-label="Tampilkan kata sandi saat ini">Lihat</button>
    </div>
    <div class="form-two">
        @foreach(['password' => 'Kata sandi baru', 'password_confirmation' => 'Ulangi kata sandi baru'] as $field => $label)
            <div>
                <label for="{{ $field }}">{{ $label }}</label>
                <div class="password-field">
                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                    <button type="button" data-password="{{ $field }}" aria-label="Tampilkan isian {{ $label }}">Lihat</button>
                </div>
            </div>
        @endforeach
    </div>
    <small class="field-help">Gunakan minimal 8 karakter. Setelah disimpan, kamu perlu masuk lagi di perangkat lain.</small>
    <div class="form-actions">
        <a class="button outline" href="{{ route('admin.index') }}">Batal</a>
        <button class="button">Simpan kata sandi <x-icon name="check"/></button>
    </div>
</form>
@endsection
