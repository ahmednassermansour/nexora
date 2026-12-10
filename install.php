<?php
/**
 * One-time setup: creates the tables and loads the sample data.
 *
 * Local:   php install.php
 * Browser: install.php?run=yes
 *
 * It refuses to touch a database that already has tables unless ?force=yes is
 * passed, so it cannot wipe real work by accident.
 */
require_once __DIR__ . '/lib/repo.php';

$isCli = PHP_SAPI === 'cli';
$run = $isCli || (($_GET['run'] ?? '') === 'yes');
$force = $isCli || (($_GET['force'] ?? '') === 'yes');

header('Content-Type: text/plain; charset=utf-8');

if (!$run) {
    echo "Nothing done. Open install.php?run=yes to create the tables and load the sample data.\n";
    exit;
}

$existing = table_exists('clients');
if ($existing && !$force) {
    echo "The database already has tables. Nothing changed. Add &force=yes only if you want a fresh sample database.\n";
    exit;
}

$schemaFile = __DIR__ . (is_sqlite() ? '/schema.sqlite.sql' : '/schema.mysql.sql');
if ($existing) {
    foreach (['payments', 'invoices', 'project_service', 'project_engineer', 'projects', 'services', 'engineers', 'clients'] as $table) {
        pdo()->exec("DROP TABLE IF EXISTS $table");
    }
}
pdo()->exec(file_get_contents($schemaFile));

require_once __DIR__ . '/seed.php';
$counts = seed_data();

echo "Database ready.\n";
foreach ($counts as $name => $count) {
    echo str_pad($name, 12) . $count . "\n";
}
