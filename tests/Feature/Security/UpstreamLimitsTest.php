<?php

namespace Tests\Feature\Security;

use App\Models\Page;
use App\Models\User;
use App\Services\UpstreamBody;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use LengthException;
use Tests\TestCase;

class UpstreamLimitsTest extends TestCase
{
    use RefreshDatabase;

    private const CONNECTION = [
        'destination_url' => 'https://service.example.test/fixture', 'upstream_method' => 'GET',
    ];

    private function publish(): string
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'locale' => 'en']));
        $page = Page::create(self::CONNECTION + ['slug' => 'limits', 'type' => 'dashboard', 'is_published' => true]);

        return route('front.proxy', $page->slug);
    }

    public function test_both_routes_share_a_user_limit_that_recovers_and_does_not_affect_other_users(): void
    {
        $url = $this->publish();
        $user = auth()->user();
        Http::fake(['service.example.test/*' => Http::response(['ok' => true])]);
        $this->freezeTime();

        for ($i = 1; $i < 60; $i++) {
            $this->postJson($url)->assertOk();
        }
        $this->postJson(route('panel.pages.test'), self::CONNECTION)->assertOk();
        $this->postJson($url)->assertTooManyRequests()->assertHeader('Retry-After')
            ->assertJsonPath('code', '429');
        $this->postJson(route('panel.pages.test'), self::CONNECTION)->assertTooManyRequests()
            ->assertHeader('Retry-After')->assertJsonPath('ok', false);
        Http::assertSentCount(60);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->postJson($url)->assertOk();
        $this->travel(61)->seconds();
        $this->actingAs($user)->postJson($url)->assertOk();
        Http::assertSentCount(62);
    }

    public function test_transport_rejects_excessive_declared_and_running_lengths(): void
    {
        $url = $this->publish();
        $transfers = [];
        Http::fake(function ($request, $options) use (&$transfers) {
            $transfers[] = $options;

            return Http::response('small body', 200, ['Content-Length' => (string) (UpstreamBody::MAX_BYTES + 1)]);
        });

        $this->postJson($url)->assertStatus(503)->assertJsonPath('code', '503');
        $this->postJson(route('panel.pages.test'), self::CONNECTION)->assertUnprocessable()
            ->assertExactJson(['ok' => false, 'message' => 'Connection test failed.']);

        $this->assertCount(2, $transfers);
        $limit = UpstreamBody::MAX_BYTES;
        foreach ($transfers as $options) {
            $this->assertFalse($options['progress'](0, $limit, 0, 0));
            $this->assertTrue($options['progress'](0, $limit + 1, 0, 0));
            $this->assertTrue($options['progress']($limit + 1, 0, 0, 0));
            $options['on_headers'](new Response(200, ['Content-Length' => (string) $limit]));
            try {
                $options['on_headers'](new Response(200, ['Content-Length' => (string) ($limit + 1)]));
                $this->fail('An oversized response must be rejected before the first body chunk.');
            } catch (LengthException $exception) {
                $this->assertSame('Invalid upstream response length', $exception->getMessage());
            }
        }
    }

    public function test_transport_writes_to_a_bounded_stream_even_for_a_small_encoded_length(): void
    {
        $transport = UpstreamBody::limit(new MockHandler([
            new Response(200, ['Content-Length' => '512'], str_repeat('a', UpstreamBody::MAX_BYTES + 1)),
        ]));

        $this->expectException(LengthException::class);
        $transport(new Request('GET', self::CONNECTION['destination_url']), [])->wait();
    }

    public function test_decoded_chunks_stop_at_the_limit_without_appending_or_truncating_the_last_chunk(): void
    {
        $stream = new UpstreamBody();
        $chunk = str_repeat('a', 8192);
        for ($i = 0; $i < UpstreamBody::MAX_BYTES; $i += strlen($chunk)) {
            $stream->write($chunk);
        }
        $this->assertSame(5 * 1024 * 1024, $stream->tell());
        try {
            $stream->write('x');
            $this->fail('The stream accepted an extra byte.');
        } catch (LengthException) {
            $this->assertSame(UpstreamBody::MAX_BYTES, $stream->getSize());
        }
    }

    public function test_oversized_bodies_without_a_length_stay_private_on_both_routes(): void
    {
        $url = $this->publish();
        Http::fake(['service.example.test/*' => Http::response(
            str_repeat('x', UpstreamBody::MAX_BYTES + 1), 200, ['Content-Type' => 'text/plain']
        )]);

        $this->postJson($url)->assertStatus(503)
            ->assertExactJson(['error' => 'Service temporarily unavailable.', 'code' => '503']);
        $this->postJson(route('panel.pages.test'), self::CONNECTION)->assertUnprocessable()
            ->assertExactJson(['ok' => false, 'message' => 'Connection test failed.']);
        Http::assertSentCount(2);
    }

    public function test_media_at_the_limit_retains_its_bytes_and_content_type(): void
    {
        $url = $this->publish();
        $media = str_repeat("\x00\xff", UpstreamBody::MAX_BYTES / 2);
        Http::fake(['service.example.test/*' => Http::response($media, 200, [
            'Content-Type' => 'audio/mpeg', 'Content-Length' => (string) strlen($media),
        ])]);

        $response = $this->postJson($url)->assertOk()->assertHeader('Content-Type', 'audio/mpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Content-Disposition');
        $this->assertSame(hash('sha256', $media), hash('sha256', $response->getContent()));
        $this->postJson(route('panel.pages.test'), self::CONNECTION)->assertOk()
            ->assertJsonPath('ok', true)->assertJsonPath('payload', null);
    }
}
