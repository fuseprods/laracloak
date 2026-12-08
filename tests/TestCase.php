<?php

namespace Tests;

use App\Services\UpstreamDns;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        Support\TestDatabase::guard($app);

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        $this->app->instance(UpstreamDns::class, new class extends UpstreamDns
        {
            public function addresses(string $host): array
            {
                return ['8.8.8.8'];
            }
        });
    }
}
