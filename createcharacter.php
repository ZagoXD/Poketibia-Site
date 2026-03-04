<?php require_once 'engine/init.php';
protect_page();
include 'layout/overall/header.php';

if (empty($_POST) === false) {
	// $_POST['']
	$required_fields = array('name', 'selected_town');
	foreach ($_POST as $key => $value) {
		if (empty($value) && in_array($key, $required_fields) === true) {
			$errors[] = 'Você precisa preencher todos os campos.';
			break 1;
		}
	}

	// check errors (= user exist, pass long enough
	if (empty($errors) === true) {
		if (!Token::isValid($_POST['token'])) {
			$errors[] = 'Token inválido.';
		}
		$_POST['name'] = validate_name($_POST['name']);
		if ($_POST['name'] === false) {
			$errors[] = 'Seu nome não pode conter mais de 2 palavras.';
		} else {
			if (user_character_exist($_POST['name']) !== false) {
				$errors[] = 'Desculpe, esse nome de personagem já existe.';
			}
			if (!preg_match("/^[a-zA-Z ]+$/", $_POST['name'])) {
				$errors[] = 'Seu nome só pode conter caracteres a-z, A-Z e espaços.';
			}
			if (strlen($_POST['name']) < $config['minL'] || strlen($_POST['name']) > $config['maxL']) {
				$errors[] = 'O nome do seu personagem deve ter entre ' . $config['minL'] . ' e ' . $config['maxL'] . ' caracteres.';
			}
			// name restriction
			$resname = explode(" ", $_POST['name']);
			foreach ($resname as $res) {
				if (in_array(strtolower($res), $config['invalidNameTags'])) {
					$errors[] = 'Seu nome contém uma palavra restrita.';
				} else if (strlen($res) == 1) {
					$errors[] = 'Palavras muito curtas no seu nome.';
				}
			}
			// Validate vocation id
			if (!in_array((int) $_POST['selected_vocation'], $config['available_vocations'])) {
				$errors[] = 'Permissão negada. Vocação errada.';
			}
			// Validate town id
			if (!in_array((int) $_POST['selected_town'], $config['available_towns'])) {
				$errors[] = 'Permissão negada. Cidade errada.';
			}
			// Validate gender id
			if (!in_array((int) $_POST['selected_gender'], array(0, 1))) {
				$errors[] = 'Permissão negada. Gênero errado.';
			}
			if (vocation_id_to_name($_POST['selected_vocation']) === false) {
				$errors[] = 'Falha ao reconhecer essa vocação, ela existe?';
			}
			if (town_id_to_name($_POST['selected_town']) === false) {
				$errors[] = 'Falha ao reconhecer essa cidade, ela existe?';
			}
			if (gender_exist($_POST['selected_gender']) === false) {
				$errors[] = 'Falha ao reconhecer esse gênero, ele existe?';
			}
			// Char count
			$char_count = user_character_list_count($session_user_id);
			if ($char_count >= $config['max_characters']) {
				$errors[] = 'Sua conta não tem permissão para ter mais de ' . $config['max_characters'] . ' personagens.';
			}
			if (validate_ip(getIP()) === false && $config['validate_IP'] === true) {
				$errors[] = 'Falha ao reconhecer seu endereço IP. (Não é um endereço IPv4 válido).';
			}
		}
	}
}
?>

<h1>Criar Personagem</h1>
<?php
if (isset($_GET['success']) && empty($_GET['success'])) {
	echo 'Parabéns! Seu personagem foi criado. Vejo você no jogo!';
} else {
	if (empty($_POST) === false && empty($errors) === true) {
		if ($config['log_ip']) {
			znote_visitor_insert_detailed_data(2);
		}
		//Register
		$character_data = array(
			'name' => format_character_name($_POST['name']),
			'account_id' => $session_user_id,
			'vocation' => $_POST['selected_vocation'],
			'town_id' => $_POST['selected_town'],
			'sex' => $_POST['selected_gender'],
			'lastip' => getIPLong(),
			'created' => time()
		);

		user_create_character($character_data);
		header('Location: createcharacter.php?success');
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
				Nome:<br>
				<input type="text" name="name">
			</li>
			<li>
				<!-- Available genders to select from when creating character -->
				Gênero:<br>
				<select name="selected_gender">
					<option value="1">Masculino(homem)</option>
					<option value="0">Feminino(mulher)</option>
				</select>
			</li>
			<?php
			$available_towns = $config['available_towns'];
			if (count($available_towns) > 1):
				?>
				<li>
					<!-- Available towns to select from when creating character -->
					Cidade:<br>
					<select name="selected_town">
						<?php
						foreach ($available_towns as $tid):
							?>
							<option value="<?php echo $tid; ?>"><?php echo town_id_to_name($tid); ?></option>
							<?php
						endforeach;
						?>
					</select>
				</li>
				<?php
			else:
				?>
				<input type="hidden" name="selected_town" value="<?php echo end($available_towns); ?>">
				<?php
			endif;

			/* Form file */
			Token::create();
			?>
			<li>
				<input type="submit" value="Criar Personagem">
			</li>
		</ul>
	</form>
	<?php
}
include 'layout/overall/footer.php'; ?>