<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\CommonController;
use App\Models\DuaCategory;
use App\Services\CommonSearchService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommonSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        $this->app->setLocale('ar');

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->string('ar_title')->default('');
            $table->string('en_title')->default('');
            $table->string('search_title')->default('');
            $table->string('image')->default('');
            $table->boolean('status')->default(true);
            $table->boolean('for_kids')->default(false);
        });
        Schema::create('verses', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('chapter_id');
            $table->unsignedInteger('verse_number');
            foreach (['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'] as $locale) {
                $table->text($locale . '_title')->nullable();
            }
            $table->text('search_title')->nullable();
            $table->text('keyword')->nullable();
            $table->text('description')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
        Schema::create('dua_categories', function (Blueprint $table) {
            $table->id();
            foreach (['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'] as $locale) {
                $table->string($locale . '_title')->nullable();
            }
            $table->string('search_title')->nullable();
        });
    }

    public function test_arabic_phrase_ranking_and_short_word_boundaries(): void
    {
        $partial = $this->chapter('سورة', ['مع اللهما', 'سمع الله']);
        $phrase = $this->chapter('أخرى', ['قبل مع الله بعد', 'مَعَ اللَّهِ']);
        $separate = $this->chapter('غير مطابق', ['مع غير الله']);

        $result = $this->search('مَعَ اللَّهِ');
        $this->assertSame([$phrase, $partial, $separate], array_column($result->items(), 'id'));
        $this->assertSame(['مَعَ اللَّهِ', 'قبل مع الله بعد'], array_column($result->items()[0]['verses'], 'ar_title'));

        $partial = $this->chapter('ثالثة', ['المص']);
        $exact = $this->chapter('رابعة', ['الٓمٓ', 'الم في نص']);
        $result = $this->search('الم');
        $this->assertSame([$exact], array_column($result->items(), 'id'));
        $this->assertSame(['الٓمٓ', 'الم في نص'], array_column($result->items()[0]['verses'], 'ar_title'));
        $this->assertNotContains($partial, array_column($result->items(), 'id'));
    }

    public function test_topic_matches_complete_keyword_lines_only_and_aliases(): void
    {
        $partial = $this->chapter('أولى', ['نص']);
        DB::table('verses')->where('chapter_id', $partial)->update(['keyword' => 'طغيان', 'description' => 'طغى']);
        $exact = $this->chapter('ثانية', ['نص آخر']);
        DB::table('verses')->where('chapter_id', $exact)->update(['keyword' => "العلق\r\nطَغَى"]);

        foreach (['TOPIC', 'keyword'] as $subType) {
            $result = $this->search('طغى', $subType);
            $this->assertSame([$exact], array_column($result->items(), 'id'));
            $this->assertSame(1, $result->items()[0]['verses_count']);
        }
    }

    public function test_chapter_aliases_and_explicit_arabic_verse_numbers(): void
    {
        $partial = $this->chapter('العلق أخرى', ['نص']);
        $exact = $this->chapter('العلق', ['الأولى', 'الثانية']);
        $result = $this->search('العلق', 'surah');
        $this->assertSame([$exact, $partial], array_column($result->items(), 'id'));
        $this->assertSame(5, $result->perPage());

        foreach (['العلق رقم ٢', 'العلق آية 2'] as $query) {
            $result = $this->search($query, 'ayah');
            $this->assertSame([$exact], array_column($result->items(), 'id'));
            $this->assertSame(['الثانية'], array_column($result->items()[0]['verses'], 'ar_title'));
        }
    }

    public function test_localized_verses_and_title_searches(): void
    {
        $this->app->setLocale('en');
        $chapter = $this->chapter('سورة', ['نص']);
        DB::table('verses')->where('chapter_id', $chapter)->update(['en_title' => 'abc']);
        $this->chapter('أخرى', ['نص آخر']);
        DB::table('verses')->where('chapter_id', '!=', $chapter)->update(['en_title' => 'abc longer']);
        $this->assertSame([$chapter], array_column($this->search('abc')->items(), 'id'));

        DB::table('dua_categories')->insert(['ar_title' => 'دعاء', 'en_title' => 'A morning prayer']);
        $query = DuaCategory::query();
        $service = new class extends CommonSearchService {
            public function titles($query, $keyword)
            {
                $this->searchLocalizedTitles($query, 'dua_categories', $keyword);
            }
        };
        $service->titles($query, 'morning');
        $this->assertSame(1, $query->count());
    }

    public function test_arabic_variants_and_joined_vocative_match_indexed_verses(): void
    {
        $prayer = $this->chapter('سورة', ['وَأَقَامَ صَلَاةً']);
        DB::table('verses')->where('chapter_id', $prayer)->update(['search_title' => 'واقام صلاه']);
        $vocative = $this->chapter('أخرى', ['وَنَادَوۡاْ يَٰمَٰلِكُ لِيَقۡضِ عَلَيۡنَا رَبُّكَ']);
        DB::table('verses')->where('chapter_id', $vocative)->update(['search_title' => 'ونادوا يملك ليقض علينا ربك']);
        $this->chapter('غير مطابق', ['وَنَادَوْا مَلِكًا']);

        $this->assertSame([$prayer], array_column($this->search('الصلاة')->items(), 'id'));
        $this->assertSame([$vocative], array_column($this->search('ونادوا يا مالك')->items(), 'id'));
    }

    public function test_reference_short_queries_match_only_whole_words_and_keep_exact_order_across_pages(): void
    {
        foreach (['ن', 'طه', 'الم', 'الر', 'إله'] as $query) {
            DB::table('verses')->delete();
            DB::table('chapters')->delete();
            $this->chapter('سورة', [$query . 'ص', 'س' . $query]);
            $word = $this->chapter('سورة', [$query . ' تلك آيات', 'قبل ' . $query . ' بعد', 'قبل ' . $query]);
            $exact = $this->chapter('سورة', [$query]);
            $result = $this->search($query);
            $this->assertSame([$exact, $word], array_column($result->items(), 'id'), $query);
            $this->assertSame([$query, $query . ' تلك آيات', 'قبل ' . $query . ' بعد', 'قبل ' . $query], $this->verseTitles($result), $query);
        }

        DB::table('verses')->delete();
        DB::table('chapters')->delete();
        $word = $this->chapter('سورة', ['المص', 'الم في نص']);
        $exact = [];
        for ($index = 0; $index < 6; $index++) {
            $exact[] = $this->chapter('سورة', ['الٓمٓ']);
        }
        $first = $this->search('الٓمٓ');
        $second = $this->search('الم', 'VERSE', 2);
        $this->assertSame(7, $first->total());
        $this->assertSame(array_slice($exact, 0, 5), array_column($first->items(), 'id'));
        $this->assertSame([$exact[5], $word], array_column($second->items(), 'id'));
        $this->assertSame(['الٓمٓ', 'الم في نص'], $this->verseTitles($second));
    }

    public function test_reference_ticket_searches_and_index_spellings(): void
    {
        $cases = [
            ['ونادوا يا مالك', 'وَنَادَوْا يَا مَالِكُ لِيَقْضِ عَلَيْنَا رَبُّكَ', null],
            ['الصلاة', 'وَأَقِيمُوا الصَّلَاةَ', null],
            ['الصلاة', 'وَأَقَامَ صَلَاةً', null],
            ['غاف', 'غَافِرِ الذَّنْبِ', null],
            ['فلق', 'قُلْ أَعُوذُ بِرَبِّ الْفَلَقِ', null],
            ['أعجمي', 'أَأَعْجَمِيٌّ وَعَرَبِيٌّ', null],
            ['آل', 'وَآلَ عِمْرَانَ عَلَى الْعَالَمِينَ', null],
            ['فالتاليات ذكرا', 'فَالتَّالِيَاتِ ذِكْرًا', null],
            ['وقالوا يا ويلنا هذا يوم الدين', 'وَقَالُوا يَا وَيْلَنَا هَذَا يَوْمُ الدِّينِ', null],
            ['ونادوا يا مالك', 'وَنَادَوۡاْ يَٰمَٰلِكُ لِيَقۡضِ عَلَيۡنَا رَبُّكَ', 'ونادوا يملك ليقض علينا ربك'],
            ['الصلاة', 'وَيُقِيمُونَ ٱلصَّلَوٰةَ', 'ويقيمون الصلوه'],
            ['فالتاليات ذكرا', 'فَٱلتَّٰلِيَٰتِ ذِكۡرًا', 'فالتليت ذكرا'],
            ['وقالوا يا ويلنا هذا يوم الدين', 'وَقَالُواْ يَٰوَيۡلَنَا هَٰذَا يَوۡمُ ٱلدِّينِ', 'وقالوا يويلنا هذا يوم الدين'],
        ];
        foreach ($cases as [$query, $title, $index]) {
            DB::table('verses')->delete();
            DB::table('chapters')->delete();
            $id = $this->chapter('سورة', [$title]);
            if ($index !== null) {
                DB::table('verses')->where('chapter_id', $id)->update(['search_title' => $index]);
            }
            $result = $this->search($query);
            $this->assertSame([$id], array_column($result->items(), 'id'), $query);
            $this->assertContains($title, $this->verseTitles($result), $query);
        }
    }

    public function test_reference_surah_exact_single_letter_names_and_pagination(): void
    {
        foreach (['ق', 'ص'] as $query) {
            DB::table('verses')->delete();
            DB::table('chapters')->delete();
            $partial = [];
            for ($index = 0; $index < 6; $index++) {
                $partial[] = $this->chapter('اسم ' . $query . ' آخر', ['نص']);
            }
            $padded = $this->chapter(' ' . $query, ['نص']);
            $translated = $this->chapter($query, ['نص']);
            DB::table('chapters')->where('id', $translated)->update(['search_title' => 'سورة ' . $query]);
            $first = $this->search($query, 'CHAPTER');
            $second = $this->search($query, 'CHAPTER', 2);
            $this->assertSame(8, $first->total());
            $this->assertSame(array_merge([$padded, $translated], array_slice($partial, 0, 3)), array_column($first->items(), 'id'));
            $this->assertSame(array_slice($partial, 3), array_column($second->items(), 'id'));
        }
    }

    public function test_reference_phrase_ranking_and_hamza_variants(): void
    {
        $similar = $this->chapter('سورة', ['أَءِنَّا حَقًّا لَمَبْعُوثُونَ']);
        DB::table('verses')->where('chapter_id', $similar)->update(['search_title' => 'انا حقا لمبعوثون']);
        $exact = $this->chapter('سورة', ['أَءِنَّا لَمَبْعُوثُونَ']);
        DB::table('verses')->where('chapter_id', $exact)->update(['search_title' => 'انا لمبعوثون']);
        $this->assertSame([$exact, $similar], array_column($this->search('أءنا لمبعوثون')->items(), 'id'));

        $cases = [
            'المطمئنة' => 'يَا أَيَّتُهَا النَّفْسُ الْمُطْمَئِنَّةُ',
            'سنقرئك' => 'سَنُقْرِئُكَ فَلَا تَنْسَىٰ',
            'شاطئ' => 'مِنْ شَاطِئِ الْوَادِ الْأَيْمَنِ',
            'وأفئدتهم' => 'وَأَفْئِدَتُهُمْ هَوَاءٌ',
        ];
        foreach ($cases as $query => $title) {
            $id = $this->chapter('سورة', [$title]);
            $this->assertSame([$id], array_column($this->search($query)->items(), 'id'), $query);
        }
        $partial = $this->chapter('سورة', ['أَفَرَءَيۡتُم مَّا كُنتُمۡ تَعۡبُدُونَ']);
        DB::table('verses')->where('chapter_id', $partial)->update(['search_title' => 'افرءيتم ما كنتم تعبدون']);
        $exact = $this->chapter('سورة', ['أَفَرَءَيۡتَ ٱلَّذِي كَفَرَ']);
        DB::table('verses')->where('chapter_id', $exact)->update(['search_title' => 'افرءيت الذي كفر']);
        $this->assertSame([$exact, $partial], array_column($this->search('أفرأيت')->items(), 'id'));
    }

    public function test_reference_complete_phrases_rank_before_substrings_and_tokens(): void
    {
        $cases = [
            ['مع الله', 'مَعَ اللَّهِ', 'االه مع الله بل اكثرهم لا يعلمون', ['سمع الله', 'مع اللهما', 'الله مع']],
            ['من قبل', 'مِنْ قَبْلِ', 'جاء من قبل هذا', ['امن قبل', 'من قبله', 'قبل من']],
        ];
        foreach ($cases as [$query, $marked, $phrase, $partialTitles]) {
            DB::table('verses')->delete();
            DB::table('chapters')->delete();
            $partial = [];
            for ($index = 0; $index < 6; $index++) {
                $partial[] = $this->chapter('سورة', $partialTitles);
            }
            $phraseId = $this->chapter('سورة', [$partialTitles[0], $phrase]);
            foreach ([$query, $marked] as $keyword) {
                $first = $this->search($keyword);
                $second = $this->search($keyword, 'VERSE', 2);
                $this->assertSame(7, $first->total());
                $this->assertSame(array_merge([$phraseId], array_slice($partial, 0, 4)), array_column($first->items(), 'id'), $keyword);
                $this->assertSame($phrase, $this->verseTitles($first)[0], $keyword);
                $this->assertSame(array_slice($partial, 4), array_column($second->items(), 'id'), $keyword);
            }
        }
    }

    public function test_reference_topic_status_updates_and_exact_english_entries(): void
    {
        $partial = $this->chapter('سورة', ['partial']);
        DB::table('verses')->where('chapter_id', $partial)->update(['keyword' => 'enlightenment', 'description' => 'light']);
        $exact = $this->chapter('سورة', ['exact']);
        DB::table('verses')->where('chapter_id', $exact)->update(['keyword' => 'light']);
        $this->assertSame([$exact], array_column($this->search('light', 'TOPIC')->items(), 'id'));

        $first = $this->chapter('سورة', ['أول']);
        $second = $this->chapter('سورة', ['ثان']);
        DB::table('verses')->where('chapter_id', $first)->update(['keyword' => 'رَحْمَة']);
        $this->assertSame([$first], array_column($this->search('رحمة', 'TOPIC')->items(), 'id'));
        DB::table('verses')->where('chapter_id', $second)->update(['keyword' => 'رَحْمَة']);
        $this->assertSame([$first, $second], array_column($this->search('رحمة', 'TOPIC')->items(), 'id'));
        DB::table('verses')->where('chapter_id', $first)->update(['status' => 0]);
        $this->assertSame([$second], array_column($this->search('رحمة', 'TOPIC')->items(), 'id'));
    }

    public function test_reference_search_response_remains_unchanged_for_empty_and_unknown_types(): void
    {
        $controller = new class extends CommonController {
            public function response(array $additionalData = []) {}
        };
        $request = Request::create('/api/search', 'POST', ['type' => 'quran', 'keyword' => 'غير موجود', 'sub_type' => 'VERSE']);
        $controller->search($request);
        $this->assertSame('true', $controller->status);
        $this->assertSame([], $controller->data);
        $this->assertSame(['status', 'message', 'data', 'token', 'user_status', 'request_data'], array_keys(json_decode($controller->responseCopy(), true)));
        $request = Request::create('/api/search', 'POST', ['type' => 'invalid', 'keyword' => 'غير موجود']);
        $controller->search($request);
        $this->assertSame('false', $controller->status);
        $this->assertSame([], $controller->data);
    }

    public function test_reference_suggestions_are_opt_in_and_track_verse_and_chapter_changes(): void
    {
        $controller = new class extends CommonController {
            public $additionalData = [];
            public function response(array $additionalData = [])
            {
                $this->additionalData = $additionalData;
            }
        };
        $request = fn($keyword, $options = []) => Request::create('/api/search', 'POST', array_merge([
            'type' => 'QURAN', 'sub_type' => 'VERSE', 'keyword' => $keyword,
        ], $options));
        $chapter = $this->chapter('سورة', ['بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ']);
        $controller->search($request('الرحمنن'));
        $this->assertSame([], $controller->additionalData);
        $controller->search($request('الرحمنن', ['include_suggestions' => true]));
        $this->assertSame([], $controller->data);
        $this->assertContains('الرَّحْمَٰنِ', $controller->additionalData['suggestions']);
        $this->assertSame(['status', 'message', 'data', 'token', 'user_status', 'request_data', 'suggestions'], array_keys(json_decode($controller->responseCopy($controller->additionalData), true)));

        $controller->search($request('الر', ['include_suggestions' => true]));
        $this->assertSame([], $controller->additionalData['suggestions']);
        $controller->search($request('الرَّحْمَٰنِ', ['include_suggestions' => true]));
        $this->assertSame([], $controller->additionalData['suggestions']);
        $this->assertNotEmpty($controller->data->items());

        DB::table('verses')->where('chapter_id', $chapter)->update(['ar_title' => 'الرحمن']);
        $controller->search($request('الرحمنن', ['include_suggestions' => true]));
        $this->assertSame(['الرحمن'], $controller->additionalData['suggestions']);
        DB::table('chapters')->where('id', $chapter)->update(['status' => 0]);
        $controller->search($request('الرحمنن', ['include_suggestions' => true]));
        $this->assertSame([], $controller->additionalData['suggestions']);
    }

    public function test_reference_legacy_hamza_and_direct_verse_changes(): void
    {
        $cases = [
            ['أفرأيت', 'أَفَرَءَيۡتَ ٱلَّذِي كَفَرَ بِـَٔايَٰتِنَا', 'افرءيت الذي كفر بايتنا'],
            ['وأفئدتهم', 'مُهۡطِعِينَ مُقۡنِعِي رُءُوسِهِمۡ لَا يَرۡتَدُّ إِلَيۡهِمۡ طَرۡفُهُمۡۖ وَأَفۡـِٔدَتُهُمۡ هَوَآءٞ', 'مهطعين مقنعي رءوسهم لا يرتد اليهم طرفهم وافدتهم هواء'],
        ];
        foreach ($cases as [$query, $title, $index]) {
            DB::table('verses')->delete();
            DB::table('chapters')->delete();
            $id = $this->chapter('سورة', [$title]);
            DB::table('verses')->where('chapter_id', $id)->update(['search_title' => $index]);
            $this->chapter('سورة', ['وَأَفۡـِٔدَتُنَا نَصٌّ غَيْرُ مُطَابِقٍ']);
            $this->assertSame([$id], array_column($this->search($query)->items(), 'id'), $query);
            $this->assertSame([$title], $this->verseTitles($this->search($query)), $query);
        }

        DB::table('verses')->delete();
        DB::table('chapters')->delete();
        $first = $this->chapter('سورة', ['الم']);
        $second = $this->chapter('سورة', ['المص']);
        $this->assertSame([$first], array_column($this->search('الم')->items(), 'id'));
        DB::table('verses')->where('chapter_id', $second)->update(['search_title' => 'الٓمٓ', 'ar_title' => 'الٓمٓ']);
        $this->assertSame([$first, $second], array_column($this->search('الم')->items(), 'id'));
        DB::table('verses')->where('chapter_id', $first)->delete();
        $this->assertSame([$second], array_column($this->search('الم')->items(), 'id'));
    }

    private function chapter($title, array $verses): int
    {
        $id = DB::table('chapters')->insertGetId(['ar_title' => $title, 'en_title' => $title, 'search_title' => $title]);
        foreach ($verses as $index => $verse) {
            DB::table('verses')->insert([
                'chapter_id' => $id,
                'verse_number' => $index + 1,
                'ar_title' => $verse,
                'search_title' => $verse,
            ]);
        }
        return $id;
    }

    private function search($keyword, $subType = 'VERSE', $page = 1)
    {
        $request = Request::create('/api/search', 'POST', ['type' => 'QURAN', 'keyword' => $keyword, 'sub_type' => $subType, 'page' => $page]);
        $service = new class extends CommonSearchService {
            public function verses($request, $locale)
            {
                return $this->searchVerses($request, $locale);
            }
        };
        return $service->verses($request, $this->app->getLocale());
    }

    private function verseTitles($result): array
    {
        return collect($result->items())->flatMap(fn($chapter) => array_column($chapter['verses'], 'ar_title'))->all();
    }
}
