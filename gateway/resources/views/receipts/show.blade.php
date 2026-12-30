@extends('layouts.app')

@section('title', 'Biên lai - PIMS')
@section('heading', 'Biên lai thu tiền')
@section('subheading', 'Chỉ phát hành sau khi dược sĩ xác nhận đã nhận tiền.')

@section('content')
<style>
@media print {
    .sidebar, header, .no-print, .alert { display: none !important; }
    main { width: 100% !important; max-width: 100% !important; }
    body { background: #fff !important; }
    .content-card { box-shadow: none !important; }
}
</style>
<div class="card content-card" style="max-width: 760px; margin: 0 auto">
    <div class="card-body p-4 p-md-5">
        <div class="text-center border-bottom pb-3 mb-4">
            <div class="h4 mb-1">PIMS</div>
            <h2 class="h5 mb-2">BIÊN LAI THU TIỀN</h2>
            <div class="text-secondary">Số biên lai: <strong>{{ $receipt['receipt_code'] }}</strong></div>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-7"><strong>Bệnh nhân:</strong> {{ $receipt['patient_name'] }}</div>
            <div class="col-md-5"><strong>Mã bệnh nhân:</strong> {{ $receipt['patient_code'] ?: 'Chưa có' }}</div>
            <div class="col-12"><strong>Mã đơn thuốc:</strong> {{ $receipt['prescription_code'] }}</div>
            <div class="col-md-6"><strong>Thời gian xác nhận:</strong> {{ $receipt['confirmed_at'] ? date('d/m/Y H:i', strtotime($receipt['confirmed_at'])) : '—' }}</div>
            <div class="col-md-6"><strong>Phương thức:</strong> {{ $receipt['method'] === 'QR' ? 'Chuyển khoản QR' : 'Tiền mặt' }}</div>
        </div>
        <table class="table">
            <tbody>
                <tr><th>Tổng tiền thuốc</th><td class="text-end">{{ number_format((int) $receipt['total'], 0, ',', '.') }} đ</td></tr>
                <tr><th>BHYT thanh toán</th><td class="text-end">{{ number_format((int) $receipt['insurance_amount'], 0, ',', '.') }} đ</td></tr>
                <tr class="fw-bold"><th>Bệnh nhân đã thanh toán</th><td class="text-end">{{ number_format((int) $receipt['patient_amount'], 0, ',', '.') }} đ</td></tr>
            </tbody>
        </table>
        <div class="text-center text-secondary mt-5">Biên lai được lập sau khi xác nhận thanh toán.</div>
        <div class="d-flex justify-content-center gap-2 mt-4 no-print"><button type="button" class="btn btn-primary" onclick="window.print()">In biên lai</button><button type="button" class="btn btn-outline-secondary" onclick="history.back()">Quay lại</button></div>
    </div>
</div>
@endsection
