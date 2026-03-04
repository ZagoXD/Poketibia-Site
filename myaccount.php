<?php require_once 'engine/init.php';
protect_page();
if (!defined('UI_POINTS_TO_EMERALDS'))
	define('UI_POINTS_TO_EMERALDS', 1);
if (!defined('UI_DOUBLE_POINTS_THRESHOLD'))
	define('UI_DOUBLE_POINTS_THRESHOLD', 5);
include 'layout/overall/header.php';
#region CANCEL CHARACTER DELETE
$undelete_id = @$_GET['cancel_delete_id'];
if ($undelete_id) {
	$undelete_id = (int) $undelete_id;
	$undelete_q1 = mysql_select_single('SELECT `character_name` FROM `znote_deleted_characters` WHERE `done` = 0 AND `id` = ' . $undelete_id . ' AND `original_account_id` = ' . $session_user_id . ' AND NOW() < `time`');
	if ($undelete_q1) {
		mysql_delete('DELETE FROM `znote_deleted_characters` WHERE `id` = ' . $undelete_id);
		echo 'Pending delete of ' . $undelete_q1['character_name'] . ' has been successfully canceled.<br/>';
	}
}
#endregion

// Variable used to check if main page should be rendered after handling POST (Change comment page)
$render_page = true;

// Handle GET (verify email)
if (isset($_GET['authenticate']) && $config['mailserver']['myaccount_verify_email']):
	// If we need to process email verification
	if (isset($_GET['u']) && isset($_GET['k'])) {
		// Authenticate user, fetch user id and activation key
		$auid = (isset($_GET['u']) && (int) $_GET['u'] > 0) ? (int) $_GET['u'] : false;
		$akey = (isset($_GET['k']) && (int) $_GET['k'] > 0) ? (int) $_GET['k'] : false;
		if ($auid !== false && $akey !== false) {
			// Find a match
			$user = mysql_select_single("SELECT `id`, `active`, `active_email` FROM `znote_accounts` WHERE `account_id`='{$auid}' AND `activekey`='{$akey}' LIMIT 1;");
			if ($user !== false) {
				$userId = (int) $user['id'];
				$active = (int) $user['active'];
				$active_email = (int) $user['active_email'];
				$verify_points = ($active_email == 0 && $config['mailserver']['verify_email_points'] > 0)
					? ", `points` = `points` + {$config['mailserver']['verify_email_points']}"
					: '';
				// Enable the account to login
				if ($active == 0 || $active_email == 0) {
					$new_activeKey = rand(100000000, 999999999);
					mysql_update("UPDATE `znote_accounts` SET `active`='1', `active_email`='1', `activekey`='{$new_activeKey}' {$verify_points} WHERE `id`= {$userId} LIMIT 1;");
				}
				echo '<h1>Congratulations!</h1> <p>Your email has been verified.</p>';
				if ($verify_points !== '')
					echo "<p>As thanks for having a verified email, you have received <a href='/shop.php'>{$config['mailserver']['verify_email_points']} shop points</a>!</p>";
				$user_znote_data['active_email'] = 1;
				// Todo: Bonus points as thanks for verifying email
			} else {
				echo '<h1>Authentication failed</h1> <p>Either the activation link is wrong, or your account is already activated.</p>';
			}
		} else {
			echo '<h1>Authentication failed</h1> <p>Either the activation link is wrong, or your account is already activated.</p>';
		}
	} else { // We need to send email verification
		$verify_account_id = (int) $session_user_id;
		$user = mysql_select_single("SELECT `id`, `activekey`, `active_email` FROM `znote_accounts` WHERE `account_id`='{$verify_account_id}' LIMIT 1;");
		if ($user !== false) {
			$thisurl = config('site_url') . "myaccount.php";
			$thisurl .= "?authenticate&u=" . $verify_account_id . "&k=" . $user['activekey'];

			$mailer = new Mail($config['mailserver']);

			$title = "Please authenticate your email at {$_SERVER['HTTP_HOST']}.";

			$body = "<h1>Please click on the following link to authenticate your account:</h1>";
			$body .= "<p><a href='{$thisurl}'>{$thisurl}</a></p>";
			$body .= "<p>Thank you for verifying your email and enjoy your stay at {$config['mailserver']['fromName']}.</p>";
			$body .= "<hr><p>I am an automatic no-reply e-mail. Any emails sent back to me will be ignored.</p>";

			$user_name = ($config['ServerEngine'] !== 'OTHIRE') ? $user_data['name'] : $user_data['id'];
			//echo "<h1>" . $title . "<h1>" . $body;
			$mailer->sendMail($user_data['email'], $title, $body, $user_name);
			?>
			<h1>Email authentication sent</h1>
			<p>We have sent you an email with a verification link to your email address:
				<strong><?php echo $user_data['email']; ?></strong>
			</p>
			<p>If you can't find the email within 5 minutes, check your <strong>junk/trash inbox (spam filter)</strong> as it may be
				misplaced there.</p>
			<?php
		} else {
			echo '<h1>Authentication failed</h1> <p>Failed to verify user when trying to send a verification email.</p>';
		}
	}
