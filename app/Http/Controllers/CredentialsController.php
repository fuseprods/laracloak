<?php

namespace App\Http\Controllers;

use App\Models\Credential;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CredentialsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Credential::class);
        $user = $request->user();
        $credentials = Credential::query()
            ->where(fn ($visible) => $visible
                ->where(fn ($owned) => $owned->ownedBy($user))
                ->when($user->role === 'admin', fn ($query) => $query->orWhere('is_personal', false)))
            ->withCount('pages')->latest()->paginate(10);

        return view('panel.credentials.index', compact('credentials'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('create', Credential::class);

        return view('panel.credentials.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Credential::class);
        $personal = $request->user()->role === 'editor';
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['basic', 'header', 'jwt'])],
            'auth_key' => ['nullable', 'string'], // Required if basic or header, but logic handled in view/usage? Let's enforce via UI validation mostly, backend loose for now or strict?
            // Strict validation:
            // if basic: auth_key (user), auth_value (pass)
            // if header: auth_key (name), auth_value (value)
            // if jwt: auth_key (null), auth_value (token)
            'auth_value' => ['required', 'string'],
            'allowed_domains' => [$personal ? 'required' : 'nullable', 'string'],
            'settings' => ['nullable', 'json'],
        ]);

        $domains = $this->allowedDomains($validated['allowed_domains'] ?? '', $personal);
        $settings = !empty($validated['settings']) ? json_decode($validated['settings'], true) : null;

        $credential = new Credential([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'auth_key' => $validated['auth_key'] ?? null,
            'auth_value' => $validated['auth_value'],
            'allowed_domains' => array_values($domains),
            'settings' => $settings,
        ]);

        if ($personal) {
            $credential->is_personal = true;
            $credential->owner()->associate($request->user());
        }
        $credential->save();

        $this->logAction('credential_created', 'Credential', $credential->id, null, ['name' => $credential->name]);

        return redirect()->route('panel.credentials.index')->with('success', __('Credential created successfully.'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Credential $credential)
    {
        Gate::authorize('manage', $credential);
        $delegations = $credential->is_personal
            ? collect()
            : $credential->delegations()->with('user:id,name')->orderBy('id')->get();
        $editors = $credential->is_personal
            ? collect()
            : User::where('role', 'editor')->orderBy('name')->get(['id', 'name']);

        return view('panel.credentials.edit', compact('credential', 'delegations', 'editors'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Credential $credential)
    {
        Gate::authorize('manage', $credential);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['basic', 'header', 'jwt'])],
            'auth_key' => ['nullable', 'string'],
            'auth_value' => ['nullable', 'string'],
            'allowed_domains' => [$credential->is_personal ? 'required' : 'nullable', 'string'],
            'settings' => ['nullable', 'json'],
        ]);

        $domains = $this->allowedDomains($validated['allowed_domains'] ?? '', $credential->is_personal);
        $settings = !empty($validated['settings']) ? json_decode($validated['settings'], true) : null;

        $oldValues = ['name' => $credential->name];

        $data = [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'auth_key' => $validated['auth_key'] ?? null,
            'allowed_domains' => array_values($domains),
            'settings' => $settings,
        ];

        if (!empty($validated['auth_value'])) {
            $data['auth_value'] = $validated['auth_value'];
        }

        $credential->update($data);

        $this->logAction('credential_updated', 'Credential', $credential->id, $oldValues, ['name' => $credential->name]);

        return redirect()->route('panel.credentials.index')->with('success', __('Credential updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Credential $credential)
    {
        Gate::authorize('manage', $credential);

        DB::transaction(function () use ($credential) {
            $credential = Credential::query()->lockForUpdate()->findOrFail($credential->id);
            Gate::authorize('manage', $credential);
            if ($credential->is_personal && $credential->pages()->exists()) {
                throw ValidationException::withMessages([
                    'credential' => __('Remove this personal credential from its pages before deleting it. You can deactivate it immediately.'),
                ]);
            }

            $credential->delete();
            $this->logAction('credential_deleted', 'Credential', $credential->id, ['name' => $credential->name], null);
        });

        return redirect()->route('panel.credentials.index')->with('success', __('Credential deleted successfully.'));
    }

    public function setStatus(Request $request, Credential $credential)
    {
        Gate::authorize('manage', $credential);
        abort_unless($credential->is_personal, 404);
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');

        DB::transaction(function () use ($credential, $active) {
            $credential = Credential::query()->lockForUpdate()->findOrFail($credential->id);
            Gate::authorize('manage', $credential);
            if ($credential->is_active !== $active) {
                $credential->is_active = $active;
                $credential->save();
                $this->logAction($active ? 'credential_enabled' : 'credential_disabled', 'Credential', $credential->id,
                    ['is_active' => ! $active], ['is_active' => $active]);
            }
        });

        return back()->with('success', $active ? __('Credential activated.') : __('Credential deactivated.'));
    }

    private function allowedDomains(string $input, bool $personal): array
    {
        $domains = array_values(array_filter(array_map('trim', explode("\n", $input)), fn ($domain) => $domain !== ''));
        if (! $personal) {
            return $domains;
        }

        foreach ($domains as &$host) {
            $host = strtolower($host);
            $ip = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP);
            if ($ip) {
                $host = str_contains($ip, ':') ? '['.$ip.']' : $ip;
            } elseif (! $ip && (! str_contains($host, '.') || str_ends_with($host, '.')
                || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
                throw ValidationException::withMessages([
                    'allowed_domains' => __('Enter exact hostnames or IP addresses for personal credentials.'),
                ]);
            }
        }

        return array_values(array_unique($domains));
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
