<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Traits\ApiResponseTrait;
use App\Services\FaqService;

class WhatsappController extends Controller
{
    use ApiResponseTrait;

    /**
     * Webhook for inbound WhatsApp messages (FR-WA-02).
     * Jika pesan berisi pertanyaan, langsung dijawab oleh FaqService.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function parseInbound(Request $request): JsonResponse
    {
        $question = $request->input('question')
            ?? $request->input('message')
            ?? $request->input('text')
            ?? '';
        $kontak = $request->input('kontak') ?? $request->input('from') ?? $request->input('nomor_wa');

        if (trim($question) !== '') {
            $faq = app(FaqService::class);
            $result = $faq->answer($question, $kontak);

            return $this->successResponse(array_merge([
                'handled' => true,
                'intent' => $result['intent'],
                'reply_text' => $result['reply'],
            ], $result['data'] ?? []), 'Inbound message parsed successfully.');
        }

        return $this->successResponse([
            'handled' => true,
            'reply_text' => 'Pesan Anda telah diterima.'
        ], 'Inbound message parsed successfully.');
    }
    /**
     * FR-WA-02: Layanan Tanya Jawab Otomatis.
     * Menjawab pertanyaan umum jemaah (jadwal ibadah, rekening,
     * status kurban, kuitansi, saldo kas) dengan data nyata.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function faqReply(Request $request): JsonResponse
    {
        $question = $request->input('question')
            ?? $request->input('message')
            ?? $request->input('text')
            ?? $request->input('pesan')
            ?? '';
        $kontak = $request->input('kontak') ?? $request->input('from') ?? $request->input('nomor_wa');

        if (trim($question) === '') {
            return $this->errorResponse(
                'Pertanyaan tidak boleh kosong. Kirim pada field "question".',
                422
            );
        }

        $faq = app(FaqService::class);
        $result = $faq->answer($question, $kontak);

        // FR-WA-06: sinyal tambahan (mis. `obrolan_santai`, `panduan_bot`)
        // diratakan ke level `data` supaya mudah dibaca bot.
        return $this->successResponse(array_merge([
            'intent' => $result['intent'],
            'reply_text' => $result['reply'],
        ], $result['data'] ?? []), 'FAQ answered successfully.');
    }
}
