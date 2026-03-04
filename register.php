<?php
require_once 'engine/init.php';
logged_in_redirect();
include 'layout/overall/header.php';
require_once('config.countries.php');

if (empty($_POST) === false) {
	// $_POST['']
	$required_fields = array('username', 'password', 'password_again', 'email', 'selected');
	foreach ($_POST as $key => $value) {
		if (empty($value) && in_array($key, $required_fields) === true) {
			$errors[] = 'Você precisa preencher todos os campos.';
			break 1;
		}
	}

	// check errors (= user exist, pass long enough
	if (empty($errors) === true) {
		/* Token used for cross site scripting security */
		if (!Token::isValid($_POST['token'])) {
			$errors[] = 'Token inválido.';
		}

		if ($config['use_captcha']) {
			if (!verifyGoogleReCaptcha($_POST['g-recaptcha-response'])) {
				$errors[] = "Por favor, confirme que você não é um robô.";
			}
		}

		if (user_exist($_POST['username']) === true) {
			$errors[] = 'Desculpe, esse nome de usuário já existe.';
		}

		// Don't allow "default admin names in config.php" access to register.
		$isNoob = in_array(strtolower($_POST['username']), $config['page_admin_access']) ? true : false;
		if ($isNoob) {
			$errors[] = 'Este nome de conta está bloqueado para registro.';
		}
		if ($config['ServerEngine'] !== 'OTHIRE' && $config['client'] >= 830) {
			if (preg_match("/^[a-zA-Z0-9]+$/", $_POST['username']) == false) {
				$errors[] = 'Seu nome de conta só pode conter caracteres a-z, A-Z e 0-9.';
			}
		} else {
			if (preg_match("/^[0-9]+$/", $_POST['username']) == false) {
				$errors[] = 'Sua conta só pode conter números 0-9.';
			}
			if ((int) $_POST['username'] < 100000 || (int) $_POST['username'] > 999999999) {
				$errors[] = 'Seu número de conta deve ter entre 6 e 8 dígitos.';
			}
		}
		// name restriction
		$resname = explode(" ", $_POST['username']);
		foreach ($resname as $res) {
			if (in_array(strtolower($res), $config['invalidNameTags'])) {
				$errors[] = 'Seu nome de usuário contém uma palavra restrita.';
			} else if (strlen($res) == 1) {
				$errors[] = 'Palavras muito curtas no seu nome.';
			}
		}
		if (strlen($_POST['username']) > 32) {
			$errors[] = 'Seu nome de conta deve ter menos de 33 caracteres.';
		}
		// end name restriction
		if (strlen($_POST['password']) < 6) {
			$errors[] = 'Sua senha deve ter pelo menos 6 caracteres.';
		}
		if (strlen($_POST['password']) > 29) {
			$errors[] = 'Sua senha deve ter menos de 30 caracteres.';
		}
		if ($_POST['password'] !== $_POST['password_again']) {
			$errors[] = 'Suas senhas não coincidem.';
		}
		if (filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors[] = 'É necessário um endereço de e-mail válido.';
		}
		if (user_email_exist($_POST['email']) === true) {
			$errors[] = 'Esse endereço de e-mail já está em uso.';
		}
		if ($_POST['selected'] != 1) {
			$errors[] = 'Você só pode ter uma conta se aceitar as regras.';
		}
		if (validate_ip(getIP()) === false && $config['validate_IP'] === true) {
			$errors[] = 'Falha ao reconhecer seu endereço IP. (Não é um endereço IPv4 válido).';
		}
		if (strlen($_POST['flag']) < 1) {
			$errors[] = 'Por favor, escolha um país.';
		}
	}
}

