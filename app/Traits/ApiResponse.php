<?php

namespace App\Traits;

trait ApiResponse
{
    /**
     * Format response sukses (200, 201, dll)
     */
    public function successResponse($data = null, string $message = 'Success', int $code = 200, $meta = null)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'meta'    => $meta,
        ], $code);
    }

    /**
     * Format response error (400, 401, 403, 404, 500)
     */
    public function errorResponse(string $errorCode, string $message, int $code = 400, $details = null)
    {
        return response()->json([
            'success' => false,
            'error'   => [
                'code'    => $errorCode,
                'message' => $message,
                'details' => $details,
            ]
        ], $code);
    }
}