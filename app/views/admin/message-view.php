<?php
$reply = 'mailto:' . rawurlencode($msg['email']) . '?subject=' . rawurlencode('Re: o teu contacto com a ADMSC');
?>
<div class="adm-head">
  <h1><?= e($msg['name']) ?></h1>
  <a class="btn btn--red" href="<?= e($reply) ?>">Responder por email</a>
</div>
<p><a class="adm-link" href="/admin/mensagens">← Todas as mensagens</a></p>
<section class="adm-sec">
  <dl class="adm-dl">
    <dt>Recebida</dt><dd><?= e(message_when($msg['created_at'])) ?></dd>
    <dt>Email</dt><dd><a href="<?= e($reply) ?>"><?= e($msg['email']) ?></a></dd>
    <dt>Telefone</dt><dd><?= $msg['phone'] !== null ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $msg['phone'])) . '">' . e($msg['phone']) . '</a>' : '<span class="adm-muted">—</span>' ?></dd>
    <dt>Modalidade</dt><dd><?= e($msg['modality']) ?></dd>
    <dt>Consentimento</dt><dd>Aceitou ser contactado (<?= e(message_when($msg['consent_at'])) ?>)</dd>
    <dt>Email à associação</dt><dd><?= $msg['mail_sent'] ? 'Enviado' : '<span class="adm-muted">Não enviado (só no painel)</span>' ?></dd>
  </dl>
  <h2>Mensagem</h2>
  <div class="adm-msg"><?= nl2br(e($msg['message'])) ?></div>
</section>
<div class="adm-quick">
  <form method="post" action="/admin/mensagens/<?= (int) $msg['id'] ?>/por-ler">
    <?= csrf_field() ?>
    <button class="adm-link" type="submit">Marcar como por ler</button>
  </form>
  <?php $deleteUrl = '/admin/mensagens/' . (int) $msg['id'] . '/apagar'; $deleteLabel = 'Apagar mensagem'; require __DIR__ . '/_delete.php'; ?>
</div>
