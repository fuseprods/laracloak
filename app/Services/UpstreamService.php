<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\Credential;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\LazyOpenStream;

class UpstreamService
{
    public function __construct(private UpstreamDestination $destination) {}

    /**
     * Execute a request to the upstream service.
     *
     * @param string $url Full destination URL
     * @param string $method HTTP Method (GET, POST)
     * @param PageSubmission|null $submission Validated page data, absent for diagnostics
     * @param Credential|null $credential Optional authentication credential
     * @return \Illuminate\Http\Client\Response
     * @throws Exception
     */
    public function call(
        string $url,
        string $method = 'POST',
        ?PageSubmission $submission = null,
        ?Credential $credential = null,
    ): \Illuminate\Http\Client\Response {
        $target = $this->destination->connection($url, $credential);

        try {
            // 3. Prepare Request
            $request = Http::withHeaders([
                'User-Agent' => 'Laravel-Secure-Proxy',
                'Accept' => '*/*', // Accept anything
            ])->setHandler(UpstreamBody::limit(new CurlHandler))
                ->withoutRedirecting()
                ->withOptions([
                    'verify' => true,
                    'proxy' => '',
                    'on_headers' => UpstreamBody::checkLength(...),
                    'progress' => static fn ($total, $received) => $total > UpstreamBody::MAX_BYTES
                        || $received > UpstreamBody::MAX_BYTES,
                    'curl' => [
                        CURLOPT_RESOLVE => $target['resolve'],
                        CURLOPT_FRESH_CONNECT => true,
                        CURLOPT_FORBID_REUSE => true,
                    ],
                ])->connectTimeout(5)->timeout(30);

            // 4. Apply Authentication
            if ($credential) {
                switch ($credential->type) {
                    case 'basic':
                        $request->withBasicAuth($credential->auth_key, $credential->auth_value);
                        break;
                    case 'header':
                        if (in_array(strtolower($credential->auth_key ?? ''), [
                            '', 'host', 'connection', 'content-length', 'transfer-encoding', 'proxy-authorization',
                        ], true)) {
                            throw new Exception('Invalid upstream credential header');
                        }

                        $request->withHeaders([$credential->auth_key => $credential->auth_value]);
                        break;
                    case 'jwt':
                        if (isset($credential->settings['mode']) && $credential->settings['mode'] === 'generation') {
                            $key = $credential->auth_value;
                            $alg = $credential->settings['alg'] ?? 'HS256';
                            $payload = [
                                'iss' => config('app.url'),
                                'iat' => time(),
                                'exp' => time() + 60,
                            ];

                            if (isset($credential->settings['claims']) && is_array($credential->settings['claims'])) {
                                $payload = array_merge($payload, $credential->settings['claims']);
                            }

                            $jwt = \Firebase\JWT\JWT::encode($payload, $key, $alg);
                            $request->withToken($jwt);
                        } else {
                            $request->withToken($credential->auth_value);
                        }
                        break;
                }
            }

            // The transport streams attachments without parsing them or trusting client MIME headers.
            $data = $submission->fields ?? [];
            foreach ($submission->files ?? [] as $key => $file) {
                $request->attach($key, new LazyOpenStream($file['path'], 'rb'), $file['name'], [
                    // Both parameters are validated. Guzzle otherwise substitutes the temp name for "0".
                    'Content-Disposition' => sprintf('form-data; name="%s"; filename="%s"', $key, $file['name']),
                    'Content-Type' => 'application/octet-stream',
                ]);
            }

            // 5. Execute
            $response = match (strtoupper($method)) {
                'GET' => $request->get($target['url'], $data),
                'POST' => $request->post($target['url'], $data),
                default => throw new Exception("Method not allowed"),
            };

            // Require a bounded body before any caller reads or parses it.
            $message = $response->toPsrResponse();
            UpstreamBody::checkLength($message);
            $size = $message->getBody()->getSize();
            if ($size === null || $size > UpstreamBody::MAX_BYTES) {
                throw new \LengthException('Invalid upstream response size');
            }

            if (! $response->successful()) {
                Log::error('Upstream Error', [
                    'status' => $response->status(),
                ]);

                throw new Exception("Upstream service unavailable");
            }

            // 7. Return Full Response
            return $response;

        } catch (Exception $e) {
            Log::warning('Upstream request failed', ['exception_class' => $e::class]);
            throw new Exception('Upstream service unavailable');
        }
    }
}
