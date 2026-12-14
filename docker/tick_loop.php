<?php
// Serverová smyčka simulace: tick běží i bez otevřeného prohlížeče.
// Volá stejné endpointy jako frontend, zámek v tick.php brání souběhu.
declare(strict_types=1);

$base = getenv('TICK_BASE_URL') ?: 'http://127.0.0.1';
$interval = max(1, (int)(getenv('TICK_INTERVAL_SEC') ?: 3));
$ctx = stream_context_create(['http' => ['timeout' => 10, 'ignore_errors' => true]]);

// Počkej, až Apache naběhne.
for ($i = 0; $i < 30; $i++) {
    if (@file_get_contents($base . '/api/tick.php', false, $ctx) !== false) break;
    sleep(2);
}

while (true) {
    foreach (['/api/tick.php', '/api/bot_tick.php', '/api/bot_call_tick.php'] as $path) {
        @file_get_contents($base . $path, false, $ctx);
    }
    sleep($interval);
}
