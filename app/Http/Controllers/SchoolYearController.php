<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SchoolYear\StoreSchoolYearRequest;
use App\Http\Resources\SchoolYearResource;
use App\Services\SchoolYearService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolYearController extends Controller
{
    public function __construct(private SchoolYearService $schoolYearService) {}

    public function index(Request $request)
    {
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
}