endif;

// Handle POST
if (!empty($_POST['selected_character'])) {
	if (!empty($_POST['action'])) {
		// Validate token
		if (!Token::isValid($_POST['token'])) {
			exit();
		}
		// Sanitize values
		$action = getValue($_POST['action']);
		$char_name = getValue($_POST['selected_character']);

		// Handle actions
		switch ($action) {
			// Change character comment PAGE2 (Success).
			case 'update_comment':
				if (user_character_account_id($char_name) === $session_user_id) {
					user_update_comment(user_character_id($char_name), getValue($_POST['comment']));
					echo 'Successfully updated comment.';
				}
				break;
			// end

			// Hide character
			case 'toggle_hide':
				$hide = (user_character_hide($char_name) == 1 ? 0 : 1);
				if (user_character_account_id($char_name) === $session_user_id) {
					user_character_set_hide(user_character_id($char_name), $hide);
				}
				break;
			// end

			// DELETE character
			case 'delete_character':
				if (user_character_account_id($char_name) === $session_user_id) {
					$charid = user_character_id($char_name);
					if ($charid !== false) {
						if ($config['ServerEngine'] === 'TFS_10') {
							if (!user_is_online_10($charid)) {
								if (guild_leader_gid($charid) === false)
									user_delete_character_soft($charid);
								else
									echo 'Character is leader of a guild, you must disband the guild or change leadership before deleting character.';
							} else
								echo 'Character must be offline first.';
						} else {
							$chr_data = user_character_data($charid, 'online');
							if ($chr_data['online'] != 1) {
								if (guild_leader_gid($charid) === false)
									user_delete_character_soft($charid);
								else
									echo 'Character is leader of a guild, you must disband the guild or change leadership before deleting character.';
							} else
								echo 'Character must be offline first.';
						}
					}
				}
				break;
			// end

			// CHANGE character name
			case 'change_name':
				$oldname = $char_name;
				$newname = isset($_POST['newName']) ? getValue($_POST['newName']) : '';

				$player = false;
				if ($config['ServerEngine'] === 'TFS_10') {
					$player = mysql_select_single("SELECT `id`, `account_id` FROM `players` WHERE `name` = '$oldname'");
					$player['online'] = (user_is_online_10($player['id'])) ? 1 : 0;
				} else
					$player = mysql_select_single("SELECT `id`, `account_id`, `online` FROM `players` WHERE `name` = '$oldname'");

				// Check if user is online
				if ($player['online'] == 1) {
					$errors[] = 'Character must be offline first.';
				}

				// Check if player has bough ticket
				$accountId = $player['account_id'];
				$order = mysql_select_single("SELECT `id`, `account_id` FROM `znote_shop_orders` WHERE `type`='4' AND `account_id` = '$accountId' LIMIT 1;");
				if ($order === false) {
					$errors[] = 'Did not find any name change tickets, buy them in our <a href="shop.php">shop!</a>';
				}

				// Check if player and account matches
				if ($session_user_id != $accountId || $session_user_id != $order['account_id']) {
					if (empty($errors)) {
						$errors[] = 'Failed to sync your account. :|';
					}
				}

				$newname = validate_name($newname);
				if ($newname === false) {
					$errors[] = 'Your name can not contain more than 2 words.';
				} else {
					if (empty($newname)) {
						$errors[] = 'Please enter a name!';
					} else if (user_character_exist($newname) !== false) {
						$errors[] = 'Sorry, that character name already exist.';
					} else if (!preg_match("/^[a-zA-Z_ ]+$/", $newname)) {
						$errors[] = 'Your name may only contain a-z, A-Z and spaces.';
					} else if (strlen($newname) < $config['minL'] || strlen($newname) > $config['maxL']) {
						$errors[] = 'Your character name must be between ' . $config['minL'] . ' - ' . $config['maxL'] . ' characters long.';
					} else if (!ctype_upper($newname[0])) {
						$errors[] = 'The first letter of a name has to be a capital letter!';
					}

					// name restriction
					$resname = explode(" ", $_POST['newName']);
					foreach ($resname as $res) {
						if (in_array(strtolower($res), $config['invalidNameTags'])) {
							$errors[] = 'Your username contains a restricted word.';
						} else if (strlen($res) == 1) {
							$errors[] = 'Too short words in your name.';
						}
					}
				}

				if (!empty($newname) && empty($errors)) {
					echo 'You have successfully changed your character name to ' . $newname . '.';
					mysql_update("UPDATE `players` SET `name`='$newname' WHERE `id`='" . $player['id'] . "' LIMIT 1;");
					mysql_delete("DELETE FROM `znote_shop_orders` WHERE `id`='" . $order['id'] . "' LIMIT 1;");

				} else if (!empty($errors)) {
					echo '<font color="red"><b>';
					echo output_errors($errors);
					echo '</b></font>';
				}

				break;
			// end

			// Change character sex
			case 'change_gender':
				if (user_character_account_id($char_name) === $session_user_id) {
					$char_id = (int) user_character_id($char_name);
					$account_id = user_character_account_id($char_name);

					if ($config['ServerEngine'] == 'TFS_10') {
						$chr_data['online'] = user_is_online_10($char_id) ? 1 : 0;
					} else
						$chr_data = user_character_data($char_id, 'online');
					if ($chr_data['online'] != 1) {
						// Verify that we are not messing around with data
						if ($account_id != $user_data['id'])
							die("wtf? Something went wrong, try relogging.");

						// Fetch character tickets
						$tickets = shop_account_gender_tickets($account_id);
						if ($tickets !== false || $config['free_sex_change'] == true) {
							// They are allowed to change gender
							$last = false;
							$infinite = false;
							$tks = 0;
							// Do we have any infinite tickets?
							foreach ($tickets as $ticket) {
								if ($ticket['count'] == 0)
									$infinite = true;
								else if ($ticket > 0 && $infinite === false)
									$tks += (int) $ticket['count'];
							}
							if ($infinite === true)
								$tks = 0;
							$dbid = (int) $tickets[0]['id'];
							// If they dont have unlimited tickets, remove a count from their ticket.
							if ($tickets[0]['count'] > 1) { // Decrease count
								$tks--;
								$tkr = ((int) $tickets[0]['count'] - 1);
								shop_update_row_count($dbid, $tkr);
							} else if ($tickets[0]['count'] == 1) { // Delete record
								shop_delete_row_order($dbid);
								$tks--;
							}

							// Change character gender:
							//
							user_character_change_gender($char_name);
							echo 'You have successfully changed gender on character ' . $char_name . '.';
							if ($tks > 0)
								echo '<br>You have ' . $tks . ' gender change tickets left.';
							else if ($infinite !== true)
								echo '<br>You are out of tickets.';
						} else
							echo 'You don\'t have any character gender tickets, buy them in the <a href="shop.php">SHOP</a>!';
					} else
						echo 'Your character must be offline.';
				}
				break;
			// end

			// Change character comment PAGE1:
			case 'change_comment':
				$render_page = false; // Regular "myaccount" page should not render
				if (user_character_account_id($char_name) === $session_user_id) {
					$comment_data = user_znote_character_data(user_character_id($char_name), 'comment');
					?>
					<!-- Changing comment MARKUP -->
					<h1>Change comment on:</h1>
					<form action="" method="post">
						<ul>
							<li>
								<input name="action" type="hidden" value="update_comment">
								<input name="selected_character" type="text" value="<?php echo $char_name; ?>" readonly="readonly">
							</li>
							<li>
								<font class="profile_font" name="profile_font_comment">Comment:</font> <br>
								<textarea name="comment" cols="70" rows="10"><?php echo $comment_data['comment']; ?></textarea>
							</li>
							<?php
							/* Form file */
							Token::create();
							?>
							<li><input type="submit" value="Update Comment"></li>
						</ul>
					</form>
					<?php
				}
				break;
			//end
		}
	}
}