?>
<h1>Registrar Conta</h1>
<?php
if (isset($_GET['success']) && empty($_GET['success'])) {
	if ($config['mailserver']['register']) {
		?>
		<h1>Autenticação de e-mail necessária</h1>
		<p>Enviamos um e-mail com um link de ativação para o endereço de e-mail enviado.</p>
		<p>Se você não encontrar o e-mail em 5 minutos, verifique sua <strong>caixa de spam</strong> pois ele pode estar lá.</p>
		<?php
	} else
		echo 'Parabéns! Sua conta foi criada. Agora você pode fazer o login para criar um personagem.';
} elseif (isset($_GET['authenticate']) && empty($_GET['authenticate'])) {
	// Authenticate user, fetch user id and activation key
	$auid = (isset($_GET['u']) && (int) $_GET['u'] > 0) ? (int) $_GET['u'] : false;
	$akey = (isset($_GET['k']) && (int) $_GET['k'] > 0) ? (int) $_GET['k'] : false;
	// Find a match
	$user = mysql_select_single("SELECT `id`, `active`, `active_email` FROM `znote_accounts` WHERE `account_id`='$auid' AND `activekey`='$akey' LIMIT 1;");
	if ($user !== false) {
		$user = (int) $user['id'];
		$active = (int) $user['active'];
		$active_email = (int) $user['active_email'];
		// Enable the account to login
		if ($active == 0 || $active_email == 0) {
			mysql_update("UPDATE `znote_accounts` SET `active`='1', `active_email`='1' WHERE `id`= $user LIMIT 1;");
		}
		echo '<h1>Parabéns!</h1> <p>Sua conta foi criada. Agora você pode fazer o login para criar um personagem.</p>';
	} else {
		echo '<h1>Falha na autenticação</h1> <p>Ou o link de ativação está errado, ou sua conta já está ativada.</p>';
	}
} else {
	if (empty($_POST) === false && empty($errors) === true) {
		if ($config['log_ip']) {
			znote_visitor_insert_detailed_data(1);
		}

		//Register
		if ($config['ServerEngine'] !== 'OTHIRE') {
			$register_data = array(
				'name' => $_POST['username'],
				'password' => $_POST['password'],
				'email' => $_POST['email'],
				'created' => time(),
				'ip' => getIPLong(),
				'flag' => $_POST['flag']
			);
		} else {
			$register_data = array(
				'id' => $_POST['username'],
				'password' => $_POST['password'],
				'email' => $_POST['email'],
				'created' => time(),
				'ip' => getIPLong(),
				'flag' => $_POST['flag']
			);
		}

		user_create_account($register_data, $config['mailserver']);
		if (!$config['mailserver']['debug'])
			header('Location: register.php?success');
		exit();
		//End register

	} else if (empty($errors) === false) {
		echo '<font color="red"><b>';
		echo output_errors($errors);
		echo '</b></font>';
	}
	?>
	<form action="" method="post">
		<ul>
			<li>
				Nome da Conta:<br>
				<input type="text" name="username">
			</li>
			<li>
				Senha:<br>
				<input type="password" name="password">
			</li>
			<li>
				Senha novamente:<br>
				<input type="password" name="password_again">
			</li>
			<li>
				E-mail:<br>
				<input type="text" name="email">
			</li>
			<li>
				País:<br>
				<select name="flag">
					<option value="">(Por favor, escolha)</option>
					<?php
					foreach (array('pl', 'se', 'br', 'us', 'gb', ) as $c)
						echo '<option value="' . $c . '">' . $config['countries'][$c] . '</option>';

					echo '<option value="">----------</option>';
					foreach ($config['countries'] as $code => $c)
						echo '<option value="' . $code . '">' . $c . '</option>';
					?>
				</select>
			</li>
			<?php
			if ($config['use_captcha']) {
				?>
				<li>
					<div class="g-recaptcha" data-sitekey="<?php echo $config['captcha_site_key']; ?>"></div>
				</li>
				<?php
			}
			?>
			<li>
				<h2>Regras do Servidor</h2>
				<p>A regra de ouro: Divirta-se.</p>
				<p>Se você perder, não culpe o jogo.</p>
				<p>Proibido <a href='https://en.wikipedia.org/wiki/Cheating_in_video_games' target="_blank">trapacear</a>.
				</p>
				<p>Proibido o uso de <a href='https://en.wikipedia.org/wiki/Video_game_bot' target="_blank">bots</a>.</p>
				<p>A equipe pode deletar, banir ou fazer o que quiser com sua conta e suas <br>
					informações enviadas. (Incluindo expor e logar seu IP).</p>
			</li>
			<li>
				Você concorda em seguir as regras do servidor?<br>
				<select name="selected">
					<option value="0">Hmm...</option>
					<option value="1">Sim.</option>
					<option value="2">Não.</option>
				</select>
			</li>
			<?php
			/* Form file */
			Token::create();
			?>
			<li>
				<input type="submit" value="Criar Conta">
			</li>
		</ul>
	</form>
	<?php
}
include 'layout/overall/footer.php';
?>