@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="narrow">
    <div class="card">
        <h1>Sign in</h1>
        <p class="meta" style="margin-bottom:20px">Private files, permissions and access history.</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required>
                @error('password')<div class="err">{{ $message }}</div>@enderror</div>
            <button class="btn" type="submit">Sign in</button>
        </form>
    </div>
    <p class="meta center" style="margin-top:16px">Demo accounts: admin@vault.test, alice@vault.test (editor), bob@vault.test and carol@vault.test (viewers). Password: password</p>
</div>
@endsection
