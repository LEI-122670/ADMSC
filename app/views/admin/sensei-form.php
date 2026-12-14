<?php
$rankRow = static function (string $key, array $row): void { ?>
      <li class="adm-rank">
        <label class="fld">Graduação
          <input type="text" name="ranks[<?= e($key) ?>][label]" value="<?= e($row['label']) ?>" maxlength="60" placeholder="ex.: 4.º Dan ou Maestro">
        </label>
        <label class="fld">Arte
          <input type="text" name="ranks[<?= e($key) ?>][art]" value="<?= e($row['art']) ?>" maxlength="80" placeholder="ex.: Kenpo">
        </label>
        <label class="fld">Escola
          <input type="text" name="ranks[<?= e($key) ?>][school]" value="<?= e($row['school']) ?>" maxlength="120" placeholder="ex.: Kuroishi Ryu Bujutsu">
        </label>
      </li>
<?php }; ?>
<div class="adm-head">
  <div>
    <a class="adm-back" href="/admin/senseis">Senseis</a>
    <h1><?= e($title) ?></h1>
  </div>
  <?php if ($sensei && $sensei['is_active']): ?><p class="adm-muted"><a href="/#senseis" target="_blank" rel="noopener">Ver no site</a></p><?php endif; ?>
</div>
<?php if ($errors): ?><p class="flash flash--error" role="alert">Corrija os campos assinalados.</p><?php endif; ?>
<form class="adm-form" method="post" enctype="multipart/form-data" action="<?= $sensei ? '/admin/senseis/' . (int) $sensei['id'] : '/admin/senseis/novo' ?>">
  <?= csrf_field() ?>
  <section class="adm-sec">
    <div class="adm-grid adm-grid--3">
      <label class="fld">Título
        <input type="text" name="title" value="<?= e($v['title']) ?>" maxlength="40" required list="sensei-titulos"<?= field_attrs($errors, 'title') ?>>
        <?= field_error($errors, 'title') ?>
      </label>
      <label class="fld adm-span2">Nome
        <input type="text" name="name" value="<?= e($v['name']) ?>" maxlength="120" required<?= field_attrs($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
      </label>
    </div>
    <datalist id="sensei-titulos"><option value="Sensei"><option value="Shihan"><option value="Renshi"><option value="Kyoshi"><option value="Hanshi"></datalist>
    <label class="fld">Cargo <span class="hint">Opcional. Ex.: «Diretor Técnico da ADMSC».</span>
      <input type="text" name="role" value="<?= e($v['role']) ?>" maxlength="160"<?= field_attrs($errors, 'role') ?>>
    </label>
    <div class="adm-grid">
      <label class="fld">Dan principal <span class="hint">Define o nível na árvore.</span>
        <select name="main_dan" required<?= field_attrs($errors, 'main_dan') ?>>
          <option value="">Escolher…</option>
          <?php for ($d = 10; $d >= 1; $d--): ?>
          <option value="<?= $d ?>"<?= $v['main_dan'] === (string) $d ? ' selected' : '' ?>><?= $d ?>.º Dan — <?= e(dan_kanji($d)) ?></option>
          <?php endfor; ?>
        </select>
        <?= field_error($errors, 'main_dan') ?>
      </label>
      <label class="fld">Ordem no mesmo dan <span class="hint">Menor aparece primeiro.</span>
        <input type="number" name="sort_order" value="<?= e($v['sort_order']) ?>" min="-999" max="999" step="1" inputmode="numeric"<?= field_attrs($errors, 'sort_order') ?>>
        <?= field_error($errors, 'sort_order') ?>
      </label>
    </div>
    <label class="adm-check"><input type="checkbox" name="is_active"<?= $v['is_active'] ? ' checked' : '' ?>> Visível no site</label>
  </section>

  <section class="adm-sec">
    <h2>Graduações</h2>
    <p class="hint">Aparecem por esta ordem. Para remover uma linha, apague a graduação.</p>
    <?= field_error($errors, 'ranks') ?>
    <ul class="adm-variants" data-rows>
      <?php foreach ($v['ranks'] as $key => $row) { $rankRow((string) $key, $row); } ?>
    </ul>
    <template data-rows-template><?php $rankRow('__KEY__', ['label' => '', 'art' => '', 'school' => 'Kuroishi Ryu Bujutsu']); ?></template>
    <button class="btn btn--line btn--sm" type="button" data-add-row hidden>Adicionar graduação</button>
    <noscript><p class="hint">Para adicionar mais graduações, guarde e volte a editar.</p></noscript>
  </section>

  <section class="adm-sec">
    <h2>Percurso</h2>
    <label class="fld fld--tall">Texto do pop-up «Descobrir mais» <span class="hint">Deixe uma linha em branco entre parágrafos. Se ficar vazio, o botão não aparece.</span>
      <textarea name="bio"<?= field_attrs($errors, 'bio') ?>><?= e($v['bio']) ?></textarea>
    </label>
  </section>

  <section class="adm-sec">
    <h2>Foto de corpo inteiro</h2>
    <?php if ($sensei && $sensei['photo_body']): ?>
    <ul class="adm-imgs adm-imgs--tall">
      <li>
        <img src="<?= e(upload_url($sensei['photo_body'])) ?>" alt="" loading="lazy">
        <label class="adm-check"><input type="checkbox" name="remove_photo"> Remover</label>
      </li>
    </ul>
    <?php endif; ?>
    <label class="fld"><?= $sensei && $sensei['photo_body'] ? 'Substituir foto' : 'Escolher foto' ?> <span class="hint">De preferência PNG ou WebP com o fundo recortado, ao alto (cerca de 260 × 560). Até 8 MB. Fica guardada em WebP.</span>
      <input type="file" name="photo[]" accept="image/jpeg,image/png,image/webp" data-preview<?= field_attrs($errors, 'photo') ?>>
      <?= field_error($errors, 'photo') ?>
    </label>
    <ul class="adm-imgs adm-imgs--new adm-imgs--tall" data-preview-list hidden></ul>
  </section>

  <div class="adm-submit">
    <button class="btn btn--red" type="submit"><?= $sensei ? 'Guardar alterações' : 'Adicionar sensei' ?></button>
    <a class="adm-link" href="/admin/senseis">Cancelar</a>
  </div>
</form>
<?php if ($sensei) { $deleteUrl = '/admin/senseis/' . (int) $sensei['id'] . '/apagar'; $deleteLabel = 'Apagar sensei'; require __DIR__ . '/_delete.php'; } ?>