if ($render_page) {
	$char_count = user_character_list_count($session_user_id);
	$pending_delete = user_pending_deletes($session_user_id);
	if ($pending_delete) {
		foreach ($pending_delete as $delete) {
			if (new DateTime($delete['time']) > new DateTime())
				echo '<b>CAUTION!</b> Your character with name <b>' . $delete['character_name'] . ' will be deleted on ' . $delete['time'] . '</b>. <a href="myaccount.php?cancel_delete_id=' . $delete['id'] . '">Cancel this operation.</a><br/>';
			else {
				user_delete_character(user_character_id($delete['character_name']));
				mysql_update('UPDATE `znote_deleted_characters` SET `done` = 1 WHERE `id` = ' . $delete['id'] . '');
				echo '<b>Character ' . $delete['character_name'] . ' has been deleted</b>. This operation was requested by owner of this account.';
				$char_count--;
			}
		}
	}

	?>
	<?php
	// If admin
	if (is_admin($user_data)) {
		?>
		<div class="admin-panel" style="margin-bottom: 2rem; text-align: center;">
			<h2 style="border: none; margin-bottom: 1rem;">Painel Administrativo</h2>
			<div class="button-group">
				<a href="admin.php" class="art-button">Página Admin</a>
				<a href="admin_posts.php" class="art-button">Gerenciar Notícias</a>
				<a href="changelog.php" class="art-button">Changelog</a>
				<a href="admin_gallery.php" class="art-button">Galeria</a>
				<a href="admin_skills.php" class="art-button">Skills</a>
				<a href="admin_reports.php" class="art-button">Relatórios</a>
				<a href="helpdesk.php" class="art-button">Tickets</a>
				<a href="admin_shop.php" class="art-button">Loja Admin</a>
				<a href="admin_auction.php" class="art-button">Leilão</a>
				<a href="forum.php?cat=4" class="art-button">Feedback</a>
			</div>
			<hr style="border: 0; border-top: 1px solid var(--border-glass); margin: 2rem 0;">
		</div>
		<?php
	}
	// end if admin
	?>

	<h1>Minha conta</h1>
	<p>Bem-vindo à sua página de conta,
		<?php if ($config['ServerEngine'] !== 'OTHIRE')
			echo $user_data['name'];
		else
			echo $user_data['id']; ?><br>
		<?php if ($config['ServerEngine'] !== 'OTHIRE') {
			if ($user_data['premdays'] != 0) {
				echo 'Você tem ' . $user_data['premdays'] . ' dias de conta premium restantes.';
			} else {
				echo 'Você é conta free.';
			}
		} else {
			if ($user_data['premend'] != 0) {
				echo 'Sua conta premium durará até ';
				echo date("d/m/Y", $user_data['premend']);
			} else {
				echo 'Você não tem dias de conta premium.';
			}
		}
		if ($config['mailserver']['myaccount_verify_email']):
			?><br>Email: <?php echo $user_data['email'];
			if ($user_znote_data['active_email'] == 1) {
				?> (Verificado).<?php
			} else {
				?><br><strong>Seu e-mail não está verificado! <a href="?authenticate">Por favor, verifique-o</a>.</strong><?php
			}
		endif; ?>
	</p>
	<?php
	if ($config['ServerEngine'] === 'TFS_10' && $config['twoFactorAuthenticator']) {
		$query = mysql_select_single("SELECT `secret` FROM `accounts` WHERE `id`='" . (int) $session_user_id . "' LIMIT 1;");
		$status = ($query['secret'] === NULL) ? false : true;
		?>
		<p>Segurança da conta com Autenticação de Dois Fatores: <a
				href="twofa.php"><?php echo ($status) ? 'Ativado' : 'Desativado'; ?></a></p><?php
	}
	?>
	<h2>Lista de Personagens: <?php echo $char_count; ?> personagens.</h2>
	<?php
	// Echo character list!
	$char_array = user_character_list($user_data['id']);
	// Design and present the list
	if ($char_array) {
		?>
		<style>
			.myaccount-table {
				width: 100%;
				border-collapse: separate;
				border-spacing: 0 10px;
				margin-top: 1.5rem;
			}

			.myaccount-table th {
				text-transform: uppercase;
				font-size: 0.85rem;
				color: var(--text-muted);
				padding: 12px 15px;
				text-align: left;
				font-weight: 700;
				border-bottom: 2px solid var(--border-glass);
			}

			.myaccount-table td {
				padding: 15px;
				background: var(--bg-glass);
				vertical-align: middle;
				color: var(--text-main);
				border-top: 1px solid var(--border-glass);
				border-bottom: 1px solid var(--border-glass);
			}

			.myaccount-table tr td:first-child {
				border-left: 1px solid var(--border-glass);
				border-radius: 12px 0 0 12px;
			}

			.myaccount-table tr td:last-child {
				border-right: 1px solid var(--border-glass);
				border-radius: 0 12px 12px 0;
			}

			.myaccount-table tr:hover td {
				background: var(--form-bg);
			}

			.char-name-link {
				font-weight: 700;
				color: var(--accent-light, #3b4cca);
				text-decoration: none;
				transition: color 0.3s;
			}

			.char-name-link:hover {
				color: var(--text-main);
			}

			.status-tag {
				font-size: 0.75rem;
				padding: 4px 10px;
				border-radius: 6px;
				text-transform: uppercase;
				font-weight: 800;
			}

			.status-online {
				background: var(--bg-success);
				color: var(--color-success);
			}

			.status-offline {
				background: var(--border-glass);
				color: var(--text-muted);
			}

			.char-actions-form {
				background: var(--form-bg);
				padding: 1.5rem;
				border-radius: 16px;
				border: 1px solid var(--border-glass);
			}
		</style>

		<div class="table-responsive">
			<table class="myaccount-table">
				<thead>
					<tr>
						<th>NOME</th>
						<th>NÍVEL</th>
						<th>CIDADE</th>
						<th>ÚLTIMO LOGIN</th>
						<th>STATUS</th>
						<th>OCULTAR</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$characters = array();
					foreach ($char_array as $value) {
						$onlineStatusStr = (string) $value['online'];
						$isOnline = (strpos($onlineStatusStr, 'ONLINE') !== false);

						echo '<tr>';
						echo '<td><a href="characterprofile.php?name=' . $value['name'] . '" class="char-name-link">' . $value['name'] . '</a></td>'
							. '<td class="text-accent">' . $value['level'] . '</td>'
							. '<td>' . $value['town_id'] . '</td>'
							. '<td>' . $value['lastlogin'] . '</td>'
							. '<td><span class="status-tag ' . ($isOnline ? 'status-online' : 'status-offline') . '">' . ($isOnline ? 'Online' : 'Offline') . '</span></td>'
							. '<td>' . hide_char_to_name(user_character_hide($value['name'])) . '</td>';
						echo '</tr>';
						$characters[] = $value['name'];
					}
					?>
				</tbody>
			</table>
		</div>

		<!-- FORMS TO EDIT CHARACTER-->
		<form action="" method="post" class="char-actions-form" style="margin-top: 2rem;">
			<div class="button-group" style="justify-content: flex-start; align-items: center; gap: 1rem;">
				<div style="flex: 1; min-width: 150px;">
					<select id="selected_character" name="selected_character">
						<?php
						for ($i = 0; $i < $char_count; $i++) {
							echo '<option value="' . $characters[$i] . '">' . $characters[$i] . '</option>';
						}
						?>
					</select>
				</div>
				<div style="flex: 1; min-width: 150px;">
					<select id="action" name="action" onChange="changedOption(this)">
						<option value="none" selected>Selecionar ação</option>
						<option value="delete_character" class="needconfirmation">Deletar personagem</option>
					</select>
				</div>
				<div id="submit_form">
					<?php Token::create(); ?>
					<input type="submit" value="ENVIAR" class="art-button" style="padding: 0.8rem 2.5rem;">
				</div>
			</div>
		</form>

		<div class="account-footer-buttons"
			style="margin-top: 3rem; border-top: 1px solid var(--border-glass); padding-top: 2rem;">
			<div class="button-group" style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;">
				<a href="createcharacter.php" class="art-button"
					style="flex: 1; min-width: 150px; display: flex; align-items: center; justify-content: center;">Criar
					Personagem</a>
				<a href="changepassword.php" class="art-button"
					style="flex: 1; min-width: 150px; display: flex; align-items: center; justify-content: center;">Senha</a>
				<a href="settings.php" class="art-button"
					style="flex: 1; min-width: 150px; display: flex; align-items: center; justify-content: center;">Configurações</a>
				<a href="logout.php" class="art-button"
					style="flex: 1; min-width: 150px; background: #e74c3c; display: flex; align-items: center; justify-content: center; color: white !important;">Sair</a>
			</div>
		</div>

		<?php
	} else {
		echo 'Você não tem nenhum personagem. Por que você não <a href="createcharacter.php" style="color:lime">cria um</a>?';
	}
	?>
	<?php
	// ====== HISTÓRICO DE TRANSAÇÕES (PT-BR + PAGINAÇÃO) ======
	global $connect;

	$accName = mysqli_real_escape_string($connect, $user_data['name']);

	$perPage = 10;
	$page = isset($_GET['txpage']) ? max(1, (int) $_GET['txpage']) : 1;
	$offset = ($page - 1) * $perPage;

	$countRow = mysql_select_single("
  SELECT COUNT(*) AS c
  FROM mp_events_log
  WHERE account_name = '{$accName}';
");
	$totalRows = (int) ($countRow['c'] ?? 0);
	$totalPages = max(1, (int) ceil($totalRows / $perPage));

	$txs = mysql_select_multi("
  SELECT id, created_at, status, payment_type_id, total_paid_amount, qty, character_name
  FROM mp_events_log
  WHERE account_name = '{$accName}'
  ORDER BY created_at DESC
  LIMIT {$perPage} OFFSET {$offset};
") ?: [];

	$statusPt = [
		'approved' => 'Aprovado',
		'pending' => 'Pendente',
		'in_process' => 'Em análise',
		'rejected' => 'Rejeitado',
		'cancelled' => 'Cancelado',
		'refunded' => 'Estornado',
	];

	$methodPt = [
		'credit_card' => 'Cartão de crédito',
		'debit_card' => 'Cartão de débito',
		'account_money' => 'Saldo Mercado Pago',
		'ticket' => 'Boleto',
		'bank_transfer' => 'Transferência',
		'pix' => 'PIX',
		'prepaid_card' => 'Cartão pré-pago',
		'atm' => 'Caixa eletrônico',
		'digital_currency' => 'Moeda digital',
	];

	echo '<h2>Histórico de Transações</h2>';

	if (!$totalRows) {
		echo '<p>Nenhuma transação encontrada para esta conta.</p>';
	} else {
		?>
		<style>
			.tx-history-table {
				width: 100%;
				border-collapse: separate;
				border-spacing: 0 8px;
				margin-top: 1rem;
			}

			.tx-history-table th {
				text-transform: uppercase;
				font-size: 0.85rem;
				color: var(--text-muted);
				padding: 12px 15px;
				text-align: left;
				font-weight: 700;
				border-bottom: 2px solid var(--border-glass);
			}

			.tx-history-table td {
				padding: 15px;
				background: var(--bg-glass);
				vertical-align: middle;
				color: var(--text-main);
				border-top: 1px solid var(--border-glass);
				border-bottom: 1px solid var(--border-glass);
			}

			.tx-history-table tr td:first-child {
				border-left: 1px solid var(--border-glass);
				border-radius: 10px 0 0 10px;
			}

			.tx-history-table tr td:last-child {
				border-right: 1px solid var(--border-glass);
				border-radius: 0 10px 10px 0;
			}

			.tx-history-table tr:hover td {
				background: var(--form-bg);
			}

			.table-responsive {
				overflow-x: auto;
				border-radius: 12px;
				margin-bottom: 1rem;
				-webkit-overflow-scrolling: touch;
			}

			.table-responsive::-webkit-scrollbar {
				height: 6px;
			}

			.table-responsive::-webkit-scrollbar-thumb {
				background: var(--border-glass);
				border-radius: 10px;
			}

			.badge {
				padding: 6px 12px;
				border-radius: 20px;
				font-size: 0.8rem;
				font-weight: 600;
				text-transform: uppercase;
				display: inline-block;
			}

			.bg-success {
				background: rgba(76, 175, 80, 0.2);
				color: #81c784;
				border: 1px solid rgba(76, 175, 80, 0.3);
			}

			.bg-warning {
				background: rgba(255, 193, 7, 0.2);
				color: #ffd54f;
				border: 1px solid rgba(255, 193, 7, 0.3);
			}

			.bg-danger {
				background: rgba(244, 67, 54, 0.2);
				color: #e57373;
				border: 1px solid rgba(244, 67, 54, 0.3);
			}

			.bg-secondary {
				background: rgba(158, 158, 158, 0.2);
				color: #bdbdbd;
				border: 1px solid rgba(158, 158, 158, 0.3);
			}

			.nowrap {
				white-space: nowrap;
			}

			.text-accent {
				color: var(--accent-primary) !important;
				font-weight: 700;
			}

			.text-center {
				text-align: center;
			}

			.tx-history-table th:last-child,
			.tx-history-table td:last-child {
				padding-right: 20px;
			}
		</style>

		<div class="table-responsive">
			<table class="tx-history-table">
				<thead>
					<tr>
						<th class="nowrap">Data</th>
						<th>Status</th>
						<th>Método</th>
						<th class="nowrap">Pago (R$)</th>
						<th class="text-center">Pts</th>
						<th class="text-center">Esmeraldas</th>
						<th class="nowrap" style="min-width: 150px;">Personagem</th>
						<th>Ref (ID)</th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ($txs as $t) {
						$rawStatus = trim((string) ($t['status'] ?? ''));
						$statusTxt = htmlspecialchars($statusPt[$rawStatus] ?? ucfirst($rawStatus));

						$rawMethod = trim((string) ($t['payment_type_id'] ?? ''));
						$methodTxt = htmlspecialchars($methodPt[$rawMethod] ?? ($rawMethod !== '' ? ucfirst($rawMethod) : '-'));

						$paidBRL = number_format((float) ($t['total_paid_amount'] ?? 0), 2, ',', '.');
						$qty = (int) ($t['qty'] ?? 0);
						$char = htmlspecialchars($t['character_name'] ?? '');
						$ref = htmlspecialchars($t['id']);

						$whenRaw = (string) ($t['created_at'] ?? '');
						$whenOut = $whenRaw;
						if (!empty($whenRaw)) {
							try {
								$dt = new DateTime($whenRaw);
								$whenOut = $dt->format('d/m/Y') . '<br><small style="opacity:0.6">' . $dt->format('H:i') . '</small>';
							} catch (Exception $e) {
							}
						}

						$pointsBase = max(0, $qty);
						$pointsWithBo = ($pointsBase >= UI_DOUBLE_POINTS_THRESHOLD) ? ($pointsBase * 2) : $pointsBase;
						$emeralds = (int) ($pointsWithBo * UI_POINTS_TO_EMERALDS);

						$badge = 'secondary';
						if ($rawStatus === 'approved')
							$badge = 'success';
						elseif ($rawStatus === 'pending' || $rawStatus === 'in_process')
							$badge = 'warning';
						elseif ($rawStatus === 'rejected' || $rawStatus === 'cancelled')
							$badge = 'danger';

						echo '<tr>
				<td class="nowrap">' . $whenOut . '</td>
				<td class="nowrap"><span class="badge bg-' . $badge . '">' . $statusTxt . '</span></td>
				<td>' . ($methodTxt ?: '-') . '</td>
				<td class="nowrap text-accent">R$ ' . $paidBRL . '</td>
				<td class="text-center">' . $qty . '</td>
				<td class="text-center">' . $emeralds . '</td>
				<td class="nowrap">' . ($char !== '' ? $char : '-') . '</td>
				<td class="nowrap"><small style="opacity:0.5">' . $ref . '</small></td>
			</tr>';
					}

					echo '</tbody></table>';

					if ($totalPages > 1) {
						$qs = $_GET;
						unset($qs['txpage']);
						$baseQs = http_build_query($qs);
						$baseUrl = 'myaccount.php' . ($baseQs ? ('?' . $baseQs . '&') : '?');

						echo '<style>
      .tx-pager{display:flex;align-items:center;gap:10px;justify-content:flex-end;margin:12px 0;}
      .tx-pager .pager-meta{margin-right:auto;font-size:13px;color:#606060;}
      .tx-pager .pagination{display:flex;list-style:none;margin:0;padding:0;gap:6px;}
      .tx-pager .page-link{display:inline-block;padding:6px 10px;border:1px solid #cfcfcf;border-radius:4px;text-decoration:none;line-height:1;}
      .tx-pager .page-item.active .page-link{background:#3aa35c;color:#fff;border-color:#3aa35c;}
      .tx-pager .page-item.disabled .page-link{pointer-events:none;opacity:.5;}
      .tx-pager .page-item.separator .page-link{border:none;background:transparent;padding:0 4px;cursor:default;}
    </style>';

						echo '<div class="tx-pager">';

						echo '<div class="pager-meta">' . (int) $page . ' de ' . (int) $totalPages . '</div>';

						echo '<ul class="pagination">';

						$prevDisabled = ($page <= 1) ? ' disabled' : '';
						$prevHref = $page > 1 ? $baseUrl . 'txpage=' . ($page - 1) : '#';
						echo '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . $prevHref . '" aria-label="Anterior">‹</a></li>';

						$window = 2;
						$start = max(1, $page - $window);
						$end = min($totalPages, $page + $window);
						if ($end - $start + 1 < 5) {
							if ($start == 1)
								$end = min($totalPages, $start + 4);
							else
								$start = max(1, $end - 4);
						}

						if ($start > 1) {
							echo '<li class="page-item"><a class="page-link" href="' . $baseUrl . 'txpage=1">1</a></li>';
							if ($start > 2)
								echo '<li class="page-item separator"><span class="page-link">…</span></li>';
						}

						for ($i = $start; $i <= $end; $i++) {
							$active = ($i == $page) ? ' active' : '';
							echo '<li class="page-item' . $active . '"><a class="page-link" href="' . $baseUrl . 'txpage=' . $i . '">' . $i . '</a></li>';
						}

						if ($end < $totalPages) {
							if ($end < $totalPages - 1)
								echo '<li class="page-item separator"><span class="page-link">…</span></li>';
							echo '<li class="page-item"><a class="page-link" href="' . $baseUrl . 'txpage=' . $totalPages . '">' . $totalPages . '</a></li>';
						}

						$nextDisabled = ($page >= $totalPages) ? ' disabled' : '';
						$nextHref = $page < $totalPages ? $baseUrl . 'txpage=' . ($page + 1) : '#';
						echo '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . $nextHref . '" aria-label="Próxima">›</a></li>';

						echo '</ul>';
						echo '</div>';
					}

					echo '</div>';
	}
	?>

				<script>
					function changedOption(e) {
						// If selection is 'Change name' add a name field in the form
						// Else remove name field if it exists
						if (e.value == 'change_name') {
							var lastCell = document.getElementById('submit_form');
							var x = document.createElement('TD');
							x.id = "new_name";
							x.innerHTML = '<input type="text" name="newName" placeholder="New Name" class="form-control">';
							lastCell.parentNode.insertBefore(x, lastCell);
						} else {
							var child = document.getElementById('new_name');
							if (child) {
								child.parentNode.removeChild(child);
							}
						}
					}
				</script>
				<script src="engine/js/jquery-1.10.2.min.js" type="text/javascript"></script>
				<script>
					$(document).ready(function () {
						$("#submit_button").click(function (e) {
							if ($("#action").find(":selected").attr('class') == "needconfirmation") {
								var r = confirm("Do you really want to DELETE character: " + $('#selected_character').find(":selected").text() + "?")
								if (r == false) {
									e.preventDefault();
								}
							}
						});
					});
				</script>
				<?php
}
include 'layout/overall/footer.php';
?>