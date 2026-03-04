<?php
// Get players online from DB (matching api/status.php)
$row = mysql_select_single("SELECT COUNT(`id`) AS `c` FROM `players` WHERE `online`=1;");
$playersOnline = (int) ($row['c'] ?? 0);

// Server Status Logic (matching api/status.php)
$worldOnline = false;
$HEARTBEAT_TTL = 45;
$hb = mysql_select_single("SELECT `last_heartbeat` FROM `server_status` WHERE `world_id`=0 LIMIT 1;");

if ($hb && !empty($hb['last_heartbeat'])) {
	$lastTs = strtotime($hb['last_heartbeat']);
	if ($lastTs && (time() - $lastTs) <= $HEARTBEAT_TTL) {
		$worldOnline = true;
	}
}

// Socket Fallback (matching api/status.php)
if (!$worldOnline && isset($config['status']['status_ip'], $config['status']['status_port'])) {
	$sock = @fsockopen($config['status']['status_ip'], $config['status']['status_port'], $errno, $errstr, 1);
	if ($sock) {
		$worldOnline = true;
		fclose($sock);
	}
}
?>

<div id="rightmenu">
	<div id="naglowek4">
		<i class="fa fa-signal"></i> Status do Servidor
	</div>
	<div class="widget-body" style="padding: 10px 15px;">
		<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
			<span style="font-weight: 600; font-size: 0.9rem; color: var(--text-color);">Servidor:</span>
			<?php if ($worldOnline): ?>
				<span
					style="background: rgba(40, 167, 69, 0.2); color: #2ecc71; padding: 2px 8px; border-radius: 4px; font-weight: 700; font-size: 0.8rem; letter-spacing: 0.5px;">ONLINE</span>
			<?php else: ?>
				<span
					style="background: rgba(220, 53, 69, 0.2); color: #e74c3c; padding: 2px 8px; border-radius: 4px; font-weight: 700; font-size: 0.8rem; letter-spacing: 0.5px;">OFFLINE</span>
			<?php endif; ?>
		</div>
		<div style="display: flex; justify-content: space-between; align-items: center;">
			<span style="font-weight: 600; font-size: 0.9rem; color: var(--text-color);">Jogadores:</span>
			<span style="font-weight: 700; color: var(--accent-primary);"><?php echo $playersOnline; ?></span>
		</div>
	</div>
</div>