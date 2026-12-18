@extends('layouts.app')
@section('title', $m['title'])
@section('crumb', 'Master · '.$m['title'])
@section('content')
<x-page-head :title="$m['title']" :sub="'Kelola data master '.strtolower($m['title']).'.'">
    @can($m['perm'].'.create')<a href="{{ route($m['route'].'.create') }}" class="btn btn-solid"><x-icon name="plus" :size="16" /> Baru</a>@endcan
</x-page-head>
@if (! empty($m['extra']))@include($m['extra'])@endif
<div class="panel">
    <form method="GET" class="toolbar">
        {{ $sort->hidden() }}
        <input class="input" name="q" value="{{ request('q') }}" placeholder="Cari...">
        <button class="btn btn-outline">Cari</button>
    </form>
    <div class="table-wrap">
        {{-- Tabel yang diurutkan di server (seluruh data) tidak memakai pengurutan JavaScript per halaman. --}}
        <table @if ($sort->enabled()) data-no-sort @endif>
            <thead><tr>
                @foreach ($m['columns'] as $col => $label)
                    @if ($sort->has($col))<x-sort-th :sort="$sort" :by="$col">{{ strtoupper($label) }}</x-sort-th>@else<th>{{ strtoupper($label) }}</th>@endif
                @endforeach
                @if ($sort->has('is_active'))<x-sort-th :sort="$sort" by="is_active">STATUS</x-sort-th>@else<th>STATUS</th>@endif
                <th></th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($m['columns'] as $col => $label)
                        @php $v = $row->$col; if (($m['formats'][$col] ?? null) === 'rupiah') { $v = \App\Support\Rupiah::format($v); } @endphp
                        <td @class(['doc-id' => $loop->first, 'wrap' => ! $loop->first])>{{ $v instanceof \BackedEnum ? $v->value : $v }}</td>
                    @endforeach
                    <td><span class="status-pill {{ $row->is_active ? '' : 'gray' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="col-actions"><div class="row-actions">
                        <a class="link" href="{{ route($m['route'].'.show', $row->id) }}">Detail</a>
                        @can($m['perm'].'.update')<a class="link" href="{{ route($m['route'].'.edit', $row->id) }}">Ubah</a>@endcan
                        @can($m['perm'].'.delete')
                            <form method="POST" action="{{ route($m['route'].'.destroy', $row->id) }}" onsubmit="return confirm('Hapus data ini?')">
                                @csrf @method('DELETE')<button class="link danger">Hapus</button>
                            </form>
                        @endcan
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($m['columns']) + 2 }}" class="empty">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links('vendor.pagination.express') }}
</div>
@endsection
