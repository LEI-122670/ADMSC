<div class="adm-head">
  <h1>Senseis</h1>
  <a class="btn btn--red" href="/admin/senseis/novo">Novo sensei</a>
</div>
<?php if (!$senseis): ?>
<p class="adm-empty">Ainda não há senseis. Os senseis visíveis aparecem na secção «Senseis» da página inicial, do maior dan para o menor.</p>
<?php else: ?>
<div class="adm-scroll">
  <table class="adm-table">
    <thead><tr><th scope="col"><span class="sr-only">Foto</span></th><th scope="col">Sensei</th><th scope="col">Dan</th><th scope="col">Graduações</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
    <tbody>
      <?php foreach ($senseis as $s): ?>
      <tr>
        <td class="adm-table__thumb"><?php if ($s['photo_body']): ?><img class="adm-thumb adm-thumb--tall" src="<?= e(upload_url($s['photo_body'])) ?>" alt="" loading="lazy"><?php else: ?><span class="adm-thumb adm-thumb--tall"></span><?php endif; ?></td>
        <td>
          <a class="adm-title" href="/admin/senseis/<?= (int) $s['id'] ?>"><?= e(trim($s['title'] . ' ' . $s['name'])) ?></a>
          <?php if ($s['role']): ?><span class="adm-muted"><?= e($s['role']) ?></span><?php endif; ?>
        </td>
        <td class="adm-nowrap"><?= (int) $s['main_dan'] ?>.º Dan<?php if ((int) $s['sort_order'] !== 0): ?> <span class="adm-muted">ordem <?= (int) $s['sort_order'] ?></span><?php endif; ?></td>
        <td><?= (int) $s['ranks'] ?><?php if (trim((string) $s['bio']) === ''): ?> <span class="adm-muted">sem percurso</span><?php endif; ?></td>
        <td><?= $s['is_active'] ? '<span class="state state--on">Visível</span>' : '<span class="state">Escondido</span>' ?></td>
        <td class="adm-actions"><a class="adm-link" href="/admin/senseis/<?= (int) $s['id'] ?>">Editar</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
