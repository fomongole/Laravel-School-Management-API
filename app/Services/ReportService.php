<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportService
{
    /**
     * Generate a comprehensive report card for a single student.
     */
    public function getStudentReport(User $student, User $authUser): array
    {
        // 1. Security: Ensure the student belongs to the admin's school
        if ($authUser->role !== UserRole::SUPER_ADMIN && $student->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages([
                'student' => ['Student not found in your school.']
            ]);
        }

        // 2. Attendance Stats
        $totalDays = DB::table('attendance_records')
            ->where('student_id', $student->id)
            ->count();
            
        $presentDays = DB::table('attendance_records')
            ->where('student_id', $student->id)
            ->where('status', 'present')
            ->count();
        
        $attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 100;

        // 3. Academic Stats (Average Score across all assessments)
        $averageScore = $student->marks()->avg('score');
        $totalAssessments = $student->marks()->count();

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'admission_no' => $student->studentProfile?->admission_no,
            ],
            'attendance' => [
                'total_days' => $totalDays,
                'days_present' => $presentDays,
                'attendance_rate' => "{$attendanceRate}%",
            ],
            'academics' => [
                'total_assessments' => $totalAssessments,
                'average_score' => $averageScore ? round($averageScore, 2) : 0,
            ],
        ];
    }

    /**
     * Generate a performance summary for an entire class.
     */
    public function getClassReport(SchoolClass $class, User $authUser): array
    {
        // 1. Security: Ensure the class belongs to the admin's school
        if ($authUser->role !== UserRole::SUPER_ADMIN && $class->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages([
                'class' => ['Class not found in your school.']
            ]);
        }

        // 2. Get all student IDs enrolled in this class
        $studentIds = DB::table('enrollments')
            ->where('school_class_id', $class->id)
            ->pluck('student_id');

        // 3. Class Average Score
        $classAverage = DB::table('marks')
            ->whereIn('student_id', $studentIds)
            ->avg('score');

        // 4. Class Attendance Rate
        $totalAttendanceRecords = DB::table('attendance_records')
            ->where('school_class_id', $class->id)
            ->count();
        
        $totalPresent = DB::table('attendance_records')
            ->where('school_class_id', $class->id)
            ->where('status', 'present')
            ->count();

        $attendanceRate = $totalAttendanceRecords > 0 
            ? round(($totalPresent / $totalAttendanceRecords) * 100, 2) 
            : 100;

        return [
            'class' => [
                'id' => $class->id,
                'name' => $class->name,
                'total_students' => $studentIds->count(),
            ],
            'performance' => [
                'class_average_score' => $classAverage ? round($classAverage, 2) : 0,
                'attendance_rate' => "{$attendanceRate}%",
            ],
        ];
    }
}