<?php
/* Carrinho. Cada linha tem um formulário (funciona sem JavaScript; com JavaScript, muda ao escolher a quantidade). */
$lines = $cart['lines'];
?>
<main class="cart-page" data-cart-page>
  <h1>Carrinho</h1>
  <?php if ($cart['notices']): ?>
  <ul class="cart-notes" role="status">
    <?php foreach ($cart['notices'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <?php if (!$lines): ?>
  <div class="cart-empty">
    <p>O carrinho está vazio.</p>
    <a class="btn btn--line" href="/#loja">Ver a loja</a>
  </div>
  <?php else: ?>
  <ul class="cart-lines">
    <?php foreach ($lines as $l): ?>
    <li class="cart-line">
      <div class="cart-line__img"><?php if ($l['image'] !== null): ?><img src="<?= e($l['image']) ?>" alt=""><?php else: ?><span class="ph">[FOTO]</span><?php endif; ?></div>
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
  <div class="cart-sum">
    <p class="cart-sum__total"><span>Total</span><?= e(money($cart['total'])) ?></p>
    <button class="btn btn--red" type="button" disabled>Finalizar compra</button>
    <p class="form-note">A finalização da compra (pagamento e entrega) estará disponível em breve. Entretanto, o carrinho fica guardado neste dispositivo.</p>
    <a class="cart-link" href="/#loja">Continuar a ver a loja</a>
  </div>
  <?php endif; ?>
</main>
