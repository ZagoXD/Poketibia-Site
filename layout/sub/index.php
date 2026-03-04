<?php
if ($config['UseChangelogTicker']) {
	//////////////////////
	// Changelog ticker //
	// Load from cache
	$changelogCache = new Cache('engine/cache/changelog');
	$changelogs = $changelogCache->load();

	if (isset($changelogs) && !empty($changelogs) && $changelogs !== false) {
		?>

		<table id="changelogTable">
			<tr class="yellow">
				<td colspan="2">Latest Changelog Updates (<a href="changelog.php">Click here to see full changelog</a>)</td>
			</tr>
			<?php
			for ($i = 0; $i < count($changelogs) && $i < 5; $i++) {
				?>
				<tr>
					<td><?php echo getClock($changelogs[$i]['time'], true, true); ?></td>
					<td><?php echo $changelogs[$i]['text']; ?></td>
				</tr>
				<?php
			}
			?>
		</table>

		<?php
	}

}
?>

<style>
	.latest-posts {
		margin-top: 2rem;
	}

	.post-card {
		background: var(--bg-glass);
		border-radius: 12px;
		padding: 1.5rem;
		margin-bottom: 1.5rem;
		border: 1px solid var(--border-glass);
		transition: background 0.3s;
	}

	.post-card:hover {
		background: var(--form-bg);
	}

	.post-card h3 {
		margin-top: 0;
		margin-bottom: 0.5rem;
	}

	.post-card h3 a {
		color: var(--accent-light, #3b4cca);
		text-decoration: none;
	}

	.post-card .meta {
		font-size: 0.8rem;
		color: var(--text-muted);
		margin-bottom: 1rem;
	}

	.post-card .preview {
		color: var(--text-main);
		font-size: 0.95rem;
		line-height: 1.5;
		display: -webkit-box;
		-webkit-line-clamp: 4;
		-webkit-box-orient: vertical;
		overflow: hidden;
		max-height: 120px;
	}
</style>

<div class="latest-posts">
	<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
		<h2 style="margin: 0; border: none;">Últimos posts</h2>
		<a href="news.php" class="art-button" style="padding: 5px 15px; font-size: 0.8rem;">Ver todas</a>
	</div>

	<?php
	$latestPosts = mysql_select_multi("SELECT * FROM `znote_posts` WHERE `status` = 'published' ORDER BY `published_at` DESC LIMIT 3");
	if ($latestPosts) {
		foreach ($latestPosts as $p) {
			?>
			<div class="post-card">
				<h3><a href="viewpost.php?id=<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['title']); ?></a></h3>
				<div class="meta">Publicado em: <?php echo date('d/m/Y', strtotime($p['published_at'])); ?></div>
				<div class="preview">
					<?php echo $p['content_html']; ?>
				</div>
				<div style="margin-top: 1rem;">
					<a href="viewpost.php?id=<?php echo $p['id']; ?>" class="art-button"
						style="padding: 8px 15px; font-size: 0.8rem;">Ver notícia completa</a>
				</div>
			</div>
			<?php
		}
	} else {
		echo "<p>Nenhuma notícia publicada ainda.</p>";
	}
	?>
</div>