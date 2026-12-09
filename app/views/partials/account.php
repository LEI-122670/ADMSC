<?php
/*
 * Pop-up da conta (#conta). Sem sessão: separadores Entrar / Criar conta / Recuperar a password (funcionam só com
 * CSS, por isso também sem JavaScript). Com sessão: área de cliente.
 * Espera $customer (ou null), $account (['notice', 'mail', 'reset']), $myOrders e $c (conteúdos).
 */
$icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
$note = $account['notice'];
?>
<dialog class="modal modal--account" id="conta" aria-labelledby="conta-title">
  <div class="modal__head">
    <div>
      <h2 id="conta-title"><?= $customer ? 'Olá, ' . e(strtok($customer['name'], ' ')) : 'Conta' ?></h2>
      <?php if ($customer): ?><p class="modal__sub"><?= e($customer['email']) ?></p><?php endif; ?>
    </div>
    <a class="modal__close" href="#inicio" data-modal-close aria-label="Fechar"><?= $icon ?></a>
  </div>
  <?php if ($note !== ''): ?><p class="acc-note" role="status"><?= e($note) ?></p><?php endif; ?>

  <?php if (!$customer): ?>
  <div class="acc-tabs">
    <input class="acc-tabs__radio" type="radio" name="acc-tab" id="acc-entrar" checked>
    <input class="acc-tabs__radio" type="radio" name="acc-tab" id="acc-criar">
    <input class="acc-tabs__radio" type="radio" name="acc-tab" id="acc-recuperar">
    <div class="acc-tabs__bar" role="presentation">
      <label for="acc-entrar">Entrar</label>
      <label for="acc-criar">Criar conta</label>
    </div>

    <form class="acc-form acc-panel acc-panel--entrar" method="post" action="/conta/entrar" data-account novalidate>
      <label class="fld">Email<input type="email" name="email" autocomplete="email" required maxlength="255"></label>
      <label class="fld">Password<input type="password" name="password" autocomplete="current-password" required maxlength="200"></label>
      <button class="btn btn--red" type="submit">Entrar</button>
      <label class="acc-link" for="acc-recuperar">Esqueci-me da password</label>
      <p class="form-note" role="status" data-account-status></p>
    </form>

    <form class="acc-form acc-panel acc-panel--criar" method="post" action="/conta/registar" data-account novalidate>
      <?php if (!$account['mail']): ?><p class="acc-note">A criação de contas estará disponível em breve.</p><?php endif; ?>
      <label class="fld">Nome<input type="text" name="nome" autocomplete="name" required maxlength="100"></label>
      <label class="fld">Email<input type="email" name="email" autocomplete="email" required maxlength="255"></label>
      <label class="fld">Password <span class="fld__opt">(pelo menos <?= CUSTOMER_PW_MIN ?> caracteres)</span><input type="password" name="password" autocomplete="new-password" required minlength="<?= CUSTOMER_PW_MIN ?>" maxlength="72"></label>
      <div>
        <label class="consent"><input type="checkbox" name="privacidade" value="1" required><span>Li e aceito a <a href="/privacidade">política de privacidade</a>.</span></label>
      </div>
      <button class="btn btn--red" type="submit"<?= $account['mail'] ? '' : ' disabled' ?>>Criar conta</button>
      <p class="form-note">Vais receber um email para confirmar a conta. Com conta, os teus dados e o carrinho ficam guardados.</p>
      <p class="form-note" role="status" data-account-status></p>
    </form>

    <form class="acc-form acc-panel acc-panel--recuperar" method="post" action="/conta/recuperar" data-account novalidate>
      <p class="modal__text">Escreve o email da tua conta. Vais receber um link para escolher uma nova password.</p>
      <label class="fld">Email<input type="email" name="email" autocomplete="email" required maxlength="255"></label>
      <button class="btn btn--red" type="submit"<?= $account['mail'] ? '' : ' disabled' ?>>Enviar link</button>
      <label class="acc-link" for="acc-entrar">Voltar a entrar</label>
      <p class="form-note" role="status" data-account-status></p>
    </form>
  </div>

  <?php else: ?>
  <div class="acc-area">
    <section class="acc-sec">
      <h3>Os teus dados</h3>
      <form class="acc-form" method="post" action="/conta/dados" data-account novalidate>
        <label class="fld">Nome<input type="text" name="nome" autocomplete="name" required maxlength="100" value="<?= e($customer['name']) ?>"></label>
        <label class="fld">Telefone <span class="fld__opt">(opcional)</span><input type="tel" name="telefone" autocomplete="tel" maxlength="30" value="<?= e((string) $customer['phone']) ?>"></label>
        <p class="form-note">O email (<?= e($customer['email']) ?>) não se pode mudar aqui. Se precisares, fala connosco.</p>
        <button class="btn btn--line" type="submit">Guardar</button>
        <p class="form-note" role="status" data-account-status></p>
      </form>
    </section>

    <section class="acc-sec">
      <h3>Encomendas</h3>
      <?php if (!$myOrders): ?>
      <p class="modal__text">Ainda não tens encomendas.</p>
      <?php else: ?>
      <ul class="acc-orders">
        <?php foreach ($myOrders as $o): ?>
        <li>
          <a href="/?encomenda=<?= (int) $o['id'] ?>#encomenda"><?= e(order_ref($o['id'])) ?></a>
          <span class="form-note"><?= e(date_long(utc_to_local($o['created_at']))) ?> · <?= e(money((int) $o['total_cents'])) ?></span>
          <span class="order-state order-state--<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']]) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>

    <section class="acc-sec">
      <h3>Carrinho</h3>
      <p class="modal__text">O teu carrinho fica guardado na conta: aparece em qualquer dispositivo onde entres. <a href="#carrinho">Ver carrinho</a></p>
    </section>

    <details class="acc-sec acc-more">
      <summary>Mudar a password</summary>
      <form class="acc-form" method="post" action="/conta/password" data-account novalidate>
        <label class="fld">Password atual<input type="password" name="atual" autocomplete="current-password" required maxlength="200"></label>
        <label class="fld">Nova password <span class="fld__opt">(pelo menos <?= CUSTOMER_PW_MIN ?> caracteres)</span><input type="password" name="password" autocomplete="new-password" required minlength="<?= CUSTOMER_PW_MIN ?>" maxlength="72"></label>
        <button class="btn btn--line" type="submit">Mudar a password</button>
        <p class="form-note" role="status" data-account-status></p>
      </form>
    </details>

    <form class="acc-out" method="post" action="/conta/sair" data-account>
      <button class="btn btn--line" type="submit">Terminar sessão</button>
    </form>

    <details class="acc-sec acc-more acc-danger">
      <summary>Apagar a conta</summary>
      <form class="acc-form" method="post" action="/conta/apagar" data-account novalidate data-confirm="Apagar a conta? Esta ação não pode ser desfeita.">
        <p class="modal__text">Apaga a conta e os dados guardados (nome, email, telefone e carrinho). Não pode ser desfeito. As encomendas feitas ficam guardadas pela associação durante o prazo legal, sem ligação à conta.</p>
        <label class="fld">Password<input type="password" name="password" autocomplete="current-password" required maxlength="200" data-field="apagar_password"></label>
        <button class="btn btn--line" type="submit">Apagar a conta</button>
        <p class="form-note" role="status" data-account-status></p>
      </form>
    </details>
  </div>
  <?php endif; ?>
