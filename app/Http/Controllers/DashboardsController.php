<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\AuditLog;
use App\Services\PageIntegration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Category;
use App\Models\User;
use App\Models\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardsController extends Controller
{
    public function __construct(private PageIntegration $integrations) {}

    public function index(Request $request)
    {
        $query = Page::where('type', 'dashboard')->accessibleTo($request->user(), 'can_edit');

        if ($request->filled('search')) {
            $query->where('slug', 'like', '%'.$request->string('search').'%');
        }

        $dashboards = $query->withCount('categories')->latest()->paginate(10);
        return view('panel.dashboards.index', compact('dashboards'));
    }

    public function create(Request $request)
    {
        $credentials = $this->integrations->credentialsFor($request->user());
        $categories = Category::all();
        return view('panel.dashboards.create', compact('credentials', 'categories'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Page::class);

        $validated = $request->validate([
            'slug' => ['required', 'alpha_dash', 'unique:pages'],
            'destination_url' => ['required', 'url:http,https', 'max:2048'],
            'upstream_method' => ['required', Rule::in(['GET', 'POST'])],
            'config' => ['nullable', 'json'],
            'response_filters' => ['nullable', 'string'],
            'refresh_rate' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
            'credential_id' => ['nullable', 'exists:credentials,id'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $this->integrations->authorize($request->user(), $validated, resolve: true);

            $page = Page::create([
                'slug' => $validated['slug'],
                'destination_url' => $validated['destination_url'],
                'upstream_method' => $validated['upstream_method'],
                'type' => 'dashboard',
                'config' => json_decode($validated['config'] ?? '{}', true),
                'response_filters' => array_filter(array_map('trim', explode(',', $validated['response_filters'] ?? ''))),
                'refresh_rate' => $validated['refresh_rate'] ?? 60,
                'is_published' => $validated['is_published'] ?? false,
                'credential_id' => $validated['credential_id'] ?? null,
            ]);

            if ($request->user()->role === 'admin') {
                $page->categories()->sync($validated['categories'] ?? []);
            } else {
                $page->permissions()->create([
                    'subject_type' => User::class,
                    'subject_id' => $request->user()->id,
                    'can_view' => true,
                    'can_edit' => true,
                ]);
            }

            $this->logAction('dashboard_created', 'Page', $page->id, null, $page->only(['slug', 'type', 'is_published']));
        });

        return redirect()->route('panel.dashboards.index')->with('success', __('Dashboard created successfully.'));
    }

    public function edit(Request $request, Page $dashboard)
    {
        if ($dashboard->type !== 'dashboard')
            abort(404);
        Gate::authorize('update', $dashboard);

        $credentials = $this->integrations->credentialsFor($request->user(), $dashboard);
        $categories = Category::all();
        $users = $request->user()->role === 'admin' ? User::all() : collect();
        $groups = $request->user()->role === 'admin' ? Group::all() : collect();
        $pagePermissions = $dashboard->permissions;

        return view('panel.dashboards.edit', compact('dashboard', 'credentials', 'categories', 'users', 'groups', 'pagePermissions'));
    }

    public function update(Request $request, Page $dashboard)
    {
        if ($dashboard->type !== 'dashboard')
            abort(404);
        Gate::authorize('update', $dashboard);

        $validated = $request->validate([
            'slug' => ['required', 'alpha_dash', Rule::unique('pages')->ignore($dashboard->id)],
            'destination_url' => ['required', 'url:http,https', 'max:2048'],
            'upstream_method' => ['required', Rule::in(['GET', 'POST'])],
            'config' => ['nullable', 'json'],
            'response_filters' => ['nullable', 'string'],
            'refresh_rate' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
            'credential_id' => ['nullable', 'exists:credentials,id'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],
        ]);

        DB::transaction(function () use ($request, $validated, $dashboard) {
            $dashboard = Page::query()->lockForUpdate()->findOrFail($dashboard->id);
            Gate::authorize('update', $dashboard);
            $this->integrations->authorize($request->user(), $validated, $dashboard, resolve: true);

            $oldValues = $dashboard->only(['slug', 'type', 'is_published']);

            $dashboard->fill([
                'slug' => $validated['slug'],
                'destination_url' => $validated['destination_url'],
                'upstream_method' => $validated['upstream_method'],
                'config' => json_decode($validated['config'] ?? '{}', true),
                'response_filters' => array_filter(array_map('trim', explode(',', $validated['response_filters'] ?? ''))),
                'refresh_rate' => $validated['refresh_rate'] ?? 60,
                'is_published' => $validated['is_published'] ?? false,
                'credential_id' => $validated['credential_id'] ?? null,
            ]);

            $dashboard->save();
            if ($request->user()->role === 'admin') {
                $dashboard->categories()->sync($validated['categories'] ?? []);
                $this->syncPermissions($dashboard, $request);
            }

            $this->logAction('dashboard_updated', 'Page', $dashboard->id, $oldValues, $dashboard->only(['slug', 'type', 'is_published']));
        });

        return redirect()->route('panel.dashboards.index')->with('success', __('Dashboard updated successfully.'));
    }

    public function destroy(Page $dashboard)
    {
        abort_unless($dashboard->type === 'dashboard', 404);
        Gate::authorize('delete', $dashboard);
        DB::transaction(function () use ($dashboard) {
            $this->logAction('dashboard_deleted', 'Page', $dashboard->id, $dashboard->only(['slug', 'type', 'is_published']), null);
            $dashboard->permissions()->delete();
            $dashboard->delete();
        });
        return redirect()->route('panel.dashboards.index')->with('success', __('Dashboard deleted successfully.'));
    }

    private function syncPermissions(Page $page, Request $request)
    {
        $input = $request->validate([
            'view_users' => ['sometimes', 'array'],
            'view_users.*' => ['integer', 'exists:users,id'],
            'edit_users' => ['sometimes', 'array'],
            'edit_users.*' => ['integer', 'exists:users,id'],
            'view_groups' => ['sometimes', 'array'],
            'view_groups.*' => ['integer', 'exists:groups,id'],
            'edit_groups' => ['sometimes', 'array'],
            'edit_groups.*' => ['integer', 'exists:groups,id'],
        ]);

        $page->permissions()->delete();
        $subjectTypes = ['users' => User::class, 'groups' => Group::class];
        foreach ($subjectTypes as $key => $modelClass) {
            $viewIds = $input["view_{$key}"] ?? [];
            $editIds = $input["edit_{$key}"] ?? [];
            $allIds = array_unique(array_merge($viewIds, $editIds));
            foreach ($allIds as $id) {
                $page->permissions()->create([
                    'subject_type' => $modelClass,
                    'subject_id' => $id,
                    'can_view' => true,
                    'can_edit' => in_array($id, $editIds),
                ]);
            }
        }
    }

    protected function logAction($action, $targetType, $targetId, $oldValues, $newValues)
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
