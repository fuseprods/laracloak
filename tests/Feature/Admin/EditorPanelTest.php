<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorPanelTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $editor;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->editor = User::factory()->create(['role' => 'editor']);
        $this->user = User::factory()->create(['role' => 'user']);
    }

    public function test_editor_cannot_access_user_management()
    {
        $response = $this->actingAs($this->editor)->get(route('panel.users'));
        $response->assertForbidden(); // Should be 403 (IsAdmin middleware)
    }

    public function test_editor_can_access_pages_management()
    {
        $response = $this->actingAs($this->editor)->get(route('panel.forms.index'));
        $response->assertStatus(200);
        $response->assertViewIs('panel.forms.index');
    }

    public function test_user_cannot_access_pages_management()
    {
        $response = $this->actingAs($this->user)->get(route('panel.forms.index'));
        $response->assertForbidden(); // Should be 403 (IsStaff middleware)
    }

    public function test_editor_can_create_page()
    {
        $pageData = [
            'slug' => 'new-proxy-page',
            'type' => 'form',
            'destination_url' => 'https://api.example.com/webhook/test',
            'upstream_method' => 'POST',
            'is_published' => '1',
            'config' => '{"foo":"bar"}'
        ];

        $response = $this->actingAs($this->editor)->post(route('panel.forms.store'), $pageData);

        $response->assertRedirect(route('panel.forms.index'));
        $this->assertDatabaseHas('pages', ['slug' => 'new-proxy-page']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'form_created', 'user_id' => $this->editor->id]);
    }

    public function test_editor_can_update_page()
    {
        $page = Page::create([
            'slug' => 'old-slug',
            'type' => 'form',
            'destination_url' => 'https://api.example.com/old/path',
            'is_published' => true
        ]);

        $this->grantEdit($page);
        $response = $this->actingAs($this->editor)->put(route('panel.forms.update', $page), [
            'slug' => 'new-slug',
            'type' => 'form',
            'destination_url' => 'https://api.example.com/new/path',
            'upstream_method' => 'POST',
            'is_published' => '0',
        ]);

        $response->assertRedirect(route('panel.forms.index'));
        $this->assertDatabaseHas('pages', ['slug' => 'new-slug', 'type' => 'form']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'form_updated']);
    }

    public function test_editor_can_delete_page()
    {
        $page = Page::create([
            'slug' => 'to-delete',
            'type' => 'form',
            'destination_url' => 'https://api.example.com/delete/me'
        ]);

        $this->grantEdit($page);
        $response = $this->actingAs($this->editor)->delete(route('panel.forms.destroy', $page));

        $response->assertRedirect(route('panel.forms.index'));
        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'form_deleted']);
    }

    public function test_group_category_permissions_follow_resource_type_and_search(): void
    {
        $category = \App\Models\Category::create(['name' => 'Editable pages']);
        $group = \App\Models\Group::create(['name' => 'Editors']);
        $this->editor->groups()->attach($group);
        $category->permissions()->create([
            'subject_type' => \App\Models\Group::class,
            'subject_id' => $group->id,
            'can_view' => true,
            'can_edit' => true,
        ]);
        $form = Page::create(['slug' => 'allowed-form', 'type' => 'form', 'destination_url' => 'https://api.example.com/form']);
        $dashboard = Page::create(['slug' => 'allowed-dashboard', 'type' => 'dashboard', 'destination_url' => 'https://api.example.com/dashboard']);
        $form->categories()->attach($category);
        $dashboard->categories()->attach($category);

        $this->actingAs($this->editor)->get(route('panel.forms.index', ['search' => 'allowed']))
            ->assertOk()->assertSee('allowed-form')->assertDontSee('allowed-dashboard');
        $this->get(route('panel.forms.edit', $form))->assertOk()->assertDontSee('name="categories[]"', false);
        $this->delete(route('panel.forms.destroy', $dashboard))->assertNotFound();
        $this->assertModelExists($dashboard);
    }

    private function grantEdit(Page $page): void
    {
        $this->editor->permissions()->create([
            'object_type' => Page::class, 'object_id' => $page->id, 'can_view' => true, 'can_edit' => true,
        ]);
    }
}
