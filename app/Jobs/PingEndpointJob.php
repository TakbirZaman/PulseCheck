<?php

namespace App\Jobs;

use App\Models\Endpoint;
use App\Models\PingLog;
use App\Notifications\EndpointDownAlert;
use App\Support\EndpointUrlPolicy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Throwable;

class PingEndpointJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Endpoint $endpoint;

    public function __construct(Endpoint $endpoint)
    {
        $this->endpoint = $endpoint;
    }

    public function handle()
    {
        $endpoint = Endpoint::with('user')->find($this->endpoint->id);
        if (!$endpoint || !$endpoint->is_active) return;
        $this->endpoint = $endpoint;

        $startTime = microtime(true);
        $statusCode = null;
        $isSuccess = false;
        $errorMessage = null;

        try {
            if (!extension_loaded('curl') || !defined('CURLOPT_RESOLVE')) {
                throw new \RuntimeException('Secure DNS-pinned HTTP monitoring requires the PHP cURL extension.');
            }

            // Resolve and validate again in the worker to prevent DNS rebinding
            // between endpoint creation and execution. Pin cURL to the checked IP.
            $target = EndpointUrlPolicy::resolvePublicAddress($endpoint->url);
            $resolved = str_contains($target['ip'], ':')
                ? $target['host'] . ':' . $target['port'] . ':[' . $target['ip'] . ']'
                : $target['host'] . ':' . $target['port'] . ':' . $target['ip'];

            $response = Http::connectTimeout(5)
                ->timeout(min(max((int) $endpoint->timeout, 1), 30))
                ->withOptions([
                    'allow_redirects' => false,\n                    'proxy' => '',
                    'curl' => [CURLOPT_RESOLVE => [$resolved]],
                ])
                ->send($endpoint->method, $endpoint->url);

            $statusCode = $response->status();
            $isSuccess = $statusCode === (int) $endpoint->expected_status_code;
        } catch (Throwable $exception) {
            $errorMessage = mb_substr($exception->getMessage(), 0, 250);
        }

        $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
        PingLog::create([
            'endpoint_id' => $endpoint->id,
            'status_code' => $statusCode,
            'response_time_ms' => $responseTimeMs,
            'is_success' => $isSuccess,
            'error_message' => $errorMessage,
            'pinged_at' => now(),
        ]);

        $endpoint->update(['last_pinged_at' => now()]);

        if (!$isSuccess && $endpoint->user) {
            try {
                Notification::send(
                    [$endpoint->user],
                    new EndpointDownAlert($endpoint, $statusCode, $errorMessage)
                );
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
