<?php

namespace Tests\Feature;

use App\Support\WebInstaller;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WebInstallerDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_migrated_schema_cannot_be_used_as_a_new_installation(): void
    {
        $database = $this->app['db']->connection();
        $this->assertTrue($database->getSchemaBuilder()->hasTable('users'));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('esquema vacío');
        (new WebInstaller(base_path()))->checkDatabase($database->getConfig());
    }
}
