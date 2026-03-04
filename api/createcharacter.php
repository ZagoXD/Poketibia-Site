<?php
require_once '../engine/init.php';

ini_set('display_errors', 0);
error_reporting(0);

if (ob_get_level() === 0) ob_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  if (ob_get_length()) ob_clean();
  echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
  http_response_code(400);
  if (ob_get_length()) ob_clean();
  echo json_encode(['ok' => false, 'error' => 'Invalid JSON body']);
  exit;
}

$account  = isset($data['account']) ? (string)$data['account'] : '';
$password = isset($data['password']) ? (string)$data['password'] : '';
$name     = isset($data['name']) ? (string)$data['name'] : '';
$town     = isset($data['selected_town']) ? (int)$data['selected_town'] : 0;
$gender   = isset($data['selected_gender']) ? (int)$data['selected_gender'] : -1;
$vocation = isset($data['selected_vocation']) ? (int)$data['selected_vocation'] : 0;

$defaultTown = (int) reset($config['available_towns']);
$defaultVocation = (int) reset($config['available_vocations']);

if ($town <= 0) $town = $defaultTown;
if ($vocation <= 0) $vocation = $defaultVocation;

if ($account === '' || $password === '' || $name === '') {
  http_response_code(400);
  if (ob_get_length()) ob_clean();
  echo json_encode(['ok' => false, 'error' => 'You need to fill in all fields.']);
  exit;
}

$loginId = false;
if (config('ServerEngine') === 'TFS_03') {
  $loginId = user_login_03($account, $password);
} else {
  $loginId = user_login($account, $password);
}

if ($loginId === false) {
  http_response_code(401);
  if (ob_get_length()) ob_clean();
  echo json_encode(['ok' => false, 'error' => 'Invalid account/password']);
  exit;
}

$errors = [];

$nameValidated = validate_name($name);
if ($nameValidated === false) {
  $errors[] = 'Your name can not contain more than 2 words.';
} else {
  $name = $nameValidated;

  if (user_character_exist($name) !== false) {
    $errors[] = 'Sorry, that character name already exist.';
  }
  if (!preg_match("/^[a-zA-Z ]+$/", $name)) {
    $errors[] = 'Your name may only contain a-z, A-Z and spaces.';
  }
  if (strlen($name) < $config['minL'] || strlen($name) > $config['maxL']) {
    $errors[] = 'Your character name must be between ' . $config['minL'] . ' - ' . $config['maxL'] . ' characters long.';
  }

  $resname = explode(" ", $name);
  foreach($resname as $res) {
    if (in_array(strtolower($res), $config['invalidNameTags'])) {
      $errors[] = 'Your username contains a restricted word.';
    } else if (strlen($res) == 1) {
      $errors[] = 'Too short words in your name.';
    }
  }

  if (!in_array($vocation, $config['available_vocations'])) {
    $errors[] = 'Permission Denied. Wrong vocation.';
  }
  if (!in_array($town, $config['available_towns'])) {
    $errors[] = 'Permission Denied. Wrong town.';
  }
  if (!in_array($gender, [0, 1])) {
    $errors[] = 'Permission Denied. Wrong gender.';
  }

  if (vocation_id_to_name($vocation) === false) {
    $errors[] = 'Failed to recognize that vocation, does it exist?';
  }
  if (town_id_to_name($town) === false) {
    $errors[] = 'Failed to recognize that town, does it exist?';
  }
  if (gender_exist($gender) === false) {
    $errors[] = 'Failed to recognize that gender, does it exist?';
  }

  $char_count = user_character_list_count($loginId);
  if ($char_count >= $config['max_characters']) {
    $errors[] = 'Your account is not allowed to have more than '. $config['max_characters'] .' characters.';
  }

  if (validate_ip(getIP()) === false && $config['validate_IP'] === true) {
    $errors[] = 'Failed to recognize your IP address. (Not a valid IPv4 address).';
  }
}

if (!empty($errors)) {
  http_response_code(400);
  if (ob_get_length()) ob_clean();
  echo json_encode(['ok' => false, 'error' => $errors[0], 'errors' => $errors]);
  exit;
}

if ($config['log_ip']) {
  znote_visitor_insert_detailed_data(2);
}

$character_data = array(
  'name'       => format_character_name($name),
  'account_id' => $loginId,
  'vocation'   => $vocation,
  'town_id'    => $town,
  'sex'        => $gender,
  'lastip'     => getIPLong(),
  'created'    => time()
);

user_create_character($character_data);
if (ob_get_length()) ob_clean();
echo json_encode(['ok' => true]);
