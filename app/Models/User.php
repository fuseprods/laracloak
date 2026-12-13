<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public function replacePassword(#[\SensitiveParameter] string $password): void
    {
        $this->password = Hash::make($password);
        $this->setRememberToken(null);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'theme',
        'locale',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    /**
     * The groups that the user belongs to.
     */
    public function groups()
    {
        return $this->belongsToMany(Group::class);
    }

    /**
     * Direct permissions for this user.
     */
    public function permissions()
    {
        return $this->morphMany(Permission::class, 'subject');
    }

    /**
     * Check if the user has a specific permission for a page.
     * Evaluates direct access, group-based access, and category-based access.
     */
    public function hasAccessToPage(Page $page, string $attribute = 'can_view'): bool
    {
        return Page::query()->whereKey($page->getKey())->accessibleTo($this, $attribute)->exists();
    }
}
