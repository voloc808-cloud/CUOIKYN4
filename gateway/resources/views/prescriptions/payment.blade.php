@php($payment = $prescription['payment'] ?? null)
@php($receptionBenefit = (($prescription['reception']['has_insurance'] ?? false) ? (int) ($prescription['reception']['insurance_benefit_percent'] ?? 0) : 0))
@php($defaultBenefit = $payment['benefit_percent'] ?? $receptionBenefit)

@if(!$payment || $payment['status'] !== 'PAID')
<div class="card content-card mb-3">
    <div class="card-body">
        <h2 class="h5">Thanh toán đơn thuốc</h2>
        <p class="text-secondary">Nhập giá bán và thông tin BHYT để tính phần bệnh nhân cần thanh toán.</p>
        <form method="POST" action="{{ route('prescriptions.payment', $prescription['id']) }}">
            @csrf
            <label class="form-label" for="benefit_percent">Mức hưởng BHYT trên thẻ</label>
            <select id="benefit_percent" class="form-select mb-3" name="benefit_percent">
                @foreach([0, 80, 95, 100] as $rate)
                    <option value="{{ $rate }}" @selected(old('benefit_percent', $defaultBenefit) == $rate)>{{ $rate }}%</option>
                @endforeach
            </select>

            <p class="small text-secondary">Tỷ lệ theo thuốc được nhân với mức hưởng trên thẻ. Thuốc thuộc diện BHYT mặc định 100%; có thể chỉnh riêng từng thuốc.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Thuốc</th><th>Số lượng</th><th>Giá bán/đv</th><th>Giá BHYT/đv</th><th>BHYT chi trả (%)</th></tr></thead>
                    <tbody>
                    @foreach($prescription['details'] as $i => $detail)
                        @php($saved = collect($payment['items'] ?? [])->firstWhere('medicine_id', $detail['medicine_id']))
                        @php($overridden = (bool) old('items.'.$i.'.insurance_percent_override', $saved['insurance_percent_override'] ?? false))
                        @php($defaultMedicinePercent = 100)
                        @php($insurancePriceOverridden = (bool) old('items.'.$i.'.insurance_price_override', $saved['insurance_price_override'] ?? false))
                        <tr>
                            <td>
                                {{ $detail['medicine']['name'] ?? '#'.$detail['medicine_id'] }}<br>
                                <span class="small {{ ($detail['medicine']['is_insurance_covered'] ?? false) ? 'text-success' : 'text-secondary' }}">{{ ($detail['medicine']['is_insurance_covered'] ?? false) ? 'Thuốc thuộc diện BHYT' : 'Giá gốc, không áp dụng BHYT' }}</span>
                                <input type="hidden" name="items[{{ $i }}][medicine_id]" value="{{ $detail['medicine_id'] }}">
                                <input type="hidden" name="items[{{ $i }}][quantity]" value="{{ $detail['quantity'] }}">
                            </td>
                            <td>{{ rtrim(rtrim(number_format((float) $detail['quantity'], 3, '.', ''), '0'), '.') }}</td>
                            <td><input class="form-control sale-price" type="number" min="0" step="1" name="items[{{ $i }}][unit_price]" value="{{ old('items.'.$i.'.unit_price', $saved['unit_price'] ?? 0) }}" required></td>
                            <td>
                                <input type="hidden" name="items[{{ $i }}][insurance_price_override]" value="{{ $insurancePriceOverridden ? 1 : 0 }}" class="insurance-price-override">
                                <input class="form-control insurance-unit-price" type="number" min="0" step="1" name="items[{{ $i }}][insurance_unit_price]" value="{{ old('items.'.$i.'.insurance_unit_price', $saved['insurance_unit_price'] ?? $saved['unit_price'] ?? old('items.'.$i.'.unit_price', 0)) }}" required>
                            </td>
                            <td>
                                <input type="hidden" name="items[{{ $i }}][insurance_percent_override]" value="{{ $overridden ? 1 : 0 }}" class="insurance-override">
                                <input class="form-control insurance-percent" type="number" min="0" max="100" name="items[{{ $i }}][insurance_percent]" value="{{ ($detail['medicine']['is_insurance_covered'] ?? false) ? old('items.'.$i.'.insurance_percent', $saved['insurance_percent'] ?? $defaultMedicinePercent) : 0 }}" @readonly(!($detail['medicine']['is_insurance_covered'] ?? false)) required>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <label class="form-label" for="payment_method">Bệnh nhân thanh toán bằng</label>
            <select id="payment_method" class="form-select mb-3" name="method">
                <option value="CASH" @selected(old('method', $payment['method'] ?? 'CASH') === 'CASH')>Tiền mặt</option>
                <option value="QR" @disabled(!$qrAvailable) @selected($qrAvailable && old('method', $payment['method'] ?? '') === 'QR')>{{ $qrAvailable ? 'Mã QR' : 'Mã QR (chưa cấu hình)' }}</option>
            </select>
            @unless($qrAvailable)
                <p class="small text-secondary">Tài khoản nhận tiền QR chưa được cấu hình.</p>
            @endunless
            <button class="btn btn-primary">Tính và lưu thanh toán</button>
        </form>
        <script>
            (() => {
                const rate = document.getElementById('benefit_percent');
                const form = rate?.closest('form');
                if (!form) return;
                const syncInsurancePrices = () => form.querySelectorAll('.insurance-unit-price').forEach((input) => {
                    const override = input.closest('td').querySelector('.insurance-price-override');
                    const row = input.closest('tr');
                    if (override?.value !== '1') input.value = row.querySelector('.sale-price').value;
                });
                form.querySelectorAll('.insurance-percent:not([readonly])').forEach((input) => input.addEventListener('input', () => {
                    input.closest('td').querySelector('.insurance-override').value = '1';
                }));
                form.querySelectorAll('.insurance-unit-price').forEach((input) => input.addEventListener('input', () => {
                    input.closest('td').querySelector('.insurance-price-override').value = '1';
                }));
                form.querySelectorAll('.sale-price').forEach((input) => input.addEventListener('input', syncInsurancePrices));
                syncInsurancePrices();
            })();
        </script>
    </div>
