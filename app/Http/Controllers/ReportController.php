<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\User;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function studentReport(Request $request, User $student)
    {
        // The Service handles the security logic
        $report = $this->reportService->getStudentReport($student, $request->user());

        return response()->json(['data' => $report]);
    }

    public function classReport(Request $request, SchoolClass $class)
    {
        // The Service handles the security logic
        $report = $this->reportService->getClassReport($class, $request->user());

        return response()->json(['data' => $report]);
    }

    /**
     * Download a printable PDF of a single student's report card.
     */
    public function studentReportPdf(Request $request, User $student)
    {
        // Reuse the service so tenants and parents/students cannot download reports
        // they are not allowed to view.
        $report = $this->reportService->getStudentReport($student, $request->user());

        $enrollment = $student->enrollments()
            ->with(['schoolClass', 'schoolYear'])
            ->latest('enrolled_at')
            ->first();

        $filename = 'student-report-'.Str::slug($report['student']['admission_no'] ?: $student->id).'.pdf';

        return Pdf::loadView('reports.student-report-pdf', [
            'report' => $report,
            'school' => $student->school,
            'enrollment' => $enrollment,
            'generatedAt' => now(),
        ])
            ->setPaper('a4')
            ->download($filename);
    }
}
