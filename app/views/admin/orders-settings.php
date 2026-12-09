<div class="adm-head">
  <div>
    <a class="adm-back" href="/admin/encomendas">Encomendas</a>
    <h1>Pagamento e levantamento</h1>
  </div>
</div>
<form class="adm-form" method="post" action="/admin/encomendas/definicoes">
  <?= csrf_field() ?>
  <section class="adm-sec">
    <h2>Transferência bancária</h2>
    <p class="hint">É o único método de pagamento. Estes dados aparecem ao cliente depois de encomendar e vão no email da encomenda.</p>
    <label class="fld">Titular da conta
      <input type="text" name="holder" maxlength="160" required value="<?= e($values['holder']) ?>"<?= field_attrs($errors, 'holder') ?>>
      <?= field_error($errors, 'holder') ?>
    </label>
    <label class="fld">IBAN <span class="hint">Enquanto estiver vazio, a loja não aceita encomendas.</span>
      <input type="text" name="iban" maxlength="60" autocomplete="off" spellcheck="false" placeholder="PT50 0000 0000 0000 0000 0000 0" value="<?= e($values['iban']) ?>"<?= field_attrs($errors, 'iban') ?>>
      <?= field_error($errors, 'iban') ?>
    </label>
    <p class="hint">Prazo para pagar: <?= ORDER_PAY_BUSINESS_DAYS ?> dias úteis (sem sábados, domingos e feriados nacionais). Depois disso, a encomenda é cancelada e os artigos voltam ao stock.</p>
  </section>
  <section class="adm-sec">
    <h2>Avisos</h2>
    <label class="fld">Email da gestão <span class="hint">Recebe um aviso a cada encomenda nova e a cada comprovativo (com o ficheiro em anexo).</span>
      <input type="email" name="notify_email" maxlength="255" required value="<?= e($values['notify_email']) ?>"<?= field_attrs($errors, 'notify_email') ?>>
      <?= field_error($errors, 'notify_email') ?>
    </label>
  </section>
  <section class="adm-sec">
    <h2>Levantamento na academia</h2>
    <label class="fld">Horário e instruções para levantar <span class="hint">(opcional) Vai no email «pronta para levantar». Ex.: «Podes levantar de segunda a sexta, das 18h às 21h, antes ou depois dos treinos.»</span>
      <textarea name="pickup" maxlength="1000" rows="3"><?= e($values['pickup']) ?></textarea>
    </label>
  </section>
  <div class="adm-submit"><button class="btn btn--red" type="submit">Guardar</button></div>
</form>
