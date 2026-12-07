<?php

namespace App\Services;

class UpstreamDns
{
    /** @return list<string> */
    public function addresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        return array_values(array_filter(array_map(
            static fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? null,
            $records ?: [],
        )));
    }
}
