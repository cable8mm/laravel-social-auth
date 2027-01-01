<?php

declare(strict_types=1);

namespace Workbench\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Workbench\App\Models\User;

/**
 * Keeps what a provider sent to the webhook routes and what came of it, for /playground.
 */
class RecordNotification
{
    public function handle(Request $request, Closure $next): Response
    {
        $users = User::query()->count();
        $response = $next($request);

        // Only to show it. The package checks the signature, and its answer is the status.
        $payload = json_decode((string) base64_decode(strtr(explode('.', $request->getContent())[1] ?? '', '-_', '+/')), true);
        $events = is_array($payload['events'] ?? null) ? $payload['events'] : [];

        Cache::store('file')->forever('workbench_notifications', array_slice([[
            'time' => now('Asia/Seoul')->toDateTimeString(),
            'path' => $request->path(),
            'events' => array_map(
                fn (string $type, mixed $event): string => basename($type).(isset($event['reason']) ? " ({$event['reason']})" : ''),
                array_keys($events),
                $events,
            ),
            'status' => $response->getStatusCode(),
            'deleted' => $users - User::query()->count(),
        ], ...self::received()], 0, 20));

        return $response;
    }

    /**
     * @return list<array{time: string, path: string, events: list<string>, status: int, deleted: int}> The last one first.
     */
    public static function received(): array
    {
        return Cache::store('file')->get('workbench_notifications', []);
    }
}
