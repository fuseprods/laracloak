<?php

namespace App\Support;

/** Also embedded into the standalone ZIP wizard, before Composer is available. */
final class FreshInstallation
{
    public static function available(string $root): bool
    {
        foreach (['.env', '.env.local', 'storage/installed.lock', 'bootstrap/cache/config.php',
            'lc-site.php', '.lc-installed', 'storage/app/private/installation.json'] as $marker) {
            if (file_exists($root.'/'.$marker) || is_link($root.'/'.$marker)) {
                return false;
            }
        }

        // Include environment-specific files and interrupted environment writes.
        $entries = @scandir($root);
        if ($entries === false) {
            return false;
        }
        foreach ($entries as $name) {
            if (str_starts_with(strtolower($name), '.env.') && $name !== '.env.example') {
                return false;
            }
        }

        return true;
    }

    public static function externalConfiguration(): bool
    {
        return (bool) preg_grep('/^(APP_KEY|APP_PREVIOUS_KEYS|APP_CONFIG_CACHE|APP_BASE_PATH|LARAVEL_STORAGE_PATH|DB_.*)$/i',
            array_keys(getenv() + $_ENV + $_SERVER));
    }
}
