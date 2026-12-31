<div class="row g-2 mb-2 reception-medicine-row">
    <div class="col-md-5">
        <select class="form-select" aria-label="Thuốc" data-field="medicine_id" name="items[{{ $index }}][medicine_id]" required>
            <option value="">Chọn thuốc</option>
            @foreach($medicines as $medicine)
                <option value="{{ $medicine['id'] }}" @selected((string) ($item['medicine_id'] ?? '') === (string) $medicine['id'])>{{ $medicine['code'] }} - {{ $medicine['name'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <input type="number" step="0.001" min="0.001" class="form-control" data-field="quantity" name="items[{{ $index }}][quantity]"
            value="{{ $item['quantity'] ?? '' }}" placeholder="Số lượng" aria-label="Số lượng" required>
    </div>
    <div class="col-md-4">
        <input class="form-control" data-field="instructions" name="items[{{ $index }}][instructions]" maxlength="500"
            value="{{ $item['instructions'] ?? '' }}" placeholder="Cách dùng" aria-label="Cách dùng" required>
    </div>
    <div class="col-md-1">
        <button type="button" data-remove class="btn btn-outline-danger" aria-label="Xóa dòng thuốc">×</button>
    </div>
</div>
