<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\SearchLogData;
use App\Jobs\LogSearchQueryJob;
use Illuminate\Support\Facades\Log;

/**
 * T009 / T025-T030: SearchLogService
 *
 * Business logic for search query logging.
 * Wraps all logging in a try-catch to guarantee zero impact on search operations.
 */
class SearchLogService
{
    /**
     * Dispatch an async job to log a search operation.
     *
     * Captures all required data and dispatches a queued job.
     * Any failure in this method is silently swallowed so the search
     * request is never blocked (SC-004 compliance).
     */
    public function logSearch(
        string $searchType,
        string $queryString,
        float $executionTime,
        ?int $resultCount,
        string $status,
        ?int $userId = null,
        ?string $sessionId = null,
        ?\Throwable $exception = null,
    ): void {
        try {
            $data = SearchLogData::fromSearch(
                searchType: $searchType,
                queryString: $queryString,
                executionTime: $executionTime,
                resultCount: $resultCount,
                status: $status,
                userId: $userId,
                errorType: $exception !== null ? $this->extractErrorType($exception) : null,
                errorMessage: $exception !== null ? $this->extractErrorMessage($exception) : null,
                sessionId: $sessionId,
            );

            LogSearchQueryJob::dispatch($data);
        } catch (\Throwable $e) {
            Log::warning('SearchLogService: failed to dispatch search log job.', [
                'error' => $e->getMessage(),
                'search_type' => $searchType,
            ]);
        }
    }

    /**
     * Calculate execution time in milliseconds from a start microtime float.
     */
    public function calculateExecutionTime(float $startTime): float
    {
        return (microtime(true) - $startTime) * 1000;
    }

    /**
     * Determine the status string based on the thrown exception type.
     */
    public function determineErrorStatus(\Throwable $exception): string
    {
        $message = strtolower($exception->getMessage());
        $code = $exception->getCode();

        $isTimeout = str_contains($message, 'timeout')
            || str_contains($message, 'timed out')
            || in_array($code, [1205, 1213], true); // MySQL lock wait / deadlock codes

        return $isTimeout ? 'timeout' : 'failure';
    }

    /**
     * Extract the short class name from an exception for the error_type column.
     */
    private function extractErrorType(\Throwable $exception): string
    {
        return class_basename($exception);
    }

    /**
     * Extract and truncate the error message to 500 characters.
     */
    private function extractErrorMessage(\Throwable $exception): string
    {
        return mb_substr($exception->getMessage(), 0, 500);
    }
}
