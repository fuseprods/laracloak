<?php

namespace App\Services;

use Normalizer;

final class AttachmentName
{
    private const BLOCKED_EXTENSIONS = [
        // Server-side scripts and web server handlers.
        'phar', 'pht', 'phtm', 'inc', 'cgi', 'fcgi', 'htaccess',
        'asp', 'aspx', 'ashx', 'asmx', 'asa', 'asax', 'jsp', 'jspx', 'jspf', 'cfm', 'cfml',
        // Shells, PowerShell and other interpreters.
        'sh', 'bash', 'dash', 'ash', 'zsh', 'ksh', 'csh', 'tcsh', 'fish', 'command', 'bat', 'cmd',
        'ps1', 'ps2', 'ps1xml', 'ps2xml', 'psc1', 'psc2', 'psm1', 'psd1', 'pssc', 'psrc',
        'py', 'pyw', 'pyc', 'pyo', 'pl', 'pm', 'rb', 'lua', 'vbs', 'vbe', 'vb', 'ws', 'wsf', 'wsh', 'wsc',
        // Executables, libraries, installers and launchers.
        'exe', 'com', 'scr', 'dll', 'sys', 'cpl', 'pif', 'msi', 'msp', 'mst', 'msix', 'appx',
        'lnk', 'url', 'scf', 'reg', 'inf', 'ins', 'sct', 'chm', 'application', 'gadget',
        'elf', 'so', 'run', 'appimage', 'desktop', 'deb', 'rpm', 'app', 'dylib', 'pkg', 'apk',
        'jar', 'war', 'ear', 'class', 'jnlp', 'scpt', 'applescript',
        // Active web content and macro-enabled documents.
        'js', 'jse', 'mjs', 'cjs', 'hta', 'htm', 'html', 'shtml', 'xhtml', 'svg', 'svgz', 'swf',
        'docm', 'dotm', 'xlsm', 'xltm', 'xlam', 'xll', 'pptm', 'potm', 'ppam', 'ppsm',
    ];

    public static function forTransport(string $name): ?string
    {
        if (strlen($name) > 255) {
            return null;
        }

        // Compare compatibility forms without rewriting the client's naming convention.
        $comparison = Normalizer::normalize($name, Normalizer::FORM_KC);
        if ($comparison === false || $comparison === '' || trim($comparison, ' .') !== $comparison
            || strpbrk($comparison, '/\\:"<>|?*') !== false
            || preg_match('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]|%[a-f0-9]{2}/iu', $comparison)
            || preg_match('/\A(?:con|prn|aux|nul|com[1-9]|lpt[1-9]) *(?:\.|\z)/i', $comparison)) {
            return null;
        }

        // Check every suffix so an executable extension cannot hide behind a second one.
        $parts = explode('.', strtolower($comparison));
        array_shift($parts);
        foreach ($parts as $part) {
            $extension = trim($part);
            if (in_array($extension, self::BLOCKED_EXTENSIONS, true)
                || preg_match('/\A(?:php[0-9]*(?:-?s|t)?|phtml[0-9]*)\z/', $extension)) {
                return null;
            }
        }

        return $name;
    }
}
