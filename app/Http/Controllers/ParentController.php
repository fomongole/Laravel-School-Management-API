<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Parent\LinkParentStudentsRequest;
use App\Http\Requests\Parent\StoreParentRequest;
use App\Http\Requests\Parent\UnlinkParentStudentsRequest;
use App\Http\Requests\Parent\UpdateParentRequest;
use App\Http\Resources\ParentResource;
use App\Models\User;
use App\Services\ParentService;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private ParentService $parentService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return ParentResource::collection($this->parentService->getForUser($request->user()));
    }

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

    public function show(Request $request, User $parent)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return new ParentResource($this->parentService->find($parent, $request->user()));
    }

    public function update(UpdateParentRequest $request, User $parent)
    {
        $parent = $this->parentService->update($parent, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Parent updated successfully',
            'data' => new ParentResource($parent),
        ]);
    }

    public function destroy(Request $request, User $parent)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->parentService->delete($parent, $request->user());

        return response()->json(['message' => 'Parent deleted successfully']);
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

    /**
     * Unlink one or more students from a parent.
     */
    public function unlinkStudents(UnlinkParentStudentsRequest $request, User $parent)
    {
        $parent = $this->parentService->unlinkStudents(
            $parent,
            $request->validated('student_ids'),
            $request->user(),
        );

        return response()->json([
            'message' => 'Students unlinked from parent successfully',
            'data' => new ParentResource($parent),
        ]);
    }
}
