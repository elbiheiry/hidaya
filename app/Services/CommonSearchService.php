<?php

namespace App\Services;

use App\Http\Resources\VerseResource;
use App\Models\AthkarCategory;
use App\Models\Chapter;
use App\Models\DuaCategory;
use App\Models\MusicAlbum;
use App\Models\Reciter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class CommonSearchService
{
    protected $locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];

    public function search(Request $request, ?array $locales = null): array
    {
        if ($locales !== null) {
            $this->locales = $locales;
        }
        try {
            $type = strtoupper(trim((string) $request->type));
            $locale = App::getLocale();
            switch ($type) {
                case 'QURAN':
                    $data = $this->searchVerses($request, $locale);
                    break;

                case 'DUA':
                    $select_fields = 'id,'.$locale.'_title as title,image';
                    $data = DuaCategory::selectRaw($select_fields)->where('status', 1);
                    $this->searchLocalizedTitles($data, 'dua_categories', $request->keyword);
                    $data = $data->orderBy('id', 'ASC')->paginate(10);
                    break;
                case 'ATHKAR':
                    $select_fields = 'id,'.$locale.'_title as title,image';
                    $data = AthkarCategory::selectRaw($select_fields)->where('status', 1);
                    $this->searchLocalizedTitles($data, 'athkar_categories', $request->keyword);
                    $data = $data->orderBy('id', 'ASC')->paginate(10);
                    break;

                case 'RECITER':
                    $select_fields = 'id,'.$locale.'_title as title,'.$locale.'_description as description,image';
                    $data = Reciter::selectRaw($select_fields)->where('status', 1);
                    $this->searchLocalizedTitles($data, 'reciters', $request->keyword);
                    $data = $data->orderBy('id', 'ASC')->paginate(10);
                    break;
                case 'ANASHEED':
                    $select_fields = 'music_album.id,music_album.'.$locale.'_title as title,music_album.image';
                    $data = MusicAlbum::selectRaw($select_fields)->where('music_album.status', 1)->has('songs');
                    $this->searchLocalizedTitles($data, 'music_album', $request->keyword);
                    $data = $data->orderBy('music_album.id', 'ASC')->paginate(10);
                    break;
                default:
                    return ['status' => 'false', 'message' => trans('api_common.somewrong'), 'data' => []];
            }
            if (isset($data[0])) {
                $status = 'true';
                $message = trans('api_common.search.success');
            } else {
                $status = 'true';
                $message = trans('api_common.search.not_found');
                $data = [];
            }
            $additionalData = [];
            if ($type === 'QURAN' && $request->boolean('include_suggestions') && $this->searchSubType($request->sub_type) === 'VERSE') {
                $additionalData['suggestions'] = isset($data[0]) ? [] : $this->searchSuggestions((string) $request->keyword);
            }
        } catch (\Exception $ex) {
            $status = 'false';
            $message = trans('api_common.somewrong');
            $data = $ex->getMessage().$ex->getLine();
            $additionalData = [];
        }

        return ['status' => $status, 'message' => $message, 'data' => $data] + $additionalData;
    }

    protected function searchLocalizedTitles($query, $table, $keyword)
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return;
        }

        $normalized = $this->searchArabicText($keyword);
        $query->where(function ($query) use ($table, $keyword, $normalized) {
            foreach ($this->locales as $locale) {
                $query->orWhere($table.'.'.$locale.'_title', 'LIKE', '%'.$keyword.'%');
            }
            if ($this->isArabicSearch($keyword)) {
                $query->orWhere($table.'.search_title', 'LIKE', '%'.$normalized.'%');
                if ($normalized !== $keyword) {
                    $query->orWhere($table.'.ar_title', 'LIKE', '%'.$normalized.'%');
                }
            }
        });
    }

    /**
     * Search verses with advanced filtering
     *
     * @param  Request  $request
     * @param  string  $locale
     * @return mixed
     */
    protected function searchVerses($request, $locale)
    {
        $keyword = trim((string) $request->keyword);
        $subType = $this->searchSubType($request->sub_type);
        $isArabic = $this->isArabicSearch($keyword);
        $search = $isArabic ? $this->searchArabicText($keyword) : mb_strtolower($keyword, 'UTF-8');
        $page = max(1, (int) ($request->page ?? 1));
        $perPage = 5;
        $chapters = Chapter::where('status', 1)->where('for_kids', 0)
            ->with(['verses' => fn ($query) => $query->where('status', 1)->orderBy('verse_number')])
            ->orderBy('id')->get();
        $groups = collect();

        if ($search === '') {
            return $this->searchPaginator($groups, $page, $perPage, $request);
        }

        if ($subType === 'CHAPTER') {
            $chapterMatches = $chapters->map(function ($chapter) use ($locale, $search, $keyword, $isArabic) {
                $titles = $isArabic
                    ? [$this->searchArabicText((string) $chapter->search_title), $this->searchArabicText((string) $chapter->ar_title)]
                    : [mb_strtolower(trim((string) $chapter->{$locale.'_title'}), 'UTF-8')];
                $rank = in_array($search, $titles, true) ? 0 : (collect($titles)->contains(fn ($title) => $title !== '' && mb_strpos($title, $search, 0, 'UTF-8') !== false) ? 1 : 2);
                if ($rank === 2 && $isArabic) {
                    $rank = mb_strpos((string) $chapter->ar_title, $keyword, 0, 'UTF-8') !== false ? 1 : 2;
                }

                return [$chapter, $rank];
            })->filter(fn ($item) => $item[1] < 2)->sortBy(fn ($item) => $item[1])->values();

            foreach ($chapterMatches as [$chapter, $rank]) {
                $verses = $this->matchingSearchVerses($chapter, $keyword, $search, $locale, $isArabic, 'CHAPTER')->pluck('verse');
                $groups->push($this->searchChapterResult($chapter, $locale, $verses));
            }

            return $this->searchPaginator($groups, $page, $perPage, $request);
        }

        $explicit = $isArabic && $subType === 'VERSE' ? $this->searchChapterVerseTarget($keyword, $chapters) : null;
        if ($explicit !== null) {
            $chapters = $chapters->where('id', $explicit[0]);
        }

        foreach ($chapters as $chapter) {
            $verses = $this->matchingSearchVerses($chapter, $keyword, $search, $locale, $isArabic, $subType, $explicit[1] ?? null);
            if ($verses->isNotEmpty()) {
                $groups->push(['rank' => $verses->first()['rank'], 'chapter' => $this->searchChapterResult($chapter, $locale, $verses->pluck('verse'))]);
            }
        }

        if ($subType === 'VERSE') {
            $groups = $groups->sortByDesc('rank')->values();
        }

        return $this->searchPaginator($groups->pluck('chapter'), $page, $perPage, $request);
    }

    protected function matchingSearchVerses($chapter, $keyword, $search, $locale, $isArabic, $subType, $verseNumber = null)
    {
        $tokens = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $variants = $isArabic && $subType === 'VERSE' ? $this->searchTokenGroups(array_slice($tokens, 0, 12)) : [];
        $compact = preg_replace('/\s+/u', '', $search);
        $length = mb_strlen($compact, 'UTF-8');
        $results = collect();

        foreach ($chapter->verses as $verse) {
            if ($verseNumber !== null && (int) $verse->verse_number !== $verseNumber) {
                continue;
            }
            if ($verseNumber !== null) {
                $results->push(['verse' => $verse, 'rank' => 3]);

                continue;
            }

            if ($subType === 'TOPIC') {
                $keywords = preg_split('/\R/u', (string) $verse->keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($keywords as $topic) {
                    $topic = $isArabic ? $this->searchArabicText($topic) : mb_strtolower(trim($topic), 'UTF-8');
                    if ($topic === $search) {
                        $results->push(['verse' => $verse, 'rank' => 3]);
                        break;
                    }
                }

                continue;
            }

            if (! $isArabic) {
                $title = mb_strtolower(trim((string) $verse->{$locale.'_title'}), 'UTF-8');
                if ($subType === 'CHAPTER' || $length >= 4) {
                    if (mb_strpos($title, $search, 0, 'UTF-8') !== false) {
                        $results->push(['verse' => $verse, 'rank' => $title === $search ? 3 : 2]);
                    }
                } elseif ($title === $search) {
                    $results->push(['verse' => $verse, 'rank' => 3]);
                }

                continue;
            }

            $titles = $isArabic
                ? [$this->searchArabicText((string) $verse->search_title), $this->searchArabicText((string) $verse->ar_title)]
                : [mb_strtolower(trim((string) $verse->{$locale.'_title'}), 'UTF-8')];
            $titles = array_values(array_filter(array_unique($titles), fn ($title) => $title !== ''));
            $rank = 0;
            foreach ($titles as $title) {
                if ($title === $search) {
                    $rank = max($rank, 3);
                } elseif ($length >= 4) {
                    if ($this->searchContainsPhrase($title, $search)) {
                        $rank = max($rank, 2);
                    } elseif ($subType === 'VERSE' && $this->searchTokensMatch($title, $variants)) {
                        $rank = max($rank, 1);
                    }
                } elseif ($length === 3 && ! in_array($search, ['الم', 'الر', 'اله'], true) && mb_strpos($title, $search, 0, 'UTF-8') !== false) {
                    $rank = max($rank, 1);
                }
                if ($length <= 3 && $this->searchContainsPhrase($title, $search)) {
                    $rank = max($rank, 2);
                }
                if ($length === 2) {
                    foreach (['و', 'ف'] as $prefix) {
                        if ($this->searchContainsPhrase($title, $prefix.$search)) {
                            $rank = max($rank, 1);
                        }
                    }
                }
            }
            if ($rank > 0) {
                $results->push(['verse' => $verse, 'rank' => $rank]);
            }
        }

        return $results->sortByDesc('rank')->values();
    }

    protected function searchChapterResult($chapter, $locale, $verses)
    {
        $verses = $verses->take(20)->values();

        return [
            'id' => (int) $chapter->id,
            'title' => (string) $chapter->{$locale.'_title'},
            'image' => (string) $chapter->image,
            'verses_count' => $verses->count(),
            'verses' => VerseResource::collection($verses)->resolve(),
        ];
    }

    protected function searchPaginator($items, $page, $perPage, $request)
    {
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    protected function isArabicSearch($keyword)
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $keyword);
    }

    protected function searchSubType($subType)
    {
        $subType = strtoupper(trim((string) $subType));

        return in_array($subType, ['CHAPTER', 'SURAH'], true) ? 'CHAPTER'
            : (in_array($subType, ['TOPIC', 'KEYWORD'], true) ? 'TOPIC' : 'VERSE');
    }

    protected function searchSuggestions($keyword)
    {
        $search = $this->searchArabicText($keyword);
        $length = mb_strlen($search, 'UTF-8');
        if ($length < 4 || $length > 40 || ! preg_match('/^[\x{0621}-\x{064A}]+$/u', $search)) {
            return [];
        }

        $titles = DB::table('verses')
            ->join('chapters', 'chapters.id', '=', 'verses.chapter_id')
            ->where('verses.status', 1)->where('chapters.status', 1)->where('chapters.for_kids', 0)
            ->orderBy('verses.id')->pluck('verses.ar_title');
        $vocabulary = [];
        foreach ($titles as $title) {
            foreach (preg_split('/\s+/u', (string) $title, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $candidate = $this->searchArabicText($word);
                $size = mb_strlen($candidate, 'UTF-8');
                if ($size >= max(4, $length - 1) && $size <= $length + 1) {
                    $vocabulary[$candidate] ??= $word;
                }
            }
        }
        $suggestions = [];
        foreach ($vocabulary as $candidate => $word) {
            if ($this->searchSingleEdit($search, (string) $candidate)) {
                $suggestions[$candidate] = $word;
            }
        }
        ksort($suggestions, SORT_STRING);

        return array_slice(array_values($suggestions), 0, 3);
    }

    protected function searchSingleEdit($first, $second)
    {
        $first = mb_str_split($first, 1, 'UTF-8');
        $second = mb_str_split($second, 1, 'UTF-8');
        $firstLength = count($first);
        $secondLength = count($second);
        if (abs($firstLength - $secondLength) > 1 || $first === $second) {
            return false;
        }
        $i = $j = $edits = 0;
        while ($i < $firstLength && $j < $secondLength) {
            if ($first[$i] === $second[$j]) {
                $i++;
                $j++;

                continue;
            }
            if (++$edits > 1) {
                return false;
            }
            if ($firstLength >= $secondLength) {
                $i++;
            }
            if ($secondLength >= $firstLength) {
                $j++;
            }
        }

        return $edits + ($firstLength - $i) + ($secondLength - $j) === 1;
    }

    protected function searchArabicText($value)
    {
        $value = (string) $value;
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        $value = str_replace("\u{0640}\u{0654}", "\u{0626}", $value);
        $value = str_replace(["\u{0622}", "\u{0623}", "\u{0625}", "\u{0671}", "\u{0621}"], "\u{0627}", $value);
        $value = str_replace(["\u{0626}", "\u{0649}"], "\u{064A}", $value);
        $value = str_replace("\u{0624}", "\u{0648}", $value);
        $value = str_replace("\u{0629}", "\u{0647}", $value);
        $value = str_replace("\u{FDF2}", 'الله', $value);
        $value = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}\p{Cf}]/u', '', $value);
        $value = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $value);
        $value = preg_replace('/\s+/u', ' ', $value);
        $value = preg_replace('/\x{0627}{2,}/u', 'ا', $value);

        return trim($value);
    }

    protected function searchContainsPhrase($title, $search)
    {
        if ($title === '' || $search === '') {
            return false;
        }

        return preg_match('/(?:^|[^\p{L}\p{N}])'.preg_quote($search, '/').'(?:$|[^\p{L}\p{N}])/u', $title) === 1;
    }

    protected function searchTokenVariants($token)
    {
        $variants = [$token];
        if (mb_strlen($token, 'UTF-8') >= 5 && mb_substr($token, 0, 2, 'UTF-8') === 'ال') {
            $variants[] = mb_substr($token, 2, null, 'UTF-8');
        }
        if (mb_substr($token, 0, 2, 'UTF-8') === 'لل' && mb_strlen($token, 'UTF-8') >= 3) {
            $variants[] = 'ال'.mb_substr($token, 1, null, 'UTF-8');
        }
        if (mb_strlen($token, 'UTF-8') >= 4 && in_array(mb_substr($token, 0, 1, 'UTF-8'), ['و', 'ف', 'ب', 'ك'], true)) {
            $variants[] = mb_substr($token, 1, null, 'UTF-8');
        }
        foreach ($variants as $variant) {
            $characters = mb_str_split($variant, 1, 'UTF-8');
            $positions = array_keys($characters, 'ا', true);
            $positions = array_values(array_filter($positions, fn ($index) => $index > 0));
            for ($mask = 1; $mask < (1 << min(count($positions), 3)); $mask++) {
                $short = $characters;
                $withWaw = $characters;
                foreach ($positions as $bit => $index) {
                    if ($bit < 3 && $mask & (1 << $bit)) {
                        unset($short[$index]);
                        $withWaw[$index] = 'و';
                    }
                }
                $variants[] = implode('', $short);
                $variants[] = implode('', $withWaw);
            }
        }

        return array_values(array_unique(array_filter($variants, fn ($variant) => mb_strlen($variant, 'UTF-8') >= 2)));
    }

    protected function searchTokenGroups($tokens)
    {
        $groups = [];
        foreach ($tokens as $index => $token) {
            if ($index > 0 && $tokens[$index - 1] === 'يا') {
                continue;
            }
            if ($token === 'يا' && isset($tokens[$index + 1])) {
                $next = $tokens[$index + 1];
                $groups[] = array_unique(array_merge(
                    [$token.' '.$next, $token.$next],
                    $this->searchTokenVariants($token.$next),
                    $this->searchTokenVariants('ي'.$next)
                ));

                continue;
            }
            $groups[] = $this->searchTokenVariants($token);
        }

        return $groups;
    }

    protected function searchTokensMatch($title, $variants)
    {
        if (empty($variants)) {
            return false;
        }
        foreach ($variants as $options) {
            $matched = false;
            foreach ($options as $option) {
                if (mb_strpos($title, $option, 0, 'UTF-8') !== false) {
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                return false;
            }
        }

        return true;
    }

    protected function searchChapterVerseTarget($keyword, $chapters)
    {
        if (! preg_match('/^(.+?)\s*(?:رقم|اية|آية|الاية|الايه)\s*[:\-]?\s*([0-9٠-٩]+)$/u', $keyword, $matches)) {
            return null;
        }
        $number = strtr($matches[2], ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $title = trim($matches[1]);
        $normalized = $this->searchArabicText($title);
        if ($normalized === '' || (int) $number < 1) {
            return null;
        }
        $chapter = $chapters->first(fn ($chapter) => $this->searchArabicText((string) $chapter->search_title) === $normalized || $this->searchArabicText((string) $chapter->ar_title) === $normalized);
        $chapter = $chapter ?? $chapters->first(fn ($chapter) => mb_strpos($this->searchArabicText((string) $chapter->ar_title), $normalized, 0, 'UTF-8') !== false);

        return $chapter ? [(int) $chapter->id, (int) $number] : null;
    }
}
