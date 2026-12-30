<?php

namespace App\Http\Controllers;

use App\Services\PatientHistoryService;
use Illuminate\Http\Request;
use Pims\Common\Http\ApiResponse;

final class PatientHistoryController extends Controller
{
    public function __construct(private readonly PatientHistoryService $history)
    {
    }

    public function show(int $patientId, Request $request)
    {
        $user = $request->attributes->get('auth_user');

        return ApiResponse::success($this->history->history(
            $patientId,
            (int) $user->id,
            (string) $request->bearerToken()
        ));
    }
}
