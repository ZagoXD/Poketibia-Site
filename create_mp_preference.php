<?php
require_once 'engine/init.php';
header('Content-Type: application/json; charset=utf-8');

if (!user_logged_in()) {
  http_response_code(401);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}
$secrets = parse_ini_file('C:/xampp/htdocs/aac/pokemon_theme_znoteaac/mercadopago.ini', false, INI_SCANNER_TYPED);
$ACCESS_TOKEN = $secrets['MP_ACCESS_TOKEN'] ?? '';
if ($ACCESS_TOKEN === '') {
  http_response_code(500);
  die('Access token ausente. Configure o arquivo de segredos.');
}
$PUBLIC_BASE  = 'https://unresplendent-domingo-sphingine.ngrok-free.dev/aac/pokemon_theme_znoteaac/site-pokemon';

$PRODUCT_NAME = $config['pagseguro']['produtoNome']  ?? 'Premium Points';
$PRICE_CENTS  = (int)($config['pagseguro']['produtoValor'] ?? 100);

$ITEM_SKU       = 'premium_points';
$ITEM_CATEGORY  = 'video_games';

$raw = file_get_contents('php://input');
$in  = json_decode($raw, true);
$qty      = (int)($in['qty'] ?? 0);
$receiver = trim($in['receiver'] ?? '');
$account  = trim($in['accountName'] ?? '');

if ($qty < 1 || $receiver === '' || $account === '') {
  http_response_code(422);
  echo json_encode(['error' => 'Parâmetros inválidos']);
  exit;
}

$accountId = (int)$user_data['id'];

global $connect;
$receiverEsc = mysqli_real_escape_string($connect, $receiver);
$check = mysql_select_single("
  SELECT 1 AS ok FROM players
  WHERE account_id = {$accountId} AND name = '{$receiverEsc}'
  LIMIT 1;
");
if (!$check) {
  http_response_code(403);
  echo json_encode(['error' => 'Personagem não pertence à conta']);
  exit;
}

$unitPrice   = $PRICE_CENTS / 100.0;
$externalRef = $account . '|' . $receiver . '|' . $qty;

$itemDesc = sprintf('Compra de %d pontos (conta %s, char %s)', $qty, $account, $receiver);

$payload = [
  'items' => [[
    'id'           => $ITEM_SKU,
    'title'        => $PRODUCT_NAME,
    'description'  => $itemDesc,
    'category_id'  => $ITEM_CATEGORY,
    'quantity'     => $qty,
    'currency_id'  => 'BRL',
    'unit_price'   => $unitPrice
  ]],
  'external_reference' => $externalRef,
  'notification_url'   => $PUBLIC_BASE . '/webhooks/mercadopago.php',
  'back_urls' => [
    'success' => $PUBLIC_BASE . '/buypoints.php?paid=1',
    'pending' => $PUBLIC_BASE . '/buypoints.php?pending=1',
    'failure' => $PUBLIC_BASE . '/buypoints.php?fail=1',
  ],
  'auto_return' => 'approved',
  'statement_descriptor' => 'POKETIBIA',
  'payer' => [
    'email' => $user_data['email'] ?? ('user_'.rand(1000,9999).'@example.com'),
  ],
];

$ch = curl_init();
curl_setopt_array($ch, [
  CURLOPT_URL => 'https://api.mercadopago.com/checkout/preferences',
  CURLOPT_POST => true,
  CURLOPT_HTTPHEADER => [
    'Content-Type: application/json',
    'Authorization: ' . 'Bearer ' . $ACCESS_TOKEN,
  ],
  CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 30
]);
$res  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($res === false) {
  http_response_code(502);
  echo json_encode(['error' => 'Falha ao conectar: ' . $err]);
  exit;
}

$body = json_decode($res, true);
$checkoutUrl = $body['init_point'] ?? ($body['sandbox_init_point'] ?? null);

if (!$checkoutUrl) {
  http_response_code(max($http, 500));
  echo json_encode([
    'error' => 'Não foi possível obter o link de pagamento.',
    'raw'   => $body
  ]);
  exit;
}

echo json_encode(['checkout_url' => $checkoutUrl]);
