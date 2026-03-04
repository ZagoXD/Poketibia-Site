<?php
require_once 'engine/init.php';
include 'layout/overall/header.php';

if ($config['log_ip']) {
    znote_visitor_insert_detailed_data(3);
}

$period = isset($_GET['period']) ? strtolower(trim($_GET['period'])) : 'monthly';
if (!in_array($period, ['monthly','all'])) $period = 'monthly';

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$highscore   = $config['highscore'];
$rows        = isset($highscore['rows']) ? (int)$highscore['rows'] : 300;
$rowsPerPage = isset($highscore['rowsPerPage']) ? (int)$highscore['rowsPerPage'] : 50;
if ($rowsPerPage < 1) $rowsPerPage = 50;

$startMonth = date('Y-m-01 00:00:00');
$endMonth   = date('Y-m-t 23:59:59');

$countSqlBase = "
  FROM mp_events_log d
  WHERE d.status = 'approved'
    AND d.character_name IS NOT NULL
    AND d.character_name <> ''
";
$countParams = [];
$countTypes  = '';

if ($period === 'monthly') {
    $countSqlBase .= " AND d.created_at BETWEEN ? AND ? ";
    $countParams[] = $startMonth;
    $countParams[] = $endMonth;
    $countTypes   .= "ss";
}

$countSql = "
  SELECT COUNT(*) AS total_rows FROM (
    SELECT TRIM(d.character_name) AS player, SUM(d.total_paid_amount) AS paid
    $countSqlBase
    GROUP BY TRIM(d.character_name)
    HAVING paid > 0
    ORDER BY paid DESC
    LIMIT ?
  ) x
";
$countParams[] = $rows;
$countTypes   .= "i";

$cstmt = $connect->prepare($countSql);
$cstmt->bind_param($countTypes, ...$countParams);
$cstmt->execute();
$cres = $cstmt->get_result();
$totalRows = 0;
if ($cres && ($crow = $cres->fetch_assoc())) {
    $totalRows = (int)$crow['total_rows'];
}
$cstmt->close();

$pages = max(1, (int)ceil(min($rows / $rowsPerPage, $totalRows / $rowsPerPage)));
if ($page > $pages) $page = $pages;
$offset = ($page - 1) * $rowsPerPage;

$listSqlBase = $countSqlBase;
$listSql = "
  SELECT
    TRIM(d.character_name)      AS player,
    COUNT(*)                    AS tx_count,
    SUM(d.qty)                  AS total_qty,
    SUM(d.total_paid_amount)    AS total_paid_brl
  $listSqlBase
  GROUP BY TRIM(d.character_name)
  HAVING total_paid_brl > 0
  ORDER BY total_paid_brl DESC
  LIMIT ? OFFSET ?
";

$listParams = [];
$listTypes  = '';

if ($period === 'monthly') {
    $listParams[] = $startMonth;
    $listParams[] = $endMonth;
    $listTypes   .= 'ss';
}
$listParams[] = $rowsPerPage; $listTypes .= 'i';
$listParams[] = $offset;      $listTypes .= 'i';

$stmt = $connect->prepare($listSql);
$stmt->bind_param($listTypes, ...$listParams);
$stmt->execute();
$res = $stmt->get_result();

$rowsData = [];
while ($r = $res->fetch_assoc()) { $rowsData[] = $r; }
$stmt->close();

$periodLabel = ($period === 'monthly')
  ? 'Mensal ('. date('01/m/Y') .' - '. date('t/m/Y') .')'
  : 'Geral';
?>

<h1>Top Donates <?php echo $periodLabel; ?></h1>

