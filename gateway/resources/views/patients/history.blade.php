@extends('layouts.app')

@section('title', 'Lịch sử khám - PIMS')
@section('heading', 'Lịch sử bệnh nhân')
@section('subheading', 'Mã bệnh nhân: '.$history['patient']['patient_code'])

@section('content')
@php($statusLabels = ['WAITING' => 'Đang chờ khám', 'IN_PROGRESS' => 'Đang khám', 'DONE' => 'Đã hoàn tất', 'CANCELLED' => 'Đã hủy', 'NEW' => 'Mới', 'APPROVED' => 'Đã duyệt', 'DISPENSED' => 'Đã cấp phát', 'REJECTED' => 'Đã từ chối'])
<div class="card content-card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0">{{ $history['patient']['patient_name'] }}</h2>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('receptions.queue') }}">Quay lại hàng chờ</a>
        </div>
        <div class="text-secondary">Mã bệnh nhân: <strong>{{ $history['patient']['patient_code'] }}</strong>
            @if($history['patient']['date_of_birth']) · Ngày sinh {{ date('d/m/Y', strtotime($history['patient']['date_of_birth'])) }}@endif
            @if($history['patient']['gender']) · {{ ['MALE' => 'Nam', 'FEMALE' => 'Nữ', 'OTHER' => 'Khác'][$history['patient']['gender']] ?? $history['patient']['gender'] }}@endif
        </div>
    </div>
</div>

<div class="card content-card mb-3">
    <div class="card-body">
        <h2 class="h5">Lịch sử khám</h2>
        @forelse($history['receptions'] as $reception)
            <section class="border rounded p-3 mt-3 text-break">
                <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center">
                    <h3 class="h6 mb-0">{{ $reception['specialty_name'] }} · {{ $reception['assigned_doctor_name'] }}</h3>
                    <span class="badge {{ $reception['status'] === 'DONE' ? 'text-bg-success' : 'text-bg-secondary' }}">
                        {{ $statusLabels[$reception['status']] ?? $reception['status'] }}
                    </span>
                </div>
                <div class="text-secondary small mt-1 mb-2">
                    {{ $reception['reception_code'] }} · Tiếp nhận {{ date('d/m/Y H:i', strtotime($reception['created_at'])) }}
                    @if(!empty($reception['completed_at']))
                        · Hoàn tất {{ date('d/m/Y H:i', strtotime($reception['completed_at'])) }}
                    @endif
                </div>
                <div><strong>Triệu chứng ban đầu:</strong> {{ $reception['initial_symptoms'] ?: 'Chưa ghi nhận' }}</div>
                @if($reception['status'] === 'DONE')
                    <div class="mt-2"><strong>Chẩn đoán:</strong> <span style="white-space: pre-wrap">{{ $reception['diagnosis'] ?? 'Chưa ghi nhận' }}</span></div>
                    <div class="mt-2"><strong>Lời dặn:</strong> <span style="white-space: pre-wrap">{{ $reception['medical_advice'] ?? 'Chưa ghi nhận' }}</span></div>
                    <div class="text-secondary mt-2">
                        @if(!empty($reception['prescription_code']))
                            Đơn thuốc {{ $reception['prescription_code'] }}
                        @elseif(!empty($reception['completed_at']))
                            Không kê thuốc
                        @endif
                    </div>
                @endif
            </section>
        @empty
            <p class="text-secondary mb-0">Chưa có lượt khám.</p>
        @endforelse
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
                        <li>{{ $detail['medicine']['code'] ?? '#'.$detail['medicine_id'] }} — {{ $detail['medicine']['name'] ?? 'Không tải được tên thuốc' }}; SL {{ rtrim(rtrim(number_format((float) $detail['quantity'], 3, '.', ''), '0'), '.') }}; {{ $detail['instructions'] }}</li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="text-secondary mb-0">Chưa có đơn thuốc trong lịch sử được liên kết với mã bệnh nhân này.</p>
        @endforelse
    </div>
</div>
@endsection
