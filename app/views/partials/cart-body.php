<?php
/* Conteúdo do pop-up do carrinho (#carrinho). Também é devolvido sozinho por /carrinho/conteudo, para o
   JavaScript o atualizar sem recarregar. Cada linha tem um formulário (funciona sem JavaScript). */
$lines = $cart['lines'];
?>
<?php if ($cart['notices']): ?>
<ul class="cart-notes" role="status">
  <?php foreach ($cart['notices'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if (!$lines): ?>
<div class="cart-empty">
  <p>O carrinho está vazio.</p>
  <a class="btn btn--line" href="#loja" data-modal-close="go">Ver a loja</a>
</div>
<?php else: ?>
<ul class="cart-lines">
  <?php foreach ($lines as $l): ?>
  <li class="cart-line">
    <div class="cart-line__img"><?php if ($l['image'] !== null): ?><img src="<?= e($l['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="ph">[FOTO]</span><?php endif; ?></div>
    <div>
      <p class="cart-line__name"><?= e($l['name']) ?></p>
      <p class="cart-line__meta">Tamanho <?= e($l['label']) ?> · <?= e(money($l['unit'])) ?><?php if ($l['was'] !== null): ?><s><?= e(money($l['was'])) ?></s><?php endif; ?></p>
    </div>
    <form class="cart-line__qty" method="post" action="/carrinho/atualizar" data-cart-qty>
      <input type="hidden" name="variante" value="<?= (int) $l['variant_id'] ?>">
      <label class="sr-only" for="qtd-<?= (int) $l['variant_id'] ?>">Quantidade de <?= e($l['name']) ?> (<?= e($l['label']) ?>)</label>
      <select id="qtd-<?= (int) $l['variant_id'] ?>" name="quantidade">
        <?php for ($q = 1; $q <= max($l['max'], $l['qty']); $q++): ?>
        <option<?= $q === $l['qty'] ? ' selected' : '' ?>><?= $q ?></option>
        <?php endfor; ?>
      </select>
      <button class="cart-link cart-link--update" type="submit">Atualizar</button>
      <button class="cart-link" type="submit" name="quantidade" value="0">Remover</button>
    </form>
    <p class="cart-line__total"><?= e(money($l['line'])) ?></p>
  </li>
  <?php endforeach; ?>
</ul>
<?php
$open = try_db(static fn () => checkout_open(), false);
$me = try_db(static fn () => current_customer(), null);
?>
<div class="cart-sum">
  <p class="cart-sum__total"><span>Total</span><?= e(money($cart['total'])) ?></p>
  <?php if (!$open): ?>
  <button class="btn btn--red" type="button" disabled>Finalizar compra</button>
  <p class="form-note">A finalização da compra estará disponível em breve. Entretanto, o carrinho fica guardado neste dispositivo.</p>
  <?php endif; ?>
</div>

<?php if ($open): ?>
<details class="checkout"<?= !empty($checkoutOpen) ? ' open' : '' ?>>
  <summary class="btn btn--red">Finalizar compra</summary>
  <form class="acc-form checkout__form" method="post" action="/encomenda/criar" data-account novalidate>
    <div class="checkout__how">
      <p><strong>Pagamento por transferência bancária.</strong> Depois de encomendares, mostramos-te o IBAN e o valor. Tens <?= ORDER_PAY_BUSINESS_DAYS ?> dias úteis para pagar e enviar o comprovativo aqui no site.</p>
      <p><strong>Levantamento na academia.</strong> Não fazemos envios: avisamos-te por email quando a encomenda estiver pronta para levantar.</p>
    </div>
    <label class="fld">Nome<input type="text" name="nome" autocomplete="name" required maxlength="100" value="<?= e($me['name'] ?? '') ?>"></label>
    <label class="fld">Email<input type="email" name="email" autocomplete="email" required maxlength="255" value="<?= e($me['email'] ?? '') ?>"></label>
    <label class="fld">Telefone<input type="tel" name="telefone" autocomplete="tel" required maxlength="30" value="<?= e((string) ($me['phone'] ?? '')) ?>"></label>
    <label class="fld">Observações <span class="fld__opt">(opcional)</span><textarea name="notas" maxlength="500" rows="3"></textarea></label>
    <label class="hp" aria-hidden="true">Não preencher<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    <div>
      <label class="consent"><input type="checkbox" name="termos" value="1" required><span>Li e aceito os <a href="/termos" target="_blank">termos e condições</a>, as <a href="/trocas-e-devolucoes" target="_blank">trocas e devoluções</a> e a <a href="/privacidade" target="_blank">política de privacidade</a>.</span></label>
    </div>
    <button class="btn btn--red" type="submit">Encomendar · <?= e(money($cart['total'])) ?></button>
    <p class="form-note" role="status" data-account-status></p>
  </form>
</details>
<?php endif; ?>
<?php endif; ?>
