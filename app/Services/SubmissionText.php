<?php

namespace App\Services;

use Normalizer;

final class SubmissionText
{
    private const INLINE = ['b', 'strong', 'i', 'em', 'u', 's', 'span', 'small', 'code', 'sub', 'sup', 'a'];
    private const BLOCK = ['p', 'div', 'li', 'ol', 'ul', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    public static function field(string $value, bool $multiline): ?string
    {
        if (! mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
            return null;
        }

        $value = str_replace(["\r\n", "\r"], "\n", $value);
        if (! $multiline && strpbrk($value, "\n\t") !== false) {
            return null;
        }

        if (str_contains($value, '<')) {
            $value = self::formattingToText($value);
            if ($value === null) {
                return null;
            }
            if (! $multiline) {
                $value = str_replace("\n", ' ', $value);
            }
        }

        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = Normalizer::normalize(str_replace("\u{00a0}", ' ', $value));
        if ($value === false || trim($value) === '' || ! self::plain($value, $multiline)) {
            return null;
        }

        return trim($value);
    }

    public static function plain(string $text, bool $multiline = false): bool
    {
        if (! $multiline && strpbrk($text, "\r\n\t") !== false) {
            return false;
        }

        // A dollar sign may introduce an amount, but not a variable or expression.
        if (preg_match('/\$(?=[^0-9 ,.])/', $text)) {
            return false;
        }

        return preg_match('/[^\pL\pM\pN\p{Pd}\p{So}\p{Sc} .,:!?¡¿…()@#%+\/_&\'"’“”\n\t]/u', $text) === 0;
    }

    private static function formattingToText(string $value): ?string
    {
        // Accept a small, balanced formatting vocabulary. Never let an HTML parser repair missing tags.
        $parts = preg_split('/(<[^<>]*>)/', $value, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return null;
        }

        $text = '';
        $stack = [];
        foreach ($parts as $part) {
            if ($part[0] !== '<') {
                $text .= $part;
                continue;
            }

            if (preg_match('~\A<br\s*/?>\z~i', $part)) {
                $text .= "\n";
                continue;
            }
            if (preg_match('~\A</([a-z0-9]+)\s*>\z~i', $part, $match)) {
                $tag = strtolower($match[1]);
                if (array_pop($stack) !== $tag) {
                    return null;
                }
            } elseif (preg_match('~\A<([a-z0-9]+)(?:\s+(?:class|title|href|lang|dir)\s*=\s*(?:"[^"]*"|\'[^\']*\'))*\s*>\z~i', $part, $match)) {
                $tag = strtolower($match[1]);
                if (count($stack) >= 32 || (! in_array($tag, self::INLINE, true) && ! in_array($tag, self::BLOCK, true))) {
                    return null;
                }
                $stack[] = $tag;
            } else {
                return null;
            }

            if (in_array($tag, self::BLOCK, true) && $text !== '' && ! str_ends_with($text, "\n")) {
                $text .= "\n";
            }
        }

        return $stack === [] ? $text : null;
    }
}
