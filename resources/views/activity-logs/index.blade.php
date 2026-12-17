@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('crumb', 'Log Aktivitas')
@section('content')
<x-page-head title="Log Aktivitas" sub="Jejak ubah/hapus data, posting, dan login pengguna." />
<form method="GET" class="panel filter-panel" style="margin-bottom:20px">
    <div class="filters" style="margin-bottom:0">
        <div class="range"><input type="date" class="input" name="date_from" value="{{ $f['date_from'] }}"><span>s/d</span><input type="date" class="input" name="date_to" value="{{ $f['date_to'] }}"></div>
        <select class="select" name="user_id"><option value="">Pengguna [Semua]</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected($f['user_id'] == $id)>{{ $n }}</option>@endforeach</select>
        <select class="select" name="event"><option value="">Aktivitas [Semua]</option>@foreach ($events as $k => $n)<option value="{{ $k }}" @selected($f['event'] === $k)>{{ $n }}</option>@endforeach</select>
        <input class="input" name="q" value="{{ $f['q'] }}" placeholder="Cari deskripsi / nomor...">
        <button class="btn btn-solid" style="justify-content:center">Terapkan</button>
    </div>
</form>
<div class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>WAKTU</th><th>PENGGUNA</th><th>AKTIVITAS</th><th>DESKRIPSI</th><th>IP</th></tr></thead>
        <tbody>
        @php $cls = ['created' => '', 'posted' => '', 'updated' => 'blue', 'deleted' => 'red', 'canceled' => 'pending', 'login' => 'gray', 'logout' => 'gray']; @endphp
        @forelse ($logs as $l)
            <tr>
                <td>{{ $l->created_at?->format('d/m/Y H:i:s') }}</td>
                <td class="client">{{ $l->user?->name ?? '-' }}</td>
                <td><span class="status-pill {{ $cls[$l->event] ?? 'gray' }}">{{ $events[$l->event] ?? $l->event }}</span></td>
                <td style="white-space:normal;min-width:280px">
                    {{ $l->description }}
                    @php $p = $l->properties ?? []; @endphp
                    @if (! empty($p['new']))
                        <details><summary>Detail perubahan</summary>
                            <div class="diff">@foreach ($p['new'] as $k => $new)<div><code>{{ $k }}</code>: {{ is_scalar($p['old'][$k] ?? null) ? $p['old'][$k] : '(kosong)' }} → <b>{{ is_scalar($new) ? $new : json_encode($new) }}</b></div>@endforeach</div>
                        </details>
                    @elseif (! empty($p['attributes']))
                        <details><summary>Data</summary>
                            <div class="diff">@foreach ($p['attributes'] as $k => $val)@if (is_scalar($val) && $val !== '')<div><code>{{ $k }}</code>: {{ $val }}</div>@endif @endforeach</div>
                        </details>
                    @endif
                </td>
                <td>{{ $l->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Tidak ada aktivitas pada filter ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $logs->links('vendor.pagination.express') }}
</div>
@endsection
