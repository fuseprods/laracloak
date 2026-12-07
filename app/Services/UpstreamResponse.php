<?php

namespace App\Services;

final class UpstreamResponse
{
    public static function filter(mixed $data, array $customFilters = []): mixed
    {
        $keys = array_merge(['headers', 'webhookUrl', 'executionMode', 'stack', 'debug', 'request'], $customFilters);
        $keys = array_map('strtolower', array_filter($keys, 'is_string'));

        return self::removeKeys($data, $keys);
    }

    private static function removeKeys(mixed $data, array $keys): mixed
    {
        if (! is_array($data) && ! $data instanceof \stdClass) {
            return $data;
        }

        $object = $data instanceof \stdClass;
        $data = (array) $data;
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $keys, true)) {
                unset($data[$key]);
            } else {
                $data[$key] = self::removeKeys($value, $keys);
            }
        }

        return $object ? (object) $data : $data;
    }
}
