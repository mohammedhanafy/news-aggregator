<?php

namespace App\Http\Controllers\Api;

/**
 * @OA\Schema(
 *     schema="Article",
 *     title="Article",
 *     description="Article model",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="title", type="string", example="Breaking News Title"),
 *     @OA\Property(property="description", type="string", example="Article description summary"),
 *     @OA\Property(property="content", type="string", example="Full article content..."),
 *     @OA\Property(property="author", type="string", example="John Doe"),
 *     @OA\Property(property="url", type="string", example="https://example.com/article"),
 *     @OA\Property(property="image_url", type="string", example="https://example.com/image.jpg"),
 *     @OA\Property(property="published_at", type="string", format="date-time", example="2025-10-15T10:30:00Z"),
 *     @OA\Property(property="source", type="string", example="The Guardian"),
 *     @OA\Property(property="category", type="string", example="Technology"),
 *     @OA\Property(property="score", type="number", format="float", example=1.5)
 * )
 *
 * @OA\Schema(
 *     schema="Pagination",
 *     title="Pagination",
 *     description="Pagination metadata",
 *     @OA\Property(property="total", type="integer", example=150),
 *     @OA\Property(property="per_page", type="integer", example=15),
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="last_page", type="integer", example=10)
 * )
 *
 * @OA\Schema(
 *     schema="Category",
 *     title="Category",
 *     description="Article category",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Technology"),
 *     @OA\Property(property="slug", type="string", example="technology")
 * )
 *
 * @OA\Schema(
 *     schema="Source",
 *     title="Source",
 *     description="News source",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="The Guardian"),
 *     @OA\Property(property="slug", type="string", example="the-guardian"),
 *     @OA\Property(property="type", type="string", example="guardian"),
 *     @OA\Property(property="url", type="string", example="https://theguardian.com"),
 *     @OA\Property(property="is_active", type="boolean", example=true)
 * )
 *
 * @OA\Schema(
 *     schema="HealthStatus",
 *     title="Health Status",
 *     description="System health check status",
 *     @OA\Property(property="status", type="string", example="healthy"),
 *     @OA\Property(property="services", type="object",
 *         @OA\Property(property="database", type="string", example="healthy"),
 *         @OA\Property(property="redis", type="string", example="healthy"),
 *         @OA\Property(property="elasticsearch", type="string", example="healthy"),
 *         @OA\Property(property="kafka", type="object",
 *             @OA\Property(property="status", type="string", example="healthy"),
 *             @OA\Property(property="brokers", type="array", @OA\Items(type="object"))
 *         )
 *     )
 * )
 */
class SwaggerAnnotations
{
    // This class only contains Swagger/OpenAPI annotations
}
