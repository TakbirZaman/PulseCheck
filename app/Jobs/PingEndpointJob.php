<?php

namespace App\Jobs;

use App\Models\Endpoint;
use App\Models\PingLog;
use App\Notifications\EndpointDownAlert;
use App\Support\PublicUrlValidator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Throwable;

class PingEndpointJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Endpoint $endpoint;

    public function __construct(Endpoint $endpoint)
    {
        $this->endpoint = $endpoint;
    }

    public function handle(): void
    {
        $startTime = microtime(true);
        $statusCode = null;
        $isSuccess = false;
        $errorMessage = null;

        try {
            // Revalidate at execution time; the DNS answer may have changed since creation.
            PublicUrlValidator::assertSafe($this->endpoint->url);

            $response = Http::timeout(min((int) $this->endpoint->timeout, 30))
                ->connectTimeout(5)
                ->withOptions([
                    'allow_redirects' => false,
                    'verify' => true,
                ])
                ->send($this->endpoint->method, $this->endpoint->url);

            $statusCode = $response->status();
            $isSuccess = $statusCode === (int) $this->endpoint->expected_status_code;
        } catch (Throwable $exception) {
            $errorMessage = mb_substr($exception->getMessage(), 0, 1000);
        }

        $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);

        PingLog::create([
            'endpoint_id' => $this->endpoint->id,
            'status_code' => $statusCode,
            'response_time_ms' => $responseTimeMs,
            'is_success' => $isSuccess,
            'error_message' => $errorMessage,
            'pinged_at' => now(),
        ]);

        $this->endpoint->update(['last_pinged_at' => now()]);

        if (!$isSuccess && $this->endpoint->user) {
            try {
                $this->endpoint->user->notify(
                    new EndpointDownAlert($this->endpoint, $statusCode, $errorMessage)
                );
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
