<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Webmonks\ApiLogs\Support\Mask;

/** A failed log is reported and never breaks the API call. */
final class Recorder
{
    public static function incoming(Request $request, Response $response): void
    {
        self::guard($request->url(), static function (string $url) use ($request, $response): array {
            $start = $request->attributes->get('api_logs_start');
            $user = $request->user();
            $body = $response->getContent();

            return [
                'direction' => 'incoming',
                'method' => $request->method(),
                'url' => $url,
                'status' => $response->getStatusCode(),
                'duration_ms' => $start ? (int) round((microtime(true) - $start) * 1000) : null,
                'user_id' => $user ? $user->getAuthIdentifier() : null,
                'ip' => $request->ip(),
                'request' => self::part($request->headers->all(), self::incomingBody($request), $request->query->all()),
                'response' => self::part(
                    $response->headers->all(),
                    $body === false ? '[stream]' : self::body($body, (string) $response->headers->get('Content-Type'))
                ),
            ];
        });
    }

    public static function outgoing(ClientRequest $request, ?ClientResponse $response): void
    {
        if (! config('api-logs.outgoing')) {
            return;
        }

        self::guard($request->url(), static function (string $url) use ($request, $response): array {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $psr = $request->toPsrRequest();
            $time = $response && $response->transferStats ? $response->transferStats->getTransferTime() : null;
            $guard = auth()->guard();

            return [
                'direction' => 'outgoing',
                'method' => $request->method(),
                'url' => $url,
                'status' => $response ? $response->status() : null,
                'duration_ms' => $time === null ? null : (int) round($time * 1000),
                'user_id' => method_exists($guard, 'hasUser') && $guard->hasUser() ? $guard->id() : null,
                'request' => self::part($psr->getHeaders(), self::streamBody($psr->getBody(), $psr->getHeaderLine('Content-Type')), $query),
                'response' => $response
                    ? self::part($response->headers(), self::streamBody($response->toPsrResponse()->getBody(), $response->header('Content-Type')))
                    : ['error' => 'No response: the connection failed.'],
            ];
        });
    }

    private static function guard(string $url, callable $row): void
    {
        try {
            $url = self::cleanUrl($url);
            if (! config('api-logs.enabled') || Str::is(config('api-logs.except'), $url)) {
                return;
            }
            self::write((new ApiLog)->forceFill($row($url)));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** The bodies are encrypted before they go to the queue. A queue that is down does not lose the log. */
    private static function write(ApiLog $log): void
    {
        $queue = config('api-logs.queue');
        if ($queue) {
            try {
                $log->setCreatedAt($log->freshTimestamp());
                app(Dispatcher::class)->dispatch((new WriteLog($log->getAttributes()))->onQueue($queue)->beforeCommit());

                return;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $log->save();
    }

    /** The URL is stored readable, so the query string and any user:password part are left out. */
    private static function cleanUrl(string $url): string
    {
        $url = preg_replace(['/[?#].*$/s', '#^([a-z][a-z0-9+.-]*://)[^/@]*@#i'], ['', '$1'], $url);

        return mb_substr(mb_scrub($url, 'UTF-8'), 0, 2048);
    }

    private static function part(array $headers, $body, array $query = []): array
    {
        $headers = array_map(static fn ($value) => is_array($value) ? implode(', ', $value) : $value, $headers);

        return Mask::data(array_filter(['query' => $query, 'headers' => $headers, 'body' => $body], static fn ($v) => $v !== null && $v !== []));
    }

    private static function incomingBody(Request $request)
    {
        $files = self::files($request->allFiles());
        if ($files || Str::contains((string) $request->header('Content-Type'), 'multipart/')) {
            return array_replace_recursive($request->request->all(), $files);
        }

        return self::body((string) $request->getContent(), (string) $request->header('Content-Type'));
    }

    private static function files(array $files): array
    {
        return array_map(static fn ($file) => is_array($file)
            ? self::files($file)
            : '[file '.$file->getClientOriginalName().', '.(int) $file->getSize().' bytes]', $files);
    }

    /** Reading a stream that cannot be rewound would take the body away from your code. */
    private static function streamBody(StreamInterface $stream, string $type)
    {
        if (! $stream->isSeekable()) {
            return '[stream]';
        }
        if ($stream->getSize() > config('api-logs.max_body_kb') * 1024 || Str::contains($type, 'multipart/')) {
            return self::summary($type, (int) $stream->getSize());
        }

        $position = $stream->tell();
        $body = (string) $stream;
        $stream->seek($position);

        return self::body($body, $type);
    }

    private static function body(string $body, string $type)
    {
        if ($body === '') {
            return null;
        }
        if (strlen($body) > config('api-logs.max_body_kb') * 1024) {
            return self::summary($type, strlen($body));
        }
        if (Str::contains($type, 'x-www-form-urlencoded')) {
            parse_str($body, $form);

            return $form;
        }
        $json = json_decode($body, true);

        // Other formats have no field names to mask, so they are never stored.
        return is_array($json) ? $json : self::summary($type, strlen($body));
    }

    private static function summary(string $type, int $bytes): string
    {
        return '['.(trim(explode(';', $type)[0]) ?: 'unknown type').", {$bytes} bytes, not stored]";
    }
}