</div>
@endif

@if($payment)
<div class="card content-card mb-3">
    <div class="card-body">
        <h2 class="h5">Bảng thanh toán</h2>
        <p>Tổng tiền thuốc: <strong>{{ number_format($payment['total'], 0, ',', '.') }} đ</strong></p>
        <p>BHYT trả: <strong>{{ number_format($payment['insurance_amount'], 0, ',', '.') }} đ</strong></p>
        <p>Bệnh nhân trả: <strong>{{ number_format($payment['patient_amount'], 0, ',', '.') }} đ</strong></p>
        <p>Phương thức: {{ $payment['method'] === 'QR' ? 'QR' : 'Tiền mặt' }} · {{ $payment['status'] === 'PAID' ? 'Đã nhận tiền' : 'Chờ nhận tiền' }}</p>

        @if($payment['method'] === 'QR' && $payment['status'] !== 'PAID' && $qrPayment)
            <div class="border rounded-3 bg-white p-3 text-center" style="max-width: 340px">
                <div class="d-flex align-items-center justify-content-end border-bottom pb-2 mb-3">
                    <span class="badge text-bg-light">Thanh toán QR</span>
                </div>
                <canvas id="payment-qr" data-payment="{{ json_encode($qrPayment, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"></canvas>
                <p class="fw-semibold mb-1">Bệnh viện PIMS</p>
                <p class="mb-1">Số tiền cần chuyển: <strong>{{ number_format($qrPayment['amount'], 0, ',', '.') }} đ</strong></p>
                <p class="small mb-0">Nội dung chuyển khoản: <strong>{{ $qrPayment['description'] }}</strong></p>
            </div>
            <p id="payment-qr-error" class="small text-secondary">Đang tải mã QR...</p>
        @endif

        @if($payment['status'] !== 'PAID')
            <form method="POST" action="{{ route('prescriptions.payment.confirm', $prescription['id']) }}">
                @csrf
                <button class="btn btn-success" onclick="return confirm('Đã kiểm tra và nhận đủ tiền?')">Xác nhận đã nhận tiền</button>
            </form>
        @else
            <form method="POST" action="{{ route('prescriptions.approve', $prescription['id']) }}">
                @csrf
                <button class="btn btn-success" onclick="return confirm('Đã thanh toán. Duyệt và cấp phát thuốc?')">Duyệt và cấp phát</button>
            </form>
            <a class="btn btn-outline-primary mt-2" href="{{ route('receipts.show', $prescription['id']) }}">Xem / in biên lai</a>
        @endif
    </div>
</div>
@endif
