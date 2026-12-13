<?php

use App\Services\UpstreamDns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

// Test entry point outside public/. Production routes and providers are unchanged.
$root = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$asset = realpath($root.'/public/'.rawurldecode($path));
if ($path !== '/' && $asset && is_file($asset)
    && str_starts_with($asset, realpath($root.'/public').DIRECTORY_SEPARATOR)
    && strtolower(pathinfo($asset, PATHINFO_EXTENSION)) !== 'php') {
    return false;
}
$app = require __DIR__.'/boot.php';
Http::preventStrayRequests();
Http::fake([
    'https://service.example.test/dashboard*' => Http::response([
        'qc' => ['total' => 128, 'empty' => [], 'series' => [['name' => 'Monday', 'value' => 28], ['name' => 'Tuesday', 'value' => 42]]],
    ]),
    'https://service.example.test/form*' => static fn ($request) => Http::response([
        'message' => $request->isMultipart()
            ? collect($request->data())->firstWhere('name', 'attachment')['filename'] ?? 'Inspection received.'
            : ($request['notes'] ?? 'Inspection received.'),
    ]),
    'https://service.example.test/oversize' => Http::response('fixture', 200, ['Content-Length' => '5242881']),
]);
$app->instance(UpstreamDns::class, new class extends UpstreamDns
{
    public function addresses(string $host): array
    {
        return ['8.8.8.8'];
    }
});
$app->handleRequest(Request::capture());
