@extends('layouts.admin')
@section('title',$customer->exists?'Edit akun':'Tambah akun')
@section('content')
<a class="back-link" href="{{ route('admin.customers.index') }}">← Data akun</a><div class="admin-page-heading"><div><span class="eyebrow">DATA AKUN SAJI BAIK</span><h1>{{ $customer->exists?'Perbarui':'Tambah' }} <em>teman Saji.</em></h1><p>{{ $customer->exists?'Ubah data dan akses akun sesuai kebutuhan.':'Pilih peran dan tentukan outlet untuk Manager Outlet.' }}</p></div></div>
<form class="card admin-form" method="POST" action="{{ $customer->exists?route('admin.customers.update',$customer):route('admin.customers.store') }}">@csrf @if($customer->exists)@method('PUT')@endif
<div class="form-two"><div><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name',$customer->name) }}" required maxlength="100" autocomplete="off"></div><div><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email',$customer->email) }}" required maxlength="255" autocomplete="off"></div></div>
<label for="phone">Nomor HP <span class="optional">(opsional)</span></label><input id="phone" name="phone" type="tel" value="{{ old('phone',$customer->phone) }}" placeholder="081234567890"><small class="field-help">Nomor HP pengambil tetap wajib diisi saat memesan makanan.</small>
<div class="form-two"><div><label for="role">Peran akun</label><select id="role" name="role" required>
    @foreach(\App\Models\User::ROLES as $value => $label)
        <option value="{{ $value }}" @selected(old('role', $customer->role()) === $value)>{{ $label }}</option>
    @endforeach
</select><small class="field-help">Admin mengelola seluruh outlet dan akun. Manager Outlet hanya mengelola satu outlet.</small></div><div><label for="account_status">Status akun</label><select id="account_status" name="account_status"><option value="active" @selected(old('account_status',$customer->is_active?'active':'inactive')==='active')>Aktif</option><option value="inactive" @selected(old('account_status',$customer->is_active?'active':'inactive')==='inactive')>Nonaktif</option></select><small class="field-help">Akun nonaktif tidak dapat masuk ke website.</small></div></div>
<div id="outlet-assignment">
    <label for="managed_outlet_id">Outlet yang dikelola</label>
    <select id="managed_outlet_id" name="managed_outlet_id">
        <option value="">Pilih outlet aktif</option>
        @foreach($outlets as $outlet)
            <option value="{{ $outlet->id }}" @selected(old('managed_outlet_id', $customer->managed_outlet_id) == $outlet->id)>{{ $outlet->name }}</option>
        @endforeach
    </select>
    <small class="field-help">Manager Outlet dapat mengatur menu, stok, dan pesanan serta mengunduh laporan SDG 2 untuk outlet ini.</small>
</div>
<script>
    const roleField = document.getElementById('role');
    const outletField = document.getElementById('managed_outlet_id');
    function updateOutletField() {
        const isManager = roleField.value === 'manager';
        outletField.required = isManager;
        outletField.disabled = !isManager;
        document.getElementById('outlet-assignment').hidden = !isManager;
    }
    roleField.addEventListener('change', updateOutletField);
    updateOutletField();
</script>
@if($customer->is(auth()->user()))
    <a class="back-link" href="{{ route('admin.password.edit') }}">Ubah kata sandi →</a>
@else
<div class="form-two"><div><label for="password">Kata sandi {{ $customer->exists?'baru':'' }}</label><div class="password-field"><input id="password" type="password" name="password" minlength="8" maxlength="255" autocomplete="new-password" @required(!$customer->exists) placeholder="{{ $customer->exists?'Kosongkan jika tidak diubah':'Minimal 8 karakter' }}"><button type="button" data-password="password" aria-label="Tampilkan kata sandi">Lihat</button></div></div><div><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" @required(!$customer->exists) placeholder="Ketik kembali kata sandi"></div></div>
@endif
@if($customer->exists && $customer->id===auth()->id())<div class="small-notice"><x-icon name="shield"/><p>Ini akun admin yang sedang kamu gunakan. Peran harus tetap Admin dan status harus Aktif agar akses pengelolaan tetap tersedia.</p></div>@endif
<div class="form-actions"><a class="button outline" href="{{ route('admin.customers.index') }}">Batal</a><button class="button">Simpan akun <x-icon name="check"/></button></div></form>
@endsection