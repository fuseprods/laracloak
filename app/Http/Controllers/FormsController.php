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

class FormsController extends Controller
{
    public function __construct(private PageIntegration $integrations) {}

    public function index(Request $request)
    {
        $query = Page::where('type', 'form')->accessibleTo($request->user(), 'can_edit');

        if ($request->filled('search')) {
            $query->where('slug', 'like', '%'.$request->string('search').'%');
        }

        $forms = $query->withCount('categories')->latest()->paginate(10);
        return view('panel.forms.index', compact('forms'));
    }

    public function create(Request $request)
    {
        $credentials = $this->integrations->credentialsFor($request->user());
        $categories = Category::all();
        return view('panel.forms.create', compact('credentials', 'categories'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Page::class);

        $validated = $request->validate([
            'slug' => ['required', 'alpha_dash', 'unique:pages'],
            'destination_url' => ['required', 'url:http,https', 'max:2048'],
            'upstream_method' => ['required', Rule::in(['POST'])], // Forms mostly POST
            'config' => ['nullable', 'json'],
            'response_filters' => ['nullable', 'string'],
            'success_message' => ['nullable', 'string'],
            'redirect_url' => ['nullable', 'url:http,https', 'max:2048'],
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
                'type' => 'form',
                'config' => json_decode($validated['config'] ?? '{}', true),
                'response_filters' => array_filter(array_map('trim', explode(',', $validated['response_filters'] ?? ''))),
                'success_message' => $validated['success_message'] ?? null,
                'redirect_url' => $validated['redirect_url'] ?? null,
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

            $this->logAction('form_created', 'Page', $page->id, null, $page->only(['slug', 'type', 'is_published']));
        });

        return redirect()->route('panel.forms.index')->with('success', __('Form created successfully.'));
    }

    public function edit(Request $request, Page $form)
    {
        if ($form->type !== 'form')
            abort(404);
        Gate::authorize('update', $form);

        $credentials = $this->integrations->credentialsFor($request->user(), $form);
        $categories = Category::all();
        $users = $request->user()->role === 'admin' ? User::all() : collect();
        $groups = $request->user()->role === 'admin' ? Group::all() : collect();
        $pagePermissions = $form->permissions;

        return view('panel.forms.edit', compact('form', 'credentials', 'categories', 'users', 'groups', 'pagePermissions'));
    }

    public function update(Request $request, Page $form)
    {
        if ($form->type !== 'form')
            abort(404);
        Gate::authorize('update', $form);

        $validated = $request->validate([
            'slug' => ['required', 'alpha_dash', Rule::unique('pages')->ignore($form->id)],
            'destination_url' => ['required', 'url:http,https', 'max:2048'],
            'upstream_method' => ['required', Rule::in(['POST'])],
            'config' => ['nullable', 'json'],
            'response_filters' => ['nullable', 'string'],
            'success_message' => ['nullable', 'string'],
            'redirect_url' => ['nullable', 'url:http,https', 'max:2048'],
            'is_published' => ['boolean'],
            'credential_id' => ['nullable', 'exists:credentials,id'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],
        ]);

        DB::transaction(function () use ($request, $validated, $form) {
            $form = Page::query()->lockForUpdate()->findOrFail($form->id);
            Gate::authorize('update', $form);
            $this->integrations->authorize($request->user(), $validated, $form, resolve: true);

            $oldValues = $form->only(['slug', 'type', 'is_published']);

            $form->fill([
                'slug' => $validated['slug'],
                'destination_url' => $validated['destination_url'],
                'upstream_method' => $validated['upstream_method'],
                'config' => json_decode($validated['config'] ?? '{}', true),
                'response_filters' => array_filter(array_map('trim', explode(',', $validated['response_filters'] ?? ''))),
                'success_message' => $validated['success_message'] ?? null,
                'redirect_url' => $validated['redirect_url'] ?? null,
                'is_published' => $validated['is_published'] ?? false,
                'credential_id' => $validated['credential_id'] ?? null,
            ]);

            $form->save();
            if ($request->user()->role === 'admin') {
                $form->categories()->sync($validated['categories'] ?? []);
                $this->syncPermissions($form, $request);
            }

            $this->logAction('form_updated', 'Page', $form->id, $oldValues, $form->only(['slug', 'type', 'is_published']));
        });

        return redirect()->route('panel.forms.index')->with('success', __('Form updated successfully.'));
    }

    public function destroy(Page $form)
    {
        abort_unless($form->type === 'form', 404);
        Gate::authorize('delete', $form);
        DB::transaction(function () use ($form) {
            $this->logAction('form_deleted', 'Page', $form->id, $form->only(['slug', 'type', 'is_published']), null);
            $form->permissions()->delete();
            $form->delete();
        });
        return redirect()->route('panel.forms.index')->with('success', __('Form deleted successfully.'));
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
