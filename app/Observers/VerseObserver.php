<?php

namespace App\Observers;

use App\Models\Verse;

class VerseObserver
{
    /**
     * Handle the Verse "creating" event.
     * Populate search fields when creating new verses
     */
    public function creating(Verse $verse): void
    {
        $this->populateSearchFields($verse);
    }

    /**
     * Handle the Verse "updating" event.
     * Populate search fields when updating verses
     */
    public function updating(Verse $verse): void
    {
        $this->populateSearchFields($verse);
    }

    /**
     * Handle the Verse "created" event.
     */
    public function created(Verse $verse): void
    {
        //
    }

    /**
     * Handle the Verse "updated" event.
     */
    public function updated(Verse $verse): void
    {
        //
    }

    /**
     * Handle the Verse "deleted" event.
     */
    public function deleted(Verse $verse): void
    {
        //
    }

    /**
     * Handle the Verse "restored" event.
     */
    public function restored(Verse $verse): void
    {
        //
    }

    /**
     * Handle the Verse "force deleted" event.
     */
    public function forceDeleted(Verse $verse): void
    {
        //
    }

    /**
     * Populate all search-related fields
     * Called on create and update
     * 
     * @param Verse $verse
     * @return void
     */
    private function populateSearchFields(Verse $verse): void
    {
        // Only populate if ar_title is set
        if (!empty($verse->ar_title)) {
            // search_title: Full normalization (remove diacritics, special chars, etc)
            $verse->search_title = normalizedArabic($verse->ar_title);

            // search_title_no_tashkeel: Keep character variants, only remove diacritics
            $verse->search_title_no_tashkeel = removeTashkeel($verse->search_title);

            // search_title_ngrams: N-grams for substring matching
            $verse->search_title_ngrams = generateNGrams($verse->search_title);
        }
    }
}
