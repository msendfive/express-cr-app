@extends('layouts.app')
@section('title', $m['title'])
@section('crumb', 'Master · '.$m['title'].' · Detail')
@section('content')
@php $sections = collect($details)->groupBy(fn ($d) => $d['group'] ?? ''); @endphp
<x-page-head :title="$m['title'].' — Detail'" :back="route($m['route'].'.index')">
    @can($m['perm'].'.update')<a href="{{ route($m['route'].'.edit', $row->id) }}" class="btn btn-solid">Ubah</a>@endcan
</x-page-head>
<div class="panel narrow">
    @foreach ($sections as $title => $items)
        <div class="form-section">
            @if ($title !== '')<h2 class="form-title">{{ $title }}</h2>@endif
            <div class="kv kv-2">
                @foreach ($items as $d)
                    <x-kv :label="$d['label']" :full="$d['full']" pre>{{ $d['value'] }}</x-kv>
                @endforeach
            </div>
        </div>
    @endforeach
    @include('partials.audit-bar', ['record' => $row])
</div>
@endsection
