<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Credential;
use App\Services\UpstreamDestination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CredentialDelegationController extends Controller
{
    public function store(Request $request, Credential $credential, UpstreamDestination $destination)
    {
        abort_if($credential->is_personal, 404);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'editor')],
            'destination' => ['required', 'string', 'max:2048'],
            'method' => ['required', Rule::in(['GET', 'POST'])],
        ]);

        try {
            $url = $destination->canonical($data['destination'], $credential);
        } catch (\DomainException) {
            throw ValidationException::withMessages(['destination' => __('The selected upstream destination is unavailable or not permitted.')]);
        }

        DB::transaction(function () use ($request, $credential, $data, $url) {
            $grant = $credential->delegations()->firstOrCreate([
                'user_id' => $data['user_id'],
                'destination_hash' => hash('sha256', $url),
                'method' => $data['method'],
            ], ['destination' => $url]);

            if ($grant->wasRecentlyCreated) {
                $this->audit($request, $credential, 'credential_delegation_created', $grant->user_id);
            }
        });

        return back()->with('success', __('Credential delegation saved.'));
    }

    public function destroy(Request $request, Credential $credential, int $delegation)
    {
        abort_if($credential->is_personal, 404);

        DB::transaction(function () use ($request, $credential, $delegation) {
            $grant = $credential->delegations()->lockForUpdate()->findOrFail($delegation);
            $grant->delete();
            $this->audit($request, $credential, 'credential_delegation_revoked', $grant->user_id);
        });

        return back()->with('success', __('Credential delegation revoked.'));
    }

    private function audit(Request $request, Credential $credential, string $action, int $userId): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'target_type' => 'Credential',
            'target_id' => $credential->id,
            'new_values' => ['editor_id' => $userId],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
