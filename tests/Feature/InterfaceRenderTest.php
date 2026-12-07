<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InterfaceRenderTest extends TestCase
{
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
