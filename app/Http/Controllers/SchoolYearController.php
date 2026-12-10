<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\SchoolYear\StoreSchoolYearRequest;
use App\Http\Requests\SchoolYear\UpdateSchoolYearRequest;
use App\Http\Resources\SchoolYearResource;
use App\Models\SchoolYear;
use App\Services\SchoolYearService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolYearController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private SchoolYearService $schoolYearService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        $schoolYears = $this->schoolYearService->getForUser($request->user());

        // Return the resource directly (Laravel handles pagination wrapping)
        return SchoolYearResource::collection($schoolYears);
    }

    public function store(StoreSchoolYearRequest $request): JsonResponse
    {
        $schoolYear = $this->schoolYearService->create(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'School Year created successfully',
            'data' => new SchoolYearResource($schoolYear),
        ], 201);
    }

    public function show(Request $request, SchoolYear $schoolYear)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return new SchoolYearResource($this->schoolYearService->find($schoolYear, $request->user()));
    }

    public function update(UpdateSchoolYearRequest $request, SchoolYear $schoolYear)
    {
        $schoolYear = $this->schoolYearService->update($schoolYear, $request->validated(), $request->user());

        return response()->json([
            'message' => 'School Year updated successfully',
            'data' => new SchoolYearResource($schoolYear),
        ]);
    }

    public function destroy(Request $request, SchoolYear $schoolYear)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->schoolYearService->delete($schoolYear, $request->user());

        return response()->json(['message' => 'School Year deleted successfully']);
    }
}
