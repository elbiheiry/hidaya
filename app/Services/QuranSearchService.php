<?php

namespace App\Services;

use App\Models\Verse;
use App\Models\Chapter;
use App\Http\Resources\VerseResource;
use Illuminate\Support\Facades\DB;

/**
 * Advanced Quran Search Service
 * Implements multi-strategy search for Arabic text with tashkeel support
 */
class QuranSearchService
{
    private $locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];

    /**
     * Search verses with advanced multi-strategy approach
     * Handles Arabic text with/without tashkeel, partial word matching, and relevance ranking
     * 
     * @param array $params Request parameters containing:
     *   - keyword (required): Search query
     *   - sub_type (optional): VERSE, CHAPTER, or TOPIC
     *   - page (optional): Pagination page
     *   - locale (required): Current locale (ar, en, etc)
     * 
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function searchVerses($params, $locale)
    {
        $keyword = $params['keyword'] ?? '';
        $subType = $params['sub_type'] ?? 'VERSE';

        if (empty($keyword)) {
            return collect([]);
        }

        // Build all search variations upfront (done once, reused 3 times)
        $searchQueries = buildArabicSearchQuery($keyword);
        extract($searchQueries); // $normalized, $no_tashkeel, $boolean_query, $ngrams, $has_tashkeel

        // Base query: Select chapters with basic criteria
        $mainQuery = Chapter::selectRaw(
            "chapters.id, chapters.{$locale}_title as title, chapters.image"
        )
            ->leftJoin('verses', 'chapters.id', '=', 'verses.chapter_id')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0);

        // Apply search filters based on sub_type
        if ($subType !== 'CHAPTER') {
            // Search in verses
            $mainQuery->where(function ($query) use (
                $boolean_query,
                $normalized,
                $no_tashkeel,
                $ngrams
            ) {
                $this->applyMultiStrategySearch($query, $boolean_query, $normalized, $no_tashkeel, $ngrams);
            });
        } else {
            // Search in chapters only
            $mainQuery->where(function ($query) use ($boolean_query, $locale) {
                $query->whereRaw("MATCH(chapters.search_title) AGAINST(? IN BOOLEAN MODE)", [$boolean_query])
                    ->orWhereRaw("MATCH(chapters.search_title_no_tashkeel) AGAINST(? IN BOOLEAN MODE)", [$boolean_query]);
            });
        }

        // Ensure we only get chapters with matching verses
        if ($subType !== 'CHAPTER' && !empty($keyword)) {
            $mainQuery->whereHas('verses', function ($query) use (
                $boolean_query,
                $normalized,
                $no_tashkeel,
                $ngrams,
                $subType
            ) {
                $this->applyMultiStrategySearch($query, $boolean_query, $normalized, $no_tashkeel, $ngrams, $subType);
            });
        }

        // Eager load verses with filtering and sorting
        $mainQuery->with([
            'verses' => function ($query) use (
                $boolean_query,
                $normalized,
                $no_tashkeel,
                $ngrams,
                $subType
            ) {
                // Apply same search strategy
                $query->where(function ($q) use (
                    $boolean_query,
                    $normalized,
                    $no_tashkeel,
                    $ngrams,
                    $subType
                ) {
                    $this->applyMultiStrategySearch($q, $boolean_query, $normalized, $no_tashkeel, $ngrams, $subType);
                });

                // Apply relevance-based ordering
                $query->orderByRaw(
                    "CASE 
                        WHEN verses.ar_title = ? THEN 1
                        WHEN verses.ar_title LIKE CONCAT(?, '%') THEN 2
                        WHEN MATCH(verses.search_title) AGAINST(? IN BOOLEAN MODE) THEN 3
                        WHEN verses.search_title_no_tashkeel LIKE CONCAT(?, '%') THEN 4
                        WHEN verses.search_title_ngrams LIKE CONCAT('%', ?, '%') THEN 5
                        ELSE 6
                    END",
                    [$normalized, $normalized, $boolean_query, $no_tashkeel, $normalized]
                )
                    ->limit(10); // Limit verses per chapter
            }
        ])
            ->withCount('verses')
            ->groupBy('chapters.id')
            ->orderBy('chapters.id', 'ASC');

        // Paginate and format results
        return $mainQuery->paginate(5)->through(function ($chapter) {
            return [
                'id' => (int) $chapter->id,
                'title' => (string) $chapter->title,
                'image' => (string) $chapter->image,
                'verses_count' => (int) ($chapter->verses_count ?? 0),
                'verses' => VerseResource::collection($chapter->verses)->resolve(),
            ];
        });
    }

    /**
     * Apply multi-strategy search conditions to a query
     * Combines FULLTEXT, prefix matching, n-grams, and LIKE operations
     * 
     * @param $query Eloquent query builder
     * @param string $booleanQuery Fulltext boolean query
     * @param string $normalized Normalized search text
     * @param string $noTashkeel Text without diacritics
     * @param string $ngrams N-gram tokens
     * @param string $subType Search subtype (VERSE, CHAPTER, TOPIC)
     * @return void
     */
    private function applyMultiStrategySearch($query, $booleanQuery, $normalized, $noTashkeel, $ngrams, $subType = 'VERSE')
    {
        $table = $query->getModel()->getTable();
        $baseField = ($table === 'verses') ? 'verses' : 'chapters';

        // Strategy 1: FULLTEXT Boolean Mode (highest precision)
        $query->whereRaw("MATCH({$baseField}.search_title) AGAINST(? IN BOOLEAN MODE)", [$booleanQuery])

            // Strategy 2: FULLTEXT on no-tashkeel version
            ->orWhereRaw("MATCH({$baseField}.search_title_no_tashkeel) AGAINST(? IN BOOLEAN MODE)", [$booleanQuery])

            // Strategy 3: Prefix matching on normalized text
            ->orWhere("{$baseField}.search_title", 'LIKE', $normalized . '%')
            ->orWhere("{$baseField}.search_title_no_tashkeel", 'LIKE', $noTashkeel . '%')

            // Strategy 4: N-gram substring matching (catches partial words)
            ->orWhere("{$baseField}.search_title_ngrams", 'LIKE', '%' . $normalized . '%');

        // Strategy 5: Topic-specific search (keywords and description)
        if ($subType === 'TOPIC' && $table === 'verses') {
            $query->orWhere('verses.keyword', 'LIKE', '%' . $normalized . '%')
                ->orWhere('verses.description', 'LIKE', '%' . $normalized . '%');
        }
    }

    /**
     * Get search suggestions/autocomplete
     * Fast endpoint for autocomplete functionality
     * 
     * @param string $keyword Partial keyword
     * @param string $locale Current locale
     * @param int $limit Maximum results
     * @return array
     */
    public function getSearchSuggestions($keyword, $locale = 'ar', $limit = 10)
    {
        if (strlen($keyword) < 2) {
            return [];
        }

        $normalized = normalizedArabic($keyword);

        return Verse::selectRaw("DISTINCT ar_title as suggestion")
            ->where('ar_title', 'LIKE', $normalized . '%')
            ->orWhere('search_title', 'LIKE', $normalized . '%')
            ->limit($limit)
            ->pluck('suggestion')
            ->toArray();
    }

    /**
     * Get trending/popular searches
     * Useful for home page recommendations
     * 
     * @param string $locale
     * @param int $limit
     * @return array
     */
    public function getTrendingSearches($locale = 'ar', $limit = 10)
    {
        // This would typically come from analytics
        // For now, return popular verses/chapters
        return Chapter::where('status', 1)
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->pluck("{$locale}_title")
            ->toArray();
    }

    /**
     * Validate search query
     * Check for injection attempts and inappropriate content
     * 
     * @param string $keyword
     * @return array [is_valid => bool, error_message => string|null]
     */
    public function validateSearchQuery($keyword)
    {
        // Check length
        if (strlen($keyword) > 1000) {
            return ['is_valid' => false, 'error' => 'Search query too long'];
        }

        // Check for SQL injection patterns
        $sqlPatterns = ['UNION', 'SELECT', 'INSERT', 'DELETE', 'DROP', '--', '/*', '*/'];
        foreach ($sqlPatterns as $pattern) {
            if (stripos($keyword, $pattern) !== false) {
                return ['is_valid' => false, 'error' => 'Invalid search query'];
            }
        }

        return ['is_valid' => true, 'error' => null];
    }

    /**
     * Get search statistics for analytics
     * 
     * @param string $keyword
     * @return array
     */
    public function getSearchStats($keyword)
    {
        $searchQueries = buildArabicSearchQuery($keyword);

        $versesCount = Verse::where(function ($query) use ($searchQueries) {
            $query->whereRaw("MATCH(search_title) AGAINST(? IN BOOLEAN MODE)", [$searchQueries['boolean_query']])
                ->orWhere('search_title_no_tashkeel', 'LIKE', $searchQueries['no_tashkeel'] . '%');
        })->count();

        $chaptersCount = Chapter::where(function ($query) use ($searchQueries) {
            $query->whereRaw("MATCH(search_title) AGAINST(? IN BOOLEAN MODE)", [$searchQueries['boolean_query']])
                ->orWhere('search_title_no_tashkeel', 'LIKE', $searchQueries['no_tashkeel'] . '%');
        })->count();

        return [
            'keyword' => $keyword,
            'verses_found' => $versesCount,
            'chapters_found' => $chaptersCount,
            'total' => $versesCount + $chaptersCount,
            'search_strategy' => 'multi-strategy',
            'has_tashkeel' => $searchQueries['has_tashkeel'],
        ];
    }
}
