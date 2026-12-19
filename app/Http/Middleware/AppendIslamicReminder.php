<?php

namespace App\Http\Middleware;

use App\Services\IslamicCalendarService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware: Auto-inject `islamic_reminder` ke setiap JSON response
 * pada route group Hermes (/api/v1/hermes/*).
 *
 * ATURAN SISTEM: Selalu cek tanggal sistem saat ini dan berikan
 * pengingat otomatis setiap kali mendekati hari raya Islam.
 *
 * Reminder hanya ditambahkan jika:
 * - Response berformat JSON
 * - Ada hari raya yang mendekati (H-7, H-3, H-1, H-0)
 *
 * Jika tidak ada reminder, field tidak ditambahkan ke response.
 */
class AppendIslamicReminder
{
    protected IslamicCalendarService $calendarService;

    public function __construct(IslamicCalendarService $calendarService)
    {
        $this->calendarService = $calendarService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hanya proses JSON response
        if (!$this->isJsonResponse($response)) {
            return $response;
        }

        $reminder = $this->calendarService->getReminder();

        // Hanya tambahkan field jika ada reminder
        if ($reminder === null) {
            return $response;
        }

        // Decode JSON content, append reminder, re-encode
        $data = json_decode($response->getContent(), true);

        if (is_array($data)) {
            $data['islamic_reminder'] = $reminder;
            $response->setContent(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return $response;
    }

    /**
     * Cek apakah response berformat JSON.
     *
     * @param  Response  $response
     * @return bool
     */
    protected function isJsonResponse(Response $response): bool
    {
        $contentType = $response->headers->get('Content-Type', '');

        return str_contains($contentType, 'application/json');
    }
}
