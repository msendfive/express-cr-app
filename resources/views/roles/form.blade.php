@extends('layouts.app')
@section('title', 'Grup & Hak Akses')
@section('crumb', 'Grup · '.($role ? $role->name : 'Baru'))
@section('content')
@php
    $isAdm = $role?->name === 'ADM';
    $locked = $role && in_array($role->name, ['ADM', 'EKS']);
    $sel = old('permissions', $granted);
    $actor = auth()->user();
    // Selain Administrator, hanya izin yang dipegang sendiri yang boleh diberikan.
    $mine = $actor->hasRole('ADM') ? null : $actor->getAllPermissions()->pluck('name')->all();
@endphp
<style>
    .perm-box h4{display:flex;justify-content:space-between;align-items:center;gap:8px}
    .perm-all{font-size:11px;font-weight:600;letter-spacing:0;text-transform:none;color:#52637b;display:inline-flex;align-items:center;gap:5px;cursor:pointer}
    .perm-hint{display:block;margin-left:26px;margin-top:-3px;font-size:12px;color:#64748b;line-height:1.35}
    .perm-box .check.off{opacity:.55}
</style>
<x-page-head :title="'Grup — '.($role ? $role->name : 'Baru')" :back="$role ? route('roles.show', $role) : route('roles.index')" />
<form method="POST" action="{{ $role ? route('roles.update', $role) : route('roles.store') }}" class="stack">
    @csrf
    @if ($role) @method('PUT') @endif
    <div class="panel narrow-sm">
        <div class="field"><label>Nama grup *</label><input class="input" name="name" value="{{ old('name', $role?->name) }}" @readonly($locked)>
        @if ($locked)<div class="hint">Nama grup bawaan tidak dapat diubah.</div>@endif</div>
    </div>
    <div class="panel">
        <h2 class="form-title">Hak akses{{ $isAdm ? ' (Administrator selalu memiliki semua hak)' : '' }}</h2>
        @if (! $isAdm)
            <p class="hint" style="margin:-4px 0 14px">Centang per modul. Memberi hak apa pun pada modul otomatis menyertakan hak "Lihat"-nya. @if ($mine !== null)Hak yang tidak Anda miliki tidak dapat diberikan.@endif</p>
        @endif
        <div class="perm-grid" id="permGrid">
            @foreach (\App\Support\Permissions::grouped() as $mod => $m)
                <div class="perm-box" data-mod="{{ $mod }}">
                    <h4>
                        <span>{{ $m['label'] }}</span>
                        @if (! $isAdm && count($m['actions']) > 1)
                            <label class="perm-all"><input type="checkbox" data-all> Semua</label>
                        @endif
                    </h4>
                    @foreach ($m['actions'] as $act => $a)
                        @php $can = $mine === null || in_array($a['name'], $mine); @endphp
                        <label class="check {{ $can ? '' : 'off' }}" title="{{ $a['hint'] }}">
                            <input type="checkbox" name="permissions[]" value="{{ $a['name'] }}" data-act="{{ $act }}"
                                @checked($isAdm || in_array($a['name'], $sel)) @disabled($isAdm || ! $can)> {{ $a['label'] }}
                        </label>
                        <span class="perm-hint">{{ $a['hint'] }}</span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
    <x-form-actions :cancel="$role ? route('roles.show', $role) : route('roles.index')" />
</form>
<script>
(function () {
    document.querySelectorAll('#permGrid .perm-box').forEach(function (box) {
        var boxes = Array.from(box.querySelectorAll('input[data-act]:not(:disabled)'));
        var view = box.querySelector('input[data-act="view"]:not(:disabled)');
        var all = box.querySelector('input[data-all]');
        function syncAll() { if (all) all.checked = boxes.length > 0 && boxes.every(function (b) { return b.checked; }); }
        boxes.forEach(function (b) {
            b.addEventListener('change', function () {
                if (b.checked && view && b !== view) view.checked = true;          // hak lain butuh "Lihat"
                if (!b.checked && b === view) boxes.forEach(function (o) { o.checked = false; }); // cabut "Lihat" = cabut semua
                syncAll();
            });
        });
        if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); });
        syncAll();
    });
})();
</script>
@endsection