<style>
	.donates-controls {
		background: var(--bg-glass);
		padding: 1.5rem;
		border-radius: 16px;
		margin-bottom: 2rem;
		display: flex;
		gap: 15px;
		align-items: center;
		border: 1px solid var(--border-glass);
	}

	.donates-table {
		width: 100%;
		border-collapse: separate;
		border-spacing: 0 10px;
	}

	.donates-table th {
		text-transform: uppercase;
		font-size: 0.85rem;
		color: var(--text-muted);
		padding: 12px 15px;
		text-align: left;
		font-weight: 700;
		border-bottom: 2px solid var(--border-glass);
	}

	.donates-table td {
		padding: 15px;
		background: var(--bg-glass);
		vertical-align: middle;
		color: var(--text-main);
		border-top: 1px solid var(--border-glass);
		border-bottom: 1px solid var(--border-glass);
	}

	.donates-table tr td:first-child {
		border-left: 1px solid var(--border-glass);
		border-radius: 12px 0 0 12px;
		text-align: center;
		width: 80px;
	}

	.donates-table tr td:last-child {
		border-right: 1px solid var(--border-glass);
		border-radius: 0 12px 12px 0;
	}

	.donates-table tr:hover td {
		background: var(--form-bg);
	}

	.rank-badge {
		width: 32px;
		height: 32px;
		border-radius: 50%;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		font-weight: 800;
		font-size: 0.9rem;
	}

	.rank-1 { background: linear-gradient(135deg, #ffd700, #ffae00); color: #000; box-shadow: 0 0 15px rgba(255, 215, 0, 0.4); }
	.rank-2 { background: linear-gradient(135deg, #c0c0c0, #8e8e8e); color: #000; box-shadow: 0 0 15px rgba(192, 192, 192, 0.4); }
	.rank-3 { background: linear-gradient(135deg, #cd7f32, #a0522d); color: #fff; box-shadow: 0 0 15px rgba(205, 127, 50, 0.4); }
    .rank-other { background: var(--border-glass); color: var(--text-muted); }

    .player-name {
        font-weight: 700;
        color: var(--accent-light, #3b4cca);
    }

    .qty-badge {
        background: rgba(255, 0, 127, 0.1);
        color: var(--accent-primary);
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.9rem;
    }
</style>

<div class="donates-controls">
    <form action="" method="GET" id="donatesForm" style="display: contents;">
        <div style="flex: 1; max-width: 200px;">
            <select name="period" id="periodSel">
                <option value="monthly" <?php if ($period==='monthly') echo 'selected'; ?>>Mensal</option>
                <option value="all"     <?php if ($period==='all')     echo 'selected'; ?>>Geral</option>
            </select>
        </div>

        <div style="flex: 1; max-width: 200px;">
            <select name="page" id="pageSel">
                <?php
                for ($i = 1; $i <= $pages; $i++) {
                    $sel = ($i === $page) ? "selected" : "";
                    echo "<option value='$i' $sel>Página: $i</option>";
                }
                ?>
            </select>
        </div>

        <input type="submit" value="Filtrar" class="art-button" style="padding: 10px 30px;">
    </form>
</div>

<script>
  (function () {
    var form = document.getElementById('donatesForm');
    var periodSel = document.getElementById('periodSel');
    var pageSel = document.getElementById('pageSel');
    if (periodSel && pageSel && form) {
      periodSel.addEventListener('change', function () {
        pageSel.value = 1;
        form.submit();
      });
    }
  })();
</script>

<div class="table-responsive">
    <table class="donates-table">
      <thead>
          <tr>
            <th>Rank</th>
            <th>Jogador</th>
            <th>Transações</th>
            <th>Esmeraldas</th>
          </tr>
      </thead>
      <tbody>
      <?php
      if (!$rowsData) {
          echo '<tr><td colspan="4" style="text-align:center; padding: 3rem;">Nenhuma doação aprovada'. ($period==='monthly' ? ' neste mês' : '') .'.</td></tr>';
      } else {
          foreach ($rowsData as $i => $r) {
              $rank = $offset + $i + 1;
              $rankClass = ($rank <= 3) ? "rank-$rank" : "rank-other";
              
              echo "<tr>";
              echo "<td><span class='rank-badge $rankClass'>$rank</span></td>";
              echo "<td><span class='player-name'>". htmlspecialchars($r['player']) ."</span></td>";
              echo "<td>". (int)$r['tx_count'] ."</td>";
              echo "<td><span class='qty-badge'>". (int)$r['total_qty'] ."</td>";
              echo "</tr>";
          }
      }
      ?>
      </tbody>
    </table>
</div>

<?php include 'layout/overall/footer.php'; ?>
