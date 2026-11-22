<?php

namespace App\Services;

use App\Models\ExamAuditLog;
use Illuminate\Http\Request;

class AssessmentAuditService
{
    public function log(
        int $instituteId,
        string $action,
        array $data = [],
        ?Request $request = null
    ): ExamAuditLog {
        $request ??= request();

        return ExamAuditLog::create([
            'institute_id' => $instituteId,
            'exam_id' => $data['exam_id'] ?? null,
            'exam_attempt_id' => $data['attempt_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'student_id' => $data['student_id'] ?? null,
            'action' => $action,
            'description' => $data['description'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 512) : null,
            'created_at' => now(),
        ]);
    }
}
