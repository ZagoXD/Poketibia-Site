<?php
$DB_HOST = "127.0.0.1";
$DB_USER = "pda";
$DB_PASS = "SENHA_FORTE_AQUI";
$DB_NAME = "poketibia";

const CURRENCY_ITEMID         = 2149;
const POINTS_TO_EMERALDS      = 1;
const ALSO_CREDIT_POINTS      = true;
const DOUBLE_POINTS_THRESHOLD = 5;

$secrets = parse_ini_file('C:/xampp/htdocs/aac/pokemon_theme_znoteaac/mercadopago.ini', false, INI_SCANNER_TYPED);
$ACCESS_TOKEN = $secrets['MP_ACCESS_TOKEN'] ?? '';
if ($ACCESS_TOKEN === '') {
  http_response_code(500);
  die('Access token ausente. Configure o arquivo de segredos.');
}

header('Content-Type: application/json; charset=utf-8');

function mp_get($url, $token) {
  $ch = curl_init();
  curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$token],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 25
  ]);
  $res  = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return [$http, json_decode($res, true)];
}

$raw   = file_get_contents('php://input');
$event = json_decode($raw, true);

if (!is_array($event)) {
  $topic    = $_GET['topic']    ?? $_POST['topic']    ?? null;
  $id       = $_GET['id']       ?? $_POST['id']       ?? null;
  $resource = $_GET['resource'] ?? $_POST['resource'] ?? null;
  if ($resource && preg_match('~/(\d+)$~', $resource, $m)) $id = $id ?: $m[1];
  if ($topic && $id) $event = ['type' => $topic, 'data' => ['id' => $id]];
}

if (!is_array($event)) { http_response_code(202); echo json_encode(['ok'=>true,'note'=>'no payload']); exit; }

$type   = $event['type'] ?? ($event['action'] ?? null);
$dataId = $event['data']['id'] ?? null;
if (!$dataId) { http_response_code(202); echo json_encode(['ok'=>true,'note'=>'no data.id']); exit; }

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) { http_response_code(500); echo json_encode(['error'=>'db connect']); exit; }
$mysqli->set_charset('utf8');

function upsert_log($mysqli, $row) {
  $sql = "INSERT INTO mp_events_log
    (id,event_type,source_hint,http_code,status,status_detail,payment_type_id,total_paid_amount,
     ext_ref,qty,account_name,character_name,note,raw_json)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
      event_type=VALUES(event_type),
      source_hint=VALUES(source_hint),
      http_code=VALUES(http_code),
      status=VALUES(status),
      status_detail=VALUES(status_detail),
      payment_type_id=VALUES(payment_type_id),
      total_paid_amount=VALUES(total_paid_amount),
      ext_ref=VALUES(ext_ref),
      qty=VALUES(qty),
      account_name=VALUES(account_name),
      character_name=VALUES(character_name),
      note=VALUES(note),
      raw_json=VALUES(raw_json)";
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param(
    "sssssssdsissss",
    $row['id'],
    $row['event_type'],
    $row['source_hint'],
    $row['http_code'],
    $row['status'],
    $row['status_detail'],
    $row['payment_type_id'],
    $row['total_paid_amount'],
    $row['ext_ref'],
    $row['qty'],
    $row['account_name'],
    $row['character_name'],
    $row['note'],
    $row['raw_json']
  );
  $stmt->execute();
  $stmt->close();
}

