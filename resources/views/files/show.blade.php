@extends('layouts.app')
@section('title', $file->original_name)
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs"><a href="{{ route('dashboard', ['folder' => $file->folder_id]) }}">Back</a></div>
        <h1>{{ $file->original_name }}</h1>
        <div class="meta">{{ $file->humanSize() }} · {{ $file->mime_type ?? 'unknown type' }} · owner {{ $file->owner->name }} · SHA-256 <span class="code">{{ substr($file->sha256, 0, 16) }}…</span></div>
    </div>
    <span class="spacer"></span>
    @if ($canDownload)<a class="btn" href="{{ route('files.download', $file) }}">Download</a>@endif
    @if ($canManage)<a class="btn secondary" href="{{ route('files.activity', $file) }}">Activity</a>@endif
</div>

@if (! $canManage)
    <div class="card"><p class="meta" style="margin:0">You can {{ $canDownload ? 'view and download' : 'view' }} this file. Only the owner manages permissions and links.</p></div>
@else
    @if (session('new_link'))
        <div class="card" style="border-color:var(--brand)">
            <h2>Share link created</h2>
            <div class="linkbox" id="new-link">{{ session('new_link') }}</div>
            <p class="meta" style="margin-bottom:0">Copy it now. Only a hash is stored, so it cannot be shown again.</p>
        </div>
    @endif

    <div class="split" style="margin-top:16px">
        <div class="card">
            <h2>Permissions</h2>
            <form method="post" action="{{ route('files.permissions', $file) }}">
                @csrf @method('put')
                <p class="meta">The owner and admins always have access. Download includes view.</p>
                @foreach (config('vault.roles') as $role)
                    <div class="item"><span class="name">Role: {{ $role }}</span>
                        <select name="roles[{{ $role }}]" style="width:130px">
                            @foreach (['none' => 'No access', 'view' => 'View', 'download' => 'Download'] as $v => $l)
                                <option value="{{ $v }}" @selected(($roleGrants[$role] ?? 'none') === $v)>{{ $l }}</option>
                            @endforeach
                        </select></div>
                @endforeach
                @foreach ($candidates as $u)
                    <div class="item"><span class="name">{{ $u->name }} <span class="meta">{{ $u->email }}</span></span>
                        <select name="users[{{ $u->id }}]" style="width:130px">
                            @foreach (['none' => 'No access', 'view' => 'View', 'download' => 'Download'] as $v => $l)
                                <option value="{{ $v }}" @selected(($userGrants[$u->id] ?? 'none') === $v)>{{ $l }}</option>
                            @endforeach
                        </select></div>
                @endforeach
                <div style="margin-top:14px"><button class="btn" type="submit">Save permissions</button></div>
            </form>
        </div>

        <div class="card">
            <h2>Create a share link</h2>
            <form method="post" action="{{ route('links.store', $file) }}">
                @csrf
                <div class="field"><label for="label">Label (optional)</label><input id="label" type="text" name="label" maxlength="120" value="{{ old('label') }}"></div>
                <div class="row" style="margin-bottom:14px">
                    <div class="field"><label for="ttl">Expires in (hours)</label><input id="ttl" type="number" name="ttl_hours" min="1" max="{{ config('vault.links.max_ttl_hours') }}" value="{{ old('ttl_hours', config('vault.links.default_ttl_hours')) }}" required>
                        @error('ttl_hours')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="max">Download limit</label><input id="max" type="number" name="max_downloads" min="1" placeholder="Unlimited" value="{{ old('max_downloads') }}">
                        @error('max_downloads')<div class="err">{{ $message }}</div>@enderror</div>
                </div>
                <div class="field"><label for="pass">Passphrase (optional)</label><input id="pass" type="password" name="passphrase" autocomplete="new-password">
                    @error('passphrase')<div class="err">{{ $message }}</div>@enderror</div>
                <button class="btn" type="submit">Create link</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Share links</h2>
        @forelse ($links as $l)
            @php $s = $l->status(); @endphp
            <div class="item">
                <span class="name">{{ $l->label ?: 'Link '.$l->token_hint.'…' }}
                    <div class="meta">
                        {{ $s === 'expired' ? 'expired' : 'expires' }} {{ $l->expires_at->diffForHumans() }}
                        · {{ $l->download_count }}{{ $l->max_downloads ? ' of '.$l->max_downloads : '' }} downloads
                        @if ($l->hasPassphrase()) · passphrase @endif
                    </div></span>
                <span class="badge {{ $s === 'active' ? 'ok' : ($s === 'revoked' ? 'danger' : 'warn') }}">{{ $s }}</span>
                @if ($s === 'active')
                    <form method="post" action="{{ route('links.destroy', [$file, $l]) }}" onsubmit="return confirm('Revoke this link?')">@csrf @method('delete')<button class="btn danger small" type="submit">Revoke</button></form>
                @endif
            </div>
        @empty
            <div class="empty">No share links yet.</div>
        @endforelse
    </div>

    <div class="card">
        <h2>Move or delete</h2>
        <div class="row">
            <form method="post" action="{{ route('files.move', $file) }}" class="row" style="flex:1">
                @csrf @method('patch')
                <div class="field"><label for="folder">Folder</label>
                    <select id="folder" name="folder_id"><option value="">My files (root)</option>
                        @foreach ($folders as $f)<option value="{{ $f->id }}" @selected($file->folder_id === $f->id)>{{ $f->name }}</option>@endforeach
                    </select></div>
                <button class="btn secondary" type="submit">Move</button>
            </form>
            <form method="post" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('Delete this file and its links permanently?')">@csrf @method('delete')<button class="btn danger" type="submit">Delete file</button></form>
        </div>
    </div>
@endif
@endsection
