@extends('layouts.app')
@section('title', 'Link unavailable')
@section('content')
<div class="narrow"><div class="card center">
    <h1 style="font-size:22px">Link unavailable</h1>
    <p>{{ $message }}</p>
    <p class="meta">Ask the person who shared it for a new link.</p>
</div></div>
@endsection
