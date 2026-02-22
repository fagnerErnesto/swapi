<?php

declare(strict_types=1);

namespace App\Jobs;

use App\DTO\SearchLogData;
use App\Models\SearchLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * T008 / T021-T024: LogSearchQueryJob
 *
 * Asynchronously persists search execution data to the search_logs table.
 * Configured with 3 retries, 60s timeout, and exponential backoff to
 * ensure zero impact on search performance (<50ms overhead requirement).
 */
class LogSearchQueryJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** @var int Maximum number of attempts before marking job as failed */
    public int $tries = 3;

    /** @var int Job execution timeout in seconds */
    public int $timeout = 60;

    /** @var array<int, int> Backoff delays between retries in seconds */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly SearchLogData $searchLogData) {}

    /**
     * Execute the job: persist the search log record to the database.
     */
    public function handle(): void
    {
        if (! $this->isDataValid()) {
            Log::warning('LogSearchQueryJob: invalid search log data, skipping.', [
                'search_type' => $this->searchLogData->searchType,
                'status' => $this->searchLogData->status,
            ]);

            return;
        }

        try {
            SearchLog::create($this->searchLogData->toArray());
        } catch (\Throwable $e) {
            Log::error('LogSearchQueryJob: failed to persist search log.', [
                'error' => $e->getMessage(),
                'search_type' => $this->searchLogData->searchType,
            ]);

            throw $e; // Re-throw so queue retries on DB failures
        }
    }

    /**
     * Validate that required fields are present before attempting database write.
     */
    private function isDataValid(): bool
    {
        return $this->searchLogData->searchType !== ''
            && in_array($this->searchLogData->status, ['success', 'failure', 'timeout'], true)
            && $this->searchLogData->executionTime >= 0;
    }
}
