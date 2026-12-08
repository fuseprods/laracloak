<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InterfaceRenderTest extends TestCase
{
    public function test_login_validation_uses_the_selected_language(): void
    {
        foreach (['es' => 'correo electrónico', 'en' => 'email'] as $locale => $fieldName) {
            $response = $this->postJson('/login?lang='.$locale, ['email' => 'invalid-address', 'password' => '']);
            $response->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
            $this->assertStringContainsString($fieldName, $response->json('errors.email.0'));
            $this->assertStringContainsString($locale === 'es' ? 'Anterior' : 'Previous', __('pagination.previous'));
            $pagination = (new \Illuminate\Pagination\LengthAwarePaginator(range(1, 10), 30, 10, 1))->links()->toHtml();
            $this->assertStringContainsString($locale === 'es' ? 'Mostrando' : 'Showing', $pagination);
            $this->assertStringContainsString($locale === 'es' ? 'Ir a la página 2' : 'Go to page 2', $pagination);
        }
    }

    public function test_new_form_defaults_and_publication_help_follow_the_interface_language(): void
    {
        $editor = (new User)->forceFill(['name' => 'Editor', 'role' => 'editor']);
        $this->actingAs($editor);

        foreach (['en' => 'Request sent successfully.', 'es' => 'Petición enviada correctamente.'] as $locale => $message) {
            app()->setLocale($locale);
            $this->view('panel.forms.create', [
                'credentials' => collect(),
                'categories' => collect(),
                'errors' => new \Illuminate\Support\ViewErrorBag,
            ])->assertSee('value="'.$message.'"', false)
                ->assertDontSee('only visible to staff');
        }
    }

    public function test_summary_and_directory_counts_use_singular_and_plural_in_both_languages(): void
    {
        $examples = [
            'en' => [
                ':count results' => ['1 result', '2 results'],
                ':count work groups' => ['1 work group', '2 work groups'],
                ':count drafts' => ['1 draft', '2 drafts'],
                ':count stars' => ['1 star', '2 stars'],
                'Delete this credential? Used by :count pages.' => ['Delete this credential? Used by 1 page.', 'Delete this credential? Used by 2 pages.'],
            ],
            'es' => [
                ':count results' => ['1 resultado', '2 resultados'],
                ':count work groups' => ['1 grupo de trabajo', '2 grupos de trabajo'],
                ':count active' => ['1 activa', '2 activas'],
                ':count stars' => ['1 estrella', '2 estrellas'],
                'Delete this credential? Used by :count pages.' => ['¿Eliminar esta credencial? Se usa en 1 página.', '¿Eliminar esta credencial? Se usa en 2 páginas.'],
            ],
        ];

        foreach ($examples as $locale => $messages) {
            app()->setLocale($locale);
            foreach ($messages as $key => [$singular, $plural]) {
                $this->assertSame($singular, trans_choice($key, 1));
                $this->assertSame($plural, trans_choice($key, 2));
            }
        }
    }

    public function test_the_public_home_can_switch_between_versioned_images(): void
    {
        $this->get('/?lang=es')
            ->assertOk()
            ->assertSee('images/portada-escudo.webp')
            ->assertSeeText('© 2026 Laracloak. Todos los derechos reservados.')
            ->assertSeeText('Únete al proyecto');

        $this->get('/?portada=original')
            ->assertOk()
            ->assertSee('images/portada-original.webp');

        $this->get('/?lang=en')->assertOk()
            ->assertSee('img/dashboard-screenshot-en.png')
            ->assertSee('img/form-screenshot-en.png')
            ->assertSeeText('Join the project');
    }

    public function test_editor_navigation_does_not_offer_administrator_screens(): void
    {
        $editor = (new User)->forceFill(['name' => 'Editor', 'email' => 'editor@example.test', 'role' => 'editor']);

        $this->actingAs($editor)->get('/profile')
            ->assertOk()
            ->assertSee(route('panel.dashboards.index'))
            ->assertSee(route('panel.credentials.index'))
            ->assertDontSee(route('panel.users'))
            ->assertDontSee(route('panel.groups.index'))
            ->assertDontSee(route('panel.categories.index'));
    }

    public function test_saved_dashboard_layouts_and_widget_paths_are_rendered(): void
    {
        Route::get('/interface-render-test', function () {
            $page = new Page([
                'slug' => 'quality',
                'type' => 'dashboard',
                'config' => [
                    'title' => 'Quality control',
                    'widgets' => [
                        ['type' => 'break', 'layout' => '2fr 1fr'],
                        ['type' => 'chart', 'label' => 'Weekly lots', 'key' => 'qc.lots', 'subtype' => 'bar'],
                        ['type' => 'kpi', 'label' => 'Total lots', 'key' => 'qc.lots'],
                    ],
                ],
            ]);

            return view('front.page', compact('page'));
        });

        $this->get('/interface-render-test')
            ->assertOk()
            ->assertSeeText('Quality control')
            ->assertSee('minmax(0, 2fr) minmax(0, 1fr)')
            ->assertSee('data-widget-type="chart"', false)
            ->assertSee('data-widget-type="kpi"', false)
            ->assertDontSee('cdn.jsdelivr.net');
    }
}
