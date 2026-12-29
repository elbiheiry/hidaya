<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExportUsersWithTransactions extends Command
{
    protected $signature = 'users:export-with-transactions
                            {--exclude=1,2,351 : Comma-separated user IDs to exclude}
                            {--path=storage/app/users_with_transactions.json : Output file path}';

    protected $description = 'Export users (excluding specific IDs) with their user transactions to a JSON file';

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

        $userIds = $users->pluck('id')->all();

        $transactions = DB::table('user_transactions')
            ->when(!empty($userIds), function ($query) use ($userIds) {
                $query->whereIn('user_id', $userIds);
            }, function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->orderBy('created_at')
            ->get();

        $payload = [
            'exported_at' => now()->toDateTimeString(),
            'excluded_ids' => $excludeIds,
            'users_count' => $users->count(),
            'transactions_count' => $transactions->count(),
            'users' => $users,
            'user_transactions' => $transactions,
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
        $this->info("Transactions exported: {$payload['transactions_count']}");
        $this->info("File written to: {$absolutePath}");

        return self::SUCCESS;
    }
}
