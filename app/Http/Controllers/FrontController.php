<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Page;
use App\Services\PageSubmission;
use App\Services\UpstreamService;
use App\Services\UpstreamResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class FrontController extends Controller
{
    protected UpstreamService $upstream;

    public function __construct(UpstreamService $upstream)
    {
        $this->upstream = $upstream;
    }

    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();

        // Authorization: Default Deny handled by Policy
        Gate::authorize('view', $page);

        return view('front.page', ['page' => $page]);
    }

    public function proxy(Request $request, string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();

        // Authorization: Check view permission first
        Gate::authorize('view', $page);

        $submission = PageSubmission::fromRequest($page, $request);
        if ($submission === null) {
            return response()->json([
                'error' => __('Check the submitted fields and file sizes.'),
                'code' => '422',
            ], 422)->header('Cache-Control', 'private, no-store');
        }

        try {
            $response = $this->upstream->call(
                $page->destination_url,
                $page->upstream_method,
                $submission,
                $page->credential
            );

            $contentType = strtolower(trim(explode(';', $response->header('Content-Type'), 2)[0]));
            $body = $response->body();
            $download = false;

            if ($response->status() === 204 || $response->status() === 205) {
                $contentType = 'text/plain';
            } elseif ($contentType === 'application/json' || str_ends_with($contentType, '+json')) {
                $contentType = 'application/json';
                $data = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
                $body = json_encode(UpstreamResponse::filter($data, $page->response_filters ?? []), JSON_THROW_ON_ERROR);
            } elseif (! in_array($contentType, [
                'text/plain', 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif',
                'audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/mp4', 'audio/webm',
                'video/mp4', 'video/ogg', 'video/webm', 'video/quicktime',
            ], true)) {
                $contentType = 'application/octet-stream';
                $download = true;
            }

            $resp = response($body, $response->status())
                ->header('Content-Type', $contentType)
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('Cache-Control', 'private, no-store');

            if ($download) {
                $resp->header('Content-Disposition', 'attachment; filename="upstream-response"');
            }

            if ($page->success_message) {
                $resp->header('X-Laracloak-Success', bin2hex($page->success_message)); // Hex encode to avoid header issues with non-ascii
            }
            if ($page->redirect_url && filter_var($page->redirect_url, FILTER_VALIDATE_URL)
                && in_array(parse_url($page->redirect_url, PHP_URL_SCHEME), ['http', 'https'], true)
                && parse_url($page->redirect_url, PHP_URL_USER) === null
                && ! str_contains($page->redirect_url, '\\')) {
                $resp->header('X-Laracloak-Redirect', $page->redirect_url);
            }

            return $resp;

        } catch (\Throwable $e) {
            Log::warning('Front proxy request failed', [
                'page_id' => $page->id,
                'status' => 503,
                'exception_class' => $e::class,
            ]);

            // Never expose internal upstream/debug details to front users.
            return response()->json([
                'error' => __('Service temporarily unavailable.'),
                'code' => '503',
            ], 503)->header('Cache-Control', 'private, no-store');
        }
    }

}
