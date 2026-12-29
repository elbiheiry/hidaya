<?php

/**
 * Advanced Arabic Text Search Helper Functions
 * Designed for optimal Quran search with tashkeel handling
 */

/**
 * Remove ONLY tashkeel (diacritical marks) from Arabic text
 * Keeps the base letters intact
 * 
 * Example: "بِسْمِ اللَّهِ" → "بسم الله"
 * 
 * @param string $text
 * @return string
 */
function removeTashkeel($text)
{
    $tashkeel = [
        "\u{064B}", // ARABIC FATHATAN
        "\u{064C}", // ARABIC DAMMATAN
        "\u{064D}", // ARABIC KASRATAN
        "\u{064E}", // ARABIC FATHA
        "\u{064F}", // ARABIC DAMMA
        "\u{0650}", // ARABIC KASRA
        "\u{0651}", // ARABIC SHADDA
        "\u{0652}", // ARABIC SUKUN
        "\u{0653}", // ARABIC MADDAH ABOVE
        "\u{0654}", // ARABIC HAMZA ABOVE
        "\u{0655}", // ARABIC HAMZA BELOW
        "\u{0656}", // ARABIC SUBSCRIPT ALEF
        "\u{0657}", // ARABIC INVERTED DAMMA
        "\u{0658}", // ARABIC MARK NOON GHUNNA
        "\u{0670}", // ARABIC LETTER SUPERSCRIPT ALEF
    ];

    return str_replace($tashkeel, "", $text);
}

/**
 * Generate n-grams for substring/partial matching
 * Creates overlapping character sequences for efficient substring search
 * 
 * Example: "الكتاب" → "الك كت تا اب" (3-grams)
 * This allows searching "كت" to find "كتاب"
 * 
 * @param string $text
 * @param int $n - gram size (default 3)
 * @return string - space-separated n-grams
 */
function generateNGrams($text, $n = 3)
{
    // Remove tashkeel first
    $text = removeTashkeel($text);

    // Apply full normalization
    $text = normalizedArabic($text);

    // Convert to lowercase for consistency
    $text = mb_strtolower($text, 'UTF-8');

    $len = mb_strlen($text, 'UTF-8');

    // If text is shorter than n, just return it
    if ($len < $n) {
        return $text;
    }

    $ngrams = [];

    // Generate overlapping n-grams
    for ($i = 0; $i <= $len - $n; $i++) {
        $ngram = mb_substr($text, $i, $n, 'UTF-8');
        $ngrams[] = $ngram;
    }

    // Remove duplicates and join with space
    return implode(' ', array_unique($ngrams));
}

/**
 * Calculate relevance score for search results
 * Higher score = more relevant result
 * 
 * Scoring:
 * - Exact match: 1000 points
 * - Prefix match: 500 points
 * - Contains: 100 points
 * 
 * @param string $query - normalized search query
 * @param string $text - normalized text to score
 * @return int - relevance score
 */
function calculateSearchScore($query, $text)
{
    $score = 0;
    $query = mb_strtolower($query, 'UTF-8');
    $text = mb_strtolower($text, 'UTF-8');

    // Exact match: highest priority
    if ($query === $text) {
        $score += 1000;
    }

    // Starts with (prefix match): high priority
    if (mb_strpos($text, $query, 0, 'UTF-8') === 0) {
        $score += 500;
    }

    // Contains (substring): medium priority
    if (mb_strpos($text, $query, 0, 'UTF-8') !== false) {
        $score += 100;
    }

    return $score;
}

/**
 * Detect if text contains tashkeel
 * Useful for determining search strategy
 * 
 * @param string $text
 * @return bool
 */
function containsTashkeel($text)
{
    $tashkeel = [
        "\u{064B}",
        "\u{064C}",
        "\u{064D}",
        "\u{064E}",
        "\u{064F}",
        "\u{0650}",
        "\u{0651}",
        "\u{0652}",
        "\u{0653}",
        "\u{0654}",
        "\u{0655}",
        "\u{0656}",
        "\u{0657}",
        "\u{0658}",
        "\u{0670}",
    ];

    foreach ($tashkeel as $mark) {
        if (strpos($text, $mark) !== false) {
            return true;
        }
    }

    return false;
}

