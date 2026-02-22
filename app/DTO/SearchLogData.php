<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * T006 / T019: SearchLogData DTO
 *
 * Transfers search execution data from service to queued job.
 * Handles query truncation (5000 chars) and error message truncation (500 chars).
 */
final class SearchLogData
{
    private const MAX_QUERY_LENGTH = 5000;

    private const MAX_ERROR_MESSAGE_LENGTH = 500;

    public function __construct(
        public readonly string $searchType,
        public readonly string $queryString,
        public readonly bool $isTruncated,
        public readonly float $executionTime,
        public readonly ?int $resultCount,
        public readonly string $status,
        public readonly ?int $userId,
        public readonly ?string $errorType,
        public readonly ?string $errorMessage,
        public readonly ?string $sessionId,
    ) {}

    /**
     * Factory method that applies all truncation and normalisation rules.
     */
    public static function fromSearch(
        string $searchType,
        string $queryString,
        float $executionTime,
        ?int $resultCount,
        string $status,
        ?int $userId = null,
        ?string $errorType = null,
        ?string $errorMessage = null,
        ?string $sessionId = null,
    ): self {
        [$truncatedQuery, $isTruncated] = self::truncateQuery($queryString);
        $truncatedErrorMessage = self::truncateErrorMessage($errorMessage);

        return new self(
            searchType: $searchType,
            queryString: $truncatedQuery,
            isTruncated: $isTruncated,
            executionTime: $executionTime,
            resultCount: $resultCount,
            status: $status,
            userId: $userId,
            errorType: $errorType,
            errorMessage: $truncatedErrorMessage,
            sessionId: $sessionId,
        );
    }

    /**
     * Converts DTO to array suitable for Eloquent::create().
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'search_type' => $this->searchType,
            'query_string' => $this->queryString,
            'is_truncated' => $this->isTruncated,
            'execution_time' => $this->executionTime,
            'result_count' => $this->resultCount,
            'status' => $this->status,
            'user_id' => $this->userId,
            'error_type' => $this->errorType,
            'error_message' => $this->errorMessage,
            'session_id' => $this->sessionId,
        ];
    }

    /**
     * Truncate query string to MAX_QUERY_LENGTH characters (UTF-8 safe).
     *
     * @return array{string, bool}
     */
    private static function truncateQuery(string $query): array
    {
        $isTruncated = mb_strlen($query) > self::MAX_QUERY_LENGTH;
        $truncated = $isTruncated
            ? mb_substr($query, 0, self::MAX_QUERY_LENGTH)
            : $query;

        return [$truncated, $isTruncated];
    }

    /**
     * Truncate error message to MAX_ERROR_MESSAGE_LENGTH characters (UTF-8 safe).
     */
    private static function truncateErrorMessage(?string $message): ?string
    {
        if ($message === null) {
            return null;
        }

        return mb_strlen($message) > self::MAX_ERROR_MESSAGE_LENGTH
            ? mb_substr($message, 0, self::MAX_ERROR_MESSAGE_LENGTH)
            : $message;
    }
}
