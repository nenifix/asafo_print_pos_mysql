<?php

if ($argc !== 3) {
    fwrite(STDERR, "Usage: make_seed.php LIVE_DB SEED_DB\n");
    exit(2);
}

[$script, $live, $seed] = $argv;
@unlink($seed);
$source = new PDO('sqlite:'.$live);
$source->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$source->exec('VACUUM INTO '.$source->quote($seed));

$pdo = new PDO('sqlite:'.$seed);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
$privateTables = [
    'app_settings', 'cache', 'cache_locks', 'clients', 'developer_actions', 'failed_jobs',
    'job_batches', 'jobs', 'orders', 'password_reset_tokens', 'payment_transactions',
    'personal_access_tokens', 'refunds', 'scheduled_report_deliveries', 'sessions', 'sms_logs',
    'sms_promotions', 'subaccounts', 'telegram_messages', 'telegram_notifications', 'users',
];
$pdo->beginTransaction();
foreach ($privateTables as $table) {
    if (in_array($table, $tables, true)) {
        $pdo->exec('DELETE FROM "'.str_replace('"', '""', $table).'"');
    }
}
if (in_array('sqlite_sequence', $tables, true)) {
    $quoted = implode(',', array_map(fn ($table) => $pdo->quote($table), $privateTables));
    $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ({$quoted})");
}

$now = gmdate('Y-m-d H:i:s');
$users = [
    ['neni', 'Neni (Developer/Owner)', 'neni188', 'developer'],
    ['asafo_admin', 'Asafo Administrator', 'AsafoAdmin@2026', 'admin'],
    ['asafo_staff', 'Asafo Sales Staff', 'AsafoStaff@2026', 'staff'],
];
$insertUser = $pdo->prepare('INSERT INTO users (username, display_name, email, password, role, is_active, created_at, updated_at) VALUES (?, ?, NULL, ?, ?, 1, ?, ?)');
foreach ($users as [$username, $displayName, $password, $role]) {
    $insertUser->execute([$username, $displayName, password_hash($password, PASSWORD_BCRYPT), $role, $now, $now]);
}
$pdo->prepare('INSERT INTO app_settings (provider_configs, created_at, updated_at) VALUES (?, ?, ?)')->execute(['[]', $now, $now]);
$pdo->commit();
$pdo->exec('VACUUM');
