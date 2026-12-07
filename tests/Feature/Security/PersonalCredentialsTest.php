<?php

namespace Tests\Feature\Security;

use App\Models\Credential;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonalCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_owns_new_credentials_and_only_lists_credentials_they_manage(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $other = User::factory()->create(['role' => 'editor']);

        $credential = $this->createPersonal($editor, ['owner_id' => $other->id, 'is_personal' => false]);
        $this->assertTrue($credential->is_personal);
        $this->assertSame($editor->id, $credential->owner_id);
        $this->assertTrue($credential->is_active);

        $this->actingAs($editor)->get(route('panel.credentials.index'))->assertOk()->assertSee($credential->name);
        $this->actingAs($other)->get(route('panel.credentials.index'))->assertOk()->assertDontSee($credential->name);
        $this->get(route('panel.credentials.edit', $credential))->assertForbidden();
        $this->patchJson(route('panel.credentials.status', $credential), ['is_active' => false])->assertForbidden();
        $this->assertTrue($credential->fresh()->is_active);
    }

    public function test_owner_can_attach_a_credential_to_a_shared_page_and_disable_its_execution(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $other = User::factory()->create(['role' => 'editor']);
        $reader = User::factory()->create(['role' => 'user']);
        $credential = $this->createPersonal($editor);
        $data = [
            'slug' => 'personal-fixture', 'upstream_method' => 'POST', 'is_published' => true,
            'destination_url' => 'https://api.example.test/form', 'credential_id' => $credential->id,
        ];

        $this->actingAs($other)->postJson(route('panel.forms.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('credential_id');
        $this->postJson(route('panel.pages.test'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('credential_id');

        $this->actingAs($editor)->post(route('panel.forms.store'), $data)
            ->assertRedirect(route('panel.forms.index'));
        $page = Page::where('slug', 'personal-fixture')->sole();
        $reader->permissions()->create([
            'object_type' => Page::class, 'object_id' => $page->id, 'can_view' => true,
        ]);
        $this->deleteJson(route('panel.credentials.destroy', $credential))->assertUnprocessable();
        $this->assertModelExists($credential);

        Http::fake(['api.example.test/*' => Http::response(['message' => 'fixture'], 200)]);
        $this->actingAs($reader)->postJson(route('front.proxy', $page->slug))
            ->assertOk()->assertJsonPath('message', 'fixture');
        Http::assertSent(fn ($request) => $request->hasHeader('X-Example', 'secret-fixture'));

        $this->actingAs($editor)->patch(route('panel.credentials.status', $credential), ['is_active' => false])
            ->assertRedirect();
        $this->actingAs($reader)->postJson(route('front.proxy', $page->slug))->assertStatus(503);
        Http::assertSentCount(1);

        $this->actingAs($editor)->patch(route('panel.credentials.status', $credential), ['is_active' => true])
            ->assertRedirect();
        $this->actingAs($reader)->postJson(route('front.proxy', $page->slug))->assertOk();
        Http::assertSentCount(2);
    }

    public function test_personal_credential_remains_personal_and_unavailable_if_its_owner_is_deleted(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $credential = $this->createPersonal($editor);

        $editor->delete();

        $credential->refresh();
        $this->assertNull($credential->owner_id);
        $this->assertTrue($credential->is_personal);
        $this->assertFalse($credential->isAvailable());
    }

    public function test_validation_requires_exact_hosts_and_does_not_flash_the_secret(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)->post(route('panel.credentials.store'), [
            'name' => 'Invalid personal credential', 'type' => 'header',
            'auth_key' => 'X-Example', 'auth_value' => 'secret-fixture', 'allowed_domains' => '*.example.test',
        ])->assertSessionHasErrors('allowed_domains')->assertSessionMissing('_old_input.auth_value');
    }

    private function createPersonal(User $editor, array $extra = []): Credential
    {
        $this->actingAs($editor)->post(route('panel.credentials.store'), $extra + [
            'name' => 'Editor fixture credential', 'type' => 'header',
            'auth_key' => 'X-Example', 'auth_value' => 'secret-fixture', 'allowed_domains' => 'api.example.test',
        ])->assertRedirect(route('panel.credentials.index'));

        return Credential::where('name', 'Editor fixture credential')->sole();
    }
}
