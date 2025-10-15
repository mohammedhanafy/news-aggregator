<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\SourceRepository;
use Illuminate\Http\JsonResponse;

class SourceController extends Controller
{
    public function __construct(
        protected SourceRepository $sourceRepository
    ) {}

    /**
     * Get all sources.
     *
     * @OA\Get(
     *     path="/sources",
     *     tags={"Sources"},
     *     summary="Get all news sources",
     *     description="Retrieve a list of all available news sources with their details",
     *     @OA\Response(
     *         response=200,
     *         description="Sources retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Source"))
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $sources = $this->sourceRepository->getAll();

        return response()->json([
            'success' => true,
            'data' => $sources,
        ]);
    }
}
