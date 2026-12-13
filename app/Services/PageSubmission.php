<?php

namespace App\Services;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

final readonly class PageSubmission
{
    private function __construct(public array $fields = [], public array $files = []) {}

    /**
     * Return only the configured fields, or null to reject the whole request.
     * Field names are literal keys, never Laravel validation paths or wildcards.
     */
    public static function fromRequest(Page $page, Request $request): ?self
    {
        // Laravel can otherwise expose malformed JSON as an empty input bag.
        if ($request->isJson() && $request->getContent() !== '') {
            $json = $request->getContent();
            if (! in_array(ltrim($json)[0] ?? null, ['{', '['], true) || ! json_validate($json)) {
                return null;
            }
        }

        $input = $request->except('_token', '_method');
        if ($page->type === 'dashboard') {
            return $input === [] ? new self() : null;
        }

        $fields = $page->config['fields'] ?? [];
        if ($page->type !== 'form' || ! is_array($fields)) {
            return null;
        }

        $allowed = $values = $files = [];
        foreach ($fields as $field) {
            if (! is_array($field)) {
                return null;
            }

            $type = $field['type'] ?? 'text';
            if (in_array($type, ['break', 'none'], true)) {
                continue;
            }

            $name = $field['name'] ?? null;
            if (! is_string($name) || ! preg_match('/\A[\pL\pN_-]+(?:\.[\pL\pN_-]+)*\z/u', $name)
                || ctype_digit($name) || isset($allowed[$name]) || in_array($name, ['_token', '_method'], true)
                || array_intersect(explode('.', $name), ['__proto__', 'constructor', 'prototype'])) {
                return null;
            }

            $allowed[$name] = true;
            $value = $input[$name] ?? null;
            if (! empty($field['required']) && blank($value)) {
                return null;
            }

            if (! in_array($type, ['text', 'textarea', 'email', 'date', 'number', 'rating', 'select', 'file'], true)) {
                return null;
            }
            if ($value === null || $value === '') {
                if ($type !== 'file' && array_key_exists($name, $input)) {
                    $values[$name] = null;
                }
                continue;
            }
            if ($type === 'file') {
                if ($page->upstream_method !== 'POST' || ! $value instanceof UploadedFile) {
                    return null;
                }
                $files[$name] = self::attachment($value);
                if ($files[$name] === null) {
                    return null;
                }
                continue;
            }
            $values[$name] = self::scalar($type, $value, $field['options'] ?? []);
            if ($values[$name] === null) {
                return null;
            }
        }

        return array_diff_key($input, $allowed) === [] ? new self($values, $files) : null;
    }

    private static function scalar(string $type, mixed $value, mixed $options): string|int|float|null
    {
        if (is_string($value) && strlen($value) > 65536) {
            return null;
        }
        if ($type === 'text' || $type === 'textarea') {
            return is_string($value) ? SubmissionText::field($value, $type === 'textarea') : null;
        }

        $valid = match ($type) {
            'email', 'date' => is_string($value) && SubmissionText::plain($value) && validator(['value' => $value], [
                'value' => ['required', $type === 'email' ? 'email' : 'date_format:Y-m-d'],
            ])->passes(),
            'number' => is_numeric($value) && is_finite((float) $value) && ! preg_match('/\s/', (string) $value),
            'rating' => in_array($value, [1, 2, 3, 4, 5, '1', '2', '3', '4', '5'], true),
            'select' => self::isChoice($value, $options) && SubmissionText::plain((string) $value),
        };

        return $valid ? $value : null;
    }

    /** Validate metadata only. Never inspect or decode the bytes of an upload. */
    private static function attachment(UploadedFile $file): ?array
    {
        $name = $file->getClientOriginalName();
        if (! $file->isValid() || $file->getSize() > 5 * 1024 * 1024 || $file->getClientOriginalPath() !== $name) {
            return null;
        }

        $outboundName = AttachmentName::forTransport($name);

        return $outboundName === null ? null : ['path' => $file->getPathname(), 'name' => $outboundName];
    }

    private static function isChoice(mixed $value, mixed $options): bool
    {
        if (! is_array($options) || (! is_string($value) && ! is_int($value))) {
            return false;
        }

        foreach ($options as $option) {
            $choice = is_array($option) ? ($option['value'] ?? null) : $option;
            if ((is_string($choice) || is_int($choice)) && (string) $choice === (string) $value) {
                return true;
            }
        }

        return false;
    }
}
