
<?php
$DB_HOST = "127.0.0.1";
$DB_USER = "pda";
$DB_PASS = "SENHA_FORTE_AQUI";
$DB_NAME = "poketibia";

$PAGSEGURO_TOKEN = 'SEUTOKENPAGSEGURO';
$NPI_URL = 'https://pagseguro.uol.com.br/Security/NPI/Default.aspx';

const CURRENCY_ITEMID = 2149;
const POINTS_TO_EMERALDS = 1;
const ALSO_CREDIT_POINTS = true;

const DOUBLE_POINTS_THRESHOLD = 5;

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (empty($_POST)) {
  http_response_code(400);
  exit('Empty POST');
}

if (empty($_POST['Referencia'])) {
  header("Location: https://pagseguro.uol.com.br");
  exit;
}

$ref = (string)$_POST['Referencia'];
$accname = $ref;
$charName = '';

if (strpos($ref, '|') !== false) {
  [$accPart, $charName] = explode('|', $ref, 2);
} else {
  $accPart = $ref;
}

if (strpos($accPart, '-') !== false) {
  [$accname, $world] = explode('-', $accPart, 2);
} else {
  $accname = $accPart;
}

$payload = 'Comando=validar&Token=' . urlencode($PAGSEGURO_TOKEN);
foreach ($_POST as $k => $v) {
  $payload .= '&' . $k . '=' . urlencode(stripslashes((string)$v));
}

$ch = curl_init();
curl_setopt_array($ch, [
  CURLOPT_URL => $NPI_URL,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => $payload,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HEADER => false,
  CURLOPT_TIMEOUT => 30,
  CURLOPT_SSL_VERIFYPEER => false,
]);
$resp = curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($resp === false) {
  http_response_code(502);
  exit('NPI request failed: ' . $curlErr);
}

$confirma = (strcmp(trim($resp), "VERIFICADO") === 0);
if (!$confirma) {
  http_response_code(400);
  exit('NPI not verified');
}

$TransacaoID     = $_POST['TransacaoID']     ?? $_POST['transaction_id'] ?? '';
$StatusTransacao = $_POST['StatusTransacao'] ?? $_POST['status']         ?? '';
$CliEmail        = $_POST['CliEmail']        ?? '';

$QtdItens  = (int)($_POST['ProdQuantidade_1'] ?? $_POST['item_quant_1'] ?? 0);
$NumItens  = $QtdItens;

$pontosadd = ($NumItens >= DOUBLE_POINTS_THRESHOLD) ? ($NumItens * 2) : $NumItens;

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
  http_response_code(500);
  exit('DB connect error');
}
$mysqli->set_charset('utf8');

$hasLogTable = false;
$chk = $mysqli->query("SHOW TABLES LIKE 'pagsegurotransacoes'");
if ($chk && $chk->num_rows) $hasLogTable = true;

if ($hasLogTable && $TransacaoID !== '') {
  $stmt = $mysqli->prepare("SELECT 1 FROM pagsegurotransacoes WHERE TransacaoID = ? AND StatusTransacao = 'Entregue' LIMIT 1");
  $stmt->bind_param("s", $TransacaoID);
  $stmt->execute();
  $stmt->store_result();
  if ($stmt->num_rows > 0) {
    $stmt->close();
    http_response_code(200);
    exit('OK (duplicate webhook ignored)');
  }
  $stmt->close();
}

if (strcasecmp($StatusTransacao, "Aprovado") !== 0) {
  if ($hasLogTable) {
    $stmt = $mysqli->prepare("
      INSERT INTO pagsegurotransacoes
      (TransacaoID, VendedorEmail, Referencia, TipoFrete, ValorFrete, Extras, Anotacao, TipoPagamento, StatusTransacao,
       CliNome, CliEmail, CliEndereco, CliNumero, CliComplemento, CliBairro, CliCidade, CliEstado, CliCEP, CliTelefone,
       NumItens, Data, status)
      VALUES (?, '', ?, NULL, NULL, NULL, ?, '', ?, '', ?, '', '', '', '', '', '', '', '', ?, NOW(), 0)
      ON DUPLICATE KEY UPDATE StatusTransacao = VALUES(StatusTransacao)
    ");
    $anot = $accname;
    $stmt->bind_param("sssssis", $TransacaoID, $ref, $anot, $StatusTransacao, $CliEmail, $NumItens, $zero = 0);
    $stmt->execute();
    $stmt->close();
  }
  http_response_code(200);
  exit('OK (status != APROVADO)');
}

$stmt = $mysqli->prepare("SELECT id FROM accounts WHERE name = ? LIMIT 1");
$stmt->bind_param("s", $accname);
$stmt->execute();
$stmt->bind_result($accountId);
if (!$stmt->fetch()) {
  $stmt->close();
  http_response_code(404);
  exit('Account not found');
}
$stmt->close();

if (ALSO_CREDIT_POINTS) {
  $stmt = $mysqli->prepare("UPDATE znote_accounts SET points = points + ? WHERE account_id = ?");
  $stmt->bind_param("ii", $pontosadd, $accountId);
  $stmt->execute();
  $rows = $stmt->affected_rows;
  $stmt->close();

  if ($rows <= 0) {
    $stmt = $mysqli->prepare("INSERT INTO znote_accounts (account_id, points) VALUES (?, ?) ON DUPLICATE KEY UPDATE points = points + VALUES(points)");
    $stmt->bind_param("ii", $accountId, $pontosadd);
    $stmt->execute();
    $stmt->close();
  }
}

$depotCount = max(0, (int)($pontosadd * POINTS_TO_EMERALDS));

if ($depotCount > 0) {
  if ($charName === '') {
    http_response_code(422);
    exit('Missing character name in reference');
  }

  $stmt = $mysqli->prepare("INSERT INTO web_depot_queue (player_name, itemid, count) VALUES (?, ?, ?)");
  $stmt->bind_param("sii", $charName, $item = CURRENCY_ITEMID, $depotCount);
  $stmt->execute();
  $stmt->close();
}

if ($hasLogTable && $TransacaoID !== '') {
  $stmt = $mysqli->prepare("
    INSERT INTO pagsegurotransacoes
    (TransacaoID, VendedorEmail, Referencia, TipoFrete, ValorFrete, Extras, Anotacao, TipoPagamento, StatusTransacao,
     CliNome, CliEmail, CliEndereco, CliNumero, CliComplemento, CliBairro, CliCidade, CliEstado, CliCEP, CliTelefone,
     NumItens, Data, status)
    VALUES (?, '', ?, NULL, NULL, NULL, ?, '', 'Entregue',
            '', ?, '', '', '', '', '', '', '', '',
            ?, NOW(), 1)
    ON DUPLICATE KEY UPDATE StatusTransacao = 'Entregue', status = 1
  ");
  $anot = $accname;
  $stmt->bind_param("sssis", $TransacaoID, $ref, $anot, $CliEmail, $NumItens);
  $stmt->execute();
  $stmt->close();
}

http_response_code(200);
echo "OK";
