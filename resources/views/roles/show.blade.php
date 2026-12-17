@extends('layouts.app')
@section('title', 'Grup '.$role->name)
@section('crumb', 'Grup · '.$role->name)
@section('content')
<x-page-head :title="'Grup '.$role->name" :sub="($protected ? 'Grup bawaan' : 'Grup buatan').' · '.$users->count().' pengguna · '.$role->permissions->count().' hak akses'" :back="route('roles.index')">
    @can('roles.update')<a href="{{ route('roles.edit', $role) }}" class="btn btn-solid">Atur</a>@endcan
</x-page-head>
<div class="stack">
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
            <p class="empty">Belum ada hak akses.</p>
        @endforelse
    </div>
    </x-section>
    <x-section title="Anggota">
        <div class="table-wrap"><table>
            <thead><tr><th>USERNAME</th><th class="wrap">NAMA</th><th>STATUS</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td class="doc-id"><a class="link" href="{{ route('users.show', $u) }}">{{ $u->username }}</a></td>
                    <td class="client wrap">{{ $u->name }}</td>
                    <td><span class="status-pill {{ $u->is_active ? '' : 'gray' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="empty">Belum ada anggota.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-section>
</div>
@endsection
