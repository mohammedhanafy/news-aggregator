<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     title="News Aggregator API",
 *     version="1.0.0",
 *     description="A comprehensive news aggregation API that fetches articles from multiple sources (NewsAPI, The Guardian, New York Times) and provides search, filtering, and caching capabilities.",
 *     @OA\Contact(
 *         email="support@newsaggregator.com"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Local Development Server"
 * )
 *
 * @OA\Tag(
 *     name="Articles",
 *     description="Article search and retrieval endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Categories",
 *     description="Category management endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Sources",
 *     description="News source endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Health",
 *     description="System health and monitoring"
 * )
 */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
