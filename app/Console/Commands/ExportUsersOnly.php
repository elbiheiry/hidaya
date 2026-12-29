<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExportUsersOnly extends Command
{
    protected $signature = 'users:export-only
                            {--exclude=1,2,351 : Comma-separated user IDs to exclude}
                            {--path=storage/app/users_only.json : Output file path}';

    protected $description = 'Export users (excluding specific IDs) to a JSON file';

    public function handle(): int
    {
        $excludeIds = collect(explode(',', (string) $this->option('exclude')))
            ->map(static fn($id) => (int) trim($id))
            ->filter(static fn($id) => $id > 0)
            ->values()
            ->all();

        $users = DB::table('users')
            ->when(!empty($excludeIds), function ($query) use ($excludeIds) {
                $query->whereNotIn('id', $excludeIds);
            })
            ->orderBy('id')
            ->get();

        $payload = [
            'exported_at' => now()->toDateTimeString(),
            'excluded_ids' => $excludeIds,
            'users_count' => $users->count(),
            'users' => $users,
        ];

        $relativePath = (string) $this->option('path');
        $absolutePath = str_starts_with($relativePath, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:\\\\/', $relativePath)
            ? $relativePath
            : base_path($relativePath);

        $directory = dirname($absolutePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($absolutePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Users exported: {$payload['users_count']}");
        $this->info("File written to: {$absolutePath}");

        return self::SUCCESS;
    }
}
