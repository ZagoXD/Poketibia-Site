<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

@ini_set('output_buffering', '0');
@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) { @ob_end_flush(); }
ob_implicit_flush(true);
if (php_sapi_name() !== 'cli') {
  http_response_code(403);
  echo "Forbidden";
  exit;
}

require_once __DIR__ . '/../engine/init.php';

while (ob_get_level() > 0) { @ob_end_flush(); }
ob_implicit_flush(true);

$worldId = 0;
$intervalSeconds = 20;

echo "[heartbeat] starting... interval={$intervalSeconds}s\n";

while (true) {
  try {
    // Pega players online
    $row = mysql_select_single("SELECT COUNT(`id`) AS `c` FROM `players` WHERE `online`=1;");
    $playersOnline = (int)($row['c'] ?? 0);

    // Atualiza server_status (upsert)
    $playersOnlineSql = (int)$playersOnline;
    $worldIdSql = (int)$worldId;

    // mysql_update() / mysql_insert() variam por fork do ZnoteAAC.
    // Pra garantir, usamos query direta:
    $q = "
      INSERT INTO `server_status` (`world_id`, `last_heartbeat`, `players_online`)
      VALUES ({$worldIdSql}, NOW(), {$playersOnlineSql})
      ON DUPLICATE KEY UPDATE
        `last_heartbeat` = NOW(),
        `players_online` = VALUES(`players_online`);
    ";
    mysql_update($q);

    echo "[heartbeat] ok players={$playersOnline} time=" . date('Y-m-d H:i:s') . "\n";
  } catch (Throwable $e) {
    // Não mata o loop — só loga e tenta de novo
    echo "[heartbeat] ERROR: " . $e->getMessage() . "\n";
  }

  sleep($intervalSeconds);
}