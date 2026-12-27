<?php

declare(strict_types=1);

namespace Webmonks\ApiLogs;

use Illuminate\Console\Command;

class CleanCommand extends Command
{
    protected $signature = 'api-logs:clean {--days= : Delete logs older than this many days}';

    protected $description = 'Delete old API logs';

    public function handle(): int
    {
        $days = $this->option('days') ?? config('api-logs.keep_days');
        if ($days === null) {
            $this->line('Nothing deleted: set api-logs.keep_days or pass --days.');

            return 0;
        }
        if (! ctype_digit((string) $days) || (int) $days < 1) {
            $this->error('Days must be a whole number, 1 or more.');

            return 1;
        }

        $deleted = ApiLog::query()->where('created_at', '<', now()->subDays((int) $days))->delete();
        $this->line("Deleted {$deleted} logs older than {$days} days.");

        return 0;
    }
}
