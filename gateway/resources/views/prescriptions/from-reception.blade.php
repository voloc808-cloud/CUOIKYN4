@extends('layouts.app')

@section('title', 'Khám bệnh - PIMS')
@section('heading', 'Khám bệnh')
@section('subheading', 'Thông tin bệnh nhân được lấy từ phiếu tiếp nhận đã phân cho bạn.')

@section('content')
<form method="POST" action="{{ route('prescriptions.store') }}" class="card content-card">
    @csrf
    <div class="card-body">
        <input type="hidden" name="reception_id" value="{{ $reception['id'] }}">
        <input type="hidden" name="patient_name" value="{{ $reception['patient_name'] }}">
        <input type="hidden" name="patient_code" value="{{ $reception['patient_code'] ?? '' }}">
        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div><strong>Phiếu {{ $reception['reception_code'] }} · {{ $reception['specialty_name'] }}</strong><br>Phụ trách: {{ $reception['assigned_doctor_name'] }}</div>
            @if(!empty($reception['patient_id']))
                <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="{{ route('patients.history', $reception['patient_id']) }}">Xem lịch sử khám</a>
            @endif
        </div>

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

        @php
            $sameVisit = (string) old('reception_id') === (string) $reception['id'];
            $items = $sameVisit && is_array(old('items')) ? array_values(old('items')) : [];
        @endphp
        <section aria-labelledby="outcome-heading">
            <h2 id="outcome-heading" class="h6">Kết quả khám</h2>
            <div class="row g-3">
                <div class="col-lg-6">
                    <label class="form-label" for="diagnosis">Chẩn đoán <span class="text-danger">*</span></label>
                    <textarea id="diagnosis" name="diagnosis" class="form-control" rows="3" maxlength="1000" required
                        placeholder="Nhập chẩn đoán của bác sĩ">{{ $sameVisit ? old('diagnosis') : '' }}</textarea>
                </div>
                <div class="col-lg-6">
                    <label class="form-label" for="medical_advice">Lời dặn <span class="text-secondary">(nếu có)</span></label>
                    <textarea id="medical_advice" name="medical_advice" class="form-control" rows="3" maxlength="2000"
                        placeholder="Hướng dẫn theo dõi, chăm sóc hoặc hẹn tái khám">{{ $sameVisit ? old('medical_advice') : '' }}</textarea>
                </div>
            </div>
            <p class="form-text mb-0">Chẩn đoán và lời dặn sẽ được lưu trong lịch sử khám của bệnh nhân.</p>
        </section>
        <hr>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 mb-0">Danh sách thuốc</h2>
            <button type="button" id="add-medicine" class="btn btn-sm btn-outline-primary" @disabled(empty($medicines))>Thêm thuốc</button>
        </div>
        @if(empty($medicines))
            <div class="alert alert-warning">{{ $medicineWarning ?? 'Không có thuốc phù hợp để kê đơn.' }} Bạn vẫn có thể hoàn tất khám không kê thuốc.</div>
        @endif
        <div id="reception-items">
            @foreach($items as $index => $item)
                @include('prescriptions.medicine-row', ['index' => $index, 'item' => $item])
            @endforeach
        </div>
        <p class="text-secondary small" id="medicine-hint" aria-live="polite">Chưa có thuốc. Chọn “Thêm thuốc” nếu cần kê đơn.</p>

        <div class="d-flex flex-wrap gap-2 mt-4">
            <a class="btn btn-outline-secondary me-auto" href="{{ route('receptions.queue', ['status' => 'IN_PROGRESS']) }}">Quay lại hàng chờ</a>
            <button type="submit" id="complete-visit" class="btn btn-primary"
                formaction="{{ route('receptions.complete-without-prescription', $reception['id']) }}"
                @disabled(count($items) > 0)>Hoàn tất không kê thuốc</button>
            <button type="submit" id="save-prescription" class="btn btn-outline-primary" @disabled(empty($items))>Lưu đơn thuốc</button>
        </div>
    </div>
</form>

<template id="reception-medicine-template">
    @include('prescriptions.medicine-row', ['index' => 0, 'item' => []])
</template>
<script>
(() => {
    const items = document.getElementById('reception-items');
    const complete = document.getElementById('complete-visit');
    const prescribe = document.getElementById('save-prescription');
    const template = document.getElementById('reception-medicine-template');

    function updateActions() {
        const rows = items.querySelectorAll('.reception-medicine-row');
        rows.forEach((row, index) => {
            row.querySelectorAll('[data-field]').forEach(input => {
                input.name = 'items[' + index + '][' + input.dataset.field + ']';
            });
        });
        const hasItems = rows.length > 0;
        complete.disabled = hasItems;
        prescribe.disabled = !hasItems;
        for (const button of [complete, prescribe]) {
            button.classList.toggle('btn-primary', !button.disabled);
            button.classList.toggle('btn-outline-primary', button.disabled);
        }
        document.getElementById('medicine-hint').textContent = hasItems
            ? 'Lưu đơn thuốc sẽ hoàn tất lượt khám. Để không kê thuốc, hãy xóa tất cả các dòng thuốc.'
            : 'Chưa có thuốc. Chọn “Thêm thuốc” nếu cần kê đơn.';
    }

    document.getElementById('add-medicine').addEventListener('click', () => {
        items.append(template.content.cloneNode(true));
        updateActions();
        items.lastElementChild.querySelector('select').focus();
    });
    items.addEventListener('click', event => {
        if (event.target.closest('[data-remove]')) {
            event.target.closest('.reception-medicine-row').remove();
            updateActions();
        }
    });
    complete.form.addEventListener('submit', event => {
        if (event.submitter === complete && !confirm('Hoàn tất lượt khám này mà không kê thuốc? Sau khi lưu, bạn không thể kê đơn từ phiếu này.')) {
            event.preventDefault();
        }
    });
    updateActions();
})();
</script>
@endsection
