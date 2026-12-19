<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LinkAuthorizationService;
use App\Services\IslamicCalendarService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Controller untuk System Rules Hermes AI Agent.
 *
 * Menyediakan endpoint yang digunakan oleh Hermes (chatbot WA) untuk:
 * 1. Mengecek otorisasi link berdasarkan role user
 * 2. Mendapatkan reminder hari raya Islam
 */
class HermesSystemController extends Controller
{
    protected LinkAuthorizationService $linkAuthService;
    protected IslamicCalendarService $calendarService;

    public function __construct(
        LinkAuthorizationService $linkAuthService,
        IslamicCalendarService $calendarService
    ) {
        $this->linkAuthService = $linkAuthService;
        $this->calendarService = $calendarService;
    }

    /**
     * Endpoint: Cek apakah user berhak menerima link.
     *
     * Hermes WAJIB memanggil endpoint ini sebelum mengirim link apapun
     * (magic link, PDF export, dsb) ke user WhatsApp.
     *
     * POST /api/v1/hermes/check-link-access
     *
     * @param  Request  $request  { "kontak": "08xxx" }
     * @return JsonResponse
     */
    public function checkLinkAccess(Request $request): JsonResponse
    {
        $request->validate([
            'kontak' => 'required|string|min:9|max:20',
        ]);

        $result = $this->linkAuthService->canAccessLink($request->kontak);

        // Sertakan reminder hari raya jika ada
        $reminder = $this->calendarService->getReminder();

        $response = [
            'status'     => $result['authorized'] ? 'success' : 'error',
            'authorized' => $result['authorized'],
            'role'       => $result['role'],
            'message'    => $result['message'],
            'wa_reply'   => $result['wa_reply'],
        ];

        if ($result['user']) {
            $response['user'] = [
                'id'   => $result['user']->id,
                'nama' => $result['user']->nama,
                'role' => $result['user']->role,
            ];
        }

        if ($reminder) {
            $response['islamic_reminder'] = $reminder;
        }

        $httpStatus = $result['authorized'] ? 200 : 403;

        // Jika user tidak ditemukan, return 404
        if (!$result['user']) {
            $httpStatus = 404;
        }

        // Jika user non-aktif
        if ($result['user'] && !$result['user']->isAktif()) {
            $httpStatus = 403;
        }

        return response()->json($response, $httpStatus);
    }

    /**
     * Endpoint: Dapatkan reminder hari raya Islam hari ini.
     *
     * GET /api/v1/hermes/islamic-reminder
     * Query Params: ?ignore_time=1 (opsional, untuk bypass filter jam saat testing)
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function getIslamicReminder(Request $request): JsonResponse
    {
        $ignoreTime = $request->boolean('ignore_time');
        $reminder = $this->calendarService->getReminder(null, $ignoreTime);
        $upcoming = $this->calendarService->getUpcomingHolidays(30);

        return response()->json([
            'status'       => 'success',
            'has_reminder' => $reminder !== null,
            'reminder'     => $reminder,
            'upcoming'     => $upcoming,
            'wa_reply'     => $reminder ? $reminder['message'] : null,
        ], 200);
    }
}
