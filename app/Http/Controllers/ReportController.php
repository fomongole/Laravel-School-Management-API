<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;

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
}
