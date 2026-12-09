<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SchoolClass\StoreSchoolClassRequest;
use App\Http\Resources\SchoolClassResource;
use App\Services\SchoolClassService;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function __construct(private SchoolClassService $schoolClassService) {}

    public function index(Request $request)
    {
        $classes = $this->schoolClassService->getForUser($request->user());

        return SchoolClassResource::collection($classes);
    }

    public function store(StoreSchoolClassRequest $request)
    {
        $class = $this->schoolClassService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Class created successfully',
            'data' => new SchoolClassResource($class),
        ], 201);
    }
}
