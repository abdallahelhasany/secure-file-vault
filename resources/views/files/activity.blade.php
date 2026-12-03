@extends('layouts.app')
@section('title', 'Activity')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs"><a href="{{ route('files.show', $file) }}">{{ $file->original_name }}</a> / Activity</div>
        <h1>Who opened this file</h1>
    </div>
    <span class="spacer"></span>
    <a class="btn {{ $outcome ? 'secondary' : '' }} small" href="{{ route('files.activity', $file) }}">All</a>
    <a class="btn {{ $outcome === 'allowed' ? '' : 'secondary' }} small" href="{{ route('files.activity', [$file, 'outcome' => 'allowed']) }}">Allowed</a>
    <a class="btn {{ $outcome === 'denied' ? '' : 'secondary' }} small" href="{{ route('files.activity', [$file, 'outcome' => 'denied']) }}">Denied</a>
</div>
<div class="grid cols-3" style="margin-bottom:16px">
    <div class="card stat"><div class="value">{{ $totals['downloads'] }}</div><div class="label">Downloads</div></div>
    <div class="card stat"><div class="value">{{ $totals['allowed'] }}</div><div class="label">Allowed events</div></div>
    <div class="card stat"><div class="value">{{ $totals['denied'] }}</div><div class="label">Denied events</div></div>
</div>
<div class="card" style="padding:0">
    <div class="table-wrap">
    <table>
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Result</th><th>Via</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td class="num">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                <td>{{ $log->user?->name ?? 'Anonymous (link)' }}</td>
                <td>{{ $log->action }}</td>
                <td><span class="badge {{ $log->outcome === 'allowed' ? 'ok' : 'danger' }}">{{ $log->outcome }}</span>
                    @if ($log->reason)<span class="meta"> {{ str_replace('_', ' ', $log->reason) }}</span>@endif</td>
                <td>{{ $log->shareLink ? ($log->shareLink->label ?: 'Link '.$log->shareLink->token_hint.'…') : 'Account' }}</td>
                <td class="num">{{ $log->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty">No access recorded yet.</div></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="pager">{{ $logs->links('partials.pagination') }}</div>
@endsection
