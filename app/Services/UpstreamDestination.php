<?php

namespace App\Services;

use App\Models\Credential;
use GuzzleHttp\Psr7\Uri;
use Symfony\Component\HttpFoundation\IpUtils;

class UpstreamDestination
{
    public function __construct(private UpstreamDns $dns) {}

    public function canonical(string $url, ?Credential $credential = null): string
    {
        $parts = parse_url($url);

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! $parts
            || ! isset($parts['host'], $parts['scheme'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || ($parts['port'] ?? 443) < 1
            || str_contains($url, '\\') || preg_match('/[\x00-\x20\x7f]/', $url)) {
            throw new \DomainException('Invalid destination configuration');
        }

        $uri = new Uri($url);
        $host = strtolower($uri->getHost());
        $ip = trim($host, '[]');
        if (! filter_var($ip, FILTER_VALIDATE_IP)
            && (! str_contains($host, '.') || str_ends_with($host, '.')
                || ! preg_match('/\.[a-z][a-z0-9-]*$/D', $host)
                || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
            throw new \DomainException('Invalid destination configuration');
        }

        $origin = $uri->getScheme().'://'.$uri->getAuthority();
        $private = $this->privateRanges($origin);
        if (! in_array($uri->getScheme(), ['http', 'https'], true)
            || ($uri->getScheme() === 'http' && ($credential || $private === []))
            || ($credential && (! $credential->isAvailable() || ! $credential->isDomainAllowed((string) $uri)))) {
            throw new \DomainException('Destination is not permitted');
        }

        return (string) $uri->withPath($uri->getPath() ?: '/');
    }

    /** @return array{url: string, resolve: list<string>} */
    public function connection(string $url, ?Credential $credential): array
    {
        $url = $this->canonical($url, $credential);
        $uri = new Uri($url);
        $host = trim($uri->getHost(), '[]');
        $literal = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $addresses = $literal ? [$host] : $this->dns->addresses($host);
        $ranges = $this->privateRanges($uri->getScheme().'://'.$uri->getAuthority());

        if ($addresses === []) {
            throw new \DomainException('Destination could not be resolved');
        }

        foreach ($addresses as $address) {
            $allowed = $ranges === []
                ? filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false
                    && ! IpUtils::checkIp($address, ['::ffff:0:0/96', '64:ff9b::/96', '64:ff9b:1::/48', '2002::/16'])
                : IpUtils::checkIp($address, ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7'])
                    && IpUtils::checkIp($address, $ranges);

            if (! $allowed) {
                throw new \DomainException('Destination is not permitted');
            }
        }

        $port = $uri->getPort() ?? ($uri->getScheme() === 'https' ? 443 : 80);
        $address = str_contains($addresses[0], ':') ? '['.$addresses[0].']' : $addresses[0];

        return ['url' => $url, 'resolve' => $literal ? [] : ["$host:$port:$address"]];
    }

    /** @return list<string> */
    private function privateRanges(string $origin): array
    {
        $origins = config('services.upstream.private_origins', []);
        $ranges = is_array($origins) ? ($origins[$origin] ?? []) : [];

        return is_array($ranges) ? array_values(array_filter($ranges, 'is_string')) : [];
    }
}
