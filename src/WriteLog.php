<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Holds the finished row. Its bodies are already encrypted, so the queue never stores them readable. */
final class WriteLog implements ShouldQueue
{
    use Queueable;

    /** @var int */
    public $tries = 3;

    /** @var int */
    public $backoff = 10;

    /** @var array<string, mixed> */
    private $row;

    public function __construct(array $row)
    {
        $this->row = $row;
    }

    public function handle(): void
    {
        ApiLog::query()->insert($this->row);
    }
}
