@extends('api-logs::layout')
@section('title', 'Call '.$log->id)
@section('content')
<p><a href="{{ route('api-logs.index') }}">All calls</a></p>
<h1>{{ $log->method }} {{ $log->url }}</h1>
<dl class="card">
    <div><dt>Status</dt><dd>@include('api-logs::status')</dd></div>
    <div><dt>Direction</dt><dd>{{ ucfirst($log->direction) }}</dd></div>
    <div><dt>Time</dt><dd>{{ $log->created_at->format('d M Y, H:i:s') }}</dd></div>
    <div><dt>Duration</dt><dd>{{ $log->duration_ms === null ? '-' : number_format($log->duration_ms).' ms' }}</dd></div>
    <div><dt>User</dt><dd>{{ $log->user_id ?? '-' }}</dd></div>
    <div><dt>IP address</dt><dd>{{ $log->ip ?? '-' }}</dd></div>
</dl>
@if ($parts === null)
    <p class="card empty">This call cannot be decrypted. It was saved with a different API_LOGS_KEY or APP_KEY.</p>
@else
<div class="parts">
    @foreach ($parts as $title => $part)
    <section class="card">
        <h2>{{ $title }}</h2>
        @forelse ((array) $part as $name => $content)
            <h3>{{ ucfirst($name) }}</h3>
            <pre tabindex="0">{{ is_string($content) ? $content : json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
        @empty
            <p>Empty.</p>
        @endforelse
    </section>
    @endforeach
</div>
@endif
@endsection
