<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Services\TeacherService;

class TeacherController extends Controller
{
    public function __construct(private TeacherService $teacherService) {}

    public function store(StoreTeacherRequest $request)
    {
        $teacher = $this->teacherService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Teacher created successfully',
            'data' => new TeacherResource($teacher),
        ], 201);
    }
}
