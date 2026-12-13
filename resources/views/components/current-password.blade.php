<div class="form-group">
    <label for="current_password">{{ __('Current Password') }}</label>
    <input type="password" id="current_password" name="current_password" autocomplete="current-password"
        aria-describedby="current-password-help{{ $errors->has('current_password') ? ' current-password-error' : '' }}"
        @error('current_password') aria-invalid="true" @enderror>
    <small id="current-password-help" class="card-subtitle">{{ __('Required only when changing your email or password.') }}</small>
    @error('current_password')
        <div id="current-password-error" class="error-text" role="alert">{{ $message }}</div>
    @enderror
</div>
