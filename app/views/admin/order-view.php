<?php
$s = $order['status'];
$ref = order_ref($order['id']);
$reply = 'mailto:' . rawurlencode($order['email']) . '?subject=' . rawurlencode('Encomenda ' . $ref . ' — ADMSC');
$action = static function (string $acao, string $label, string $class = 'btn--line', ?string $noteLabel = null, string $confirm = '') use ($order): void { ?>
  <form class="adm-order-act" method="post" action="/admin/encomendas/<?= (int) $order['id'] ?>/acao"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="acao" value="<?= e($acao) ?>">
    <?php if ($noteLabel !== null): ?>
    <label class="fld"><?= e($noteLabel) ?> <span class="hint">(opcional; vai no email ao cliente)</span><textarea name="nota" maxlength="500" rows="2"></textarea></label>
    <?php endif; ?>
    <button class="btn <?= e($class) ?>" type="submit"><?= e($label) ?></button>
  </form>
<?php };
?>
<div class="adm-head">
  <div>
    <a class="adm-back" href="/admin/encomendas">Encomendas</a>
    <h1><?= e($ref) ?></h1>
  </div>
  <span class="order-state order-state--<?= e($s) ?>"><?= e(ORDER_STATUS[$s]) ?></span>
</div>

<section class="adm-sec">
  <h2>O que fazer agora</h2>
  <?php if ($s === 'awaiting_payment'): ?>
  <p>O cliente ainda não enviou o comprovativo. Prazo para pagar: <strong><?= e(order_deadline_text($order['pay_by'])) ?></strong>. Se o pagamento não chegar, a encomenda é cancelada automaticamente e os artigos voltam ao stock.</p>
  <p class="hint">Se a transferência já entrou na conta (mesmo sem comprovativo), pode confirmar o pagamento.</p>
  <div class="adm-quick"><?php $action('pago', 'Confirmar pagamento', 'btn--red', null, 'Confirmar que a transferência de ' . money((int) $order['total_cents']) . ' entrou na conta?'); ?></div>
  <?php elseif ($s === 'proof_received'): ?>
  <p>O cliente enviou o comprovativo. Confirme na conta bancária que entrou uma transferência de <strong><?= e(money((int) $order['total_cents'])) ?></strong> com o descritivo <strong><?= e($ref) ?></strong>.</p>
  <p><a class="adm-link" href="/admin/encomendas/<?= (int) $order['id'] ?>/comprovativo" target="_blank" rel="noopener">Ver comprovativo</a> <span class="hint">(<?= e((string) $order['proof_name']) ?>, enviado a <?= e(message_when($order['proof_at'])) ?>)</span></p>
  <div class="adm-quick">
    <?php $action('pago', 'Confirmar pagamento', 'btn--red', null, 'Confirmar que a transferência de ' . money((int) $order['total_cents']) . ' entrou na conta?'); ?>
  </div>
  <details class="adm-more">
    <summary>O comprovativo não serve? Pedir outro ao cliente</summary>
    <?php $action('novo-comprovativo', 'Pedir outro comprovativo', 'btn--line', 'Motivo'); ?>
  </details>
  <?php elseif ($s === 'paid'): ?>
  <p>Pagamento confirmado a <?= e(message_when($order['paid_at'])) ?>. Prepare os artigos e, quando estiverem prontos, avise o cliente de que pode levantar na academia.</p>
  <?php $action('pronta', 'Pronta para levantar · avisar o cliente', 'btn--red', 'Mensagem ao cliente (ex.: dias e horas para levantar)'); ?>
  <?php if ($pickup === ''): ?><p class="hint">Dica: em <a href="/admin/encomendas/definicoes">Pagamento e levantamento</a> pode escrever o horário de levantamento uma vez, para ir em todos os avisos.</p><?php endif; ?>
  <div class="adm-quick"><?php $action('levantada', 'Já foi levantada', 'btn--line'); ?></div>
  <?php elseif ($s === 'ready'): ?>
  <p>O cliente foi avisado a <?= e(message_when($order['ready_at'])) ?> de que pode levantar. Quando levantar, marque aqui.</p>
  <div class="adm-quick"><?php $action('levantada', 'Marcar como levantada', 'btn--red'); ?></div>
  <?php elseif ($s === 'collected'): ?>
  <p>Encomenda levantada a <?= e(message_when($order['collected_at'])) ?>. Nada mais a fazer.</p>
  <?php else: ?>
  <p>Cancelada a <?= e(message_when($order['cancelled_at'])) ?><?= $order['cancel_reason'] ? ': ' . e($order['cancel_reason']) : '' ?>. Os artigos voltaram ao stock.</p>
  <?php endif; ?>
