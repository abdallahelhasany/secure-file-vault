@extends('layouts.app')
@section('title', 'Shared file')
@section('content')
<div class="narrow">
    <div class="card">
        <h1 style="font-size:22px">{{ $file->original_name }}</h1>
        <p class="meta">{{ $file->humanSize() }} · link expires {{ $link->expires_at->diffForHumans() }}
            @if ($link->max_downloads) · {{ max(0, $link->max_downloads - $link->download_count) }} downloads left @endif</p>
        @if ($unlocked)
            <a class="btn" href="{{ route('share.download', $token) }}">Download</a>
        @else
            <form method="post" action="{{ route('share.unlock', $token) }}">
                @csrf
                <div class="field"><label for="passphrase">Passphrase</label><input id="passphrase" type="password" name="passphrase" required autofocus>
                    @error('passphrase')<div class="err">{{ $message }}</div>@enderror</div>
                <button class="btn" type="submit">Unlock</button>
            </form>
        @endif
    </div>
    <p class="meta center" style="margin-top:16px">Opens and downloads of this link are recorded.</p>
</div>
@endsection
