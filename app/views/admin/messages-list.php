<div class="adm-head">
  <h1>Mensagens</h1>
</div>
<?php if (!$messages): ?>
<p class="adm-empty">Ainda não há mensagens. As mensagens enviadas pelo formulário «Vem treinar connosco» aparecem aqui<?= mail_settings() !== null ? ' e chegam também por email' : '' ?>.</p>
<?php else: ?>
<?php if (mail_settings() === null): ?>
<p class="adm-note">O envio de email ainda não está configurado (app/config.php → mail): as mensagens só aparecem aqui.</p>
<?php endif; ?>
<div class="adm-scroll">
  <table class="adm-table">
    <thead><tr><th scope="col">Recebida</th><th scope="col">De</th><th scope="col">Modalidade</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
    <tbody>
      <?php foreach ($messages as $msg): $unread = $msg['read_at'] === null; ?>
      <tr<?= $unread ? ' class="adm-unread"' : '' ?>>
        <td class="adm-nowrap"><?= e(message_when($msg['created_at'])) ?></td>
        <td>
          <a class="adm-title" href="/admin/mensagens/<?= (int) $msg['id'] ?>"><?= e($msg['name']) ?></a><?= $unread ? ' <span class="adm-tag">Por ler</span>' : '' ?>
          <span class="adm-muted"><?= e($msg['email']) ?></span>
        </td>
        <td><?= e($msg['modality']) ?></td>
        <td class="adm-actions"><a class="adm-link" href="/admin/mensagens/<?= (int) $msg['id'] ?>">Abrir</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
