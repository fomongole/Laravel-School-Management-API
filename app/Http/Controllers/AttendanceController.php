<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Attendance\StoreAttendanceRequest;
use App\Services\AttendanceService;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function store(StoreAttendanceRequest $request)
    {
        $count = $this->attendanceService->markBulk($request->validated(), $request->user());

        return response()->json([
            'message' => "Attendance marked successfully for {$count} students.",
        ], 200);
    }
}
