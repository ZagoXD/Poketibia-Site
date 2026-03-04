<?php
require_once __DIR__ . '/../engine/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$worldId = 0;

$row = mysql_select_single("SELECT COUNT(`id`) AS `c` FROM `players` WHERE `online`=1;");
$playersOnline = (int)($row['c'] ?? 0);

$HEARTBEAT_TTL = 45;

$hb = mysql_select_single("
  SELECT `last_heartbeat`, `players_online`, `updated_at`
  FROM `server_status`
  WHERE `world_id`={$worldId}
  LIMIT 1;
");

$worldOnline = false;
$lastHeartbeatIso = null;

if ($hb && !empty($hb['last_heartbeat'])) {
  $lastTs = strtotime($hb['last_heartbeat']);
  $lastHeartbeatIso = date('c', $lastTs);

  if ($lastTs && (time() - $lastTs) <= $HEARTBEAT_TTL) {
    $worldOnline = true;
  }
}
$socketOnline = null;
if (!$worldOnline && isset($config['status']['status_ip'], $config['status']['status_port'])) {
  $ip = $config['status']['status_ip'];
  $port = (int)$config['status']['status_port'];
  $timeout = 1.2;

  $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);
  $socketOnline = $fp ? true : false;
  if ($fp) fclose($fp);

  // Se o socket estiver online, consideramos online (fallback)
  if ($socketOnline) {
    $worldOnline = true;
  }
}

echo json_encode([
  'ok' => true,
  'worldId' => $worldId,
  'worldOnline' => $worldOnline,
  'playersOnline' => $playersOnline,
  'lastHeartbeat' => $lastHeartbeatIso,
  'socketOnline' => $socketOnline, // pode virar null se não rodou
  'serverTime' => gmdate('c'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);