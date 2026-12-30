@extends('layouts.app')

@section('title', 'Tiếp nhận bệnh nhân - PIMS')
@section('heading', 'Tiếp nhận bệnh nhân')
@section('subheading', 'Nhập thông tin hành chính, BHYT và phân đúng bác sĩ theo chuyên khoa.')

@section('content')
@php($foundPatient = $lookup ?? null)
<form method="GET" action="{{ route('receptions.create') }}" class="card content-card mb-3"><div class="card-body"><h2 class="h5">Tìm bệnh nhân đã từng khám</h2><div class="row g-2"><div class="col-md-5"><input class="form-control" name="citizen_id" value="{{ request('citizen_id') }}" maxlength="12" placeholder="CCCD 12 số"></div><div class="col-md-5"><input class="form-control" name="patient_code" value="{{ request('patient_code') }}" placeholder="Hoặc mã bệnh nhân"></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Tra cứu</button></div></div>@if($foundPatient)<div class="alert alert-success mt-3 mb-0">Đã tìm thấy bệnh nhân <strong>{{ $foundPatient['patient_name'] }}</strong> ({{ $foundPatient['patient_code'] }}). Hãy kiểm tra và chỉnh thông tin trước khi lưu.</div>@elseif(request('citizen_id') || request('patient_code'))<div class="alert alert-info mt-3 mb-0">Chưa tìm thấy bệnh nhân. Có thể tiếp nhận hồ sơ mới.</div>@endif</div></form>
<form method="POST" action="{{ route('receptions.store') }}" class="card content-card">
    @csrf
    <div class="card-body">
        <h2 class="h5 mb-3">Thông tin bệnh nhân</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="patient_name">Họ và tên *</label><input id="patient_name" class="form-control" name="patient_name" value="{{ old('patient_name') }}" maxlength="150" required></div>
            <div class="col-md-3"><label class="form-label">Mã bệnh nhân</label><input class="form-control" value="Tự tạo theo CCCD sau khi lưu" disabled></div>
            <div class="col-md-3"><label class="form-label" for="date_of_birth">Ngày sinh</label><input id="date_of_birth" type="date" class="form-control" name="date_of_birth" value="{{ old('date_of_birth') }}"></div>
            <div class="col-md-3"><label class="form-label" for="gender">Giới tính</label><select id="gender" class="form-select" name="gender"><option value="">Chọn</option>@foreach(['MALE' => 'Nam', 'FEMALE' => 'Nữ', 'OTHER' => 'Khác'] as $value => $label)<option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="phone">Số điện thoại</label><input id="phone" class="form-control" name="phone" value="{{ old('phone') }}" maxlength="20"></div>
            <div class="col-md-5"><label class="form-label" for="citizen_id">CCCD (12 chữ số) *</label><input id="citizen_id" class="form-control" name="citizen_id" value="{{ old('citizen_id') }}" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" required></div>
            <div class="col-12"><label class="form-label" for="address">Địa chỉ</label><input id="address" class="form-control" name="address" value="{{ old('address') }}" maxlength="300"></div>
        </div>

        <hr class="my-4">
        <h2 class="h5 mb-3">Bảo hiểm y tế</h2>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="has_insurance">Bệnh nhân có BHYT? *</label><select id="has_insurance" class="form-select" name="has_insurance" required><option value="0" @selected(old('has_insurance', '0') == '0')>Không</option><option value="1" @selected(old('has_insurance') == '1')>Có</option></select></div>
            <div class="col-md-5 insurance-field"><label class="form-label" for="insurance_card_no">Mã thẻ BHYT *</label><input id="insurance_card_no" class="form-control" name="insurance_card_no" value="{{ old('insurance_card_no') }}" maxlength="30"></div>
            <div class="col-md-4 insurance-field"><label class="form-label" for="insurance_benefit_percent">Mức hưởng *</label><select id="insurance_benefit_percent" class="form-select" name="insurance_benefit_percent"><option value="">Chọn mức hưởng</option>@foreach([80, 95, 100] as $percent)<option value="{{ $percent }}" @selected((string) old('insurance_benefit_percent') === (string) $percent)>{{ $percent }}%</option>@endforeach</select></div>
        </div>

        <hr class="my-4">
        <h2 class="h5 mb-3">Chuyên môn tiếp nhận</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="specialty_id">Chuyên khoa *</label><select id="specialty_id" class="form-select" name="specialty_id" required><option value="">Chọn chuyên khoa</option>@foreach($specialties as $specialty)<option value="{{ $specialty['id'] }}" @selected((string) old('specialty_id') === (string) $specialty['id'])>{{ $specialty['name'] }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="assigned_doctor_id">Bác sĩ phụ trách *</label><select id="assigned_doctor_id" class="form-select" name="assigned_doctor_id" required disabled><option value="">Chọn chuyên khoa trước</option></select><div class="form-text">Danh sách chỉ gồm bác sĩ đang hoạt động thuộc chuyên khoa đã chọn.</div></div>
            <div class="col-12"><label class="form-label" for="initial_symptoms">Triệu chứng ban đầu</label><textarea id="initial_symptoms" class="form-control" name="initial_symptoms" rows="3" maxlength="5000">{{ old('initial_symptoms') }}</textarea></div>
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Lưu phiếu tiếp nhận</button><a class="btn btn-outline-secondary" href="{{ route('receptions.queue') }}">Xem hàng chờ</a></div>
    </div>
</form>

<script>
(() => {
    const foundPatient = @json($foundPatient);
    if (foundPatient) {
        for (const [id, value] of Object.entries({patient_name: foundPatient.patient_name, date_of_birth: foundPatient.date_of_birth, gender: foundPatient.gender, phone: foundPatient.phone, address: foundPatient.address, citizen_id: foundPatient.citizen_id})) {
            const field = document.getElementById(id); if (field && value) field.value = value;
        }
    }
    const doctors = @json($doctors);
    const specialty = document.getElementById('specialty_id');
    const doctor = document.getElementById('assigned_doctor_id');
    const insurance = document.getElementById('has_insurance');
    const oldDoctor = @json((string) old('assigned_doctor_id', ''));
    function updateDoctors() {
        doctor.replaceChildren();
        const matching = doctors.filter(item => String(item.specialty_id) === specialty.value);
        doctor.disabled = matching.length === 0;
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = matching.length ? 'Chọn bác sĩ' : 'Chưa có bác sĩ hoạt động';
        doctor.append(placeholder);
        for (const item of matching) {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.name;
            option.selected = String(item.id) === oldDoctor;
            doctor.append(option);
        }
    }
    function updateInsurance() {
        const enabled = insurance.value === '1';
        document.querySelectorAll('.insurance-field').forEach(field => {
            field.classList.toggle('d-none', !enabled);
            const input = field.querySelector('input,select');
            input.required = enabled;
            if (!enabled) input.value = '';
        });
    }
    specialty.addEventListener('change', updateDoctors);
    insurance.addEventListener('change', updateInsurance);
    updateDoctors();
    updateInsurance();
})();
</script>
@endsection
