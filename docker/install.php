<?php
// Docker instalátor: počká na DB, při prvním startu spustí migrace 000-060.
// Opakované spuštění je bezpečné – pokud tabulky existují, migrace přeskočí.
declare(strict_types=1);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: 'dispecink_izs_msk';
$user = getenv('DB_USER') ?: 'dispecink';
$pass = getenv('DB_PASS') ?: 'dispecink';

$pdo = null;
for ($i = 1; $i <= 60; $i++) {
    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        break;
    } catch (PDOException $e) {
        fwrite(STDOUT, "Čekám na databázi ({$i}/60)...\n");
        sleep(2);
    }
}
if (!$pdo) {
    fwrite(STDERR, "Databáze není dostupná, končím.\n");
    exit(1);
}

$exists = $pdo->query("SHOW TABLES LIKE 'disp_mesta'")->fetchColumn();
$pcr = $pdo->query("SHOW TABLES LIKE 'pcr_users'")->fetchColumn();
if ($exists && $pcr) {
    fwrite(STDOUT, "Databáze už je nainstalovaná, migrace přeskakuji.\n");
    exit(0);
}
// Stará instalace: doběhne jen nová migrace 070. Nová instalace: všechny.
$migrations = $exists ? [__DIR__ . '/../migrations/070_pcr_game.php']
                      : glob(__DIR__ . '/../migrations/[0-9]*.php');
sort($migrations);
foreach ($migrations as $file) {
    $label = basename($file);
    fwrite(STDOUT, "Migrace {$label}...\n");
    $out = [];
    $code = 0;
    exec('php ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    $text = implode("\n", $out);
    // Migrace chyby zachytávají a vypisují jako HTML, exit code bývá 0.
    if ($code !== 0 || preg_match('/<h1>Chyba|Fatal error|Parse error|SQLSTATE/i', $text)) {
        fwrite(STDERR, "Migrace {$label} selhala:\n{$text}\n");
        exit(1);
    }
}
fwrite(STDOUT, "Instalace dokončena.\n");
