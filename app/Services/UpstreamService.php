<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\Credential;
use GuzzleHttp\Handler\CurlHandler;

class UpstreamService
{
    public function __construct(private UpstreamDestination $destination) {}

    /**
     * Execute a request to the upstream service.
     *
     * @param string $url Full destination URL
     * @param string $method HTTP Method (GET, POST)
     * @param array $data Payload for the request
     * @param Credential|null $credential Optional authentication credential
     * @return \Illuminate\Http\Client\Response
     * @throws Exception
     */
    public function call(string $url, string $method = 'POST', array $data = [], ?Credential $credential = null): \Illuminate\Http\Client\Response
    {
        $target = $this->destination->connection($url, $credential);

        try {
            // 3. Prepare Request
            $request = Http::withHeaders([
                'User-Agent' => 'Laravel-Secure-Proxy',
                'Accept' => '*/*', // Accept anything
            ])->setHandler(new CurlHandler)
                ->withoutRedirecting()
                ->withOptions([
                    'verify' => true,
                    'proxy' => '',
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

            // 4b. Detect and Attach Files
            foreach ($data as $key => $value) {
                if ($value instanceof \Illuminate\Http\UploadedFile) {
                    $request->attach(
                        $key,
                        fopen($value->getRealPath(), 'r'),
                        $value->getClientOriginalName()
                    );
                    unset($data[$key]);
                }
            }

            // 5. Execute
            $response = match (strtoupper($method)) {
                'GET' => $request->get($target['url'], $data),
                'POST' => $request->post($target['url'], $data),
                default => throw new Exception("Method not allowed"),
            };

            // 6. Handle Upstream Errors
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
