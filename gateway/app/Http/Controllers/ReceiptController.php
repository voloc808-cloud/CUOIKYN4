<?php

namespace App\Http\Controllers;

use App\Clients\PrescriptionClient;
use App\Exceptions\ServiceApiException;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceUnavailableException;

final class ReceiptController extends Controller
{
    public function __construct(private readonly PrescriptionClient $prescriptions)
    {
    }

    public function show(Request $request, int $prescriptionId)
    {
        try {
            $receipt = $this->prescriptions->receipt((string) $request->session()->get('pims_token'), $prescriptionId);

            return view('receipts.show', compact('receipt'));
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
