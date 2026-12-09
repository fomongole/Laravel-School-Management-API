<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Subject\StoreSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Services\SubjectService;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function __construct(private SubjectService $subjectService) {}

    public function index(Request $request)
    {
        $subjects = $this->subjectService->getForUser($request->user());

        return SubjectResource::collection($subjects);
    }

    public function store(StoreSubjectRequest $request)
    {
        $subject = $this->subjectService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Subject created successfully',
            'data' => new SubjectResource($subject),
        ], 201);
    }
}
