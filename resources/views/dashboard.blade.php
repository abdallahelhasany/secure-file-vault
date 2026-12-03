@extends('layouts.app')
@section('title', 'Files')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">
            <a href="{{ route('dashboard') }}">My files</a>
            @foreach ($breadcrumb as $crumb) / <a href="{{ route('dashboard', ['folder' => $crumb->id]) }}">{{ $crumb->name }}</a>@endforeach
        </div>
        <h1>{{ $folder?->name ?? 'My files' }}</h1>
    </div>
</div>

@unless ($folder)
<div class="grid cols-4" style="margin-bottom:16px">
    <div class="card stat"><div class="value">{{ $stats['files'] }}</div><div class="label">Files stored</div></div>
    <div class="card stat"><div class="value">{{ number_format($stats['bytes'] / 1024, 1) }} KB</div><div class="label">Total size</div></div>
    <div class="card stat"><div class="value">{{ $stats['active_links'] }}</div><div class="label">Active share links</div></div>
    <div class="card stat"><div class="value">{{ $stats['denied_week'] }}</div><div class="label">Denied attempts, 7 days</div></div>
</div>
@endunless

<div class="split" style="margin-bottom:16px">
    <div class="card">
        <h2>Upload a file</h2>
        <form method="post" action="{{ route('files.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
            <div class="field"><input type="file" name="file" required>
                @error('file')<div class="err">{{ $message }}</div>@enderror</div>
            <button class="btn" type="submit">Upload</button>
            <span class="meta">Stored on a private disk, up to {{ intdiv(config('vault.max_upload_kb'), 1024) }} MB.</span>
        </form>
    </div>
    <div class="card">
        <h2>New folder</h2>
        <form method="post" action="{{ route('folders.store') }}">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <div class="field"><input type="text" name="name" placeholder="Folder name" required maxlength="120">
                @error('name')<div class="err">{{ $message }}</div>@enderror</div>
            <button class="btn secondary" type="submit">Create folder</button>
        </form>
    </div>
</div>

<div class="card">
    @forelse ($folders as $f)
        <div class="item">
            <span class="name"><a href="{{ route('dashboard', ['folder' => $f->id]) }}"><strong>{{ $f->name }}</strong></a> <span class="meta">folder</span></span>
            <form method="post" action="{{ route('folders.destroy', $f) }}" onsubmit="return confirm('Delete this empty folder?')">@csrf @method('delete')<button class="btn quiet small" type="submit">Delete</button></form>
        </div>
    @empty
    @endforelse
    @foreach ($files as $f)
        <div class="item">
            <span class="name"><a href="{{ route('files.show', $f) }}">{{ $f->original_name }}</a><div class="meta">{{ $f->humanSize() }} · added {{ $f->created_at->diffForHumans() }}</div></span>
            <a class="btn secondary small" href="{{ route('files.download', $f) }}">Download</a>
        </div>
    @endforeach
    @if ($folders->isEmpty() && $files->isEmpty())
        <div class="empty">Nothing here yet. Upload a file to start.</div>
    @endif
</div>

@if ($shared->isNotEmpty())
<div class="card">
    <h2>Shared with me</h2>
    @foreach ($shared as $f)
        <div class="item">
            <span class="name"><a href="{{ route('files.show', $f) }}">{{ $f->original_name }}</a><div class="meta">from {{ $f->owner->name }} · {{ $f->humanSize() }}</div></span>
        </div>
    @endforeach
</div>
@endif
@endsection
