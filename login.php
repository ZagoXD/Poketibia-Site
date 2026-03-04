<?php
require_once 'engine/init.php';

// Client 11 loginWebService
// DEV: Uncomment all //error_log lines and tail error.log file to see communication from and to client.
// ...: Configure webserver to don't display PHP errors/warnings so the client can parse the json response.
if ($_SERVER['HTTP_USER_AGENT'] == "Mozilla/5.0" && $config['ServerEngine'] === 'TFS_10' && $config['login_web_service'] == true) {

	function sendError($message, $code = 3)
	{
		$response = json_encode(array('errorCode' => $code, 'errorMessage' => $message));
		//error_log("\nServer = " . $response . "\n-");
		die($response);
	}

	function sendMessage($message)
	{
		$response = json_encode($message);
		//error_log("\nServer = " . $response . "\n\n-");
		die($response);
	}


	header("Content-Type: application/json");
	$input = file_get_contents("php://input");
	//error_log("\n\n\nClient = " . $input . "\n");

	$client = json_decode($input);

	if (!isset($client->type)) {
		sendError("Type missing.");
	}

	switch ($client->type) {
		// {"count":0,"isreturner":true,"offset":0,"showrewardnews":false,"type":"news"}
		case "cacheinfo":
			// {"type":"cacheinfo"}
			sendMessage(array(
				'playersonline' => (int) user_count_online(),
				'twitchstreams' => 0,
				'twitchviewer' => 0,
				'gamingyoutubestreams' => 0,
				'gamingyoutubeviewer' => 0
			));
			break;

		case 'eventschedule':
			// {"type":"eventschedule"}
			$eventlist = [];
			$file_path = $config['server_path'] . 'data/XML/events.xml';
			/*  <?xml version="1.0" encoding="UTF-8"?>
				<events>
					<event name="Otservbr example 1" startdate="11/03/2020" enddate="11/30/2020" >
						<ingame exprate="250" lootrate="200" spawnrate="100" skillrate="200" />
						<description description="Otserver br example 1 description double exp and a half, double loot !chance!, regular spawn and double skill" />
						<colors colordark="#235c00" colorlight="#2d7400" />
						<details displaypriority="6" isseasonal="0" specialevent="0" />
					</event>
					<event name="Otservbr example 2" startdate="12/01/2020" enddate="12/26/2020" >
						<ingame exprate="50" lootrate="300" spawnrate="150" skillrate="100" />
						<description description="Otserver br example 2 description 50% less exp, triple loot !chance!, 50% faster spawn and regular skill" />
						<colors colordark="#735D10" colorlight="#8B6D05" />
						<details displaypriority="6" isseasonal="0" specialevent="0" />
					</event>
				</events>
			*/
			if (!file_exists($file_path)) {
				sendMessage(array(
					'eventlist' => array()
				));
			}
			$xml = new DOMDocument;
			$xml->load($file_path);
			$tableevent = $xml->getElementsByTagName('event');

			if (!function_exists("parseEvent")) {
				function parseEvent($table1, $date, $table2)
				{
					if ($table1) {
						if ($date) {
							if ($table2) {
								$date = $table1->getAttribute('startdate');
								return date_create("{$date}")->format('U');
							} else {
								$date = $table1->getAttribute('enddate');
								return date_create("{$date}")->format('U');
							}
						} else {
							foreach ($table1 as $attr) {
								if ($attr) {
									return $attr->getAttribute($table2);
								}
							}
						}
					}
					return;
				}
			}

			foreach ($tableevent as $event) {
				if ($event) {
					$eventlist[] = array(
						'colorlight' => parseEvent($event->getElementsByTagName('colors'), false, 'colorlight'),
						'colordark' => parseEvent($event->getElementsByTagName('colors'), false, 'colordark'),
						'description' => parseEvent($event->getElementsByTagName('description'), false, 'description'),
						'displaypriority' => intval(parseEvent($event->getElementsByTagName('details'), false, 'displaypriority')),
						'enddate' => intval(parseEvent($event, true, false)),
						'isseasonal' => (intval(parseEvent($event->getElementsByTagName('details'), false, 'isseasonal')) == 1) ? true : false,
						'name' => $event->getAttribute('name'),
						'startdate' => intval(parseEvent($event, true, true)),
						'specialevent' => intval(parseEvent($event->getElementsByTagName('details'), false, 'specialevent'))
					);
				}
			}

			sendMessage(array(
				'eventlist' => $eventlist,
				'lastupdatetimestamp' => time()
			));
			break;

		case 'boostedcreature':
			// {"type":"boostedcreature"}
			sendMessage(array(
				//'boostedcreature' => false,
				'raceid' => 219
			));
			break;

		case 'news':
			// {"count":0,"isreturner":true,"offset":0,"showrewardnews":false,"type":"news"}
			sendMessage(array(
				'gamenews' => array(), // element structure?
				'categorycounts' => array(
					'support' => 1,
					'game contents' => 2,
					'useful info' => 3,
					'major updates' => 4,
					'client features' => 5
				),
				'maxeditdate' => 1590979202
			));
			break;

		case "login":
			/* {
				'accountname' => 'username',
				"email":"my@email.com",
				'password' => 'superpass',
				'stayloggedin' => true,
				'token' => '123123', (or not set)
				'type' => 'login',
			} */

			$email = (isset($client->email)) ? sanitize($client->email) : false;
			$username = (isset($client->accountname)) ? sanitize($client->accountname) : false;
			$password = SHA1($client->password);
			$token = (isset($client->token)) ? sanitize($client->token) : false;

			$fields = '`id`, `premdays`';
			if ($config['twoFactorAuthenticator'])
				$fields .= ', `secret`';

			$account = false;

			if ($email !== false) {
				$fields .= ', `name`';
				$account = mysql_select_single("SELECT {$fields} FROM `accounts` WHERE `email`='{$email}' AND `password`='{$password}' LIMIT 1;");
				if ($account !== false) {
					$username = $account['name'];
				}
			} elseif ($username !== false) {
				$account = mysql_select_single("SELECT {$fields} FROM `accounts` WHERE `name`='{$username}' AND `password`='{$password}' LIMIT 1;");
			}

			if ($account === false) {
				sendError('Wrong username and/or password.');
			}

			if ($config['twoFactorAuthenticator'] === true && $account['secret'] !== null) {
				if ($token === false) {
					sendError('Submit a valid two-factor authentication token.', 6);
				} else {
					require_once("engine/function/rfc6238.php");
					if (TokenAuth6238::verify($account['secret'], $token) !== true) {
						sendError('Two-factor authentication failed, token is wrong.', 6);
					}
				}
			}

			$players = mysql_select_multi("SELECT `name`, `sex`, `level`, `vocation`, `lookbody`, `looktype`, `lookhead`, `looklegs`, `lookfeet`, `lookaddons`, `deletion` FROM `players` WHERE `account_id`='" . $account['id'] . "';");
			if ($players !== false) {

				$gameserver = $config['gameserver'];
				// Override $config['gameserver'] if server has installed Lua script for loginWebService
				$sql_elements = mysql_select_multi("
					SELECT
						`key`,
			            `value`
					FROM `znote_global_storage`
					WHERE `key` IN('SERVER_NAME', 'IP', 'GAME_PORT')
				");
				if ($sql_elements !== false) {
					foreach ($sql_elements as $element) {
						switch ($element['key']) {
							case 'SERVER_NAME':
								$gameserver['name'] = $element['value'];
								break;
							case 'IP':
								$gameserver['ip'] = $element['value'];
								break;
							case 'GAME_PORT':
								$gameserver['port'] = (int) $element['value'];
								break;
						}
					}
				}

				$sessionKey = ($email !== false) ? $email . "\n" . $client->password : $username . "\n" . $client->password;
				if (isset($account['secret']) && strlen($account['secret']) > 5)
					$sessionKey .= "\n" . $token . "\n" . floor(time() / 30);

				$response = array(
					'session' => array(
						'fpstracking' => false,
						'optiontracking' => false,
						'isreturner' => true,
						'returnernotification' => false,
						'showrewardnews' => false,
						'tournamentticketpurchasestate' => 0,
						'emailcoderequest' => false,
						'sessionkey' => $sessionKey,
						'lastlogintime' => 0,
						'ispremium' => ($account['premdays'] > 0) ? true : false,
						'premiumuntil' => time() + ($account['premdays'] * 86400),
						'status' => 'active'
					),
					'playdata' => array(
						'worlds' => array(
							array(
								'id' => 0,
								'name' => $gameserver['name'],
								'externaladdress' => $gameserver['ip'],
								'externalport' => $gameserver['port'],
								'previewstate' => 0,
								'location' => 'ALL',
								'pvptype' => 'pvp',
								'externaladdressunprotected' => $gameserver['ip'],
								'externaladdressprotected' => $gameserver['ip'],
								'externalportunprotected' => $gameserver['port'],
								'externalportprotected' => $gameserver['port'],
								'istournamentworld' => false,
								'restrictedstore' => false,
								'currenttournamentphase' => 2,
								'anticheatprotection' => false
							)
						),
						'characters' => array(
							//array( 'worldid' => ASD, 'name' => asd, 'ismale' => true, 'tutorial' => false ),
						)
					)
				);

				foreach ($players as $player) {
					$response['playdata']['characters'][] = array(
						'worldid' => 0,
						'name' => $player['name'],
						'ismale' => ($player['sex'] === 1) ? true : false,
						'tutorial' => false,
						'level' => intval($player['level']),
						'vocation' => vocation_id_to_name($player['vocation']),
						'outfitid' => intval($player['looktype']),
						'headcolor' => intval($player['lookhead']),
						'torsocolor' => intval($player['lookbody']),
						'legscolor' => intval($player['looklegs']),
						'detailcolor' => intval($player['lookfeet']),
						'addonsflags' => intval($player['lookaddons']),
						'ishidden' => intval($player['deletion']) === 1,
						'istournamentparticipant' => false,
						'remainingdailytournamentplaytime' => 0
					);
				}

				sendMessage($response);
			} else {
				sendError("Character list is empty.");
			}
			break;

		default:
			sendError("Unsupported type: " . sanitize($client->type));
	}

} // End client 11 loginWebService

logged_in_redirect();
include 'layout/overall/header.php';

if (empty($_POST) === false) {

	if ($config['log_ip']) {
		znote_visitor_insert_detailed_data(5);
	}

	$username = $_POST['username'];
	$password = $_POST['password'];

	if (empty($username) || empty($password)) {
		$errors[] = 'You need to enter a username and password.';
	} else if (strlen($username) > 32 || strlen($password) > 64) {
		$errors[] = 'Username or password is too long.';
	} else if (user_exist($username) === false) {
		$errors[] = 'Invalid Account Name / Password, did you have <a href=\'register.php\'>an account</a> ?';
	} /*else if (user_activated($username) === false) {
	$errors[] = 'You havent activated your account! Please check your email. <br>Note it may appear in your junk/spam box.';
} */ else if ($config['use_token'] && !Token::isValid($_POST['token'])) {
		Token::debug($_POST['token']);
		$errors[] = 'Token is invalid.';
	} else {

		// Starting loging
		if ($config['ServerEngine'] == 'TFS_02' || $config['ServerEngine'] == 'OTHIRE' || $config['ServerEngine'] == 'TFS_10')
			$login = user_login($username, $password);
		else if ($config['ServerEngine'] == 'TFS_03')
			$login = user_login_03($username, $password);
		else
			$login = false;
		if ($login === false) {
			$errors[] = 'Username and password combination is wrong.';
		} else {
			// Check if user have access to login
			$status = false;
			if ($config['mailserver']['register']) {
				$authenticate = mysql_select_single("SELECT `id` FROM `znote_accounts` WHERE `account_id`='$login' AND `active`='1' LIMIT 1;");
				if ($authenticate !== false) {
					$status = true;
				} else {
					$errors[] = "Your account is not activated. An email should have been sent to you when you registered. Please find it and click the activation link to activate your account.";
				}
			} else
				$status = true;

			if ($status) {
				// Regular login success, now lets check authentication token code
				if ($config['ServerEngine'] == 'TFS_10' && $config['twoFactorAuthenticator']) {
					require_once("engine/function/rfc6238.php");

					// Two factor authentication code / token
					$authcode = (isset($_POST['authcode'])) ? getValue($_POST['authcode']) : false;

					// Load secret values from db
					$query = mysql_select_single("SELECT `a`.`secret` AS `secret`, `za`.`secret` AS `znote_secret` FROM `accounts` AS `a` INNER JOIN `znote_accounts` AS `za` ON `a`.`id` = `za`.`account_id` WHERE `a`.`id`='" . (int) $login . "' LIMIT 1;");

					// If account table HAS a secret, we need to validate it
					if ($query['secret'] !== NULL) {

						// Validate the secret first to make sure all is good.
						if (TokenAuth6238::verify($query['secret'], $authcode) !== true) {
							$errors[] = "Submitted Two-Factor Authentication token is wrong.";
							$errors[] = "Make sure to type the correct token from your mobile authenticator.";
							$status = false;
						}

					} else {

						// secret from accounts table is null/not set. Perhaps we can activate it:
						if ($query['znote_secret'] !== NULL && $authcode !== false && !empty($authcode)) {

							// Validate the secret first to make sure all is good.
							if (TokenAuth6238::verify($query['znote_secret'], $authcode)) {
								// Success, enable the 2FA system
								mysql_update("UPDATE `accounts` SET `secret`= '" . $query['znote_secret'] . "' WHERE `id`='$login';");
							} else {
								$errors[] = "Activating Two-Factor authentication failed.";
								$errors[] = "Try to login without token and configure your app properly.";
								$errors[] = "Submitted Two-Factor Authentication token is wrong.";
								$errors[] = "Make sure to type the correct token from your mobile authenticator.";
								$status = false;
							}
						}
					}
				} // End tfs 1.0+ with 2FA auth

				if ($status) {
					setSession('user_id', $login);

					// if IP is not set (etc acc created before Znote AAC was in use)
					$znote_data = user_znote_account_data($login, 'ip');
					if ($znote_data['ip'] == 0) {
						$update_data = array(
							'ip' => getIPLong(),
						);
						user_update_znote_account($update_data);
					}

					// Send them to myaccount.php
					header('Location: myaccount.php');
					exit();
				}
			}
		}
	}
	// If we are not posting, and not using loginWebService, we just display the form
}

if (empty($errors) === false) {
	?>
	<div class="errors">
		<?php echo output_errors($errors); ?>
	</div>
	<?php
}
?>

<div class="login-container">
	<div class="login-card">
		<div class="login-header">
			<img src="templates/images/img/logo.png" alt="Pokemon Nathso" class="login-logo"
				onerror="this.style.display='none'">
			<h1>Acessar Conta</h1>
			<p>Entre para gerenciar seus personagens e aproveitar o jogo.</p>
		</div>

		<form class="login-form" action="login.php" method="post">
			<div class="form-group">
				<label for="username"><i class="fa fa-user"></i> Usuário</label>
				<input type="text" name="username" id="username" placeholder="Seu nome de usuário" required autofocus>
			</div>

			<div class="form-group">
				<label for="password"><i class="fa fa-lock"></i> Senha</label>
				<input type="password" name="password" id="password" placeholder="Sua senha secreta" required>
			</div>

			<?php if ($config['twoFactorAuthenticator']): ?>
				<div class="form-group">
					<label for="authcode"><i class="fa fa-shield-halved"></i> Token 2FA</label>
					<input type="text" name="authcode" id="authcode" placeholder="Código do autenticador">
				</div>
			<?php endif; ?>

			<div class="form-actions">
				<?php Token::create(); ?>
				<button type="submit" class="btn-login">
					<span>LOGIN</span>
					<i class="fa fa-arrow-right"></i>
				</button>
			</div>

			<div class="login-footer">
				<p>Ainda não tem uma conta? <a href="register.php">Crie uma agora</a></p>
				<p><a href="recovery.php" class="forgot-password">Esqueceu sua senha?</a></p>
			</div>
		</form>
	</div>
</div>

<style>
	.login-container {
		display: flex;
		justify-content: center;
		align-items: center;
		padding: 2rem 0;
	}

	.login-card {
		background: var(--bg-glass);
		backdrop-filter: blur(10px);
		border: 1px solid var(--border-glass);
		border-radius: 20px;
		padding: 3rem;
		width: 100%;
		max-width: 450px;
		box-shadow: var(--shadow-xl);
		animation: fadeInScale 0.5s ease-out;
	}

	@keyframes fadeInScale {
		from {
			opacity: 0;
			transform: scale(0.95);
		}

		to {
			opacity: 1;
			transform: scale(1);
		}
	}

	.login-header {
		text-align: center;
		margin-bottom: 2.5rem;
	}

	.login-logo {
		max-width: 120px;
		margin-bottom: 1.5rem;
	}

	.login-header h1 {
		font-size: 2rem;
		margin-bottom: 0.5rem;
		color: var(--text-main);
		border-bottom: none;
	}

	.login-header p {
		color: var(--text-muted);
		font-size: 0.95rem;
	}

	.form-group {
		margin-bottom: 1.5rem;
	}

	.form-group label {
		display: block;
		margin-bottom: 0.6rem;
		font-weight: 600;
		color: var(--text-main);
		font-size: 0.9rem;
	}

	.form-group label i {
		margin-right: 0.5rem;
		color: var(--accent-primary);
	}

	.form-group input {
		width: 100%;
		padding: 1rem 1.2rem;
		background: var(--input-bg);
		border: 1px solid var(--border-glass);
		border-radius: 12px;
		color: var(--text-main);
		font-size: 1rem;
		transition: all 0.3s ease;
	}

	.form-group input:focus {
		background: rgba(255, 255, 255, 0.1);
		border-color: var(--accent-light, #3b4cca);
		outline: none;
		box-shadow: 0 0 15px rgba(59, 76, 202, 0.3);
	}

	.btn-login {
		width: 100%;
		padding: 1.1rem;
		background: linear-gradient(135deg, #3b4cca 0%, #2a3a8a 100%);
		border: none;
		border-radius: 12px;
		color: #fff;
		font-weight: 700;
		font-size: 1.1rem;
		cursor: pointer;
		display: flex;
		justify-content: center;
		align-items: center;
		gap: 0.8rem;
		transition: all 0.3s ease;
		margin-top: 1rem;
	}

	.btn-login:hover {
		transform: translateY(-3px);
		box-shadow: 0 5px 20px rgba(59, 76, 202, 0.4);
		filter: brightness(1.1);
	}

	.btn-login:active {
		transform: translateY(-1px);
	}

	.login-footer {
		text-align: center;
		margin-top: 2rem;
		font-size: 0.9rem;
		color: var(--text-muted);
	}

	.login-footer a {
		color: var(--accent-primary);
		text-decoration: none;
		font-weight: 600;
		transition: color 0.3s ease;
	}

	.login-footer a:hover {
		text-decoration: underline;
	}

	.forgot-password {
		display: inline-block;
		margin-top: 0.8rem;
		opacity: 0.8;
	}

	.errors {
		max-width: 450px;
		margin: 0 auto 1.5rem;
		background: rgba(255, 82, 82, 0.1);
		border: 1px solid rgba(255, 82, 82, 0.3);
		color: #ff5252;
		padding: 1rem;
		border-radius: 12px;
		text-align: center;
	}
</style>

<?php include 'layout/overall/footer.php'; ?>