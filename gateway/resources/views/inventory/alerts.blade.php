@extends('layouts.app')

@section('title', 'Cảnh báo kho - PIMS')
@section('heading', 'Cảnh báo kho')
@section('subheading', 'Thuốc hết hạn, sắp hết hạn và tồn dưới ngưỡng')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card content-card"><div class="card-body">
            <div class="text-secondary">Lô đã hết hạn</div>
            <div class="h3 text-danger mb-0">{{ $alerts['summary']['critical'] ?? 0 }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card content-card"><div class="card-body">
            <div class="text-secondary">Lô sắp hết hạn</div>
            <div class="h3 text-warning mb-0">{{ $alerts['summary']['expiring'] ?? 0 }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card content-card"><div class="card-body">
            <div class="text-secondary">Thuốc dưới ngưỡng tồn</div>
            <div class="h3 text-primary mb-0">{{ $alerts['summary']['low_stock'] ?? 0 }}</div>
        </div></div>
    </div>
</div>

<div class="card content-card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1">Thời gian cảnh báo hết hạn</h2>
            <p class="text-secondary mb-0">
                Đang hiển thị lô còn tồn đã hết hạn và lô sẽ hết hạn đến
                <strong>{{ date('d/m/Y', strtotime($alerts['expiry_filter_until'] ?? 'now')) }}</strong>
                ({{ $alerts['settings']['expiry_warning_days'] ?? 30 }} ngày tới).
                Có {{ count($alerts['expiry'] ?? []) }} lô trong danh sách.
            </p>
        </div>
        <form method="POST" action="{{ route('inventory.alerts.settings') }}" class="d-flex align-items-end gap-2">
            @csrf
            @method('PUT')
            <div>
                <label for="expiry_warning_days" class="form-label">Số ngày báo trước</label>
                <input id="expiry_warning_days" name="expiry_warning_days" type="number" min="1" max="365" required
                       class="form-control" value="{{ old('expiry_warning_days', $alerts['settings']['expiry_warning_days'] ?? 30) }}">
            </div>
            <button class="btn btn-primary">Lưu cấu hình</button>
        </form>
    </div>
</div>

<div class="card content-card mb-3">
    <div class="card-body">
        <h2 class="h5">Cảnh báo hạn dùng</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Mức độ</th><th>Mã thuốc</th><th>Tên thuốc</th><th>Mã lô</th><th>Hạn dùng</th><th>Còn lại</th></tr></thead>
                <tbody>
                @forelse(($alerts['expiry'] ?? []) as $item)
                    <tr>
                        <td><span class="badge text-bg-{{ $item['level'] === 'CRITICAL' ? 'danger' : 'warning' }}">{{ $item['level'] === 'CRITICAL' ? 'Đã hết hạn' : 'Sắp hết hạn' }}</span></td>
                        <td>{{ $item['medicine_code'] ?? '#'.$item['medicine_id'] }}</td>
                        <td>{{ $item['medicine_name'] ?? '—' }}</td>
                        <td>{{ $item['batch_code'] }}</td>
                        <td>{{ date('d/m/Y', strtotime($item['expires_at'])) }}</td>
                        <td>{{ $item['quantity_remaining'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary">Không có lô thuốc cần cảnh báo hạn dùng.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card content-card">
    <div class="card-body">
        <h2 class="h5">Cảnh báo tồn thấp</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Mã thuốc</th><th>Tên thuốc</th><th>Tồn khả dụng</th><th>Ngưỡng tối thiểu</th></tr></thead>
                <tbody>
                @forelse(($alerts['low_stock'] ?? []) as $item)
                    <tr>
                        <td>{{ $item['medicine_code'] }}</td>
                        <td>{{ $item['medicine_name'] }}</td>
                        <td class="text-danger fw-semibold">{{ $item['available'] }}</td>
                        <td>{{ $item['minimum_stock'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary">Không có thuốc nào dưới ngưỡng tồn tối thiểu.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
