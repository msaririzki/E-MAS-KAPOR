@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')
@section('breadcrumb', 'Profil Saya')

@if($showOutsideStock !== null)
    @section('styles')
        <style>
            .profile-account-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
            .profile-visibility-trigger { display: grid; place-items: center; width: 36px; height: 36px; padding: 0; font-size: 17px; }
            .profile-visibility-dialog {
                width: min(380px, calc(100% - 32px));
                max-height: calc(100% - 32px);
                margin: auto;
                padding: 22px;
                border: 1px solid #E2E8F0;
                border-radius: 16px;
                background: #fff;
                color: #1E293B;
                box-shadow: 0 18px 48px rgba(15, 23, 42, .18);
            }
            .profile-visibility-dialog::backdrop { background: rgba(15, 23, 42, .4); }
            .profile-visibility-dialog h2 { margin: 0 0 16px; font-size: 18px; font-weight: 700; }
            .profile-visibility-options { display: grid; gap: 8px; min-width: 0; margin: 0; padding: 0; border: 0; }
            .profile-visibility-options legend { margin-bottom: 8px; color: #475569; font-size: 14px; }
            .profile-visibility-option {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px 12px;
                border: 1px solid #E2E8F0;
                border-radius: 8px;
                font-size: 14px;
                cursor: pointer;
            }
            .profile-visibility-option:has(input:checked) { border-color: #94A3B8; background: #F8FAFC; }
            .profile-visibility-option input { margin: 0; accent-color: #334155; }
            .profile-visibility-option strong { min-width: 30px; }
            .profile-visibility-error { margin: 8px 0 0; color: #B91C1C; font-size: 14px; }
            .profile-visibility-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
            .profile-visibility-success { margin: 8px 0 0; color: #047857; font-size: 13px; }
        </style>
    @endsection
@endif

@section('content')
@php
    $personnel = $user->personnel;
@endphp

<div class="card" style="border-left: 4px solid var(--accent);">
    <div class="card-body">
        <div style="display:flex; align-items:center; gap:24px; flex-wrap:wrap;">
            <div style="width:72px; height:72px; border-radius:50%; background:linear-gradient(135deg, var(--primary), var(--primary-light)); display:flex; align-items:center; justify-content:center; color:#fff; font-size:28px; font-weight:700; flex-shrink:0;">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <h2 style="font-size:22px; font-weight:700;">{{ $user->name }}</h2>
                <p style="color:#64748B; font-size:14px;">
                    {{ ucfirst(str_replace('_', ' ', $user->getRoleNames()->first() ?? 'User')) }}
                    @if($user->satker) · {{ $user->satker->name }} @endif
                </p>
            </div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap:24px;">
    <div class="card">
        <div class="card-header profile-account-heading">
            <h3><i class="ri-user-line" style="margin-right:8px; color:var(--accent);"></i> Informasi Akun</h3>
            @if($showOutsideStock !== null)
                <button type="button" id="visibilitas-gudang" class="btn btn-ghost profile-visibility-trigger"
                    title="Visibilitas Gudang" aria-label="Visibilitas Gudang"
                    aria-haspopup="dialog" aria-controls="warehouse-visibility-dialog"
                    onclick="document.getElementById('warehouse-visibility-dialog').showModal()">
                    <i class="ri-settings-3-line" aria-hidden="true"></i>
                </button>
            @endif
        </div>
        <div class="card-body">
            <table style="width:100%;">
                <tr><td style="font-weight:600; width:140px; padding:10px 0; color:#64748B; font-size:13px; border:none;">{{ $user->loginIdentifierLabel() }}</td><td style="padding:10px 0; border:none;">{{ $user->loginIdentifier() ?? '-' }}</td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Nama</td><td style="padding:10px 0; border:none;">{{ $user->name }}</td></tr>
                @if($user->isPersonnel())
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Email</td><td style="padding:10px 0; border:none;">{{ $user->email ?? '-' }}</td></tr>
                @endif
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Satker</td><td style="padding:10px 0; border:none;">{{ $user->satker->name ?? '-' }}</td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Status</td><td style="padding:10px 0; border:none;">
                    @if($user->is_active) <span class="badge badge-success">Aktif</span> @else <span class="badge badge-danger">Nonaktif</span> @endif
                </td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Role</td><td style="padding:10px 0; border:none;">
                    <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $user->getRoleNames()->first() ?? '-')) }}</span>
                </td></tr>
            </table>
            @if($showOutsideStock !== null && session('warehouse_visibility_success'))
                <p class="profile-visibility-success" role="status">{{ session('warehouse_visibility_success') }}</p>
            @endif
        </div>
    </div>

    @if($personnel)
    <div class="card">
        <div class="card-header"><h3><i class="ri-id-card-line" style="margin-right:8px; color:var(--accent);"></i> Data Personil</h3></div>
        <div class="card-body">
            <table style="width:100%;">
                <tr><td style="font-weight:600; width:140px; padding:10px 0; color:#64748B; font-size:13px; border:none;">Nama Lengkap</td><td style="padding:10px 0; border:none;">{{ $personnel->full_name }}</td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Gender</td><td style="padding:10px 0; border:none;">{{ $personnel->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Tipe</td><td style="padding:10px 0; border:none;">{{ $personnel->personnel_type }}</td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Pangkat</td><td style="padding:10px 0; border:none;">{{ $personnel->rank->name ?? '-' }}</td></tr>
                <tr><td style="font-weight:600; padding:10px 0; color:#64748B; font-size:13px; border:none;">Telepon</td><td style="padding:10px 0; border:none;">{{ $personnel->phone ?? '-' }}</td></tr>
            </table>
        </div>
    </div>
    @endif
</div>

@if($showOutsideStock !== null)
    <dialog id="warehouse-visibility-dialog" class="profile-visibility-dialog"
        aria-labelledby="warehouse-visibility-title" onclose="this.querySelector('form').reset()">
        <h2 id="warehouse-visibility-title">Visibilitas Gudang</h2>
        <form method="POST" action="{{ route('admin.warehouse-items.visibility.update') }}">
            @csrf
            @method('PUT')
            <fieldset class="profile-visibility-options">
                <legend>Tampilkan Luar Stok</legend>
                @foreach(['on' => 'Stok dan Luar Stok', 'off' => 'Hanya Stok'] as $mode => $label)
                    <label class="profile-visibility-option">
                        <input type="radio" name="warehouse_show_outside_stock" value="{{ $mode }}" required
                            @checked($showOutsideStock === ($mode === 'on'))>
                        <strong>{{ strtoupper($mode) }}</strong>
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>
            @error('warehouse_show_outside_stock')
                <p class="profile-visibility-error" role="alert">{{ $message }}</p>
            @enderror
            <div class="profile-visibility-actions">
                <button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>
@endif
@endsection

@section('scripts')
    @if($showOutsideStock !== null && $errors->has('warehouse_show_outside_stock'))
        <script>
            document.getElementById('warehouse-visibility-dialog').showModal();
        </script>
    @endif
@endsection
