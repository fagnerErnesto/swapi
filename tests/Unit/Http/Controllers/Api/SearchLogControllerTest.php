<?php

namespace Tests\Unit\Http\Controllers\Api;

use App\Http\Controllers\Api\v1\SearchLogController;
use App\Repositories\SearchLogRepository;
use App\Services\SearchAnalyticsService;
use Tests\TestCase;

class SearchLogControllerTest extends TestCase
{
    private function makeController(): SearchLogController
    {
        $analyticsService = $this->createMock(SearchAnalyticsService::class);
        $repository = $this->createMock(SearchLogRepository::class);
        
        return new SearchLogController($analyticsService, $repository);
    }

    public function test_index_method_exists(): void
    {
        $controller = $this->makeController();
        $this->assertTrue(method_exists($controller, 'index'));
    }

    public function test_show_method_exists(): void
    {
        $controller = $this->makeController();
        $this->assertTrue(method_exists($controller, 'show'));
    }

    public function test_metrics_method_exists(): void
    {
        $controller = $this->makeController();
        $this->assertTrue(method_exists($controller, 'metrics'));
    }

    public function test_popular_queries_method_exists(): void
    {
        $controller = $this->makeController();
        $this->assertTrue(method_exists($controller, 'popularQueries'));
    }
}
