<?php
ini_set('memory_limit', '64M');

$src = 'C:/Users/Lenovo/Downloads/hidaya_app.sql';
$dst = 'C:/Users/Lenovo/Downloads/hidaya_app_fixed.sql';

echo "Processing SQL file line by line...\n";

$in = fopen($src, 'r');
$out = fopen($dst, 'w');

$count = 0;
while (($line = fgets($in)) !== false) {
    $line = str_replace('utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci', $line);
    $line = str_replace('utf8mb4_0900_as_cs', 'utf8mb4_unicode_ci', $line);
    $line = str_replace('utf8_0900_ai_ci', 'utf8_general_ci', $line);
    fwrite($out, $line);
    $count++;
    if ($count % 100000 === 0) {
        echo "Processed $count lines...\n";
        flush();
    }
}

fclose($in);
fclose($out);
echo "Done! Processed $count lines total.\n";
echo "Fixed file: " . round(filesize($dst) / 1024 / 1024, 2) . " MB\n";
