<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add enhanced search columns for improved Quran search functionality
     * - search_title: Fully normalized text with diacritics removed
     * - search_title_no_tashkeel: Text with only tashkeel removed (keeps character variants)
     * - search_title_ngrams: N-gram index for substring/partial matching
     */
    public function up(): void
    {
        Schema::table('verses', function (Blueprint $table) {
            // Add search_title if not exists
            if (!Schema::hasColumn('verses', 'search_title')) {
                $table->longText('search_title')
                    ->nullable()
                    ->after('ar_title')
                    ->comment('Normalized text for full-text search');
            }

            // Add search_title_no_tashkeel if not exists
            if (!Schema::hasColumn('verses', 'search_title_no_tashkeel')) {
                $table->longText('search_title_no_tashkeel')
                    ->nullable()
                    ->after('search_title')
                    ->comment('Text with diacritics removed for flexible matching');
            }

            // Add search_title_ngrams if not exists
            if (!Schema::hasColumn('verses', 'search_title_ngrams')) {
                $table->string('search_title_ngrams', 3000)
                    ->nullable()
                    ->after('search_title_no_tashkeel')
                    ->comment('N-grams for substring/partial word search');
            }
        });

        // Add FULLTEXT indexes only if they don't already exist
        $existingIndexes = collect(DB::select("SHOW INDEX FROM verses WHERE Index_type = 'FULLTEXT'"))
            ->pluck('Column_name')->toArray();

        if (!in_array('search_title', $existingIndexes)) {
            DB::statement('ALTER TABLE verses ADD FULLTEXT INDEX ft_search_title (search_title)');
        }
        if (!in_array('search_title_no_tashkeel', $existingIndexes)) {
            DB::statement('ALTER TABLE verses ADD FULLTEXT INDEX ft_search_no_tashkeel (search_title_no_tashkeel)');
        }
        if (!in_array('search_title_ngrams', $existingIndexes)) {
            DB::statement('ALTER TABLE verses ADD FULLTEXT INDEX ft_ngrams (search_title_ngrams)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verses', function (Blueprint $table) {
            $table->dropFullTextIndex(['search_title']);
            $table->dropFullTextIndex(['search_title_no_tashkeel']);
            $table->dropFullTextIndex(['search_title_ngrams']);

            $table->dropColumn('search_title');
            $table->dropColumn('search_title_no_tashkeel');
            $table->dropColumn('search_title_ngrams');
        });
    }
};
