@extends('layouts.app')

@section('title', 'Kê đơn từ phiếu tiếp nhận - PIMS')
@section('heading', 'Khám và kê đơn')
@section('subheading', 'Thông tin bệnh nhân được lấy từ phiếu tiếp nhận đã phân cho bạn.')

@section('content')
@if(empty($medicines))
    <div class="alert alert-warning">Không có thuốc trong danh mục còn lô chưa hết hạn.</div>
@endif
<form method="POST" action="{{ route('prescriptions.store') }}" class="card content-card">
    @csrf
    <div class="card-body">
        <input type="hidden" name="reception_id" value="{{ $reception['id'] }}">
        <input type="hidden" name="patient_name" value="{{ $reception['patient_name'] }}">
        <input type="hidden" name="patient_code" value="{{ $reception['patient_code'] ?? '' }}">
        <div class="alert alert-info"><strong>Phiếu {{ $reception['reception_code'] }} · {{ $reception['specialty_name'] }}</strong><br>Phụ trách: {{ $reception['assigned_doctor_name'] }}. Khi lưu đơn, phiếu sẽ chuyển sang “Đã hoàn tất”.</div>

        <section class="border rounded p-3 mb-4">
            <h2 class="h6 mb-3">Thông tin bệnh nhân</h2>
            <div class="row g-2">
                <div class="col-md-6"><strong>Họ tên:</strong> {{ $reception['patient_name'] }}</div>
                <div class="col-md-3"><strong>Mã bệnh nhân:</strong> {{ $reception['patient_code'] ?: 'Chưa có' }}</div>
                <div class="col-md-3"><strong>Ngày sinh:</strong> {{ $reception['date_of_birth'] ? date('d/m/Y', strtotime($reception['date_of_birth'])) : 'Chưa có' }}</div>
                <div class="col-md-3"><strong>Giới tính:</strong> {{ ['MALE' => 'Nam', 'FEMALE' => 'Nữ', 'OTHER' => 'Khác'][$reception['gender'] ?? ''] ?? 'Chưa có' }}</div>
                <div class="col-md-4"><strong>CCCD:</strong> {{ $reception['citizen_id'] }}</div>
                <div class="col-md-4"><strong>Điện thoại:</strong> {{ $reception['phone'] ?: 'Chưa có' }}</div>
                <div class="col-md-4"><strong>BHYT:</strong> {{ $reception['has_insurance'] ? $reception['insurance_card_no'].' · '.$reception['insurance_benefit_percent'].'%' : 'Không' }}</div>
                <div class="col-12"><strong>Địa chỉ:</strong> {{ $reception['address'] ?: 'Chưa có' }}</div>
                <div class="col-12"><strong>Triệu chứng ban đầu:</strong> {{ $reception['initial_symptoms'] ?: 'Chưa ghi nhận' }}</div>
            </div>
        </section>

        <div class="mb-3"><label class="form-label" for="diagnosis">Chẩn đoán</label><textarea id="diagnosis" class="form-control" name="diagnosis" maxlength="1000">{{ old('diagnosis', $reception['initial_symptoms'] ?? '') }}</textarea></div>
        <hr>
        <div class="d-flex justify-content-between mb-2"><div><h2 class="h6 mb-0">Danh sách thuốc</h2><small class="text-secondary">Ẩn thuốc đã hết hạn.</small></div><button type="button" class="btn btn-sm btn-outline-primary" onclick="addReceptionMedicine()">Thêm thuốc</button></div>
        <div id="reception-items">
            <div class="row g-2 mb-2 reception-medicine-row">
                <div class="col-md-5"><select class="form-select medicine" name="items[0][medicine_id]" required><option value="">Chọn thuốc</option>@foreach($medicines as $medicine)<option value="{{ $medicine['id'] }}">{{ $medicine['code'] }} - {{ $medicine['name'] }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="number" step="0.001" min="0.001" class="form-control quantity" name="items[0][quantity]" placeholder="Số lượng" required></div>
                <div class="col-md-4"><input class="form-control instructions" name="items[0][instructions]" maxlength="500" placeholder="Cách dùng" required></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger" onclick="this.closest('.reception-medicine-row').remove();renameReceptionRows()">×</button></div>
            </div>
        </div>
        <button class="btn btn-primary mt-3">Lưu đơn thuốc</button>
        <a class="btn btn-outline-secondary mt-3" href="{{ route('receptions.queue', ['status' => 'IN_PROGRESS']) }}">Quay lại hàng chờ</a>
    </div>
</form>

<template id="reception-medicine-template"><div class="row g-2 mb-2 reception-medicine-row"><div class="col-md-5"><select class="form-select medicine" required><option value="">Chọn thuốc</option>@foreach($medicines as $medicine)<option value="{{ $medicine['id'] }}">{{ $medicine['code'] }} - {{ $medicine['name'] }}</option>@endforeach</select></div><div class="col-md-2"><input type="number" step="0.001" min="0.001" class="form-control quantity" placeholder="Số lượng" required></div><div class="col-md-4"><input class="form-control instructions" maxlength="500" placeholder="Cách dùng" required></div><div class="col-md-1"><button type="button" class="btn btn-outline-danger" onclick="this.closest('.reception-medicine-row').remove();renameReceptionRows()">×</button></div></div></template>
<script>
function renameReceptionRows() {
    document.querySelectorAll('.reception-medicine-row').forEach((row, index) => {
        row.querySelector('.medicine').name = `items[${index}][medicine_id]`;
        row.querySelector('.quantity').name = `items[${index}][quantity]`;
        row.querySelector('.instructions').name = `items[${index}][instructions]`;
    });
}
function addReceptionMedicine() {
    document.getElementById('reception-items').append(document.getElementById('reception-medicine-template').content.cloneNode(true));
    renameReceptionRows();
}
</script>
@endsection
