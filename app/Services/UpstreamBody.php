<?php

namespace App\Services;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Stream;
use GuzzleHttp\Psr7\Utils;
use LengthException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Limit decoded chunks as cURL writes them, even without a Content-Length. */
final class UpstreamBody extends Stream
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct()
    {
        parent::__construct(Utils::tryFopen('php://temp', 'w+b'));
    }

    public static function limit(callable $transport): Closure
    {
        return static function (
            #[\SensitiveParameter] RequestInterface $request,
            #[\SensitiveParameter] array $options,
        ) use ($transport): PromiseInterface {
            $options['sink'] = new self();

            return $transport($request, $options);
        };
    }

    public function write(string $string): int
    {
        if (strlen($string) > self::MAX_BYTES - $this->tell()) {
            throw new LengthException('Upstream response too large');
        }

        return parent::write($string);
    }

    public static function checkLength(ResponseInterface $response): void
    {
        foreach ($response->getHeader('Content-Length') as $length) {
            if (! ctype_digit($length) || (int) $length > self::MAX_BYTES) {
                throw new LengthException('Invalid upstream response length');
            }
        }
    }
}
