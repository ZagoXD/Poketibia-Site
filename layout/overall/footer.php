</div> <!-- /#main -->
</div> <!-- /.leftPane -->

<aside class="rightPane">
  <!-- Status Widget -->
  <?php include 'layout/widgets/status.php'; ?>

  <!-- Top 5 Players Widget -->
  <div id="rightmenu">
    <div id="naglowek7">
      <i class="fa fa-trophy"></i> Top 5 Players
    </div>
    <div class="players-list">
      <?php
      $cache = new Cache('engine/cache/topPlayer');
      if ($cache->hasExpired()) {
        $players = mysql_select_multi('SELECT `name`, `level`, `experience`, `looktype`, `lookaddons`, `lookhead`, `lookbody`, `looklegs`, `lookfeet` FROM `players` WHERE `group_id` < ' . $config['highscore']['ignoreGroupId'] . ' ORDER BY `experience` DESC LIMIT 5;');
        $cache->setContent($players);
        $cache->save();
      } else {
        $players = $cache->load();
      }
      if ($players) {
        foreach ($players as $player) {
          echo '<div class="player-peek">';
          echo '<div class="info">';
          echo '<a href="characterprofile.php?name=' . htmlspecialchars($player['name']) . '">' . htmlspecialchars($player['name']) . '</a>';
          echo '<span>Lvl: ' . (int) $player['level'] . '</span>';
          echo '</div></div>';
        }
      }
      ?>
    </div>
  </div>

  <!-- Navigation Widget -->
  <div id="rightmenu">
    <div id="naglowek">
      <i class="fa fa-compass"></i> Navegação
    </div>
    <ul class="widget-list">
      <li><a href="myaccount.php"><i class="fa fa-angle-right"></i> Minha Conta</a></li>
      <li><a href="register.php"><i class="fa fa-angle-right"></i> Registrar</a></li>
    </ul>
  </div>

  <!-- Login Widget -->
  <div id="rightmenu">
    <div id="naglowek4">
      <i class="fa fa-lock"></i> Login
    </div>
    <form class="login-form" action="login.php" method="post">
      <div class="form-group">
        <label for="login_username">Usuário</label>
        <input type="text" name="username" id="login_username">
      </div>
      <div class="form-group">
        <label for="login_password">Senha</label>
        <input type="password" name="password" id="login_password">
      </div>
      <?php if ($config['twoFactorAuthenticator']): ?>
        <div class="form-group">
          <label for="login_token">Token 2FA</label>
          <input type="password" name="authcode" id="login_token">
        </div>
      <?php endif; ?>
      <div class="form-actions-stacked">
        <input type="submit" value="Entrar">
        <?php Token::create(); ?>
        <p class="new-account"><a href="register.php">Criar nova conta</a></p>
      </div>
    </form>
  </div>
</aside>
</div> <!-- /.main -->

<footer class="site-footer">
  <div class="container glass">
    <p>&copy; <?php echo date('Y'); ?> Pokemon Nathso. All rights reserved.</p>
  </div>
</footer>

<style>
  .player-peek {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
  }

  .player-peek .info {
    display: flex;
    flex-direction: column;
  }

  .player-peek .info a {
    font-weight: 600;
    color: var(--accent-primary);
  }

  .player-peek .info span {
    font-size: 0.8rem;
    color: var(--text-muted);
  }

  .widget-list {
    list-style: none;
    padding: 0;
  }

  .nav-links {
    list-style: none;
    padding: 0;
  }

  .nav-links li {
    margin-bottom: 10px;
  }

  .nav-links li i {
    margin-right: 8px;
    color: var(--accent-primary);
    font-size: 0.8rem;
  }

  .form-group {
    margin-bottom: 1rem;
  }

  .form-actions-stacked {
    margin-top: 1.5rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
  }

  .form-actions-stacked input[type="submit"] {
    width: 100%;
    padding: 0.8rem;
    background: linear-gradient(135deg, #3b4cca 0%, #2a3a8a 100%);
    border: none;
    border-radius: 12px;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  .form-actions-stacked input[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 76, 202, 0.4);
    filter: brightness(1.1);
  }

  .new-account {
    font-size: 0.85rem;
    margin: 0;
  }

  .site-footer {
    margin-top: 4rem;
    padding-bottom: 2rem;
    text-align: center;
  }

  .site-footer .container {
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
  }
</style>

<script>
  // Simple mobile toggle
  document.querySelector('.site-header__toggle').addEventListener('click', function () {
    document.querySelector('.site-header').classList.toggle('is-open');
  });
</script>
</body>

</html>