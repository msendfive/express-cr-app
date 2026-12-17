@extends('layouts.app')
@section('title', 'Grup & Hak Akses')
@section('crumb', 'Grup & Hak Akses')
@section('content')
@php $totalPerms = \Spatie\Permission\Models\Permission::count(); @endphp
<x-page-head title="Grup & Hak Akses" sub="ADM = Administrator, EKS = Ekspedisi. Atur hak per modul untuk grup lain.">
    @can('roles.create')<a href="{{ route('roles.create') }}" class="btn btn-solid"><x-icon name="plus" :size="16" /> Grup Baru</a>@endcan
</x-page-head>
<form method="GET" class="toolbar"><input class="input" name="q" value="{{ $q }}" placeholder="Cari nama grup..." aria-label="Cari grup"><button class="btn btn-outline">Cari</button>@if ($q !== '')<a class="btn btn-outline" href="{{ route('roles.index') }}">Reset</a>@endif</form>
<div class="role-grid">
    @forelse ($roles as $r)
        @php
            $isSystem = in_array($r->name, $protected);
            $perms = $r->name === 'ADM' ? max($totalPerms, $r->permissions_count) : $r->permissions_count;
            $pct = $totalPerms > 0 ? min(100, (int) round($perms / $totalPerms * 100)) : 0;
        @endphp
        <article class="role-card">
            <div class="role-head">
                <div class="role-code {{ $isSystem ? 'sys' : '' }}">{{ \Illuminate\Support\Str::limit($r->name, 5, '') }}</div>
                <div class="role-title">
                    <h2>{{ $r->name }}</h2>
                    @if ($isSystem)
                        <span class="status-pill gray"><x-icon name="lock" :size="11" /> Bawaan</span>
                    @else
                        <span class="status-pill blue">Custom</span>
                    @endif
                </div>
            </div>
            <div class="role-metrics">
                <div class="role-metric">
                    <div class="lbl"><x-icon name="users" :size="14" /> Pengguna</div>
                    <div class="val">{{ number_format($r->users_count) }} <small>akun</small></div>
                </div>
                <div class="role-metric">
                    <div class="lbl"><x-icon name="shield" :size="14" /> Hak Akses</div>
                    <div class="val">{{ number_format($perms) }} <small>/ {{ number_format($totalPerms) }} · {{ $pct }}%</small></div>
                    <div class="role-bar"><span style="width:{{ $pct }}%"></span></div>
                </div>
            </div>
            <div class="role-foot">
                @can('roles.update')
                    <a class="btn btn-outline btn-sm" href="{{ route('roles.edit', $r) }}"><x-icon name="sliders" :size="15" /> Atur Hak Akses</a>
                @else
                    <span></span>
                @endcan
                <div class="role-icons">
                    <a class="role-ic" href="{{ route('roles.show', $r) }}" title="Lihat detail" aria-label="Lihat detail"><x-icon name="eye" :size="17" /></a>
                    @if (! $isSystem && auth()->user()->can('roles.delete'))
                        <form method="POST" action="{{ route('roles.destroy', $r) }}" onsubmit="return confirm('Hapus grup ini?')">@csrf @method('DELETE')
                            <button class="role-ic danger" title="Hapus grup" aria-label="Hapus grup"><x-icon name="trash" :size="17" /></button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="panel empty" style="grid-column:1/-1">{{ $q !== '' ? 'Tidak ada grup yang cocok.' : 'Belum ada grup.' }}</div>
    @endforelse
</div>
@endsection
