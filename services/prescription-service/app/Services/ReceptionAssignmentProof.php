<?php

namespace App\Services;

use App\Exceptions\BusinessException;

final class ReceptionAssignmentProof
{
    public function verify(string $proof): array
    {
        $parts = explode('.', $proof, 2);
        $secret = (string) env('INTERNAL_API_KEY');
        if (count($parts) !== 2 || $secret === '' || !hash_equals(hash_hmac('sha256', $parts[0], $secret), $parts[1])) {
            throw new BusinessException('Không xác minh được chuyên khoa và bác sĩ được phân công', 'INVALID_ASSIGNMENT_PROOF', 403);
        }

        $decoded = base64_decode($parts[0], true);
        $assignment = $decoded === false ? null : json_decode($decoded, true);
        if (!is_array($assignment)
            || (int) ($assignment['specialty_id'] ?? 0) < 1
            || (int) ($assignment['assigned_doctor_id'] ?? 0) < 1
            || !is_string($assignment['specialty_name'] ?? null)
            || trim($assignment['specialty_name']) === ''
            || mb_strlen($assignment['specialty_name']) > 120
            || !is_string($assignment['assigned_doctor_name'] ?? null)
            || trim($assignment['assigned_doctor_name']) === ''
            || mb_strlen($assignment['assigned_doctor_name']) > 150) {
            throw new BusinessException('Thông tin chuyên khoa hoặc bác sĩ được xác minh không hợp lệ', 'INVALID_ASSIGNMENT_PROOF', 403);
        }

        return [
            'specialty_id' => (int) $assignment['specialty_id'],
            'specialty_name' => trim($assignment['specialty_name']),
            'assigned_doctor_id' => (int) $assignment['assigned_doctor_id'],
            'assigned_doctor_name' => trim($assignment['assigned_doctor_name']),
        ];
    }
}