</section>

<section class="adm-sec">
  <h2>Artigos</h2>
  <div class="adm-scroll">
    <table class="adm-table">
      <thead><tr><th scope="col">Produto</th><th scope="col">Tamanho</th><th scope="col">Qtd.</th><th scope="col">Preço</th><th scope="col">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($items as $i): ?>
        <tr><td><?= e($i['product_name']) ?></td><td><?= e($i['variant_label']) ?></td><td><?= (int) $i['qty'] ?></td><td class="adm-nowrap"><?= e(money((int) $i['unit_cents'])) ?></td><td class="adm-nowrap"><?= e(money((int) $i['unit_cents'] * (int) $i['qty'])) ?></td></tr>
        <?php endforeach; ?>
        <tr><td colspan="4"><strong>Total</strong></td><td class="adm-nowrap"><strong><?= e(money((int) $order['total_cents'])) ?></strong></td></tr>
      </tbody>
    </table>
  </div>
</section>

<section class="adm-sec">
  <h2>Cliente</h2>
  <dl class="adm-dl">
    <dt>Nome</dt><dd><?= e($order['name']) ?><?= $order['customer_id'] !== null ? ' <span class="adm-tag">Com conta</span>' : '' ?></dd>
    <dt>Email</dt><dd><a href="<?= e($reply) ?>"><?= e($order['email']) ?></a></dd>
    <dt>Telefone</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $order['phone'])) ?>"><?= e($order['phone']) ?></a></dd>
    <?php if ($order['notes']): ?><dt>Observações</dt><dd><?= nl2br(e($order['notes'])) ?></dd><?php endif; ?>
    <dt>Feita a</dt><dd><?= e(message_when($order['created_at'])) ?></dd>
    <dt>Pagamento</dt><dd>Transferência para <?= e($order['pay_holder']) ?> · <?= e(iban_format($order['pay_iban'])) ?></dd>
    <?php if ($order['proof_path'] && $s !== 'proof_received'): ?><dt>Comprovativo</dt><dd><a href="/admin/encomendas/<?= (int) $order['id'] ?>/comprovativo" target="_blank" rel="noopener">Ver</a> <span class="adm-muted"><?= e(message_when($order['proof_at'])) ?></span></dd><?php endif; ?>
    <dt>Levantamento</dt><dd>Na academia</dd>
  </dl>
  <p><a class="btn btn--line" href="<?= e($reply) ?>">Escrever ao cliente</a></p>
</section>

<?php if (in_array($s, ['awaiting_payment', 'proof_received', 'paid', 'ready'], true)): ?>
<details class="adm-sec adm-more adm-danger-zone">
  <summary>Cancelar a encomenda</summary>
  <p class="hint">Os artigos voltam ao stock e o cliente recebe um email.<?= in_array($s, ['paid', 'ready'], true) ? ' Esta encomenda já está paga: o reembolso tem de ser feito por transferência, fora do site.' : '' ?></p>
  <?php $action('cancelar', 'Cancelar encomenda', 'btn--line', 'Motivo', 'Cancelar a encomenda ' . $ref . '? Não pode ser desfeito.'); ?>
</details>
<?php endif; ?>