$mysqli->query("CREATE TABLE IF NOT EXISTS mp_events_status (
  id BIGINT PRIMARY KEY,
  last_status VARCHAR(40) NULL,
  approved_processed TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;");

$paid     = false;
$status   = '';
$extRef   = null;
$qty      = 0;

$logRow = [
  'id'               => (string)$dataId,
  'event_type'       => (string)$type,
  'source_hint'      => '',
  'http_code'        => '',
  'status'           => '',
  'status_detail'    => '',
  'payment_type_id'  => '',
  'total_paid_amount'=> 0.0,
  'ext_ref'          => '',
  'qty'              => 0,
  'account_name'     => null,
  'character_name'   => null,
  'note'             => '',
  'raw_json'         => ''
];

if (stripos((string)$type, 'payment') !== false) {
  [$http, $p] = mp_get("https://api.mercadopago.com/v1/payments/{$dataId}", $ACCESS_TOKEN);
  $logRow['source_hint'] = 'payment';
  $logRow['http_code']   = (string)$http;
  if ($http >= 200 && $http < 300 && is_array($p)) {
    $status  = strtolower($p['status'] ?? '');
    $paid    = ($status === 'approved');
    $extRef  = $p['external_reference'] ?? null;
    $qty     = (int)($p['additional_info']['items'][0]['quantity'] ?? 0);

    $logRow['status']            = $status;
    $logRow['status_detail']     = (string)($p['status_detail'] ?? '');
    $logRow['payment_type_id']   = (string)($p['payment_type_id'] ?? '');
    $logRow['total_paid_amount'] = (float)($p['transaction_details']['total_paid_amount'] ?? 0);
    $logRow['ext_ref']           = (string)$extRef;
    $logRow['qty']               = $qty;
    if ($extRef && strpos($extRef,'|')!==false) {
      [$an, $cn] = explode('|',$extRef,3);
      $logRow['account_name']   = $an;
      $logRow['character_name'] = $cn;
    }
    $logRow['note']     = $paid ? 'approved' : 'not approved';
    $logRow['raw_json'] = json_encode($p, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  }
  upsert_log($mysqli, $logRow);

} elseif (stripos((string)$type, 'merchant_order') !== false) {
  [$http, $mo] = mp_get("https://api.mercadopago.com/merchant_orders/{$dataId}", $ACCESS_TOKEN);
  $logRow['source_hint'] = 'merchant_order';
  $logRow['http_code']   = (string)$http;
  if ($http >= 200 && $http < 300 && is_array($mo)) {
    $extRef = $mo['external_reference'] ?? null;
    $totalPaid = 0; $status = 'pending'; $ptype = null; $detail = null;
    foreach (($mo['payments'] ?? []) as $pp) {
      $st = strtolower($pp['status'] ?? '');
      if ($st === 'approved') {
        $totalPaid += (float)($pp['total_paid_amount'] ?? 0);
        $ptype  = $ptype  ?: ($pp['payment_type'] ?? '');
        $detail = $detail ?: ($pp['status_detail'] ?? '');
        $status = 'approved';
      }
    }
    $paid = $totalPaid > 0;
    $qty  = (int)($mo['items'][0]['quantity'] ?? 0);

    $logRow['status']            = $status;
    $logRow['status_detail']     = (string)$detail;
    $logRow['payment_type_id']   = (string)$ptype;
    $logRow['total_paid_amount'] = (float)$totalPaid;
    $logRow['ext_ref']           = (string)$extRef;
    $logRow['qty']               = $qty;
    if ($extRef && strpos($extRef,'|')!==false) {
      [$an, $cn] = explode('|',$extRef,3);
      $logRow['account_name']   = $an;
      $logRow['character_name'] = $cn;
    }
    $logRow['note']     = $paid ? 'approved' : 'not approved';
    $logRow['raw_json'] = json_encode($mo, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  }
  upsert_log($mysqli, $logRow);
}

$st = $mysqli->prepare("INSERT INTO mp_events_status (id,last_status,approved_processed)
                        VALUES (?,?,0)
                        ON DUPLICATE KEY UPDATE last_status=VALUES(last_status)");
$st->bind_param("ss", $dataId, $status);
$st->execute(); $st->close();

$already = $mysqli->prepare("SELECT approved_processed FROM mp_events_status WHERE id=? LIMIT 1");
$already->bind_param("s", $dataId);
$already->execute();
$already->bind_result($approvedProcessed);
$already->fetch();
$already->close();

if ($approvedProcessed == 1) {
  http_response_code(200); echo json_encode(['ok'=>true,'note'=>'already processed']); exit;
}

if (!$paid) {
  http_response_code(200); echo json_encode(['ok'=>true,'note'=>'waiting approval']); exit;
}

if (!$extRef || strpos($extRef, '|') === false) {
  http_response_code(422); echo json_encode(['error'=>'missing external_reference']); exit;
}

list($accountName, $charName, $qtyStr) = array_pad(explode('|', $extRef, 3), 3, '');
$qtyPoints = $qty ?: (int)$qtyStr;
if ($qtyPoints < 0) $qtyPoints = 0;

$pontosAdd = ($qtyPoints >= DOUBLE_POINTS_THRESHOLD) ? ($qtyPoints * 2) : $qtyPoints;

$stmt = $mysqli->prepare("SELECT id FROM accounts WHERE name = ? LIMIT 1");
$stmt->bind_param("s", $accountName);
$stmt->execute();
$stmt->bind_result($accountId);
if (!$stmt->fetch()) { $stmt->close(); http_response_code(404); echo json_encode(['error'=>'account not found']); exit; }
$stmt->close();

if (ALSO_CREDIT_POINTS && $pontosAdd > 0) {
  $stmt = $mysqli->prepare("UPDATE znote_accounts SET points = points + ? WHERE account_id = ?");
  $stmt->bind_param("ii", $pontosAdd, $accountId);
  $stmt->execute(); $rows = $stmt->affected_rows; $stmt->close();

  if ($rows <= 0) {
    $stmt = $mysqli->prepare("INSERT INTO znote_accounts (account_id, points)
                              VALUES (?, ?) ON DUPLICATE KEY UPDATE points = points + VALUES(points)");
    $stmt->bind_param("ii", $accountId, $pontosAdd);
    $stmt->execute(); $stmt->close();
  }
}

$emeralds = max(0, (int)($pontosAdd * POINTS_TO_EMERALDS));
if ($emeralds > 0) {
  $stmt = $mysqli->prepare("INSERT INTO web_depot_queue (player_name, itemid, count) VALUES (?, ?, ?)");
  $itemId = CURRENCY_ITEMID;
  $stmt->bind_param("sii", $charName, $itemId, $emeralds);
  $stmt->execute(); $stmt->close();
}

$done = $mysqli->prepare("UPDATE mp_events_status SET approved_processed=1, last_status='approved' WHERE id=?");
$done->bind_param("s", $dataId);
$done->execute(); $done->close();

http_response_code(200);
echo json_encode(['ok'=>true,'note'=>'credited']);
