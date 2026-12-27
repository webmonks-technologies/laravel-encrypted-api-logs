<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs\Support;

use Illuminate\Support\Str;

final class Mask
{
    public const HIDDEN = '[hidden]';

    public static function data(array $data): array
    {
        $patterns = array_map(static fn ($pattern) => self::normalize($pattern, '*'), config('api-logs.mask'));

        return self::walk($data, $patterns);
    }

    private static function walk(array $data, array $patterns): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && Str::is($patterns, self::normalize($key))) {
                $data[$key] = $value === null ? null : self::HIDDEN;
            } elseif (is_array($value)) {
                $data[$key] = self::walk($value, $patterns);
            } elseif (is_string($value) && preg_match('/^\s*[\[{]/', $value) && is_array($json = json_decode($value, true))) {
                $data[$key] = json_encode(self::walk($json, $patterns), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            } elseif (is_string($value) || is_int($value)) {
                $data[$key] = self::cards($value);
            }
        }

        return $data;
    }

    private static function normalize(string $key, string $keep = ''): string
    {
        return preg_replace('/[^a-z0-9'.preg_quote($keep, '/').']/', '', strtolower($key));
    }

    /** 13 to 19 digits that start like a payment card and pass the card check digit. */
    private static function cards($value)
    {
        $masked = preg_replace_callback('/(?<!\d)[2-6](?:[ -]?\d){12,18}(?!\d)/', static function (array $match): string {
            $sum = 0;
            foreach (str_split(strrev(preg_replace('/\D/', '', $match[0]))) as $i => $digit) {
                $digit = (int) $digit * ($i % 2 + 1);
                $sum += $digit > 9 ? $digit - 9 : $digit;
            }

            return $sum % 10 === 0 ? '[card]' : $match[0];
        }, (string) $value);

        return $masked === null || $masked === (string) $value ? $value : $masked;
    }
}
