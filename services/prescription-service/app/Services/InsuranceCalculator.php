<?php

namespace App\Services;

use InvalidArgumentException;

final class InsuranceCalculator
{
    public function calculate(int $benefitPercent, array $items): array
    {
        if (!in_array($benefitPercent, [0, 80, 95, 100], true)) {
            throw new InvalidArgumentException('Mức hưởng BHYT không hợp lệ');
        }

        $total = 0;
        $insurance = 0;
        $lines = [];
        foreach ($items as $item) {
            $quantity = (float) $item['quantity'];
            $price = (int) $item['unit_price'];
            $coveredPrice = (int) ($item['insurance_unit_price'] ?? $price);
            $medicinePercent = (int) ($item['insurance_percent'] ?? 0);
            if ($quantity <= 0 || $price < 0 || $coveredPrice < 0 || $coveredPrice > $price || $medicinePercent < 0 || $medicinePercent > 100) {
                throw new InvalidArgumentException('Giá, số lượng hoặc tỷ lệ thuốc không hợp lệ');
            }
            $amount = (int) round($quantity * $price);
            $base = (int) round($quantity * $coveredPrice);
            $percentOverridden = (bool) ($item['insurance_percent_override'] ?? false);
            $effectivePercent = $benefitPercent * $medicinePercent / 100;
            $paidByInsurance = min($amount, (int) round($base * $effectivePercent / 100));
            $total += $amount;
            $insurance += $paidByInsurance;
            $lines[] = [
                'medicine_id' => (int) $item['medicine_id'],
                'quantity' => $quantity,
                'unit_price' => $price,
                'insurance_unit_price' => $coveredPrice,
                'insurance_price_override' => (bool) ($item['insurance_price_override'] ?? false),
                'insurance_percent' => $medicinePercent,
                'effective_insurance_percent' => round($effectivePercent, 2),
                'insurance_percent_override' => $percentOverridden,
                'total' => $amount,
                'insurance_amount' => $paidByInsurance,
                'patient_amount' => $amount - $paidByInsurance,
            ];
        }
        return [
            'benefit_percent' => $benefitPercent,
            'items' => $lines,
            'total' => $total,
            'insurance_amount' => $insurance,
            'patient_amount' => $total - $insurance,
        ];
    }
}
