<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Credential extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type', // basic, header, jwt
        'auth_key',
        'auth_value',
        'allowed_domains',
        'settings',
    ];

    protected $hidden = ['auth_key', 'auth_value'];

    protected $attributes = ['is_personal' => false, 'is_active' => true];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function pages()
    {
        return $this->hasMany(Page::class);
    }

    public function delegations()
    {
        return $this->hasMany(CredentialDelegation::class);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('is_personal', true)->where('owner_id', $user->id);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->is_personal && $this->owner_id === $user->id;
    }

    public function isAvailable(): bool
    {
        return $this->is_active && (! $this->is_personal
            || $this->owner()->whereIn('role', ['admin', 'editor'])->exists());
    }

    protected function casts(): array
    {
        return [
            'auth_key' => 'encrypted',
            'auth_value' => 'encrypted',
            'allowed_domains' => 'array',
            'settings' => 'array',
            'is_personal' => 'boolean',
            'owner_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Check if a given URL is allowed by the whitelist.
     * 
     * @param string $url
     * @return bool
     */
    public function isDomainAllowed(string $url): bool
    {
        // If no domains specified, default to DENY (strict security) or ALLOW (permissive)?
        // Requirement implies strict whitelist.
        if (empty($this->allowed_domains)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (!$host)
            return false;

        foreach ($this->allowed_domains as $pattern) {
            if (! is_string($pattern)) {
                continue;
            }

            $pattern = strtolower(trim($pattern));
            if ($pattern === $host || (str_starts_with($pattern, '*.')
                && ! str_contains(substr($pattern, 2), '*')
                && str_ends_with($host, substr($pattern, 1)))) {
                return true;
            }
        }

        return false;
    }
}
