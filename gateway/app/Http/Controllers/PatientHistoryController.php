<?php

namespace App\Http\Controllers;

use App\Clients\PrescriptionClient;
use App\Exceptions\ServiceApiException;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceUnavailableException;

final class PatientHistoryController extends Controller
{
    public function __construct(private readonly PrescriptionClient $prescriptions)
    {
    }

    public function show(Request $request, int $patientId)
    {
        try {
            $history = $this->prescriptions->patientHistory((string) $request->session()->get('pims_token'), $patientId);

            return view('patients.history', compact('history'));
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
