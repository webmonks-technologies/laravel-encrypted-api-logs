<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs;

use Illuminate\Database\Eloquent\Model;
use Webmonks\ApiLogs\Support\EncryptedJson;

class ApiLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['request' => EncryptedJson::class, 'response' => EncryptedJson::class];

    /** Kept out of toArray() and JSON, so decrypted bodies do not leak by accident. */
    protected $hidden = ['request', 'response'];

    public function getTable()
    {
        return config('api-logs.table');
    }

    public function getConnectionName()
    {
        return config('api-logs.connection') ?? parent::getConnectionName();
    }
}
