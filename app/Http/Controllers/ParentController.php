<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Parent\LinkParentStudentsRequest;
use App\Http\Requests\Parent\StoreParentRequest;
use App\Http\Resources\ParentResource;
use App\Models\User;
use App\Services\ParentService;

class ParentController extends Controller
{
    public function __construct(private ParentService $parentService) {}

    /**
     * Create a parent account for a school.
     */
    public function store(StoreParentRequest $request)
    {
        $parent = $this->parentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Parent created successfully',
            'data' => new ParentResource($parent),
        ], 201);
    }

    /**
     * Link an existing parent to one or more existing students.
     */
    public function linkStudents(LinkParentStudentsRequest $request, User $parent)
    {
        $parent = $this->parentService->linkStudents(
            $parent,
            $request->validated('student_ids'),
            $request->user(),
        );

        return response()->json([
            'message' => 'Students linked to parent successfully',
            'data' => new ParentResource($parent),
        ]);
    }
}
