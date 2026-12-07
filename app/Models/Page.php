<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'slug',
        'destination_url',
        'upstream_method',
        'config',
        'response_filters',
        'refresh_rate',
        'success_message',
        'redirect_url',
        'type',
        'is_published',
        'credential_id',
    ];

    protected $hidden = ['destination_url'];

    public function scopeAccessibleTo(Builder $query, User $user, string $attribute = 'can_view'): Builder
    {
        if ($user->role === 'admin') {
            return $query;
        }

        $groupIds = $user->groups()->pluck('groups.id');
        $grants = static function (Builder $permissions) use ($user, $attribute, $groupIds) {
            $permissions->where($attribute, true)->where(function (Builder $subjects) use ($user, $groupIds) {
                $subjects->where(fn (Builder $direct) => $direct
                    ->where('subject_type', User::class)->where('subject_id', $user->id))
                    ->orWhere(fn (Builder $group) => $group
                        ->where('subject_type', Group::class)->whereIn('subject_id', $groupIds));
            });
        };

        return $query->where(fn (Builder $pages) => $pages
            ->whereHas('permissions', $grants)
            ->orWhereHas('categories.permissions', $grants));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'destination_url' => 'encrypted',
            'config' => 'array',
            'response_filters' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function credential()
    {
        return $this->belongsTo(Credential::class);
    }

    /**
     * The categories that the page belongs to.
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Direct permissions for this page.
     */
    public function permissions()
    {
        return $this->morphMany(Permission::class, 'object');
    }
}
