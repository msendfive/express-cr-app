@extends('layouts.app')
@section('title', $user->username)
@section('crumb', 'Pengguna · '.$user->username)
@section('content')
<x-page-head :title="'Pengguna '.$user->username" :sub="$user->name" :back="route('users.index')">
    @can('users.update')<a href="{{ route('users.edit', $user) }}" class="btn btn-solid">Ubah</a>@endcan
</x-page-head>
<div class="stack">
    <x-section title="Akun">
        <div class="kv">
            <x-kv label="Username">{{ $user->username }}</x-kv>
            <x-kv label="Nama">{{ $user->name }}</x-kv>
            <x-kv label="E-mail">{{ $user->email ?: '-' }}</x-kv>
            <x-kv label="Status"><span class="status-pill {{ $user->is_active ? '' : 'gray' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></x-kv>
            <x-kv label="Login terakhir">{{ $user->last_login_at?->format('d/m/Y H:i') ?? '-' }}</x-kv>
            <x-kv label="Dibuat">{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</x-kv>
            <x-kv label="Grup"><span class="role-list">@forelse ($user->roles as $r)<span class="status-pill blue">{{ $r->name }}</span>@empty - @endforelse</span></x-kv>
        </div>
    </x-section>
    <x-section title="Hak akses">
        <div class="perm-grid">
            @forelse ($groups as $mod => $m)
                <div class="perm-box">
                    <h4>{{ $m['label'] }}</h4>
                    @foreach ($m['actions'] as $a)
                        <div title="{{ $a['hint'] }}"><x-icon name="check" :size="14" class="icon-inline" /> {{ $a['label'] }}</div>
                    @endforeach
                </div>
            @empty
                <p class="empty">Belum memiliki hak akses.</p>
            @endforelse
        </div>
    </x-section>
</div>
@endsection
