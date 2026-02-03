<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ForwarderController extends Controller
{
    /**
     * Forward any request to the target server.
     *
     * @param Request $request
     * @param string $path
     * @return \Illuminate\Http\Response
     */
    public function forward(Request $request, string $path = '')
    {
        $targetBaseUrl = config('forwarder.target_url');

        if (empty($targetBaseUrl)) {
            return response()->json([
                'error' => 'Target URL is not configured',
                'message' => 'Please set FORWARDER_TARGET_URL in your .env file'
            ], 500);
        }

        $targetUrl = rtrim($targetBaseUrl, '/') . '/' . ltrim($path, '/');

        // Include query string if present
        if ($request->getQueryString()) {
            $targetUrl .= '?' . $request->getQueryString();
        }

        $method = strtolower($request->method());

        // Get headers to forward (filter out host and some internal headers)
        $headersToForward = $this->getForwardableHeaders($request);

        // Log the forwarding attempt
        Log::info('Forwarding request', [
            'method' => $method,
            'target_url' => $targetUrl,
            'original_ip' => $request->ip(),
        ]);

        try {
            $httpClient = Http::withHeaders($headersToForward)
                ->timeout(config('forwarder.timeout', 30))
                ->connectTimeout(config('forwarder.connect_timeout', 10));

            // Add retry logic if configured
            if (config('forwarder.retry_times', 0) > 0) {
                $httpClient = $httpClient->retry(
                    config('forwarder.retry_times', 3),
                    config('forwarder.retry_delay', 100)
                );
            }

            // Forward the request based on method
            $response = match ($method) {
                'get' => $httpClient->get($targetUrl),
                'post' => $httpClient->withBody(
                    $request->getContent(),
                    $request->header('Content-Type', 'application/json')
                )->post($targetUrl),
                'put' => $httpClient->withBody(
                    $request->getContent(),
                    $request->header('Content-Type', 'application/json')
                )->put($targetUrl),
                'patch' => $httpClient->withBody(
                    $request->getContent(),
                    $request->header('Content-Type', 'application/json')
                )->patch($targetUrl),
                'delete' => $httpClient->delete($targetUrl),
                'head' => $httpClient->head($targetUrl),
                'options' => $httpClient->send('OPTIONS', $targetUrl),
                default => throw new \Exception("Unsupported HTTP method: {$method}")
            };

            // Log successful response
            Log::info('Response received', [
                'status' => $response->status(),
                'target_url' => $targetUrl,
            ]);

            // Build response with original headers from target server
            $responseHeaders = $this->getForwardableResponseHeaders($response->headers());

            return response($response->body(), $response->status())
                ->withHeaders($responseHeaders);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Connection failed to target server', [
                'target_url' => $targetUrl,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Connection failed',
                'message' => 'Could not connect to target server',
                'details' => config('app.debug') ? $e->getMessage() : null,
            ], 502);

        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('Request failed', [
                'target_url' => $targetUrl,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Request failed',
                'message' => 'The target server returned an error',
                'details' => config('app.debug') ? $e->getMessage() : null,
            ], $e->response?->status() ?? 500);

        } catch (\Exception $e) {
            Log::error('Forwarding error', [
                'target_url' => $targetUrl,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Forwarding error',
                'message' => 'An unexpected error occurred',
                'details' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get headers that should be forwarded to the target server.
     *
     * @param Request $request
     * @return array
     */
    protected function getForwardableHeaders(Request $request): array
    {
        $excludedHeaders = [
            'host',
            'connection',
            'content-length',
            'transfer-encoding',
            'upgrade',
            'proxy-connection',
            'proxy-authenticate',
            'proxy-authorization',
            'te',
            'trailer',
        ];

        $headers = [];

        foreach ($request->headers->all() as $key => $values) {
            $lowerKey = strtolower($key);

            if (!in_array($lowerKey, $excludedHeaders)) {
                $headers[$key] = $values[0] ?? '';
            }
        }

        // Add X-Forwarded headers
        $headers['X-Forwarded-For'] = $request->ip();
        $headers['X-Forwarded-Host'] = $request->getHost();
        $headers['X-Forwarded-Proto'] = $request->getScheme();
        $headers['X-Real-IP'] = $request->ip();

        return $headers;
    }

    /**
     * Get response headers that should be forwarded back to the client.
     *
     * @param array $headers
     * @return array
     */
    protected function getForwardableResponseHeaders(array $headers): array
    {
        $excludedHeaders = [
            'transfer-encoding',
            'connection',
            'keep-alive',
            'proxy-authenticate',
            'proxy-authorization',
            'te',
            'trailer',
            'upgrade',
        ];

        $forwardableHeaders = [];

        foreach ($headers as $key => $values) {
            $lowerKey = strtolower($key);

            if (!in_array($lowerKey, $excludedHeaders)) {
                $forwardableHeaders[$key] = is_array($values) ? ($values[0] ?? '') : $values;
            }
        }

        return $forwardableHeaders;
    }

    /**
     * Health check endpoint.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function health()
    {
        $targetUrl = config('forwarder.target_url');
        $targetHealthy = false;
        $targetError = null;

        if ($targetUrl) {
            try {
                $response = Http::timeout(5)->get(rtrim($targetUrl, '/'));
                $targetHealthy = $response->successful() || $response->status() < 500;
            } catch (\Exception $e) {
                $targetError = $e->getMessage();
            }
        }

        return response()->json([
            'status' => 'ok',
            'forwarder' => 'healthy',
            'target' => [
                'url' => $targetUrl ? parse_url($targetUrl, PHP_URL_HOST) : null,
                'configured' => !empty($targetUrl),
                'reachable' => $targetHealthy,
                'error' => config('app.debug') ? $targetError : null,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