function shouldUseArabicPhraseFallback($keyword)
{
    $normalized = normalizedArabic($keyword ?? '');
    if ($normalized === '') {
        return false;
    }

    $hasArabic = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $normalized);
    $hasSpaces = preg_match('/\s/u', $normalized) === 1;

    return $hasArabic && $hasSpaces && mb_strlen(trim($normalized), 'UTF-8') >= 6;
}

function buildArabicPhraseSearchTerms($keyword)
{
    $normalized = normalizedArabic($keyword ?? '');
    $noTashkeel = removeTashkeel($normalized);
    $tokens = array_values(array_filter(preg_split('/\s+/u', trim($noTashkeel)) ?: []));

    return [
        'normalized' => $normalized,
        'no_tashkeel' => $noTashkeel,
        'tokens' => $tokens,
    ];
}

/**
 * Build optimized search query for Arabic text
 * Handles both with and without tashkeel scenarios
 * 
 * @param string $keyword - user input
 * @return array with keys: 'normalized', 'no_tashkeel', 'boolean_query', 'ngrams'
 */
function buildArabicSearchQuery($keyword)
{
    $normalized = normalizedArabic($keyword);
    $noTashkeel = removeTashkeel($normalized);
    $booleanQuery = buildFulltextBooleanQuery($normalized);
    $ngrams = generateNGrams($normalized);

    return [
        'normalized' => $normalized,
        'no_tashkeel' => $noTashkeel,
        'boolean_query' => $booleanQuery,
        'ngrams' => $ngrams,
        'has_tashkeel' => containsTashkeel($keyword),
    ];
}

/**
 * Sanitize search query for SQL LIKE operations
 * Escapes special wildcard characters
 * 
 * @param string $query
 * @return string
 */
function sanitizeForLike($query)
{
    return str_replace(['%', '_'], ['\\%', '\\_'], $query);
}

/**
 * Build multiple search strategies for comprehensive matching
 * 
 * Returns an array of search conditions to use with Laravel queries
 * 
 * @param string $keyword - user search input
 * @param array $columns - columns to search in
 * @return array
 */
function buildMultiStrategySearchConditions($keyword, $columns = ['ar_title', 'search_title'])
{
    $queries = buildArabicSearchQuery($keyword);

    $conditions = [
        // Strategy 1: FULLTEXT Boolean Mode (exact phrases)
        [
            'type' => 'fulltext_boolean',
            'query' => $queries['boolean_query'],
            'priority' => 100,
        ],

        // Strategy 2: Prefix matching (starts with)
        [
            'type' => 'prefix',
            'query' => $queries['normalized'],
            'priority' => 80,
        ],

        // Strategy 3: No-tashkeel matching
        [
            'type' => 'no_tashkeel',
            'query' => $queries['no_tashkeel'],
            'priority' => 60,
        ],

        // Strategy 4: N-gram substring matching
        [
            'type' => 'ngram',
            'query' => $queries['ngrams'],
            'priority' => 40,
        ],
    ];

    return $conditions;
}

/**
 * Format search query results with relevance metadata
 * Useful for debugging and optimization
 * 
 * @param mixed $results - Eloquent collection
 * @param string $keyword - original search keyword
 * @param string $scoreField - field to calculate score from (default 'ar_title')
 * @return array
 */
function formatSearchResults($results, $keyword, $scoreField = 'ar_title')
{
    $normalized = normalizedArabic($keyword);

    return $results->map(function ($result) use ($normalized, $scoreField) {
        $score = calculateSearchScore($normalized, $result->{$scoreField});

        return array_merge(
            $result->toArray(),
            ['search_score' => $score]
        );
    })->sortByDesc('search_score')->values()->all();
}
