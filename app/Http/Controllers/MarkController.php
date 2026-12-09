<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Mark\StoreMarkRequest;
use App\Services\MarkService;

class MarkController extends Controller
{
    public function __construct(private MarkService $markService) {}

    public function store(StoreMarkRequest $request)
    {
        $count = $this->markService->storeBulk($request->validated(), $request->user());

        return response()->json([
            'message' => "Marks recorded successfully for {$count} students.",
        ], 200);
    }
}
