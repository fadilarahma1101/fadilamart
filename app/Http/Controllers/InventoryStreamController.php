<?php

namespace App\Http\Controllers;

use App\Services\InventorySnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyediakan endpoint snapshot JSON dan Server-Sent Events (SSE) untuk dashboard real-time.
 */
class InventoryStreamController extends Controller
{
    public function __construct(private readonly InventorySnapshotService $snapshotService)
    {
    }

    public function snapshot(): JsonResponse
    {
        return response()->json($this->snapshotService->snapshot());
    }

    public function stream(Request $request): StreamedResponse
    {
        // Lepas kunci sesi agar request lain dari tab browser yang sama tidak terblokir selama SSE berjalan.
        if ($request->hasSession()) {
            $request->session()->save();
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $initialSignature = $this->snapshotService->signature();
        $maxSeconds = (int) $request->integer('duration', 25);
        $maxSeconds = max(1, min($maxSeconds, 30));

        return response()->stream(function () use ($initialSignature, $maxSeconds) {
            @set_time_limit($maxSeconds + 5);

            $lastSignature = $initialSignature;
            $this->emitEvent('inventory-updated', $this->snapshotService->snapshot());

            $startedAt = time();
            $tick = 0;

            while (! connection_aborted() && (time() - $startedAt) < $maxSeconds) {
                sleep(2);
                $tick++;

                $currentSignature = $this->snapshotService->signature();
                if ($currentSignature !== $lastSignature) {
                    $lastSignature = $currentSignature;
                    $this->emitEvent('inventory-updated', $this->snapshotService->snapshot());
                } elseif ($tick % 5 === 0) {
                    echo ": heartbeat\n\n";
                    $this->flushOutput();
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function emitEvent(string $event, array $payload): void
    {
        echo "event: {$event}\n";
        echo 'data: '.json_encode($payload, JSON_UNESCAPED_UNICODE)."\n\n";
        $this->flushOutput();
    }

    private function flushOutput(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }
}
