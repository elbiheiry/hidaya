<?php

namespace App\Console\Commands;

use App\Models\Verse;
use Illuminate\Console\Command;

require_once base_path('app/Helpers/ArabicSearchHelper.php');

class PopulateVerseSearchFields extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'verses:populate-search-fields {--chunk=1000 : Number of records to process per chunk}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate search_title, search_title_no_tashkeel, and search_title_ngrams for all verses';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $chunkSize = (int) $this->option('chunk');
        $totalVerses = Verse::count();

        $this->info("Starting population of search fields for {$totalVerses} verses...");
        $this->newLine();

        $progressBar = $this->output->createProgressBar($totalVerses);
        $progressBar->start();

        Verse::chunk($chunkSize, function ($verses) use ($progressBar, $chunkSize) {
            foreach ($verses as $verse) {
                // Trigger the observer by touching the ar_title field
                if (!empty($verse->ar_title)) {
                    $verse->update([
                        'search_title' => normalizedArabic($verse->ar_title),
                        'search_title_no_tashkeel' => removeTashkeel(normalizedArabic($verse->ar_title)),
                        'search_title_ngrams' => generateNGrams(normalizedArabic($verse->ar_title)),
                    ]);
                }
                $progressBar->advance();
            }
        });

        $progressBar->finish();
        $this->newLine();

        $this->info('✓ Successfully populated search fields for all verses!');

        return Command::SUCCESS;
    }
}
