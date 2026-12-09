<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Resources\StudentResource;
use App\Services\StudentService;

class StudentController extends Controller
{
    public function __construct(private StudentService $studentService) {}

    public function store(StoreStudentRequest $request)
    {
        $student = $this->studentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Student created successfully',
            'data' => new StudentResource($student),
        ], 201);
    }
}
