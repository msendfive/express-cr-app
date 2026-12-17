@extends('layouts.app')
@section('title', 'Pengguna')
@section('crumb', 'Pengguna')
@section('content')
@php $me = auth()->user(); $isAdm = $me->hasRole('ADM'); $canDelete = $me->can('users.delete'); @endphp
<x-page-head title="Pengguna" sub="Kelola akun login dan grup hak aksesnya.">
    @can('users.create')<a href="{{ route('users.create') }}" class="btn btn-solid"><x-icon name="plus" :size="16" /> Pengguna Baru</a>@endcan
</x-page-head>
@if ($multi > 0)
    <div class="panel" style="margin-bottom:16px;border-color:#f59e0b;background:#fffbeb">
        <b>{{ $multi }} pengguna masih memegang lebih dari satu grup.</b>
        Satu pengguna sekarang hanya boleh punya satu grup. Buka <i>Ubah</i> pada pengguna bertanda “Banyak grup”, lalu pilih satu grup.
    </div>
@endif
<div class="panel">
    <form method="GET" class="toolbar"><input class="input" name="q" value="{{ request('q') }}" placeholder="Cari username / nama..."><button class="btn btn-outline">Cari</button></form>
    <div class="table-wrap"><table>
        <thead><tr><th>USERNAME</th><th>NAMA</th><th>E-MAIL</th><th>GRUP</th><th>LOGIN TERAKHIR</th><th>STATUS</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td class="doc-id">{{ $u->username }}</td><td class="client">{{ $u->name }}</td><td>{{ $u->email }}</td>
                <td><div class="role-list">@foreach ($u->roles as $r)<span class="status-pill blue">{{ $r->name }}</span>@endforeach @if ($u->roles->count() > 1)<span class="status-pill" style="background:#fef3c7;color:#b45309">Banyak grup</span>@endif</div></td>
                <td>{{ $u->last_login_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td><span class="status-pill {{ $u->is_active ? '' : 'gray' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="col-actions"><div class="row-actions"><a class="link" href="{{ route('users.show', $u) }}">Detail</a>@can('users.update')<a class="link" href="{{ route('users.edit', $u) }}">Ubah</a>@endcan
                    @if ($canDelete && ! $u->is($me) && ($isAdm || ! $u->hasRole('ADM')))
                        <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="link danger">Hapus</button></form>
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Belum ada pengguna.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $users->links('vendor.pagination.express') }}
</div>
@endsection
