<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Express Development</title>
    @include('layouts.partials.head-meta')
</head>
<body>
@php $company = \App\Models\CompanyProfile::induk()?->name; @endphp
<div class="login-wrap">
    <main class="login-card">
        <div class="login-brand">
            <img class="login-logo" src="{{ asset('images/logo.png') }}" alt="Logo Express" width="64" height="64">
            <div>
                <h1>EXPRESS</h1>
                <p>{{ $company ?: 'Pencatatan pengiriman barang' }}</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="field">
                <label for="username">Username</label>
                <input class="input" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autofocus required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input class="input" id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <label class="check" style="margin:4px 0 8px"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
            <button class="btn btn-solid" type="submit">Masuk</button>
        </form>
        <div class="login-foot">© {{ date('Y') }} Express{{ $company ? ' · '.$company : '' }}</div>
    </main>
</div>
</body>
</html>
