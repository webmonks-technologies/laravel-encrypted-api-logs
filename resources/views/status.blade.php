<span class="{{ $log->status === null || $log->status >= 500 ? 'bad' : ($log->status >= 400 ? 'warn' : 'ok') }}">{{ $log->status ?? 'No response' }}</span>
