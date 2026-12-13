<?php

namespace Tests\Feature\Security;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PageSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function publish(array $fields, string $type = 'form'): string
    {
        $page = Page::create([
            'slug' => 'submission', 'type' => $type, 'is_published' => true,
            'destination_url' => 'https://service.example.test/receive',
            'upstream_method' => 'POST', 'config' => ['fields' => $fields],
        ]);
        $user = User::factory()->create();
        $user->permissions()->create(['object_type' => Page::class, 'object_id' => $page->id, 'can_view' => true]);
        $this->actingAs($user);
        Http::fake(['service.example.test/*' => Http::response(['ok' => true])]);

        return route('front.proxy', $page->slug);
    }

    public function test_only_declared_scalar_fields_and_configured_choices_are_sent(): void
    {
        $url = $this->publish([
            ['type' => 'break'], ['type' => 'none'],
            ['name' => 'subject', 'required' => true],
            ['name' => 'notes', 'type' => 'textarea'],
            ['name' => 'person.email', 'type' => 'email'],
            ['name' => 'day', 'type' => 'date'],
            ['name' => 'amount', 'type' => 'number'],
            ['name' => 'score', 'type' => 'rating', 'required' => true],
            ['name' => 'choice', 'type' => 'select', 'options' => ['Blue', ['value' => 'R', 'label' => 'Red']]],
        ]);
        $valid = [
            'subject' => 'Example', 'notes' => 'Details', 'person.email' => 'reader@example.test',
            'day' => '2024-02-29', 'amount' => '0', 'score' => '5', 'choice' => 'R',
        ];
        foreach ([
            ['extra' => 'undeclared'], ['subject' => null], ['subject' => '  '], ['notes' => ['nested']],
            ['notes' => true], ['person.email' => 'invalid'], ['person' => ['email' => 'reader@example.test']],
            ['day' => '2025-02-29'], ['day' => 'tomorrow'], ['amount' => 'not numeric'], ['amount' => '1e999'],
            ['choice' => 'Red'], ['choice' => ['R']], ['score' => 0], ['score' => 6], ['score' => true], ['score' => '1.5'],
        ] as $invalid) {
            $this->postJson($url, $invalid + $valid)->assertUnprocessable()
                ->assertJsonPath('code', '422')->assertDontSee('reader@example.test');
        }
        $this->postJson($url, ['subject' => 'Example'])->assertUnprocessable();
        $this->postJson($url.'?extra=1', $valid)->assertUnprocessable();
        Http::assertNothingSent();

        $this->postJson($url, $valid + ['_token' => 'fixture', '_method' => 'POST'])->assertOk();
        Http::assertSent(fn ($request) => $request->data() === $valid);
        $this->postJson($url, ['subject' => 'Example', 'score' => 1, 'choice' => 'Blue', 'amount' => -2.5])->assertOk();
        Http::assertSentCount(2);
    }

    public function test_plain_text_is_rebuilt_before_the_upstream_request(): void
    {
        $url = $this->publish([
            ['name' => 'subject', 'type' => 'text', 'required' => true],
            ['name' => 'notes', 'type' => 'textarea'],
        ]);
        $this->postJson($url, [
            'subject' => "<strong>Jose\u{0301} O'Neil</strong> &amp; compañía",
            'notes' => '<p>First <em>line</em></p><p><a href="/unused">Second</a><br>Third</p>',
        ])->assertOk();
        Http::assertSent(fn ($request) => $request->data() === [
            'subject' => "José O'Neil & compañía", 'notes' => "First line\nSecond\nThird",
        ]);
    }

    public function test_prices_are_supported_in_text_and_configured_choices(): void
    {
        $url = $this->publish([
            ['name' => 'subject', 'type' => 'text'],
            ['name' => 'plan', 'type' => 'select', 'options' => ['Plan 5 €']],
        ]);
        $data = ['subject' => 'Precio 10 € (£9, $11)', 'plan' => 'Plan 5 €'];
        $this->postJson($url, $data)->assertOk();
        Http::assertSent(fn ($request) => $request->data() === $data);
    }

    public function test_ambiguous_values_and_unsafe_markup_never_reach_the_service(): void
    {
        $url = $this->publish([
            ['name' => 'subject', 'type' => 'text', 'required' => true],
            ['name' => 'notes', 'type' => 'textarea'],
            ['name' => 'choice', 'type' => 'select', 'options' => ['green', '<b>blue</b>']],
        ]);
        foreach ([
            ['subject' => '<strong> </strong>'], ['subject' => "First\r\nSecond"],
            ['notes' => '<script>fictional text</script>'], ['notes' => '<iframe></iframe>'],
            ['notes' => 'One</div>Two'], ['notes' => '<strong>Unclosed'], ['notes' => 'Unfinished <br'],
            ['notes' => '<i>Incorrect</b>'], ['notes' => '<b unknown="x">Unknown attribute</b>'],
            ['notes' => '&lt;strong&gt;encoded&lt;/strong&gt;'], ['notes' => "Example\0text"],
            ['notes' => '{{ placeholder }}'], ['notes' => str_repeat('a', 65537)], ['choice' => '<b>blue</b>'],
        ] as $invalid) {
            $this->postJson($url, $invalid + ['subject' => 'Example'])->assertUnprocessable()
                ->assertDontSee('fictional text');
        }
        Http::assertNothingSent();
    }

    public function test_an_optional_rating_cannot_satisfy_a_missing_required_rating(): void
    {
        $url = $this->publish([
            ['name' => 'quality', 'type' => 'rating', 'required' => true],
            ['name' => 'service', 'type' => 'rating', 'required' => false],
        ]);
        foreach ([[], ['quality' => null], ['quality' => ''], ['quality' => ' ']] as $input) {
            $this->postJson($url, $input + ['service' => '5'])->assertUnprocessable();
        }
        $this->post($url, ['service' => '5'])->assertUnprocessable();
        Http::assertNothingSent();

        $this->postJson($url, ['quality' => '1'])->assertOk();
        Http::assertSent(fn ($request) => $request->data() === ['quality' => '1']);
        $this->postJson($url, ['quality' => '4', 'service' => '5'])->assertOk();
        Http::assertSent(fn ($request) => $request->data() === ['quality' => '4', 'service' => '5']);
        Http::assertSentCount(2);
    }

    public function test_optional_rating_and_file_can_be_omitted_while_preserving_zero(): void
    {
        $url = $this->publish([
            ['name' => 'score', 'type' => 'rating'],
            ['name' => 'attachment', 'type' => 'file'],
            ['name' => 'amount', 'type' => 'number', 'required' => true],
        ]);
        $this->postJson($url, ['amount' => 0])->assertOk();
        $this->postJson($url, ['amount' => 0, 'attachment' => null])->assertOk();
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => $request->data() !== ['amount' => 0]);
    }

    public function test_files_are_validated_by_field_and_actual_byte_limit(): void
    {
        $url = $this->publish([
            ['name' => 'attachment', 'type' => 'file', 'required' => true],
            ['name' => 'description', 'type' => 'text'],
        ]);
        $limit = 5 * 1024 * 1024;
        $file = UploadedFile::fake()->createWithContent('example.TXT', str_repeat('a', $limit));
        $oversized = UploadedFile::fake()->createWithContent('large.txt', str_repeat('b', $limit + 1));
        $this->post($url, [])->assertUnprocessable();
        $this->postJson($url, ['attachment' => 'not a file'])->assertUnprocessable();
        $this->post($url, ['attachment' => [$file]])->assertUnprocessable();
        $this->post($url, ['attachment' => $oversized])->assertUnprocessable();
        $this->post($url, ['attachment' => $file, 'description' => $file])->assertUnprocessable();
        Http::assertNothingSent();

        $this->post($url, ['attachment' => $file, 'description' => '<b>Example</b>'])->assertOk();
        Http::assertSent(function ($request) {
            $parts = collect($request->data())->keyBy('name');

            return $request->hasFile('attachment')
                && $parts['attachment']['filename'] === 'example.TXT'
                && $parts['attachment']['headers']['Content-Type'] === 'application/octet-stream'
                && $parts['description']['contents'] === 'Example';
        });
    }

    public function test_safe_filenames_are_preserved_without_requiring_a_preapproved_extension(): void
    {
        $url = $this->publish([['name' => 'attachment', 'type' => 'file']]);
        $names = [
            'ACME_Área Norte (2026) [v2.03].PDF',
            'Informe Nº 12_v2.1.PDF',
            "Revisio\u{0301}n 1.csv",
            'report.v2.xlsx',
            'notes.docx',
            'paquete.zip',
            'backup.tar.gz',
            'custom.new-format',
            'data.0',
            'README',
            '0',
            str_repeat('a', 251).'.txt',
        ];
        foreach ($names as $name) {
            $this->post($url, ['attachment' => UploadedFile::fake()->create($name, 1)])
                ->assertOk();
            $request = Http::recorded()->last()[0];
            $part = collect($request->data())->firstWhere('name', 'attachment');
            $this->assertSame($name, $part['filename']);
            $this->assertSame('form-data; name="attachment"; filename="'.$name.'"', $part['headers']['Content-Disposition']);
            $this->assertSame('application/octet-stream', $part['headers']['Content-Type']);
        }
        Http::assertSentCount(count($names));
    }

    public function test_dangerous_extensions_and_invalid_attachment_names_fail_before_transport(): void
    {
        $url = $this->publish([['name' => 'attachment', 'type' => 'file']]);
        foreach ([
            'example.php', 'example.phtml', 'example.php8', 'example.phar', 'example.sh', 'example.bat',
            'example.PS1', 'example.exe', 'example.js', 'example.svg', 'example.html', 'example.docm',
            'example.PHp5', 'example.phps', 'example.pht', 'example.php-s', 'example.cmd', 'example.psm1',
            'example.php.txt', 'example.txt.php', 'example.Sh .pdf', 'example.bAt.', 'example.CmD.zip',
            'example.ＰＨＰ', "two\nlines.txt", 'folder/example.txt', 'folder\\example.txt',
            'invalid"quote.pdf', 'invalid%22quote.pdf', 'invalid:stream.txt', 'bad<name>.txt',
            "hidden\u{202E}.txt", "break\u{2028}.txt", 'NUL.txt', 'report.pdf.', 'report.pdf ',
            str_repeat('a', 252).'.txt',
        ] as $name) {
            $this->post($url, ['attachment' => UploadedFile::fake()->create($name, 1, 'text/plain')])
                ->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_legacy_get_forms_cannot_silently_drop_uploaded_files(): void
    {
        $url = $this->publish([['name' => 'attachment', 'type' => 'file', 'required' => true]]);
        Page::where('slug', 'submission')->update(['upstream_method' => 'GET']);
        $this->post($url, ['attachment' => UploadedFile::fake()->create('file.txt')])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_required_text_rejects_whitespace_even_when_automatic_trimming_is_disabled(): void
    {
        $url = $this->publish([['name' => 'password', 'type' => 'text', 'required' => true]]);
        $this->postJson($url, ['password' => '   '])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_invalid_json_cannot_trigger_an_optional_form_as_an_empty_submission(): void
    {
        $url = $this->publish([['name' => 'notes', 'type' => 'textarea']]);
        foreach (['{"notes":', 'null', 'true', '"string"'] as $json) {
            $this->call('POST', $url, [], [], [], ['CONTENT_TYPE' => 'application/json'], $json)
                ->assertUnprocessable();
        }
        Http::assertNothingSent();
        $this->postJson($url)->assertOk();
    }

    public function test_empty_and_misconfigured_forms_never_allow_arbitrary_payloads(): void
    {
        $url = $this->publish([]);
        $this->postJson($url, ['extra' => 'value'])->assertUnprocessable();
        $page = Page::where('slug', 'submission')->sole();
        foreach ([
            [['name' => 'field', 'type' => 'unknown']],
            [['name' => 'field'], ['name' => 'field']],
            [['name' => 'field[]']], [['name' => '_token']], [['name' => 'object.__proto__']],
        ] as $fields) {
            $page->update(['config' => ['fields' => $fields]]);
            $this->postJson($url, ['field' => 'value'])->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_dashboard_refresh_has_no_user_payload_even_if_the_config_contains_fields(): void
    {
        $url = $this->publish([['name' => 'extra']], 'dashboard');
        $this->postJson($url, ['extra' => 'value'])->assertUnprocessable();
        $this->post($url, ['file' => UploadedFile::fake()->create('file.txt')])->assertUnprocessable();
        Http::assertNothingSent();
        $this->postJson($url)->assertOk();
        Http::assertSent(fn ($request) => $request->data() === []);
    }
}
