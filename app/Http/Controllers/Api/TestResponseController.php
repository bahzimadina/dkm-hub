<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class TestResponseController extends BaseApiController
{
    /**
     * Demonstrate standard success response.
     *
     * @return JsonResponse
     */
    public function testSuccess(): JsonResponse
    {
        $data = [
            'app_name' => 'DKM Hub',
            'version' => '1.0.0',
            'environment' => app()->environment(),
            'scope' => 'Authentication & Base API Response'
        ];

        return $this->successResponse($data, 'API success response demonstrated successfully.');
    }

    /**
     * Demonstrate standard error response.
     *
     * @return JsonResponse
     */
    public function testError(): JsonResponse
    {
        $validationErrors = [
            'email' => ['The email field is required.'],
            'password' => ['The password must be at least 8 characters.']
        ];

        return $this->errorResponse(
            'Validation failed.',
            422,
            $validationErrors
        );
    }
}
