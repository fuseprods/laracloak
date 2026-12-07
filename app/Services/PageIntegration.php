<?php

namespace App\Services;

use App\Models\Credential;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PageIntegration
{
    public function __construct(private UpstreamDestination $destination) {}

    public function credentialsFor(User $user, ?Page $page = null): Collection
    {
        return Credential::query()
            ->where(fn ($allowed) => $allowed
                ->where(fn ($active) => $active->where('is_active', true)
                    ->where(fn ($credentials) => $credentials
                        ->where(fn ($owned) => $owned->ownedBy($user))
                        ->orWhere(fn ($shared) => $shared->where('is_personal', false)
                            ->when($user->role !== 'admin', fn ($query) => $query
                                ->whereHas('delegations', fn ($grants) => $grants->where('user_id', $user->id))))))
                ->when($page?->credential_id, fn ($query) => $query->orWhereKey($page->credential_id)))
            ->orderBy('name')
            ->get(['id', 'name', 'is_personal', 'is_active']);
    }

    public function authorize(User $user, array $data, ?Page $page = null, bool $resolve = false): ?Credential
    {
        $credentialId = isset($data['credential_id']) ? (int) $data['credential_id'] : null;
        if ($page && $page->credential_id === $credentialId
            && $page->destination_url === $data['destination_url'] && $page->upstream_method === $data['upstream_method']) {
            return $page->credential;
        }

        $credential = $credentialId === null ? null : Credential::query()
            ->when($resolve, fn ($query) => $query->lockForUpdate())
            ->findOrFail($credentialId);

        if ($credential?->is_personal && ! $credential->isOwnedBy($user)) {
            throw ValidationException::withMessages([
                'credential_id' => __('Only the owner can select this personal credential for a page or test it.'),
            ]);
        }

        try {
            $url = $this->destination->canonical($data['destination_url'], $credential);

            if ($user->role !== 'admin' && $credential && ! $credential->is_personal
                && ! $this->delegated($user, $credential, $url, $data['upstream_method'])) {
                throw ValidationException::withMessages(['credential_id' => __('This credential is not delegated for the selected destination and method.')]);
            }

            if ($user->role !== 'admin' && $page?->credential && ! $credential) {
                $saved = $page->credential;
                $canRemove = $saved->is_personal
                    ? $saved->isOwnedBy($user)
                    : $this->delegated($user, $saved, $this->destination->canonical($page->destination_url, $saved), $page->upstream_method);
                if (! $canRemove) {
                    throw ValidationException::withMessages(['credential_id' => __('Ask an administrator to remove the credential from this page.')]);
                }
            }

            if ($resolve) {
                $this->destination->connection($url, $credential);
            }
        } catch (\DomainException) {
            throw ValidationException::withMessages(['destination_url' => __('The selected upstream destination is unavailable or not permitted.')]);
        }

        return $credential;
    }

    private function delegated(User $user, Credential $credential, string $url, string $method): bool
    {
        return $credential->delegations()
            ->where('user_id', $user->id)
            ->where('destination_hash', hash('sha256', $url))
            ->where('method', $method)
            ->lockForUpdate()
            ->first(['id']) !== null;
    }
}
