<div class="adm-head">
  <h1>Encomendas</h1>
  <a class="btn btn--line" href="/admin/encomendas/definicoes">Pagamento e levantamento</a>
</div>
<?php if (!$open): ?>
<p class="adm-note">A loja ainda não aceita encomendas: falta indicar o IBAN em <a href="/admin/encomendas/definicoes">Pagamento e levantamento</a>. Até lá, o botão «Finalizar compra» aparece desativado no site.</p>
<?php endif; ?>
<?php if (mail_settings() === null): ?>
<p class="adm-note">O envio de email ainda não está configurado (app/config.php → mail): os clientes e a gestão não recebem avisos. As encomendas e os comprovativos aparecem na mesma aqui.</p>
<?php endif; ?>

<nav class="adm-filters" aria-label="Filtrar encomendas">
  <?php foreach (ORDER_FILTERS as $key => [$label]): ?>
  <a href="/admin/encomendas?estado=<?= e($key) ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$orders): ?>
<p class="adm-empty"><?= $counts ? 'Não há encomendas neste filtro.' : 'Ainda não há encomendas. Quando alguém finalizar uma compra no site, aparece aqui.' ?></p>
<?php else: ?>
<div class="adm-scroll">
  <table class="adm-table">
    <thead><tr><th scope="col">Encomenda</th><th scope="col">Cliente</th><th scope="col">Total</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
    <tbody>
      <?php foreach ($orders as $o): $todo = in_array($o['status'], ['proof_received', 'paid'], true); ?>
      <tr<?= $todo ? ' class="adm-unread"' : '' ?>>
        <td class="adm-nowrap">
          <a class="adm-title" href="/admin/encomendas/<?= (int) $o['id'] ?>"><?= e(order_ref($o['id'])) ?></a>
          <span class="adm-muted"><?= e(message_when($o['created_at'])) ?></span>
        </td>
        <td><?= e($o['name']) ?><span class="adm-muted"><?= (int) $o['items'] ?> artigo<?= (int) $o['items'] === 1 ? '' : 's' ?></span></td>
        <td class="adm-nowrap"><?= e(money((int) $o['total_cents'])) ?></td>
        <td>
          <span class="order-state order-state--<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']]) ?></span>
          <?php if ($o['status'] === 'awaiting_payment'): ?><span class="adm-muted">Prazo: <?= e(order_deadline_text($o['pay_by'])) ?></span><?php endif; ?>
        </td>
        <td class="adm-actions"><a class="adm-link" href="/admin/encomendas/<?= (int) $o['id'] ?>">Abrir</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
