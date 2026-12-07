<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_an_unmatched_route_shows_the_localized_cloak_page(): void
    {
        $this->get('/a-page-that-does-not-exist', ['Accept-Language' => 'es'])
            ->assertNotFound()
            ->assertSee('lang="es"', false)
            ->assertSeeText('La página se hizo invisible.')
            ->assertSeeText('Volver al inicio')
            ->assertSee('images/error-observatory.webp')
            ->assertSee('images/error-cloak.webp')
            ->assertSee('js/error-parallax.js')
            ->assertDontSeeText(['Ver original', 'Mover la escena', 'Repetir animación']);
    }

    public function test_an_unexpected_failure_does_not_display_the_exception_message(): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => false]);

        Route::get('/test-server-error', function (): never {
            throw new RuntimeException('An internal detail that must stay private.');
        });

        $this->get('/test-server-error', ['Accept-Language' => 'es'])
            ->assertInternalServerError()
            ->assertSee('lang="es"', false)
            ->assertSeeText('Se nos enredó la capa.')
            ->assertSee('class="theme-dark"', false)
            ->assertSee('images/invisibility-cloak.webp')
            ->assertDontSee('js/error-parallax.js')
            ->assertDontSeeText('An internal detail that must stay private.');
    }

    public function test_debug_mode_keeps_the_exception_diagnostics(): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => true]);

        Route::get('/test-server-error', function (): never {
            throw new RuntimeException('An exception the developer needs to see.');
        });

        $this->get('/test-server-error')
            ->assertInternalServerError()
            ->assertSeeText('An exception the developer needs to see.')
            ->assertDontSee('<div class="error-page">', false);
    }

    #[DataProvider('nonProduction500Configurations')]
    public function test_an_explicit_500_keeps_the_default_view_outside_production(string $environment, bool $debug): void
    {
        $this->app->instance('env', $environment);
        config(['app.debug' => $debug]);
        Route::get('/test-server-error', fn () => abort(500));

        $this->get('/test-server-error')
            ->assertInternalServerError()
            ->assertSeeText('Server Error')
            ->assertDontSee('invisibility-cloak.webp');
    }

    public static function nonProduction500Configurations(): iterable
    {
        yield 'local with debug' => ['local', true];
        yield 'local without debug' => ['local', false];
        yield 'production with debug' => ['production', true];
    }

    public function test_the_error_page_uses_the_authenticated_users_theme(): void
    {
        $user = new User(['theme' => 'glass']);
        Route::get('/test-forbidden', fn () => abort(403));

        $this->actingAs($user)->get('/test-forbidden')
            ->assertForbidden()
            ->assertSee('class="theme-glass"', false);
    }

    #[DataProvider('errorStatuses')]
    public function test_custom_pages_preserve_error_statuses_and_headers(int $status, string $title): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => false]);

        $headers = match ($status) {
            405 => ['Allow' => 'GET, HEAD'],
            429, 503 => ['Retry-After' => '60'],
            default => [],
        };

        Route::get('/test-http-error', function () use ($status, $headers): never {
            throw new HttpException($status, 'A diagnostic detail that must stay private.', headers: $headers);
        });

        $response = $this->get('/test-http-error')
            ->assertStatus($status)
            ->assertSeeText($title)
            ->assertDontSeeText('A diagnostic detail that must stay private.');

        foreach ($headers as $name => $value) {
            $response->assertHeader($name, $value);
        }
    }

    public static function errorStatuses(): iterable
    {
        yield [400, 'Something got lost in the folds.'];
        yield [401, 'Who’s under the cloak?'];
        yield [402, 'Payment is required.'];
        yield [405, 'That move won’t work here.'];
        yield [418, 'We couldn’t open this page.'];
        yield [419, 'Your session vanished.'];
        yield [429, 'Give the cloak a moment.'];
        yield [500, 'Our cloak got tangled.'];
        yield [502, 'The cloak slipped.'];
        yield [503, 'The cloak is taking a break.'];
    }

    public function test_a_json_request_keeps_the_json_error_response(): void
    {
        $this->getJson('/a-page-that-does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message'])
            ->assertDontSee('js/error-parallax.js');
    }
}
