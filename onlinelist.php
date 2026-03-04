<?php require_once 'engine/init.php';
include 'layout/overall/header.php'; ?>

<div class="glass" style="padding: 20px; margin-top: 20px;">
	<h1>Jogadores Online</h1>
	
	<?php
	// Returns a list of players online
	$array = false;
	
	// Small 30 seconds players_online cache.
	$cache = new Cache('engine/cache/onlinelist');
	$cache->setExpiration(30);
	if ($cache->hasExpired()) {
		// Load online list data from SQL
		if ($config['ServerEngine'] == 'TFS_10') {
			$query = "SELECT `p`.`name`, `p`.`level`, `p`.`sex`, `g`.`name` AS `gname`
					  FROM `players_online` AS `o` 
					  INNER JOIN `players` AS `p` ON `o`.`player_id` = `p`.`id`
					  LEFT JOIN `guild_membership` AS `gm` ON `o`.`player_id` = `gm`.`player_id` 
					  LEFT JOIN `guilds` AS `g` ON `gm`.`guild_id` = `g`.`id`;";
		} else {
			$query = "SELECT `p`.`name`, `p`.`level`, `p`.`sex`, `g`.`name` as `gname`
					  FROM `players` as `p` 
					  LEFT JOIN `guild_ranks` as `gr` ON `gr`.`id` = `p`.`rank_id` 
					  LEFT JOIN `guilds` as `g` ON `gr`.`guild_id` = `g`.`id` 
					  WHERE `p`.`online` = '1' ORDER BY `p`.`level` DESC;";
		}
		
		$array = mysql_select_multi($query);
		
		// End loading data from SQL
		$cache->setContent($array);
		$cache->save();
	} else {
		$array = $cache->load();
	}

	if (!empty($array) && $array !== false) {
		?>
		<style>
			.online-table {
				width: 100%;
				border-collapse: separate;
				border-spacing: 0 10px;
				margin-top: 15px;
			}
			.online-table th {
				text-align: left;
				padding: 10px 15px;
				color: var(--accent-primary);
				text-transform: uppercase;
				font-size: 0.85rem;
				letter-spacing: 1px;
				border-bottom: 2px solid rgba(255,255,255,0.1);
			}
			.online-table tr {
				background: rgba(255,255,255,0.03);
				transition: all 0.3s ease;
				cursor: pointer;
			}
			.online-table tr:hover {
				background: rgba(255,255,255,0.08);
				transform: scale(1.005);
			}
			.online-table td {
				padding: 15px;
				color: var(--text-color);
			}
			.name-cell a {
				color: var(--accent-primary);
				font-weight: 600;
				text-decoration: none;
			}
			.lvl-badge {
				background: var(--accent-primary);
				color: #fff;
				padding: 2px 12px;
				border-radius: 20px;
				font-weight: 700;
				font-size: 0.85rem;
				display: inline-block;
			}
			.guild-link {
				color: var(--text-muted);
				text-decoration: none;
				font-size: 0.9rem;
			}
			.guild-link:hover {
				color: var(--accent-primary);
			}
		</style>
		
		<table class="online-table">
			<thead>
				<tr>
					<th>Jogador</th>
					<th>Guild</th>
					<th style="text-align: center;">Nível</th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ($array as $value) {
					$url = url("characterprofile.php?name=" . urlencode($value['name']));
					$guildname = (!empty($value['gname'])) ? '<a class="guild-link" href="guilds.php?name=' . urlencode($value['gname']) . '">' . htmlspecialchars($value['gname']) . '</a>' : '-';
					?>
					<tr onclick="window.location.href='<?php echo $url; ?>'">
						<td class="name-cell">
							<a href="<?php echo $url; ?>"><?php echo htmlspecialchars($value['name']); ?></a>
						</td>
						<td><?php echo $guildname; ?></td>
						<td style="text-align: center;">
							<span class="lvl-badge"><?php echo (int)$value['level']; ?></span>
						</td>
					</tr>
					<?php
				}
				?>
			</tbody>
		</table>
		<?php
	} else {
		echo '<p style="text-align: center; padding: 40px; color: var(--text-muted);">Não há jogadores online no momento.</p>';
	}
	?>
</div>

<?php include 'layout/overall/footer.php'; ?>