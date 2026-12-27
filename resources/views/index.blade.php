@extends('api-logs::layout')
@section('title', 'All calls')
@section('content')
<h1>API logs</h1>
<form method="get" action="{{ route('api-logs.index') }}">
    <label class="grow">URL contains<input type="search" name="q" value="{{ $filters['q'] }}"></label>
    <label>Direction<select name="direction">
        @foreach (['' => 'Both', 'incoming' => 'Incoming', 'outgoing' => 'Outgoing'] as $value => $text)
            <option value="{{ $value }}" @if ($filters['direction'] === $value) selected @endif>{{ $text }}</option>
        @endforeach
    </select></label>
    <label>Status<select name="status">
        @foreach (['' => 'Any', '2' => '2xx success', '3' => '3xx redirect', '4' => '4xx client error', '5' => '5xx server error', 'none' => 'No response'] as $value => $text)
            <option value="{{ $value }}" @if ($filters['status'] === (string) $value) selected @endif>{{ $text }}</option>
        @endforeach
    </select></label>
    <label>Date<input type="date" name="date" value="{{ $filters['date'] }}"></label>
    <button type="submit">Filter</button>
</form>
<div class="card scroll">
@if ($logs->isEmpty())
    <p class="empty">{{ array_filter($filters) ? 'No calls match these filters.' : 'No calls logged yet. Add the api.log middleware to your API routes to start.' }}</p>
@else
    <table>
        <thead><tr><th>Time</th><th>Direction</th><th>Method</th><th>URL</th><th>Status</th><th class="num">Duration</th><th>User</th></tr></thead>
        <tbody>
        @foreach ($logs as $log)
            <tr>
                <td>{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                <td>{{ ucfirst($log->direction) }}</td>
                <td>{{ $log->method }}</td>
                <td class="url"><a href="{{ route('api-logs.show', $log->id) }}">{{ $log->url }}</a></td>
                <td>@include('api-logs::status')</td>
                <td class="num">{{ $log->duration_ms === null ? '-' : number_format($log->duration_ms).' ms' }}</td>
                <td>{{ $log->user_id ?? '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
</div>
@if ($logs->hasPages())
<nav aria-label="Pages">
    @if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}">Newer</a>@endif
    @if ($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}">Older</a>@endif
</nav>
@endif
@endsection
