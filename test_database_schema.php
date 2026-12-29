<?php

/**
 * Test database schema after migration - Direct MySQL connection
 */

// Load environment variables
$envFile = __DIR__ . '/.env';
$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$env = [];
foreach ($lines as $line) {
    if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value, '\'"');
    }
}

echo "════════════════════════════════════════════════════════════\n";
echo "  DATABASE SCHEMA VERIFICATION\n";
echo "════════════════════════════════════════════════════════════\n\n";

try {
    // Create PDO connection
    $dsn = "mysql:host=" . ($env['DB_HOST'] ?? 'localhost') . ";dbname=" . ($env['DB_DATABASE'] ?? 'hidaya') . ";port=" . ($env['DB_PORT'] ?? 3306);
    $user = $env['DB_USERNAME'] ?? 'root';
    $pass = $env['DB_PASSWORD'] ?? '';

    echo "Connecting to database: {$env['DB_DATABASE']} @ {$env['DB_HOST']}\n";

    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✓ Database connection successful\n\n";

    // Check if columns exist
    echo "Checking verses table columns:\n";
    echo "─────────────────────────────────\n";

    $stmt = $pdo->query("
        SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = '" . ($env['DB_DATABASE'] ?? 'hidaya') . "' AND TABLE_NAME = 'verses'
        ORDER BY ORDINAL_POSITION
    ");

    $columns = $stmt->fetchAll(PDO::FETCH_OBJ);

    $searchColumns = ['search_title', 'search_title_no_tashkeel', 'search_title_ngrams'];
    $foundColumns = [];

    foreach ($columns as $col) {
        foreach ($searchColumns as $searchCol) {
            if ($col->COLUMN_NAME === $searchCol) {
                $foundColumns[] = $col->COLUMN_NAME;
                echo "✓ Found: {$col->COLUMN_NAME} ({$col->COLUMN_TYPE})\n";
            }
        }
    }

    echo "\n";

    // Check FULLTEXT indexes
    echo "Checking FULLTEXT indexes:\n";
    echo "──────────────────────────\n";

    $stmt = $pdo->query("
        SELECT INDEX_NAME, COLUMN_NAME, INDEX_TYPE
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = '" . ($env['DB_DATABASE'] ?? 'hidaya') . "' AND TABLE_NAME = 'verses'
        AND INDEX_TYPE = 'FULLTEXT'
        ORDER BY INDEX_NAME
    ");

    $indexes = $stmt->fetchAll(PDO::FETCH_OBJ);

    foreach ($indexes as $idx) {
        echo "✓ Index: {$idx->INDEX_NAME} on {$idx->COLUMN_NAME} ({$idx->INDEX_TYPE})\n";
    }

    if (empty($indexes)) {
        echo "⚠ No FULLTEXT indexes found yet\n";
    }

    echo "\n";

    // Summary
    if (count($foundColumns) === 3 && count($indexes) >= 3) {
        echo "════════════════════════════════════════════════════════════\n";
        echo "✓✓✓ ALL SEARCH COLUMNS CREATED SUCCESSFULLY ✓✓✓\n";
        echo "════════════════════════════════════════════════════════════\n";
        echo "\nMigration Status: SUCCESS\n\n";
        echo "Database is ready for:\n";
        echo "  1. Populating search fields: php artisan verses:populate-search-fields\n";
        echo "  2. Testing search functionality\n";
    } else {
        echo "⚠ WARNING: Migration status incomplete\n";
        echo "Columns found: " . count($foundColumns) . " of 3\n";
        echo "FULLTEXT indexes: " . count($indexes) . " of 3\n";
        if (count($foundColumns) < 3) {
            echo "Missing columns: " . implode(', ', array_diff($searchColumns, $foundColumns)) . "\n";
        }
        echo "\nThe migration may need to be run again.\n";
    }
} catch (\PDOException $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    echo "\nDatabase connection failed. Ensure:\n";
    echo "  1. MySQL server is running\n";
    echo "  2. .env database credentials are correct\n";
    echo "  3. Database 'hidaya' exists\n";
}

echo "\n";
