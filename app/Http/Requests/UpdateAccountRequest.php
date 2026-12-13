<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function rules(): array
    {
        $account = $this->route('user') ?? $this->user();
        $confirm = $account->is($this->user())
            && ($this->input('email') !== $account->email || $this->filled('password'));

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($account)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => $confirm ? $this->currentPasswordRules() : ['exclude'],
            ...($this->routeIs('profile.update')
                ? ['locale' => ['required', 'string', 'in:en,es']]
                : ['role' => ['required', Rule::in(['admin', 'editor', 'user'])]]),
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => __('Enter your current password to change your email or password.'),
            'current_password.string' => __('Your current password is incorrect.'),
            'current_password.current_password' => __('Your current password is incorrect.'),
        ];
    }

    private function currentPasswordRules(): array
    {
        $key = 'confirm-password:'.$this->user()->getAuthIdentifier();

        return [
            'bail', 'required', 'string',
            static function (string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail) use ($key): void {
                if (RateLimiter::hit($key, 60) > 5) {
                    $fail(__('Too many password attempts. Try again in a minute.'));
                }
            },
            'current_password:web',
            // With bail, only a valid password reaches this rule, even if another field failed.
            static fn () => RateLimiter::clear($key),
        ];
    }
}
