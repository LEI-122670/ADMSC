<?php
/*
 * Pop-up da encomenda (#encomenda), aberto pelo link do email (/?encomenda=código) ou pela área de cliente
 * (/?encomenda=número). Mostra os dados para a transferência, o envio do comprovativo e o estado.
 * Espera $order (ou null se o link não serviu), $orderNote e $c (conteúdos).
 */
$icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
?>
<dialog class="modal modal--order" id="encomenda" aria-labelledby="encomenda-title">
  <div class="modal__head">
    <div>
      <h2 id="encomenda-title"><?= $order ? 'Encomenda ' . e(order_ref($order['id'])) : 'Encomenda' ?></h2>
      <?php if ($order): ?><p class="modal__sub"><?= e(date_long(utc_to_local($order['created_at']))) ?> · <span class="order-state order-state--<?= e($order['status']) ?>"><?= e(ORDER_STATUS[$order['status']]) ?></span></p><?php endif; ?>
    </div>
    <a class="modal__close" href="#inicio" data-modal-close aria-label="Fechar"><?= $icon ?></a>
  </div>
  <?php if ($orderNote !== ''): ?><p class="acc-note" role="status"><?= e($orderNote) ?></p><?php endif; ?>

  <?php if (!$order): ?>
  <p class="modal__text">Não encontrámos esta encomenda. Confirma que abriste o link completo do email, ou entra na tua conta para veres as tuas encomendas.</p>
  <?php else: $s = $order['status']; $ref = order_ref($order['id']); ?>

  <?php if ($s === 'awaiting_payment' || $s === 'proof_received'): ?>
  <section class="order-pay">
    <h3><?= $s === 'awaiting_payment' ? '1. Faz a transferência' : 'Dados da transferência' ?></h3>
    <dl class="order-dl">
      <dt>Titular</dt><dd><?= e($order['pay_holder']) ?></dd>
      <dt>IBAN</dt><dd class="order-iban"><?= e(iban_format($order['pay_iban'])) ?></dd>
      <dt>Valor</dt><dd><strong><?= e(money((int) $order['total_cents'])) ?></strong></dd>
      <dt>Descritivo</dt><dd><strong><?= e($ref) ?></strong> <span class="form-note">(escreve o número da encomenda no descritivo da transferência)</span></dd>
      <dt>Prazo</dt><dd>até <?= e(order_deadline_text($order['pay_by'])) ?></dd>
    </dl>
  </section>

  <section class="order-pay">
    <h3><?= $s === 'awaiting_payment' ? '2. Envia o comprovativo' : 'Comprovativo' ?></h3>
    <?php if ($s === 'proof_received'): ?>
    <p class="modal__text">Recebemos o teu comprovativo a <?= e(date_long(utc_to_local($order['proof_at']))) ?>. Estamos a confirmar a transferência e avisamos-te por email. Se enviaste o ficheiro errado, podes enviar outro.</p>
    <?php else: ?>
    <p class="modal__text">Depois de pagares, envia aqui o comprovativo da transferência (PDF ou imagem, até 8 MB). Se não recebermos o pagamento até ao fim do prazo, a encomenda é cancelada.</p>
    <?php endif; ?>
    <form class="acc-form" method="post" action="/encomenda/comprovativo" enctype="multipart/form-data" data-account novalidate>
      <input type="hidden" name="encomenda" value="<?= e($order['key']) ?>">
      <label class="fld">Comprovativo<input type="file" name="comprovativo" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" required></label>
      <button class="btn <?= $s === 'awaiting_payment' ? 'btn--red' : 'btn--line' ?>" type="submit"><?= $s === 'awaiting_payment' ? 'Enviar comprovativo' : 'Enviar outro comprovativo' ?></button>
      <p class="form-note" role="status" data-account-status></p>
    </form>
  </section>
  <?php elseif ($s === 'paid'): ?>
  <p class="acc-note">Pagamento confirmado. Estamos a preparar a encomenda e avisamos-te por email quando estiver pronta para levantar.</p>
  <?php elseif ($s === 'ready'): ?>
  <section class="order-pay">
    <h3>Pronta para levantar</h3>
    <p class="modal__text">Podes levantar a encomenda na academia: <strong><?= e($c['morada1'] . ', ' . $c['morada2']) ?></strong>. Indica o número da encomenda (<?= e($ref) ?>).</p>
    <?php if (($shop['pickup'] ?? '') !== ''): ?><p class="modal__text"><?= nl2br(e($shop['pickup'])) ?></p><?php endif; ?>
  </section>
  <?php elseif ($s === 'collected'): ?>
  <p class="acc-note">Encomenda levantada a <?= e(date_long(utc_to_local($order['collected_at']))) ?>. Obrigado!</p>
  <?php else: ?>
  <p class="acc-note">Esta encomenda foi cancelada<?= $order['cancel_reason'] ? ': ' . e($order['cancel_reason']) : '.' ?></p>
  <?php endif; ?>

  <section class="order-pay">
    <h3>Artigos</h3>
    <ul class="order-items">
      <?php foreach ($order['items'] as $i): ?>
      <li><span><?= (int) $i['qty'] ?> × <?= e($i['product_name']) ?> <span class="form-note">(<?= e($i['variant_label']) ?>)</span></span><span><?= e(money((int) $i['unit_cents'] * (int) $i['qty'])) ?></span></li>
      <?php endforeach; ?>
      <li class="order-items__total"><span>Total</span><span><?= e(money((int) $order['total_cents'])) ?></span></li>
    </ul>
    <p class="form-note">Levantamento na academia (<?= e($c['morada1']) ?>, Samora Correia). Dúvidas: <a href="mailto:<?= e($c['email']) ?>"><?= email_html($c['email']) ?></a>, indicando o número da encomenda.</p>
  </section>
  <?php endif; ?>
</dialog>
