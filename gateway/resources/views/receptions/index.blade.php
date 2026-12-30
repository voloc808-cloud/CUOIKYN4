@extends('layouts.app')

@section('title', 'Phiếu tiếp nhận - PIMS')
@section('heading', ($currentUser['role_code'] ?? '') === 'DOCTOR' ? 'Hàng chờ khám' : 'Phiếu tiếp nhận')
@section('subheading', ($currentUser['role_code'] ?? '') === 'DOCTOR' ? 'Chỉ hiển thị bệnh nhân được phân công cho bạn.' : 'Tra cứu và theo dõi bệnh nhân đã tiếp nhận.')

@section('content')
<div class="card content-card">
    <div class="card-body">
        <form method="GET" action="{{ route('receptions.queue') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-5"><label class="form-label" for="search">Tìm theo mã phiếu, tên, mã bệnh nhân hoặc CCCD</label><input id="search" class="form-control" name="search" value="{{ request('search') }}" maxlength="150"></div>
            <div class="col-md-3"><label class="form-label" for="status">Trạng thái</label><select id="status" class="form-select" name="status"><option value="">Tất cả phù hợp</option>@foreach(['WAITING' => 'Chờ khám', 'IN_PROGRESS' => 'Đang khám', 'DONE' => 'Đã hoàn tất', 'CANCELLED' => 'Đã hủy'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
            @if(($currentUser['role_code'] ?? '') === 'MEDICAL_STAFF')
                <div class="col-md-2"><label class="form-label" for="specialty_id">Chuyên khoa</label><select id="specialty_id" class="form-select" name="specialty_id"><option value="">Tất cả</option>@foreach($specialties as $specialty)<option value="{{ $specialty['id'] }}" @selected((string) request('specialty_id') === (string) $specialty['id'])>{{ $specialty['name'] }}</option>@endforeach</select></div>
            @endif
            <div class="col-auto"><button class="btn btn-outline-primary">Lọc</button></div>
            @if(($currentUser['role_code'] ?? '') === 'MEDICAL_STAFF')<div class="col-auto ms-auto"><a class="btn btn-primary" href="{{ route('receptions.create') }}">Tiếp nhận bệnh nhân</a></div>@endif
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Mã phiếu</th><th>Bệnh nhân</th><th>CCCD</th><th>Chuyên khoa / Bác sĩ</th><th>BHYT</th><th>Tiếp nhận lúc</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                @forelse(($receptions['data'] ?? []) as $item)
                    @php($statusLabel = ['WAITING' => 'Chờ khám', 'IN_PROGRESS' => 'Đang khám', 'DONE' => 'Đã hoàn tất', 'CANCELLED' => 'Đã hủy'][$item['status']] ?? $item['status'])
                    <tr>
                        <td><strong>{{ $item['reception_code'] }}</strong></td>
                        <td>{{ $item['patient_name'] }}<small class="d-block text-secondary">{{ $item['patient_code'] ?: 'Chưa có mã bệnh nhân' }}</small></td>
                        <td>••••••••{{ substr((string) $item['citizen_id'], -4) }}</td>
                        <td>{{ $item['specialty_name'] }}<small class="d-block text-secondary">{{ $item['assigned_doctor_name'] }}</small></td>
                        <td>
                            @if($item['has_insurance'])
                                Có, {{ $item['insurance_benefit_percent'] }}%
                            @else
                                Không
                            @endif
                        </td>
                        <td>{{ !empty($item['created_at']) ? date('d/m/Y H:i', strtotime($item['created_at'])) : '—' }}</td>
                        <td><span class="badge {{ $item['status'] === 'DONE' ? 'text-bg-success' : ($item['status'] === 'CANCELLED' ? 'text-bg-secondary' : ($item['status'] === 'IN_PROGRESS' ? 'text-bg-primary' : 'text-bg-warning')) }}">{{ $statusLabel }}</span></td>
                        <td class="text-nowrap">
                            @php($receiptPayment = $item['prescription']['payment'] ?? null)
                            @if(($currentUser['role_code'] ?? '') === 'DOCTOR')
                                @if(!empty($item['patient_id']))<a class="btn btn-sm btn-outline-secondary mb-1" href="{{ route('patients.history', $item['patient_id']) }}">Lịch sử</a>@endif
                                @if($item['status'] === 'WAITING')<form method="POST" action="{{ route('receptions.start', $item['id']) }}">@csrf<button class="btn btn-sm btn-primary">Bắt đầu khám</button></form>@elseif($item['status'] === 'IN_PROGRESS')<a class="btn btn-sm btn-primary" href="{{ route('prescriptions.create', ['reception_id' => $item['id']]) }}">Tiếp tục / Kê đơn</a>@endif
                            @elseif(($currentUser['role_code'] ?? '') === 'MEDICAL_STAFF')
                                @if($item['status'] === 'WAITING')<details class="mb-1"><summary class="btn btn-sm btn-outline-warning">Sửa CCCD</summary><form method="POST" action="{{ route('receptions.correct-citizen-id', $item['id']) }}" class="border rounded p-2 mt-1 bg-light"><input class="form-control form-control-sm mb-1" name="citizen_id" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" placeholder="CCCD mới (12 số)" required><textarea class="form-control form-control-sm mb-1" name="reason" minlength="5" maxlength="1000" placeholder="Lý do thay đổi" required></textarea>@csrf @method('PATCH')<button class="btn btn-sm btn-warning">Lưu thay đổi</button></form></details><form method="POST" action="{{ route('receptions.cancel', $item['id']) }}" onsubmit="return confirm('Hủy phiếu tiếp nhận này?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">Hủy phiếu</button></form>@endif
                                @if((int) $item['received_by'] === (int) ($currentUser['id'] ?? 0) && ($receiptPayment['status'] ?? '') === 'PAID')<a class="btn btn-sm btn-success mt-1" href="{{ route('receipts.show', $item['prescription']['id']) }}">In biên lai</a>@endif
                            @else<span class="text-secondary">—</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-4">Không có phiếu tiếp nhận phù hợp.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['paginator' => $receptions])
    </div>
</div>
@endsection
