@extends('layouts.app')

@section('title', 'Lịch sử khám - PIMS')
@section('heading', 'Lịch sử bệnh nhân')
@section('subheading', 'Mã bệnh nhân: '.$history['patient']['patient_code'])

@section('content')
@php($statusLabels = ['WAITING' => 'Đang chờ khám', 'IN_PROGRESS' => 'Đang khám', 'DONE' => 'Đã hoàn tất', 'CANCELLED' => 'Đã hủy', 'NEW' => 'Mới', 'APPROVED' => 'Đã duyệt', 'REJECTED' => 'Đã từ chối'])
<div class="card content-card mb-3">
    <div class="card-body">
        <h2 class="h5">{{ $history['patient']['patient_name'] }}</h2>
        <div class="text-secondary">Mã bệnh nhân: <strong>{{ $history['patient']['patient_code'] }}</strong>
            @if($history['patient']['date_of_birth']) · Ngày sinh {{ date('d/m/Y', strtotime($history['patient']['date_of_birth'])) }}@endif
            @if($history['patient']['gender']) · {{ ['MALE' => 'Nam', 'FEMALE' => 'Nữ', 'OTHER' => 'Khác'][$history['patient']['gender']] ?? $history['patient']['gender'] }}@endif
        </div>
    </div>
</div>

<div class="card content-card mb-3">
    <div class="card-body">
        <h2 class="h5">Các lần tiếp nhận trước</h2>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Ngày</th><th>Mã phiếu</th><th>Chuyên khoa / Bác sĩ</th><th>Triệu chứng ghi nhận</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse($history['receptions'] as $reception)
                <tr>
                    <td>{{ date('d/m/Y H:i', strtotime($reception['created_at'])) }}</td>
                    <td>{{ $reception['reception_code'] }}</td>
                    <td>{{ $reception['specialty_name'] }}<small class="d-block text-secondary">{{ $reception['assigned_doctor_name'] }}</small></td>
                    <td class="text-wrap" style="min-width: 220px">{{ $reception['initial_symptoms'] ?: 'Chưa ghi nhận' }}</td>
                    <td>{{ $statusLabels[$reception['status']] ?? $reception['status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary">Chưa có lần tiếp nhận trước.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>

<div class="card content-card">
    <div class="card-body">
        <h2 class="h5">Đơn thuốc đã kê</h2>
        @forelse($history['prescriptions'] as $prescription)
            <section class="border rounded p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2"><strong>{{ $prescription['prescription_code'] }}</strong><span class="text-secondary">{{ date('d/m/Y H:i', strtotime($prescription['created_at'])) }} · {{ $statusLabels[$prescription['status']] ?? $prescription['status'] }}</span></div>
                <p class="mt-2 mb-2"><strong>Chẩn đoán:</strong> {{ $prescription['diagnosis'] ?: 'Chưa ghi nhận' }}</p>
                <ul class="mb-0">
                    @foreach($prescription['details'] as $detail)
                        <li>{{ $detail['medicine']['code'] ?? '#'.$detail['medicine_id'] }} — {{ $detail['medicine']['name'] ?? 'Thuốc' }}; SL {{ rtrim(rtrim(number_format((float) $detail['quantity'], 3, '.', ''), '0'), '.') }}; {{ $detail['instructions'] }}</li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="text-secondary mb-0">Chưa có đơn thuốc trong lịch sử được liên kết với mã bệnh nhân này.</p>
        @endforelse
    </div>
</div>
@endsection
