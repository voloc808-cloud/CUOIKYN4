<?php
namespace App\Http\Controllers;
use App\Clients\CatalogClient;
use App\Clients\InventoryClient;
use App\Clients\PrescriptionClient;
use App\Exceptions\ServiceApiException;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceUnavailableException;
final class PrescriptionController extends Controller
{
    public function __construct(private readonly PrescriptionClient $prescriptions, private readonly CatalogClient $catalog, private readonly InventoryClient $inventory) {}
    public function index(Request $request) { try { $status = request()->routeIs('prescriptions.pending') ? 'NEW' : (string) $request->query('status', ''); return view('prescriptions.index', ['prescriptions' => $this->prescriptions->list($this->token($request), $status, max(1, (int) $request->query('page', 1)))]); } catch (ServiceApiException|ServiceUnavailableException $e) { return back()->with('error', $e->getMessage()); } }
    public function create(Request $request)
    {
        $reception = null;
        if ($request->filled('reception_id')) {
            try {
                $reception = $this->prescriptions->showReception($this->token($request), (int) $request->query('reception_id'));
            } catch (ServiceApiException|ServiceUnavailableException $e) {
                return redirect()->route('receptions.queue')->with('error', $e->getMessage());
            }
            if (($reception['status'] ?? '') !== 'IN_PROGRESS') {
                return redirect()->route('receptions.queue')->with('error', 'Phiếu không ở trạng thái đang khám. Hãy kiểm tra lại hàng chờ.');
            }
        }

        try {
            $firstPage = $this->catalog->medicines($this->token($request), '', 1);
            $medicines = $firstPage['data'] ?? [];
            $lastPage = max(1, (int) ($firstPage['last_page'] ?? 1));

            for ($page = 2; $page <= $lastPage; $page++) {
                $result = $this->catalog->medicines($this->token($request), '', $page);
                $medicines = array_merge($medicines, $result['data'] ?? []);
            }

            $expiredMedicineIds = array_fill_keys($this->inventory->medicineIdsWithOnlyExpiredBatches($this->token($request)), true);
            $medicines = array_values(array_filter(
                $medicines,
                static fn (array $medicine): bool => !isset($expiredMedicineIds[(int) ($medicine['id'] ?? 0)])
            ));

            return view($reception ? 'prescriptions.from-reception' : 'prescriptions.create', compact('medicines', 'reception'));
        } catch (ServiceApiException|ServiceUnavailableException $e) {
            if ($reception !== null) {
                return view('prescriptions.from-reception', [
                    'reception' => $reception, 'medicines' => [],
                    'medicineWarning' => 'Không tải được danh sách thuốc. Nếu cần kê đơn, hãy thử lại sau.',
                ]);
            }
            return back()->with('error', $e->getMessage());
        }
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_name' => ['required', 'string', 'max:150'],
            'patient_code' => ['nullable', 'string', 'max:50'],
            'reception_id' => ['nullable', 'integer', 'min:1'],
            'diagnosis' => ['required_with:reception_id', 'nullable', 'string', 'max:1000'],
            'medical_advice' => ['exclude_without:reception_id', 'nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.instructions' => ['required', 'string', 'max:500'],
        ], [
            'diagnosis.required_with' => 'Vui lòng nhập chẩn đoán trước khi hoàn tất khám.',
            'items.required' => 'Hãy thêm thuốc vào đơn hoặc chọn hoàn tất không kê thuốc trên phiếu khám.',
        ]);
        try {
            $token = $this->token($request);
            $expiredMedicineIds = array_fill_keys($this->inventory->medicineIdsWithOnlyExpiredBatches($token), true);
            foreach ($data['items'] as $item) {
                if (isset($expiredMedicineIds[(int) $item['medicine_id']])) {
                    return back()->withInput()->with('error', 'Có thuốc đã hết hạn. Tải lại danh sách thuốc trước khi kê đơn.');
                }
            }

            $prescription = $this->prescriptions->create($token, $data);
            return redirect()->route('prescriptions.show', $prescription['id'])->with('success', 'Kê đơn thành công.');
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }
    public function show(Request $request, int $id)
    {
        try {
            $prescription = $this->prescriptions->show($this->token($request), $id);
            $payment = $prescription['payment'] ?? null;
            $qrAvailable = $this->qrAvailable();
            $qrPayment = null;

            if (($payment['method'] ?? null) === 'QR' && ($payment['status'] ?? null) !== 'PAID' && $qrAvailable) {
                $qrPayment = [
                    'bankId' => (string) config('services.pims.payment_bank_id'),
                    'accountId' => (string) config('services.pims.payment_account_no'),
                    'accountName' => (string) config('services.pims.payment_account_name'),
                    'amount' => (int) ($payment['patient_amount'] ?? 0),
                    'description' => (string) $prescription['prescription_code'],
                ];
            }

            return view('prescriptions.show', compact('prescription', 'qrPayment', 'qrAvailable'));
        } catch (ServiceApiException|ServiceUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function payment(Request $request, int $id)
    {
        $data = $request->validate([
            'benefit_percent' => ['required', 'integer', 'in:0,80,95,100'],
            'method' => ['required', 'in:CASH,QR'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
            'items.*.insurance_unit_price' => ['required', 'integer', 'min:0'],
            'items.*.insurance_price_override' => ['sometimes', 'boolean'],
            'items.*.insurance_percent' => ['required', 'integer', 'between:0,100'],
            'items.*.insurance_percent_override' => ['sometimes', 'boolean'],
        ]);

        if ($data['method'] === 'QR' && !$this->qrAvailable()) {
            return back()->withInput()->with('error', 'Chưa cấu hình tài khoản nhận tiền QR. Hãy chọn tiền mặt hoặc cấu hình thông tin ngân hàng.');
        }

        try {
            $this->prescriptions->createPayment($this->token($request), $id, $data);
            return redirect()->route('prescriptions.show', $id)->with('success', 'Đã lập bảng thanh toán.');
        } catch (ServiceApiException|ServiceUnavailableException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function confirmPayment(Request $request, int $id)
    {
        try {
            $this->prescriptions->confirmPayment($this->token($request), $id);
            return redirect()->route('prescriptions.show', $id)->with('success', 'Đã xác nhận nhận tiền.');
        } catch (ServiceApiException|ServiceUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
    public function approve(Request $request, int $id) { return $this->action($request, fn ($token) => $this->prescriptions->approve($token, $id), $id, 'Đã duyệt và cấp phát thuốc.'); }
    public function reject(Request $request, int $id) { $data = $request->validate(['reason' => ['required','max:1000']]); return $this->action($request, fn ($token) => $this->prescriptions->reject($token, $id, $data['reason']), $id, 'Đã từ chối đơn thuốc.'); }
    private function action(Request $request, callable $callback, int $id, string $message) { try { $callback($this->token($request)); return redirect()->route('prescriptions.show', $id)->with('success', $message); } catch (ServiceApiException|ServiceUnavailableException $e) { return back()->with('error', $e->getMessage()); } }
    private function token(Request $request): string { return (string) $request->session()->get('pims_token'); }

    private function qrAvailable(): bool
    {
        return preg_match('/^\d{6}$/', (string) config('services.pims.payment_bank_id')) === 1
            && preg_match('/^[0-9]{1,19}$/', (string) config('services.pims.payment_account_no')) === 1
            && trim((string) config('services.pims.payment_account_name')) !== '';
    }

}
