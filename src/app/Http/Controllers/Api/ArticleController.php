<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Elasticsearch\ElasticsearchService;
use App\Services\Cache\CacheService;
use App\Repositories\ArticleRepository;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ArticleController extends Controller
{
    public function __construct(
        protected ElasticsearchService $elasticsearch,
        protected CacheService $cache,
        protected ArticleRepository $articleRepository
    ) {}

    /**
     * Search articles using Elasticsearch with Redis caching
     *
     * @OA\Get(
     *     path="/articles/search",
     *     tags={"Articles"},
     *     summary="Search articles",
     *     description="Search articles using full-text search with filters and pagination. Results are cached in Redis.",
     *     @OA\Parameter(
     *         name="q",
     *         in="query",
     *         description="Search query string",
     *         required=false,
     *         @OA\Schema(type="string", example="technology")
     *     ),
     *     @OA\Parameter(
     *         name="category",
     *         in="query",
     *         description="Filter by category",
     *         required=false,
     *         @OA\Schema(type="string", example="technology")
     *     ),
     *     @OA\Parameter(
     *         name="source",
     *         in="query",
     *         description="Filter by source",
     *         required=false,
     *         @OA\Schema(type="string", example="guardian")
     *     ),
     *     @OA\Parameter(
     *         name="author",
     *         in="query",
     *         description="Filter by author",
     *         required=false,
     *         @OA\Schema(type="string", example="John Doe")
     *     ),
     *     @OA\Parameter(
     *         name="date_from",
     *         in="query",
     *         description="Start date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date", example="2025-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="date_to",
     *         in="query",
     *         description="End date (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date", example="2025-12-31")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", minimum=1, example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page (max 100)",
     *         required=false,
     *         @OA\Schema(type="integer", minimum=1, maximum=100, example=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful search",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Article")),
     *             @OA\Property(property="pagination", ref="#/components/schemas/Pagination"),
     *             @OA\Property(property="cached", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(response=500, description="Server error")
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        
        $filters = [
            'category' => $request->input('category'),
            'source' => $request->input('source'),
            'author' => $request->input('author'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        // Remove null filters
        $filters = array_filter($filters);

        // Try to get from cache first
        $cacheKey = "search:{$query}:" . md5(json_encode($filters)) . ":page:{$page}:{$perPage}";
        $cachedResults = $this->cache->get($cacheKey);

        if ($cachedResults !== null) {
            return response()->json([
                'success' => true,
                'data' => $cachedResults['articles'],
                'pagination' => $cachedResults['pagination'],
                'cached' => true,
            ]);
        }

        // Search in Elasticsearch
        $from = ($page - 1) * $perPage;
        
        if (empty($query)) {
            // If no query, get latest articles
            $result = $this->elasticsearch->search(
                ['match_all' => (object)[]],
                $from,
                $perPage,
                [['published_at' => ['order' => 'desc']]]
            );
        } else {
            // Full-text search
            $result = $this->elasticsearch->multiMatchSearch(
                $query,
                ['title', 'description', 'content'],
                $from,
                $perPage,
                $filters
            );
        }

        // Prepare response
        $responseData = [
            'articles' => $result['hits'],
            'pagination' => [
                'total' => $result['total'],
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($result['total'] / $perPage),
            ],
        ];

        // Cache the results (10 minutes)
        $this->cache->set($cacheKey, $responseData, 600);

        return response()->json([
            'success' => true,
            'data' => $responseData['articles'],
            'pagination' => $responseData['pagination'],
            'cached' => false,
        ]);
    }

    /**
     * Get article by ID with caching
     *
     * @OA\Get(
     *     path="/articles/{id}",
     *     tags={"Articles"},
     *     summary="Get single article",
     *     description="Retrieve a single article by ID with Redis caching",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Article ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Article found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/Article"),
     *             @OA\Property(property="cached", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(response=404, description="Article not found")
     * )
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        // Try cache first
        $cached = $this->cache->getArticle($id);
        
        if ($cached) {
            // Increment view count in background
            $this->cache->incrementArticleViews($id);
            
            return response()->json([
                'success' => true,
                'data' => $cached,
                'cached' => true,
            ]);
        }

        // Get from Elasticsearch
        $article = $this->elasticsearch->getDocument($id);

        if (!$article) {
            // Fallback to database
            $article = $this->articleRepository->findById($id);
            
            if (!$article) {
                return response()->json([
                    'success' => false,
                    'message' => 'Article not found',
                ], 404);
            }

            $article = $article->toArray();
        }

        // Cache it
        $this->cache->cacheArticle($id, $article);

        // Increment view count
        $views = $this->cache->incrementArticleViews($id);
        $this->cache->addToMostViewed($id, $views);

        return response()->json([
            'success' => true,
            'data' => $article,
            'cached' => false,
        ]);
    }

    /**
     * Get hot/trending articles
     *
     * @OA\Get(
     *     path="/articles/hot",
     *     tags={"Articles"},
     *     summary="Get hot/trending articles",
     *     description="Retrieve most viewed/trending articles based on view counts stored in Redis sorted set",
     *     @OA\Response(
     *         response=200,
     *         description="Hot articles retrieved",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Article")),
     *             @OA\Property(property="cached", type="boolean", example=false)
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function hot(): JsonResponse
    {
        // Try cache first
        $cached = $this->cache->getHotArticles();
        
        if ($cached) {
            return response()->json([
                'success' => true,
                'data' => $cached,
                'cached' => true,
            ]);
        }

        // Get most viewed articles
        $mostViewed = $this->cache->getMostViewedArticles(20);
        $articleIds = array_column($mostViewed, 'article_id');

        if (empty($articleIds)) {
            // Fallback to latest articles
            $result = $this->elasticsearch->search(
                ['match_all' => (object)[]],
                0,
                20,
                [['published_at' => ['order' => 'desc']]]
            );
            
            $articles = $result['hits'];
        } else {
            // Get articles from Elasticsearch
            $articles = [];
            foreach ($articleIds as $id) {
                $article = $this->elasticsearch->getDocument($id);
                if ($article) {
                    $articles[] = $article;
                }
            }
        }

        // Cache hot articles
        $this->cache->cacheHotArticles($articles);

        return response()->json([
            'success' => true,
            'data' => $articles,
            'cached' => false,
        ]);
    }

    /**
     * Get articles by category
     *
     * @OA\Get(
     *     path="/articles/category/{category}",
     *     tags={"Articles"},
     *     summary="Get articles by category",
     *     description="Retrieve articles filtered by a specific category with pagination",
     *     @OA\Parameter(
     *         name="category",
     *         in="path",
     *         required=true,
     *         description="Category slug or name",
     *         @OA\Schema(type="string", example="technology")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="Page number",
     *         @OA\Schema(type="integer", default=1, minimum=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="Items per page",
     *         @OA\Schema(type="integer", default=15, minimum=1, maximum=100)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Articles retrieved",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Article")),
     *             @OA\Property(property="pagination", ref="#/components/schemas/Pagination"),
     *             @OA\Property(property="cached", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to fetch articles")
     *         )
     *     )
     * )
     *
     * @param string $category
     * @param Request $request
     * @return JsonResponse
     */
    public function byCategory(string $category, Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        
        // Try cache
        $cacheKey = "category:{$category}:page:{$page}:{$perPage}";
        $cached = $this->cache->get($cacheKey);
        
        if ($cached) {
            return response()->json([
                'success' => true,
                'data' => $cached['articles'],
                'pagination' => $cached['pagination'],
                'cached' => true,
            ]);
        }

        // Search in Elasticsearch
        $from = ($page - 1) * $perPage;
        $result = $this->elasticsearch->search(
            [
                'bool' => [
                    'must' => [
                        ['match' => ['category' => $category]],
                    ],
                ],
            ],
            $from,
            $perPage,
            [['published_at' => ['order' => 'desc']]]
        );

        $responseData = [
            'articles' => $result['hits'],
            'pagination' => [
                'total' => $result['total'],
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($result['total'] / $perPage),
            ],
        ];

        // Cache it
        $this->cache->set($cacheKey, $responseData, CacheService::TTL_SEARCH_RESULTS);

        return response()->json([
            'success' => true,
            'data' => $responseData['articles'],
            'pagination' => $responseData['pagination'],
            'cached' => false,
        ]);
    }

    /**
     * Get articles by source
     *
     * @OA\Get(
     *     path="/articles/source/{source}",
     *     tags={"Articles"},
     *     summary="Get articles by source",
     *     description="Retrieve articles filtered by a specific news source with pagination",
     *     @OA\Parameter(
     *         name="source",
     *         in="path",
     *         required=true,
     *         description="Source slug or name",
     *         @OA\Schema(type="string", example="guardian")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="Page number",
     *         @OA\Schema(type="integer", default=1, minimum=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="Items per page",
     *         @OA\Schema(type="integer", default=15, minimum=1, maximum=100)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Articles retrieved",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Article")),
     *             @OA\Property(property="pagination", ref="#/components/schemas/Pagination"),
     *             @OA\Property(property="cached", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to fetch articles")
     *         )
     *     )
     * )
     *
     * @param string $source
     * @param Request $request
     * @return JsonResponse
     */
    public function bySource(string $source, Request $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        
        // Try cache
        $cacheKey = "source:{$source}:page:{$page}:{$perPage}";
        $cached = $this->cache->get($cacheKey);
        
        if ($cached) {
            return response()->json([
                'success' => true,
                'data' => $cached['articles'],
                'pagination' => $cached['pagination'],
                'cached' => true,
            ]);
        }

        // Search in Elasticsearch
        $from = ($page - 1) * $perPage;
        $result = $this->elasticsearch->search(
            [
                'bool' => [
                    'must' => [
                        ['match' => ['source' => $source]],
                    ],
                ],
            ],
            $from,
            $perPage,
            [['published_at' => ['order' => 'desc']]]
        );

        $responseData = [
            'articles' => $result['hits'],
            'pagination' => [
                'total' => $result['total'],
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($result['total'] / $perPage),
            ],
        ];

        // Cache it
        $this->cache->set($cacheKey, $responseData, CacheService::TTL_SEARCH_RESULTS);

        return response()->json([
            'success' => true,
            'data' => $responseData['articles'],
            'pagination' => $responseData['pagination'],
            'cached' => false,
        ]);
    }

    /**
     * Get aggregations (statistics)
     *
     * @OA\Get(
     *     path="/articles/aggregations",
     *     tags={"Articles"},
     *     summary="Get article aggregations",
     *     description="Retrieve aggregated statistics for articles including top categories, sources, and authors",
     *     @OA\Response(
     *         response=200,
     *         description="Aggregations retrieved",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="categories", type="array", @OA\Items(
     *                     @OA\Property(property="key", type="string", example="Technology"),
     *                     @OA\Property(property="doc_count", type="integer", example=150)
     *                 )),
     *                 @OA\Property(property="sources", type="array", @OA\Items(
     *                     @OA\Property(property="key", type="string", example="The Guardian"),
     *                     @OA\Property(property="doc_count", type="integer", example=200)
     *                 )),
     *                 @OA\Property(property="authors", type="array", @OA\Items(
     *                     @OA\Property(property="key", type="string", example="John Doe"),
     *                     @OA\Property(property="doc_count", type="integer", example=50)
     *                 ))
     *             ),
     *             @OA\Property(property="cached", type="boolean", example=false)
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function aggregations(): JsonResponse
    {
        // Try cache
        $cached = $this->cache->get('aggregations');
        
        if ($cached) {
            return response()->json([
                'success' => true,
                'data' => $cached,
                'cached' => true,
            ]);
        }

        $stats = [
            'by_category' => $this->elasticsearch->aggregate('category', 20),
            'by_source' => $this->elasticsearch->aggregate('source', 20),
            'by_author' => $this->elasticsearch->aggregate('author', 10),
        ];

        // Cache for 1 hour
        $this->cache->set('aggregations', $stats, 3600);

        return response()->json([
            'success' => true,
            'data' => $stats,
            'cached' => false,
        ]);
    }
}
