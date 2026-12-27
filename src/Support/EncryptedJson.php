<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs\Support;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Str;

class EncryptedJson implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        return $value === null ? null : json_decode(self::encrypter()->decryptString($value), true);
    }

    public function set($model, string $key, $value, array $attributes)
    {
        return $value === null ? null : self::encrypter()->encryptString(
            json_encode($value, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION)
        );
    }

    private static function encrypter(): Encrypter
    {
        $key = (string) (config('api-logs.key') ?: config('app.key'));

        return new Encrypter(Str::startsWith($key, 'base64:') ? base64_decode(substr($key, 7)) : $key, config('app.cipher'));
    }
}
