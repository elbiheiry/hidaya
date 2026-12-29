<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DiagnoseQueueJobs extends Command
{
    protected $signature = 'diagnose:queue';
    protected $description = 'Diagnose queue job issues';

    public function handle()
    {
        $this->info('=== Queue Diagnostics ===');

        // Check queue config
        $this->info("\n1. Queue Driver: " . config('queue.default'));
        $this->info("   Default Connection: " . config('queue.connections.' . config('queue.default')));

        // Check jobs table
        $pendingCount = DB::table('jobs')->count();
        $this->info("\n2. Pending Jobs in Queue: " . $pendingCount);

        // Show pending jobs
        if ($pendingCount > 0) {
            $jobs = DB::table('jobs')->limit(5)->get();
            foreach ($jobs as $job) {
                $this->line("   - ID: {$job->id}, Queue: {$job->queue}, Attempts: {$job->attempts}");
            }
        }

        // Check failed jobs
        $failedCount = DB::table('failed_jobs')->count();
        $this->info("\n3. Failed Jobs: " . $failedCount);

        if ($failedCount > 0) {
            $failed = DB::table('failed_jobs')->orderBy('failed_at', 'desc')->limit(3)->get();
            foreach ($failed as $job) {
                $this->line("   - ID: {$job->id}");
                $this->line("     Exception: {$job->exception}");
                $this->line("     ---");
            }
        }

        // Check job batches
        $batchCount = DB::table('job_batches')->count();
        $this->info("\n4. Job Batches: " . $batchCount);

        $pendingBatches = DB::table('job_batches')
            ->where('finished_at', null)
            ->count();
        $this->info("   Pending Batches: " . $pendingBatches);

        // Check for UploadPlaylistAudioFile jobs specifically
        $audioFileJobs = DB::table('jobs')
            ->where('payload', 'like', '%UploadPlaylistAudioFile%')
            ->count();
        $this->info("\n5. UploadPlaylistAudioFile Jobs: " . $audioFileJobs);

        $this->info("\n=== To Fix ===");
        $this->info("1. Start queue worker: php artisan queue:work");
        $this->info("2. Monitor jobs: php artisan queue:monitor");
        $this->info("3. Retry failed: php artisan queue:retry all");
    }
}
