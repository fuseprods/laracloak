<?php

namespace Tests\Feature\Security;

use App\Models\Credential;
use App\Models\Page;
use App\Models\User;
use App\Services\UpstreamDestination;
use App\Services\UpstreamDns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpstreamControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_destination_requires_an_exact_origin_and_allowed_addresses(): void
    {
        $this->app->instance(UpstreamDns::class, new class extends UpstreamDns
        {
            public function addresses(string $host): array
            {
                return $host === 'mixed.internal.example' ? ['10.0.1.20', '127.0.0.1'] : ['10.0.1.20'];
            }
        });
        config(['services.upstream.private_origins' => [
            'https://worker.internal.example' => ['10.0.1.0/24'],
            'https://mixed.internal.example' => ['10.0.1.0/24'],
        ]]);
        $destination = app(UpstreamDestination::class);

        $this->assertSame(
            ['worker.internal.example:443:10.0.1.20'],
            $destination->connection('https://worker.internal.example/webhook', null)['resolve'],
        );

        foreach ([
            'https://other.internal.example/webhook',
            'https://mixed.internal.example/webhook',
            'https://worker.internal.example:8443/webhook',
        ] as $url) {
            try {
                $destination->connection($url, null);
                $this->fail('The destination should be denied.');
            } catch (\DomainException $error) {
                $this->assertSame('Destination is not permitted', $error->getMessage());
            }
        }
        Http::assertNothingSent();
    }

    public function test_proxy_rejects_redirects_and_does_not_expose_transport_information(): void
    {
        $page = $this->publishedPage();
        Http::fake(['api.example.com/*' => Http::response('', 302, ['Location' => 'https://other.example.com'])]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->postJson(route('front.proxy', $page->slug))
            ->assertStatus(503)
            ->assertJsonPath('code', '503')
            ->assertDontSee('other.example.com');
        Http::assertSentCount(1);
    }

    public function test_active_upstream_content_is_an_attachment_and_json_is_filtered(): void
    {
        $page = $this->publishedPage();
        Http::fake(['api.example.com/*' => Http::sequence()
            ->push('<strong>Example text</strong>', 200, ['Content-Type' => 'text/html'])
            ->push(['data' => ['DEBUG' => 'internal note', 'value' => 'Example text']], 200, ['Content-Type' => 'application/problem+json'])]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->postJson(route('front.proxy', $page->slug))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Disposition', 'attachment; filename="upstream-response"');
        $this->postJson(route('front.proxy', $page->slug))
            ->assertOk()
            ->assertExactJson(['data' => ['value' => 'Example text']]);
    }

    public function test_unpublished_pages_cannot_be_opened_or_executed(): void
    {
        $page = $this->publishedPage();
        $page->update(['is_published' => false]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('front.show', $page->slug))->assertNotFound();
        $this->postJson(route('front.proxy', $page->slug))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_admin_delegates_an_exact_integration_and_can_revoke_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        $credential = Credential::create([
            'name' => 'Example integration', 'type' => 'header',
            'auth_key' => 'X-Example', 'auth_value' => 'fixture-value', 'allowed_domains' => ['api.example.com'],
        ]);
        $config = [
            'slug' => 'delegated', 'destination_url' => 'https://api.example.com/form',
            'upstream_method' => 'POST', 'credential_id' => $credential->id,
        ];
        $grant = ['user_id' => $editor->id, 'destination' => $config['destination_url'], 'method' => 'POST'];

        $this->actingAs($editor)->postJson(route('panel.credentials.delegations.store', $credential), $grant)
            ->assertForbidden();
        $this->postJson(route('panel.forms.store'), $config)->assertUnprocessable()->assertJsonValidationErrors('credential_id');
        $this->actingAs($admin)->post(route('panel.credentials.delegations.store', $credential), $grant)->assertRedirect();

        $this->actingAs($editor)->postJson(route('panel.pages.test'), array_replace($config, ['upstream_method' => 'GET']))
            ->assertUnprocessable()->assertJsonValidationErrors('credential_id');
        $this->postJson(route('panel.forms.store'), array_replace($config, ['destination_url' => 'https://api.example.com/other']))
            ->assertUnprocessable()->assertJsonValidationErrors('credential_id');
        $this->post(route('panel.forms.store'), $config)->assertRedirect(route('panel.forms.index'));
        $page = Page::where('slug', 'delegated')->firstOrFail();

        $this->actingAs($admin)->delete(route('panel.credentials.delegations.destroy', [$credential, $credential->delegations()->sole()->id]))
            ->assertRedirect();
        $this->actingAs($editor)->postJson(route('panel.pages.test'), $config)
            ->assertUnprocessable()->assertJsonValidationErrors('credential_id');
        $this->put(route('panel.forms.update', $page), $config + ['success_message' => 'Saved'])
            ->assertRedirect(route('panel.forms.index'));
        $this->assertSame('Saved', $page->fresh()->success_message);
        Http::assertNothingSent();
    }

    private function publishedPage(): Page
    {
        return Page::create([
            'slug' => 'sample', 'type' => 'form', 'is_published' => true,
            'destination_url' => 'https://api.example.com/form', 'upstream_method' => 'POST',
        ]);
    }
}