</dialog>

<?php if ($account['reset'] !== null): ?>
<dialog class="modal" id="nova-password" aria-labelledby="nova-password-title">
  <div class="modal__head">
    <h2 id="nova-password-title">Nova password</h2>
    <a class="modal__close" href="#inicio" data-modal-close aria-label="Fechar"><?= $icon ?></a>
  </div>
  <?php if ($note !== '' && !$account['reset']['valid']): ?><p class="acc-note" role="status"><?= e($note) ?></p><?php endif; ?>
  <?php if ($account['reset']['valid']): ?>
  <form class="acc-form" method="post" action="/conta/repor" data-account novalidate>
    <input type="hidden" name="codigo" value="<?= e($account['reset']['code']) ?>">
    <label class="fld">Nova password <span class="fld__opt">(pelo menos <?= CUSTOMER_PW_MIN ?> caracteres)</span><input type="password" name="password" autocomplete="new-password" required minlength="<?= CUSTOMER_PW_MIN ?>" maxlength="72"></label>
    <button class="btn btn--red" type="submit">Guardar a nova password</button>
    <p class="form-note" role="status" data-account-status></p>
  </form>
  <?php else: ?>
  <p class="modal__text">Este link já não é válido (os links valem <?= CUSTOMER_RESET_MINUTES ?> minutos e só se usam uma vez). Pede outro em <a href="#conta">Conta → Esqueci-me da password</a>.</p>
  <?php endif; ?>
</dialog>
<?php endif; ?>
