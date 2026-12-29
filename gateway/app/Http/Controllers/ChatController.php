<?php

namespace App\Http\Controllers;

use App\Services\OllamaRagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ChatController extends Controller
{
    public function reply(Request $request, OllamaRagService $assistant): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'page' => ['required', 'string', 'max:80'],
        ]);

        $role = (string) $request->session()->get('pims_user.role_code', '');
        $allowedPages = [
            'dashboard' => ['ADMIN', 'DOCTOR', 'PHARMACIST', 'MEDICAL_STAFF'],
            'receptions.create' => ['MEDICAL_STAFF'],
            'receptions.queue' => ['MEDICAL_STAFF', 'DOCTOR'],
            'patients.history' => ['DOCTOR'],
            'receipts.show' => ['MEDICAL_STAFF', 'PHARMACIST'],
            'prescriptions.create' => ['DOCTOR'],
            'prescriptions.index' => ['DOCTOR'],
            'prescriptions.show' => ['DOCTOR', 'PHARMACIST'],
            'prescriptions.pending' => ['PHARMACIST'],
            'users.index' => ['ADMIN'], 'users.create' => ['ADMIN'], 'users.edit' => ['ADMIN'],
            'medicines.index' => ['PHARMACIST'], 'medicines.create' => ['PHARMACIST'], 'medicines.edit' => ['PHARMACIST'],
            'suppliers.index' => ['PHARMACIST'], 'suppliers.create' => ['PHARMACIST'], 'suppliers.edit' => ['PHARMACIST'],
            'inventory.receipts' => ['PHARMACIST'], 'inventory.receipts.create' => ['PHARMACIST'], 'inventory.receipts.show' => ['PHARMACIST'],
            'inventory.batches' => ['PHARMACIST'], 'inventory.movements' => ['PHARMACIST'],
            'inventory.disposals' => ['PHARMACIST'], 'inventory.disposals.create' => ['PHARMACIST'], 'inventory.disposals.show' => ['PHARMACIST'],
            'inventory.alerts' => ['PHARMACIST'], 'reports.index' => ['PHARMACIST'], 'reports.download' => ['PHARMACIST'],
            'profile.password' => ['ADMIN', 'DOCTOR', 'PHARMACIST', 'MEDICAL_STAFF'],
        ];
        $page = $validated['page'];
        if (!isset($allowedPages[$page]) || !in_array($role, $allowedPages[$page], true)) {
            return response()->json(['message' => 'Trang hiện tại không hợp lệ với quyền của tài khoản. Hãy tải lại trang hoặc liên hệ quản trị viên.'], 403);
        }

        try {
            return response()->json(['answer' => $assistant->reply($validated['message'], $page, $role)]);
        } catch (Throwable $exception) {
            Log::warning('PIMS assistant request failed', ['exception' => $exception::class]);

            return response()->json([
                'message' => 'Trợ lý chưa sẵn sàng. Hãy kiểm tra Ollama đang chạy, model đã tải và chỉ mục tài liệu.',
            ], 503);
        }
    }
}
