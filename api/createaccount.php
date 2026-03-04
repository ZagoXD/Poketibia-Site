<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../engine/init.php';
require_once __DIR__ . '/../config.countries.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) $data = $_POST;

$username = trim($data['username'] ?? '');
$email    = trim($data['email'] ?? '');
$password = (string)($data['password'] ?? '');
$password_again = (string)($data['password_again'] ?? $password);
$flag     = trim($data['flag'] ?? 'br');
$selected = (int)($data['selected'] ?? 1);

$errors = [];

if ($username === '' || $email === '' || $password === '' || $password_again === '') {
  $errors[] = 'You need to fill in all fields.';
}

if (empty($errors)) {
  if (user_exist($username)) $errors[] = 'Sorry, that username already exist.';

  $isNoob = in_array(strtolower($username), $config['page_admin_access']) ? true : false;
  if ($isNoob) $errors[] = 'This account name is blocked for registration.';

  if ($config['ServerEngine'] !== 'OTHIRE' && $config['client'] >= 830) {
    if (!preg_match("/^[a-zA-Z0-9]+$/", $username)) {
      $errors[] = 'Your account name can only contain characters a-z, A-Z and 0-9.';
    }
  } else {
    if (!preg_match("/^[0-9]+$/", $username)) {
      $errors[] = 'Your account can only contain numbers 0-9.';
    }
    if ((int)$username < 100000 || (int)$username > 999999999) {
      $errors[] = 'Your account number must be a value between 6-8 numbers long.';
    }
  }

  $resname = explode(" ", $username);
  foreach ($resname as $res) {
    if (in_array(strtolower($res), $config['invalidNameTags'])) $errors[] = 'Your username contains a restricted word.';
    else if (strlen($res) == 1) $errors[] = 'Too short words in your name.';
  }

  if (strlen($username) > 32) $errors[] = 'Your account name must be less than 33 characters.';
  if (strlen($password) < 6) $errors[] = 'Your password must be at least 6 characters.';
  if (strlen($password) > 29) $errors[] = 'Your password must be less than 30 characters.';
  if ($password !== $password_again) $errors[] = 'Your passwords do not match.';

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
  if (user_email_exist($email)) $errors[] = 'That email address is already in use.';

  if ($selected !== 1) $errors[] = 'You are only allowed to have an account if you accept the rules.';
  if ($config['validate_IP'] === true && validate_ip(getIP()) === false) {
    $errors[] = 'Failed to recognize your IP address. (Not a valid IPv4 address).';
  }
  if (strlen($flag) < 1) $errors[] = 'Please choose country.';
}

if (!empty($errors)) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => $errors[0], 'errors' => $errors]);
  exit;
}

if ($config['ServerEngine'] !== 'OTHIRE') {
  $register_data = [
    'name'     => $username,
    'password' => $password,
    'email'    => $email,
    'created'  => time(),
    'ip'       => getIPLong(),
    'flag'     => $flag,
  ];
} else {
  $register_data = [
    'id'       => $username,
    'password' => $password,
    'email'    => $email,
    'created'  => time(),
    'ip'       => getIPLong(),
    'flag'     => $flag,
  ];
}

user_create_account($register_data, $config['mailserver']);

echo json_encode(['ok' => true]);
exit;
