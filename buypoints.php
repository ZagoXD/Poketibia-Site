<?php
require_once 'engine/init.php';
include 'layout/overall/header.php';

if (!user_logged_in()) {
  echo '<h1>Buy Points</h1><p>Faça login.</p>';
  include 'layout/overall/footer.php';
  exit;
}

$accountId   = (int)$user_data['id'];
$accountName = $user_data['name'];
$currentPts  = (int)$user_znote_data['points'];

$chars = mysql_select_multi("SELECT `name` FROM `players` WHERE `account_id` = $accountId ORDER BY `name` ASC;") ?: [];
$produtoNome = $config['pagseguro']['produtoNome']  ?? 'Premium Points';
$valorCent   = (int)($config['pagseguro']['produtoValor'] ?? '100');
?>
<h1>Buy Points</h1>
<p>Você tem <b><?php echo $currentPts; ?></b> pontos. Além de suas Emeralds para trocar por itens no jogo, futuramente poderá resgatar novos prêmios com eles!!</p>

<form id="createCharge" onsubmit="return false;">
  <table border="0" cellpadding="4" cellspacing="1" width="100%">
    <tr style="background:#505050;color:#fff;"><th colspan="2">Escolha a quantidade e o personagem</th></tr>
    <tr>
      <td style="width:25%">Sua conta</td>
      <td><b><?php echo htmlspecialchars($accountName); ?></b></td>
    </tr>
    <tr>
      <td>Personagem para receber no DEPOT</td>
      <td>
        <select id="receiver" required>
          <option value="">-- selecione --</option>
          <?php foreach ($chars as $c): ?>
            <option value="<?php echo htmlspecialchars($c['name']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <tr>
      <td>Pontos</td>
      <td>
        <input id="qty" type="number" value="10" min="1" max="100000" required>
        <small>(<?php echo number_format($valorCent/100, 2, ',', '.'); ?> por ponto)</small>
      </td>
    </tr>
    <tr><td colspan="2"><button id="btnGo">Pagar com Mercado Pago</button></td></tr>
  </table>
</form>

<script>
  const accountName = <?php echo json_encode($accountName); ?>;
  const btn = document.getElementById('btnGo');
  btn.addEventListener('click', async () => {
    const receiver = document.getElementById('receiver').value.trim();
    const qty = parseInt(document.getElementById('qty').value, 10);
    if (!receiver) { alert('Selecione o personagem.'); return; }
    if (!qty || qty < 1) { alert('Quantidade inválida.'); return; }

    try {
      const res = await fetch('create_mp_preference.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ qty, receiver, accountName })
      });
      const text = await res.text();
      let data; try { data = JSON.parse(text); } catch (_) { data = null; }

      if (!res.ok) {
        console.error('create_mp_preference.php', res.status, text);
        alert((data && data.error) || 'Falha ao criar cobrança.');
        return;
      }
      if (!data || !data.checkout_url) {
        console.error('Resposta inesperada:', text);
        alert('Resposta inesperada ao criar cobrança.');
        return;
      }
      window.location.href = data.checkout_url;
    } catch (e) {
      console.error('Fetch error:', e);
      alert('Erro de rede ao criar cobrança.');
    }
  });
</script>

<?php include 'layout/overall/footer.php';
