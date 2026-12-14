<?php
$weekdays = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
$address = $c['morada1'] . ', ' . $c['morada2'];
$hasHero = asset_exists('img/hero.jpg');
?>
<section class="hero" id="inicio" tabindex="-1">
  <?php if ($hasHero): ?>
  <img class="hero__photo" src="<?= e(asset('img/hero.jpg')) ?>" alt="Torii ao pôr do sol" fetchpriority="high">
  <?php else: ?>
  <div class="hero__photo ph ph--hero">[FOTO — torii ao pôr do sol, a sangrar]</div>
  <?php endif; ?>
  <div class="hero__shade"></div>
  <div class="hero__band"><div class="hero__flag" data-estandarte3d data-base="/assets/img/estandarte/" data-src="<?= e(asset('js/3d/estandarte.js')) ?>"></div><img src="<?= e(asset('img/pendao.png')) ?>" alt="" width="240" height="1057"></div>
  <div class="hero__header"><?php partial('header', ['variant' => 'overlay', 'active' => $active]); ?></div>
  <div class="hero__body">
    <div class="hero__copy">
      <h1><?= e($c['nome']) ?></h1>
      <p class="hero__motto">Disciplina. Respeito. Superação.</p>
      <p class="hero__line">Promovemos a prática das artes marciais como um caminho para o desenvolvimento físico, mental e humano.</p>
      <div class="hero__cta">
        <a class="btn btn--line" href="#boas-vindas">Saber mais</a>
        <a class="btn btn--red" href="#contactos">Inscreve-te</a>
      </div>
    </div>
  </div>
</section>

<main>
  <section class="split split--line" id="boas-vindas">
    <div class="split__text split__text--left split__text--tall">
      <h2 class="h2">Bem-vindo à ADMSC</h2>
      <div class="prose">
        <p class="prose__lead"><?= e($c['boas_vindas'][0]) ?></p>
        <p><?= e($c['boas_vindas'][1]) ?></p>
      </div>
    </div>
    <div class="ph split__media split__media--tall">[FOTO — treino de grupo no dojo]</div>
  </section>

  <section class="news-strip" id="noticias">
    <div class="news-strip__in">
      <h2 class="h2">Notícias</h2>
      <div class="news-strip__items" data-rotator="noticias">
        <?php if ($news): foreach ($news as $i => $n): ?>
        <a class="news-item<?= $i === 0 ? ' is-active' : '' ?>" href="#noticia-<?= e($n['slug']) ?>" data-slide>
          <?php if ($n['cover']): ?>
          <img class="news-item__img" src="<?= e(upload_url($n['cover'])) ?>" alt="" loading="lazy">
          <?php else: ?>
          <div class="ph ph--raised news-item__img" aria-hidden="true">ADMSC</div>
          <?php endif; ?>
          <div class="news-item__text">
            <time class="meta" datetime="<?= e(utc_to_local($n['published_at'])->format('Y-m-d')) ?>"><?= e(date_long(utc_to_local($n['published_at']))) ?></time>
            <h3><?= e($n['title']) ?></h3>
          </div>
        </a>
        <?php endforeach; else: for ($i = 0; $i < 5; $i++): ?>
        <a class="news-item<?= $i === 0 ? ' is-active' : '' ?>" href="#noticias-todas" data-slide>
          <div class="ph ph--raised news-item__img">[FOTO]</div>
          <div class="news-item__text">
            <span class="meta">[DATA]</span>
            <h3>[TÍTULO DA NOTÍCIA <?= $i + 1 ?>]</h3>
          </div>
        </a>
        <?php endfor; endif; ?>
      </div>
      <div class="news-strip__side">
        <div class="news-strip__dots" data-rotator="noticias" aria-hidden="true">
          <?php for ($i = 0, $dots = $news ? count($news) : 5; $i < $dots; $i++): ?><span<?= $i === 0 ? ' class="is-active"' : '' ?> data-slide></span><?php endfor; ?>
        </div>
        <a class="news-strip__all" href="#noticias-todas">Ver todas</a>
      </div>
    </div>
  </section>

  <section class="highlights">
    <?php foreach ($c['destaques'] as $i => [$t, $d]): ?>
    <div class="highlight">
      <span class="num"><?= sprintf('%02d', $i + 1) ?></span>
      <h3><?= e($t) ?></h3>
      <p><?= e($d) ?></p>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="modalities" id="modalidades">
    <div class="section-head wrap-head">
      <h2 class="h2">Modalidades</h2>
      <p>[A PREENCHER — frase de introdução às modalidades]</p>
    </div>

    <?php
    // Coordenadas no viewBox 1296x640. Cada ponta roda em torno do nó; as barras ficam a $t px ao longo dela.
    $kanji = ['一', '二', '三', '四', '五', '六', '七', '八', '九', '十'];
    $step = 43;
    $kenpoStripes = [];
    foreach (array_values($c['classes_kenpo']) as $i => $classe) {
        $t = 376 + $i * $step;
        $kenpoStripes[] = ['t' => $t, 'y' => round(62 + $t * .8536 - 12.5), 'x' => round(622 - $t * .521 - 20.5), 'nome' => $classe];
    }
    $jujitsuStripes = [];
    foreach (array_values($c['classes_jujitsu']) as $i => $classe) {
        $t = 460 + $i * $step;
        $jujitsuStripes[] = ['t' => $t, 'y' => round(62 + $t * .8434 - 13), 'x' => round(676 + $t * .5373 + 20), 'nome' => $classe];
    }
    $tagY = 372;
    $tagX = round(676 + ($tagY - 62) * .6371 + 28.5);
    ?>
    <div class="belt" data-belt data-cinto3d-src="<?= e(asset('js/3d/cinto3d.js')) ?>">
      <div class="belt__stage">
        <svg class="belt__art" viewBox="0 0 1296 640" aria-hidden="true">
          <g class="belt__tail belt__tail--l">
            <rect class="belt__cloth" x="598" y="62" width="48" height="615"/>
            <path class="belt__stitch" d="M608 62v615M622 62v615M636 62v615"/>
            <?php foreach ($kenpoStripes as $i => $s): ?>
            <rect class="belt__stripe" x="598" y="<?= 62 + $s['t'] - 3.5 ?>" width="48" height="7" style="--i:<?= $i ?>;transform-origin:622px <?= 62 + $s['t'] ?>px"/>
            <?php endforeach; ?>
          </g>
          <g class="belt__tail belt__tail--r">
            <rect class="belt__cloth" x="652" y="62" width="48" height="549"/>
            <path class="belt__stitch" d="M662 62v549M676 62v549M690 62v549"/>
            <text class="belt__line-name" transform="translate(672 205) rotate(90)">KUROISHI RYU BUJUTSU</text>
            <?php foreach ($jujitsuStripes as $i => $s): ?>
            <rect class="belt__stripe" x="652" y="<?= 62 + $s['t'] - 3.5 ?>" width="48" height="7" style="--i:<?= $i ?>;transform-origin:676px <?= 62 + $s['t'] ?>px"/>
            <?php endforeach; ?>
          </g>
          <g class="belt__half belt__half--l">
            <rect class="belt__cloth" x="377" y="23" width="275" height="49"/>
            <path class="belt__stitch" d="M377 35h275M377 47h275M377 60h275"/>
            <text class="belt__mark" x="408" y="52">ADMSC</text>
          </g>
          <g class="belt__half belt__half--r">
            <rect class="belt__cloth" x="644" y="23" width="275" height="49"/>
            <path class="belt__stitch" d="M644 35h275M644 47h275M644 60h275"/>
            <text class="belt__kanji" x="846" y="56" lang="ja">武道</text>
          </g>
          <g class="belt__knot">
            <path d="M607 6l79 6 7 73-90 3z"/>
            <path class="belt__fold" d="M615 17l68 63"/>
          </g>
          <?php foreach ($kenpoStripes as $i => $s): ?>
          <line class="belt__leader" pathLength="1" x1="<?= $s['x'] ?>" y1="<?= $s['y'] ?>" x2="238" y2="<?= $s['y'] ?>" style="--i:<?= $i ?>"/>
          <?php endforeach; ?>
          <line class="belt__leader" pathLength="1" x1="<?= $tagX ?>" y1="<?= $tagY ?>" x2="1058" y2="<?= $tagY ?>" style="--i:0"/>
          <?php foreach ($jujitsuStripes as $i => $s): ?>
          <line class="belt__leader" pathLength="1" x1="<?= $s['x'] ?>" y1="<?= $s['y'] ?>" x2="1058" y2="<?= $s['y'] ?>" style="--i:<?= $i + 1 ?>"/>
          <?php endforeach; ?>
        </svg>
        <div class="belt__3d" data-cinto3d data-tex="/assets/img/cinto3d/" data-anim="<?= e(asset('img/cinto3d/cinto_anim.bin')) ?>" data-kimono="<?= e(asset('img/cinto3d/kimono.glb')) ?>" hidden></div>

        <div class="belt__side belt__side--kenpo">
          <div class="belt__intro" id="kenpo">
            <h3><span lang="ja">拳法</span> Kenpo</h3>
            <p><?= e($c['kenpo_texto']) ?></p>
            <a class="belt__more" href="#modalidade-kenpo">Saber mais sobre Kenpo</a>
          </div>
          <ul class="belt__rows">
            <?php foreach ($kenpoStripes as $i => $s): ?>
            <li style="--y:<?= $s['y'] ?>;--i:<?= $i ?>"><i lang="ja" aria-hidden="true"><?= $kanji[$i] ?? '' ?></i><strong><?= e($s['nome']) ?></strong><span><?= e($c['idades']['Kenpo'][$s['nome']] ?? '[IDADES]') ?></span></li>
            <?php endforeach; ?>
          </ul>
          <a class="belt__cta" href="#contactos">Experimentar Kenpo</a>
        </div>

        <div class="belt__side belt__side--jujitsu">
          <div class="belt__intro" id="jujitsu">
            <h3><span lang="ja">柔術</span> Ju-Jitsu</h3>
            <p><?= e($c['jujitsu_texto']) ?></p>
            <a class="belt__more" href="#modalidade-ju-jitsu">Saber mais sobre Ju-Jitsu</a>
          </div>
          <p class="belt__tag" style="--y:<?= $tagY ?>;--i:0"><strong>Kuroishi Ryu Bujutsu</strong> <span>linha</span></p>
          <ul class="belt__rows">
            <?php foreach ($jujitsuStripes as $i => $s): ?>
            <li style="--y:<?= $s['y'] ?>;--i:<?= $i + 1 ?>"><i lang="ja" aria-hidden="true"><?= $kanji[$i] ?? '' ?></i><strong><?= e($s['nome']) ?></strong><span><?= e($c['idades']['Ju-Jitsu'][$s['nome']] ?? '[IDADES]') ?></span></li>
            <?php endforeach; ?>
          </ul>
          <a class="belt__cta" href="#contactos">Experimentar Ju-Jitsu</a>
        </div>
      </div>
    </div>
  </section>

  <?php
  // Membros dos corpos sociais: as caras mostram os primeiros 5; o resto conta em "+ N membros".
  $membros = array_merge(...array_values($c['corpos_sociais']));
  $caras = array_slice($membros, 0, 5);
  $octo = static function (?string $foto, string $nome, string $classe = ''): void { ?>
    <span class="octo<?= $classe ?>">
      <?php if ($foto && asset_exists('img/' . $foto)): ?>
      <img src="<?= e(asset('img/' . $foto)) ?>" alt="" loading="lazy">
      <?php else: ?>
      <span class="octo__ph">[FOTO]</span>
      <?php endif; ?>
    </span>
  <?php };
  $grupoId = static fn (string $g): string => 'cs-' . slugify($g);
  ?>
  <section class="members" id="membros">
    <?php if ($c['membros_fundo'] && asset_exists('img/' . $c['membros_fundo'])): ?>
    <img class="members__bg" src="<?= e(asset('img/' . $c['membros_fundo'])) ?>" alt="" loading="lazy" decoding="async">
    <?php else: ?>
    <div class="members__bg members__bg--ph" aria-hidden="true"><span>[FOTO DE FUNDO — grupo da associação]</span></div>
    <?php endif; ?>
    <div class="members__in">
      <div class="members__copy">
        <h2 class="h2">Conhece os membros</h2>
        <p class="lead">A direção e as pessoas por trás da associação.</p>
        <a class="btn btn--line" href="#corpos-sociais" data-modal-open="corpos-sociais">Ver a direção</a>
      </div>
      <a class="members__faces" href="#corpos-sociais" data-modal-open="corpos-sociais" aria-label="Ver os <?= count($membros) ?> membros dos corpos sociais">
        <?php foreach ($caras as $k => [$nome, $cargo, $foto]): $octo($foto, $nome, $k === 0 ? ' octo--lead' : ''); endforeach; ?>
        <span class="members__more">+ <?= count($membros) - count($caras) ?> membros</span>
      </a>
    </div>
  </section>

  <dialog class="modal modal--wide" id="corpos-sociais" aria-labelledby="corpos-sociais-title">
    <div class="modal__head">
      <div>
        <h2 id="corpos-sociais-title">A Associação</h2>
        <p class="modal__sub">Membros da Associação de Artes Marciais</p>
      </div>
      <a class="modal__close" href="#membros" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    </div>
    <div class="cs">
      <div class="cs__intro">
        <h3>Corpos Sociais</h3>
        <nav class="cs__nav" aria-label="Corpos sociais">
          <a href="#<?= e($grupoId('Direção')) ?>">Direção</a><span aria-hidden="true">·</span><a href="#<?= e($grupoId('Mesa da Assembleia Geral')) ?>">Assembleia</a><span aria-hidden="true">·</span><a href="#<?= e($grupoId('Conselho Fiscal')) ?>">Fiscal</a>
        </nav>
      </div>
      <?php foreach ($c['corpos_sociais'] as $grupo => $pessoas): ?>
      <div class="cs__group" id="<?= e($grupoId($grupo)) ?>">
        <h4><?= e($grupo) ?></h4>
        <ul class="cs__list">
          <?php foreach ($pessoas as [$nome, $cargo, $foto]): ?>
          <li>
            <?php $octo($foto, $nome); ?>
            <span class="cs__name"><?= e($nome) ?></span>
            <span class="cs__role"><?= e($cargo) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
  </dialog>

  <section class="academy" id="academia" data-academy>
    <img class="academy__photo" src="<?= e(asset('img/academia.jpg')) ?>" alt="Entrada da academia, com um torii vermelho pintado na parede" decoding="async">
    <div class="academy__shade"></div>
    <div class="academy__in">
      <div class="academy__copy">
      <h2 class="h2 academy__item" style="--i:0">A nossa academia</h2>
      <p class="academy__lead academy__item" style="--i:1">Visita as nossas instalações e conhece de perto a nossa escola. O nosso empenho reside em proporcionar um ambiente seguro, profissional e focado no crescimento desportivo e pessoal de cada atleta.</p>
      <p class="academy__addr academy__item" style="--i:2"><span><?= e($c['morada1']) ?></span> · <span><?= e($c['morada2']) ?></span></p>
      <div class="academy__cta academy__item" style="--i:3">
        <a class="btn btn--red" href="#horarios"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Ver horários</a>
        <a class="btn btn--line" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e(rawurlencode($address)) ?>" target="_blank" rel="noopener">Como chegar</a>
      </div>
      </div>

      <div class="academy__side">
      <div class="academy__scroll" data-scroll>
        <svg class="academy__cord" viewBox="0 0 540 38" aria-hidden="true"><path d="M60 37L270 7L480 37"/><circle cx="270" cy="6" r="4.500"/></svg>
        <div class="academy__rod"></div>
        <div class="academy__sheet" data-scroll-sheet>
          <div class="academy__map" data-map data-address="<?= e($address) ?>">
            <svg class="academy__streets" viewBox="0 0 268 268" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><path d="M0 52L268 38M0 168L268 118M0 250L268 258M58 0L82 268M196 0L170 268"/></svg>
            <svg class="academy__pin" width="30" height="42" viewBox="0 0 30 42" aria-hidden="true"><path d="M15 0C6.7 0 0 6.7 0 15c0 10.500 15 27 15 27s15-16.500 15-27C30 6.700 23.300 0 15 0z"/><circle cx="15" cy="15" r="5.500"/></svg>
            <a class="btn btn--line" data-map-load href="https://www.openstreetmap.org/search?query=<?= e(rawurlencode($address)) ?>">Mostrar mapa</a>
          </div>
        </div>
        <div class="academy__rod academy__rod--bottom"></div>
      </div>
      <small class="academy__note academy__item" style="--i:5">O mapa é carregado a partir do Google Maps só depois de clicar.</small>
      </div>
    </div>
  </section>

<?php
  /* Uma foto do carrossel: a imagem, se existir, ou um espaço reservado. */
  $slide = static function (?string $src, string $label, int $i): string {
      $cls = 'about__slide' . ($i === 0 ? ' is-active' : '');
      if ($src !== null && asset_exists('img/' . $src)) {
          return '<img class="' . $cls . '" src="' . e(asset('img/' . $src)) . '" alt="' . e($label) . '" loading="lazy" decoding="async" data-slide>';
      }
      return '<div class="' . $cls . ' about__ph" data-slide><span>[FOTO ' . ($i + 1) . ' — ' . e($label) . ']</span></div>';
  };
  $fotos = $c['fotos_sobre'];
?>
  <section class="about" id="sobre">
   <div class="about__in">
    <div class="about__head">
      <h2 class="h2">Sobre Nós</h2>
    </div>

    <article class="about__row">
      <div class="about__media" data-rotator="historia">
        <?php foreach ($fotos['historia'] as $i => $src): ?><?= $slide($src, 'História e Missão', $i) ?><?php endforeach; ?>
      </div>
      <div class="about__text">
        <h3 class="about__title">A Nossa História e Missão</h3>
        <?php foreach ($c['historia'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
      </div>
    </article>

    <article class="about__row">
      <div class="about__media about__media--values" data-rotator="valores">
        <?php foreach ($fotos['valores'] as $i => $src): ?><?= $slide($src, $c['valores'][$i][0] ?? 'Valores', $i) ?><?php endforeach; ?>
      </div>
      <div class="about__text">
        <h3 class="about__title">A Nossa Visão e Valores</h3>
        <p><?= e($c['visao']) ?></p>
        <div class="values" data-rotator="valores" data-overlay>
          <?php foreach ($c['valores'] as $i => [$t, $d]): ?>
          <div class="value<?= $i === 0 ? ' is-active' : '' ?>" data-slide>
            <span class="num"><?= sprintf('%02d', $i + 1) ?></span>
            <div><h4><?= e($t) ?></h4><p><?= e($d) ?></p></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </article>

    <div class="about__count">
      <div class="about__media about__media--band" data-rotator="atletas">
        <?php foreach ($fotos['atletas'] as $i => $src): ?><?= $slide($src, 'Atletas', $i) ?><?php endforeach; ?>
      </div>
      <div class="about__shade"></div>
      <p class="about__stat">
        <span>Cerca de</span>
        <strong><?= e($c['atletas']) ?></strong>
        <span>atletas de diversos escalões etários</span>
      </p>
    </div>
   </div>
  </section>

  <section class="wrap-section calendar" id="calendario">
    <div class="calendar__main">
      <div class="section-head">
        <h2 class="h2">Calendário</h2>
        <div class="calendar__nav">
          <a href="/?mes=<?= e($calendar['prev']) ?>#calendario" rel="nofollow" aria-label="Mês anterior" data-cal-dir="-1"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></a>
          <span aria-live="polite"><?= e($calendar['label']) ?></span>
          <a href="/?mes=<?= e($calendar['next']) ?>#calendario" rel="nofollow" aria-label="Mês seguinte" data-cal-dir="1"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a>
        </div>
      </div>
      <div class="cal">
        <?php foreach ($weekdays as $w): ?><span class="cal__wd"><?= $w ?></span><?php endforeach; ?>
        <?php foreach ($calendar['cells'] as $cell): ?>
        <div class="cal__cell<?= $cell['day'] === null ? ' cal__cell--out' : '' ?><?= $cell['events'] ? ' cal__cell--event' : '' ?>">
          <?php if ($cell['day'] !== null): ?><span class="cal__n<?= $cell['today'] ? ' cal__n--today' : '' ?>"<?= $cell['today'] ? ' aria-current="date"' : '' ?>><?= $cell['day'] ?></span><?php endif; ?>
          <?php if ($cell['events']): ?>
          <ul class="cal__events">
            <?php foreach ($cell['events'] as $ev): ?><li><?= e($ev['title']) ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="cal__legend">
        <span><i class="key key--today"></i>Hoje</span>
        <span><i class="key key--event"></i>Evento</span>
      </div>
    </div>
    <div class="calendar__side">
      <h3>Próximos eventos</h3>
      <?php if ($upcoming): ?>
      <ul class="upcoming">
        <?php foreach ($upcoming as $ev): ?>
        <li>
          <time class="meta" datetime="<?= e($ev['starts_on']) ?>"><?= e(event_when($ev)) ?></time>
          <strong><?= e($ev['title']) ?></strong>
          <?php if ($ev['location']): ?><span><?= e($ev['location']) ?></span><?php endif; ?>
          <?php if ($ev['description']): ?><p><?= e(excerpt($ev['description'], 160)) ?></p><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="empty">Sem eventos agendados.</p>
      <?php endif; ?>
    </div>
  </section>

<?php
  /* Senseis: árvore por dan (variação «Linhagem»). Passar o rato (ou o foco) mostra o sensei no palco; clicar fixa-o.
     Sem JS, o palco mostra o primeiro sensei. Os dados vêm do painel (Senseis). */
  $senseis = $senseis ?? [];
  $byDan = [];
  foreach ($senseis as $i => $s) { $byDan[(int) $s['main_dan']][$i] = $s; }
  $senseiName = static fn (array $s): string => trim($s['title'] . ' ' . $s['name']);
  $senseiPhoto = static function (array $s, string $class, bool $lazy = true) use ($senseiName): string {
      if ($s['photo_body']) {
          return '<img class="' . $class . '" src="' . e(upload_url($s['photo_body'])) . '" alt="' . e($senseiName($s)) . '" width="260" height="560"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
      }
      return '<div class="' . $class . ' ph ph--raised senseis__ph"><span>[FOTO — ' . e($senseiName($s)) . ', corpo inteiro, fundo recortado]</span>'
          . '<svg viewBox="0 0 120 260" aria-hidden="true"><circle cx="60" cy="28" r="20"/><path d="M34 56h52l14 92H20z"/><rect x="18" y="136" width="84" height="10"/><path d="M28 150h30l-4 106H38zM62 150h30l-6 106H72z"/></svg></div>';
  };
  $rankRows = static function (array $s): string {
      $html = '';
      foreach ($s['ranks'] as $r) {
          $where = implode(' · ', array_filter([$r['art'], $r['school']], 'strlen'));
          $html .= '<div class="row"><strong>' . e($r['rank_label']) . '</strong><span>' . e($where) . '</span></div>';
      }
      return $html !== '' ? '<div class="ranks">' . $html . '</div>' : '';
  };
?>
  <section class="senseis" id="senseis" data-senseis>
    <div class="senseis__col">
      <h2 class="h2">Senseis</h2>
      <p class="senseis__lead">[A PREENCHER — frase curta de introdução]</p>
      <?php if ($byDan): ?>
      <ol class="lineage">
        <?php $first = true; foreach ($byDan as $dan => $group): ?>
        <li class="lineage__dan<?= $first ? ' top' : '' ?>">
          <div class="lineage__mark" aria-hidden="true"><b><?= e(dan_kanji($dan)) ?></b><small><?= (int) $dan ?>.º Dan</small></div>
          <ul class="lineage__names">
            <?php foreach ($group as $i => $s): ?>
            <li><button class="lineage__who" type="button" data-i="<?= (int) $i ?>" aria-pressed="false" aria-controls="senseis-palco">
              <i aria-hidden="true"></i>
              <span><strong><?= e($senseiName($s)) ?></strong><small><?= e($s['role'] ?: '[A PREENCHER]') ?></small></span>
              <span class="sr-only">, <?= (int) $dan ?>.º Dan</span>
            </button></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php $first = false; endforeach; ?>
      </ol>
      <?php endif; ?>
    </div>

    <div class="senseis__stage" id="senseis-palco" data-stage aria-live="polite">
      <div class="senseis__empty" data-stage-empty hidden>
        <p><span class="senseis__hint--hover">Passa o rato sobre um sensei para o conhecer. Clica no nome para o fixar.</span><span class="senseis__hint--touch">Toca no nome de um sensei para o conheceres.</span></p>
        <svg class="senseis__arrow" width="40" height="12" viewBox="0 0 40 12" aria-hidden="true"><path d="M0 6h36M31 1l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2"/></svg>
      </div>
      <span class="senseis__bg" aria-hidden="true" lang="ja">先生</span>
      <?php foreach ($senseis as $i => $s): ?>
      <article class="senseis__card" data-card="<?= (int) $i ?>"<?= $i > 0 ? ' hidden' : '' ?>>
        <?= $senseiPhoto($s, 'senseis__photo') ?>
        <div class="senseis__info">
          <p class="senseis__dan" lang="ja"><?= e(dan_kanji((int) $s['main_dan'])) ?></p>
          <h3><?= e($senseiName($s)) ?></h3>
          <?php if ($s['role']): ?><p class="senseis__role"><?= e($s['role']) ?></p><?php endif; ?>
          <?= $rankRows($s) ?>
          <?php if (trim((string) $s['bio']) !== ''): ?>
          <a class="btn btn--red" href="#sensei-<?= (int) $s['id'] ?>">Descobrir mais</a>
          <?php endif; ?>
          <p class="senseis__pinned" data-pinned hidden><i aria-hidden="true"></i>Fixado</p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php foreach ($senseis as $s): if (trim((string) $s['bio']) === '') continue; ?>
  <dialog class="modal modal--sensei" id="sensei-<?= (int) $s['id'] ?>" aria-labelledby="sensei-<?= (int) $s['id'] ?>-nome">
    <div class="modal--sensei__media"><?= $senseiPhoto($s, 'modal--sensei__photo') ?></div>
    <div class="modal--sensei__body">
      <a class="modal__close" href="#senseis" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
      <p class="senseis__dan" lang="ja"><?= e(dan_kanji((int) $s['main_dan'])) ?></p>
      <h2 id="sensei-<?= (int) $s['id'] ?>-nome"><?= e($senseiName($s)) ?></h2>
      <?php if ($s['role']): ?><p class="senseis__role"><?= e($s['role']) ?></p><?php endif; ?>
      <?= $rankRows($s) ?>
      <h3>Percurso</h3>
      <div class="prose"><?= paragraphs((string) $s['bio']) ?></div>
    </div>
  </dialog>
  <?php endforeach; ?>

  <section class="wrap-section faq" id="faq">
    <div class="faq__intro">
      <h2 class="h2">Perguntas frequentes</h2>
      <p>Não encontras a resposta? <a href="#contactos">Fala connosco</a>.</p>
    </div>
    <div class="faq__list">
      <?php foreach ($c['faq'] as $i => [$q, $a]): ?>
      <details name="faq"<?= $i === 0 ? ' open' : '' ?>>
        <summary><?= e($q) ?><i aria-hidden="true"></i></summary>
        <p><?= e($a) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </section>

  <?php
  /* Loja (design L2, «Montra um produto de cada vez»): sem produto escolhido, alternam fotos de atletas com os
     produtos vestidos; ao escolher um produto aparecem a foto dele, o preço e os tamanhos. Mostra todos os produtos
     visíveis (primeiro os que têm ordem definida no painel). O carrinho abre num pop-up (#carrinho). */
  $shots = $c['fotos_montra'];
  $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
  ?>
  <section class="store" id="loja" data-store>
    <div class="store__stage">
      <span class="store__num" aria-hidden="true" data-store-num></span>
      <div class="store__slides" data-store-slides>
        <?php foreach ($shots as $i => $shot): ?>
        <?php if ($shot !== null && asset_exists($shot)): ?>
        <img class="store__slide<?= $i === 0 ? ' is-on' : '' ?>" src="<?= e(asset($shot)) ?>" alt="Atleta da ADMSC com equipamento da loja"<?= $i ? ' loading="lazy"' : '' ?>>
        <?php else: ?>
        <div class="store__slide ph<?= $i === 0 ? ' is-on' : '' ?>">[FOTO <?= $i + 1 ?> — atleta com produto vestido]</div>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <img class="store__photo" alt="" data-store-photo hidden>
      <div class="store__photo ph" data-store-nophoto hidden>[FOTO DO PRODUTO]</div>
      <div class="store__progress" aria-hidden="true"><span data-store-bar></span></div>
    </div>
    <div class="store__panel">
      <div class="store__top">
        <h2 class="store__title">Loja</h2>
        <a class="store__cart" href="#carrinho">Carrinho · <strong data-cart-count><?= cart_count() ?></strong></a>
      </div>
      <div class="store__info" aria-live="polite">
        <div class="store__intro" data-store-intro>
          <p class="store__name">Merchandising oficial da ADMSC</p>
          <p class="store__hint"><?= $showcase ? 'Escolhe um produto para ver o preço e os tamanhos.' : 'Os produtos vão aparecer aqui em breve.' ?></p>
        </div>
        <form class="store__buy" method="post" action="/carrinho/adicionar" data-store-form hidden>
          <h3 class="store__name" data-store-name></h3>
          <p class="store__price"><span data-store-price></span><s data-store-was></s></p>
          <fieldset class="store__sizes">
            <legend class="sr-only">Tamanho</legend>
            <div class="store__size-list" data-store-sizes></div>
          </fieldset>
          <input type="hidden" name="quantidade" value="1">
          <button class="btn btn--red store__add" type="submit">Adicionar ao carrinho</button>
          <p class="store__msg" role="status" data-store-msg></p>
        </form>
      </div>
      <div class="store__thumbs">
        <?php if ($showcase): ?>
        <?php foreach ($showcase as $i => $p): ?>
        <a class="store__thumb" href="#loja" role="button" aria-pressed="false" data-store-pick="<?= $i ?>" aria-label="<?= e($p['name']) ?>">
          <?php if ($p['image'] !== null): ?><img src="<?= e($p['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="ph">[FOTO]</span><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php else: ?>
        <?php for ($i = 1; $i <= 4; $i++): ?><span class="store__thumb store__thumb--ph ph">[PRODUTO <?= $i ?>]</span><?php endfor; ?>
        <?php endif; ?>
      </div>
    </div>
    <script type="application/json" data-store-data><?= json_encode($showcase, $jsonFlags) ?></script>
  </section>

  <section class="split contact" id="contactos">
    <div class="split__text split__text--left split__text--tall">
      <h2 class="h2">Vem treinar connosco</h2>
      <p class="lead"><?= e($c['venha_treinar']) ?></p>
      <div class="contact__data">
        <div><strong>Morada</strong><span><?= e($c['morada1']) ?><br><?= e($c['morada2']) ?></span><a class="contact__route" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e(rawurlencode($address)) ?>" target="_blank" rel="noopener">Como chegar</a></div>
        <div><strong>Email</strong><a class="email" href="mailto:<?= e($c['email']) ?>"><?= email_html($c['email']) ?></a></div>
        <div><strong>Telefone / WhatsApp</strong><a class="contact__tel" href="tel:+<?= e($c['whatsapp']) ?>"><?= e($c['telefone']) ?></a><a class="contact__route" href="https://wa.me/<?= e($c['whatsapp']) ?>" target="_blank" rel="noopener">Falar no WhatsApp</a></div>
        <div><strong>Redes sociais</strong><span class="social"><a href="<?= e($c['facebook']) ?>">Facebook</a><a href="<?= e($c['instagram']) ?>">Instagram</a></span></div>
      </div>
      <?php
      $cf = $contact;
      $val = static fn (string $k): string => e($cf['values'][$k] ?? '');
      $err = static fn (string $k): string => isset($cf['errors'][$k]) ? '<span class="fld__err" id="cf-err-' . $k . '">' . e($cf['errors'][$k]) . '</span>' : '';
      $aria = static fn (string $k): string => isset($cf['errors'][$k]) ? ' aria-invalid="true" aria-describedby="cf-err-' . $k . '"' : '';
      ?>
      <form class="contact__form" method="post" action="/contacto" novalidate data-contact>
        <input type="hidden" name="_token" value="<?= e($cf['token']) ?>">
        <div class="hp" aria-hidden="true"><label>Não preencher este campo<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label class="fld span2">Nome<input type="text" name="nome" autocomplete="name" required maxlength="100" value="<?= $val('nome') ?>"<?= $aria('nome') ?>><?= $err('nome') ?></label>
        <label class="fld">Email<input type="email" name="email" autocomplete="email" required maxlength="255" value="<?= $val('email') ?>"<?= $aria('email') ?>><?= $err('email') ?></label>
        <label class="fld">Telefone <span class="fld__opt">(opcional)</span><input type="tel" name="telefone" autocomplete="tel" maxlength="30" value="<?= $val('telefone') ?>"<?= $aria('telefone') ?>><?= $err('telefone') ?></label>
        <label class="fld span2">Modalidade
          <select name="modalidade" required<?= $aria('modalidade') ?>>
            <?php foreach (CONTACT_MODALITIES as $opt): ?>
            <option<?= ($cf['values']['modalidade'] ?? '') === $opt ? ' selected' : '' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
          </select><?= $err('modalidade') ?>
        </label>
        <label class="fld span2">Mensagem<textarea name="mensagem" required maxlength="3000"<?= $aria('mensagem') ?>><?= $val('mensagem') ?></textarea><?= $err('mensagem') ?></label>
        <div class="span2">
          <label class="consent"><input type="checkbox" name="consentimento" value="1" required<?= !empty($cf['values']['consentimento']) ? ' checked' : '' ?><?= $aria('consentimento') ?>><span>Aceito que a ADMSC use estes dados para me contactar, de acordo com a <a href="/privacidade">política de privacidade</a>.</span></label>
          <?= $err('consentimento') ?>
        </div>
        <button type="submit" class="btn btn--red span2">Enviar</button>
        <p class="form-note span2" role="status" aria-live="polite" data-contact-status><?php if ($cf['sent']): ?><span class="form-ok">Mensagem enviada. Obrigado! Vamos responder-te em breve.</span><?php elseif (isset($cf['errors']['_form'])): ?><span class="form-bad"><?= e($cf['errors']['_form']) ?></span><?php elseif ($cf['errors']): ?><span class="form-bad">Revê os campos assinalados.</span><?php else: ?>Respondemos por email<?= $c['telefone'] !== '' && !str_starts_with($c['telefone'], '[') ? ' ou telefone' : '' ?>.<?php endif; ?></p>
      </form>
    </div>
  </section>

  <?php /* ---------------- Pop-ups (o site é uma só página) ---------------- */ ?>
  <dialog class="modal modal--cart" id="carrinho" aria-labelledby="carrinho-title">
    <div class="modal__head">
      <h2 id="carrinho-title">Carrinho</h2>
      <a class="modal__close" href="#loja" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    </div>
    <div class="cart-body" data-cart-body>
      <?php partial('cart-body', ['cart' => $cart]); ?>
    </div>
  </dialog>

  <?php partial('account', ['customer' => $customer, 'account' => $account, 'myOrders' => $myOrders, 'c' => $c]); ?>

  <?php if ($orderAsked): partial('order', ['order' => $order, 'orderNote' => $orderNote, 'shop' => $shop, 'c' => $c]); endif; ?>

  <dialog class="modal modal--wide" id="noticias-todas" aria-labelledby="noticias-todas-title">
    <div class="modal__head">
      <h2 id="noticias-todas-title">Notícias</h2>
      <a class="modal__close" href="#noticias" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    </div>
    <?php if (!$allNews): ?>
    <p class="modal__text">Ainda não há notícias publicadas.</p>
    <?php else: ?>
    <ul class="news-list">
      <?php foreach ($allNews as $n): $date = utc_to_local($n['published_at']); ?>
      <li>
        <a class="news-card" href="#noticia-<?= e($n['slug']) ?>">
          <?php if ($n['cover']): ?>
          <img class="news-card__img" src="<?= e(upload_url($n['cover'])) ?>" alt="" loading="lazy">
          <?php else: ?>
          <div class="ph ph--raised news-card__img" aria-hidden="true">ADMSC</div>
          <?php endif; ?>
          <time class="meta" datetime="<?= e($date->format('Y-m-d')) ?>"><?= e(date_long($date)) ?></time>
          <h3><?= e($n['title']) ?></h3>
          <p><?= e(excerpt($n['body'])) ?></p>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </dialog>

  <?php foreach ($allNews as $n): $date = utc_to_local($n['published_at']); $imgs = $n['images']; $cover = array_shift($imgs); ?>
  <dialog class="modal modal--article" id="noticia-<?= e($n['slug']) ?>" aria-labelledby="noticia-<?= e($n['slug']) ?>-title">
    <div class="modal__head">
      <div>
        <time class="meta" datetime="<?= e($date->format('Y-m-d')) ?>"><?= e(date_long($date)) ?></time>
        <h2 id="noticia-<?= e($n['slug']) ?>-title"><?= e($n['title']) ?></h2>
      </div>
      <a class="modal__close" href="#noticias" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    </div>
    <?php if ($cover): ?><img class="article__cover" src="<?= e(upload_url($cover)) ?>" alt="" loading="lazy"><?php endif; ?>
    <div class="article__body"><?= paragraphs($n['body']) ?></div>
    <?php if ($imgs): ?>
    <ul class="article__gallery">
      <?php foreach ($imgs as $img): ?>
      <li><a href="<?= e(upload_url($img)) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($img)) ?>" alt="" loading="lazy"><span class="sr-only">Abrir foto em tamanho grande</span></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <p class="modal__foot"><a class="news-strip__all" href="#noticias-todas">Todas as notícias</a></p>
  </dialog>
  <?php endforeach; ?>

  <?php
    /* Horários (pop-up #horarios, aberto por «Ver horários»). Tabela no computador; lista por dia no telemóvel. */
    $h = $c['horarios'];
    $busy = [];
    foreach ($h['blocos'] as [, , $aulas]) { foreach (array_keys($aulas) as $d) { $busy[$d] = true; } }
    $aula = static function (?string $classe, string $mod): string {
        return $classe !== null
            ? '<strong>' . e($classe) . '</strong><small>Kuroishi Ryu ' . e($mod) . '</small>'
            : '<small>Kuroishi Ryu</small><strong>' . e($mod) . '</strong>';
    };
  ?>
  <dialog class="modal modal--wide" id="horarios" aria-labelledby="horarios-title">
    <div class="modal__head">
      <div>
        <h2 id="horarios-title">Horários</h2>
        <p class="modal__sub">Época desportiva <?= e($h['epoca']) ?></p>
      </div>
      <a class="modal__close" href="#academia" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    </div>

    <div class="sched">
      <table class="sched__table">
        <thead>
          <tr><th scope="col"><span class="sr-only">Hora</span></th><?php foreach ($h['dias'] as $dia): ?><th scope="col"><?= e($dia) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
          <?php foreach ($h['blocos'] as $b => [$ini, $fim, $aulas]): ?>
          <tr>
            <th scope="row"><?= e($ini) ?> – <?= e($fim) ?></th>
            <?php foreach ($h['dias'] as $d => $dia): ?>
              <?php if (!isset($busy[$d])): ?>
                <?php if ($b === 0): ?><td class="sched__off" rowspan="<?= count($h['blocos']) ?>">Sem treinos</td><?php endif; ?>
              <?php elseif (isset($aulas[$d])): ?>
              <td class="sched__class sched__class--<?= e(strtolower(str_replace('-', '', $aulas[$d][1]))) ?>"><?= $aula($aulas[$d][0], $aulas[$d][1]) ?></td>
              <?php else: ?>
              <td class="sched__empty"><span class="sr-only">Sem treino</span></td>
              <?php endif; ?>
            <?php endforeach; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="sched__days">
        <?php foreach ($h['dias'] as $d => $dia): ?>
        <section class="sched__day">
          <h3><?= e($dia) ?></h3>
          <?php if (!isset($busy[$d])): ?>
          <p class="modal__text">Sem treinos.</p>
          <?php else: ?>
          <ul>
            <?php foreach ($h['blocos'] as [$ini, $fim, $aulas]): if (!isset($aulas[$d])) { continue; } ?>
            <li class="sched__class sched__class--<?= e(strtolower(str_replace('-', '', $aulas[$d][1]))) ?>"><span class="sched__time"><?= e($ini) ?> – <?= e($fim) ?></span><span><?= $aula($aulas[$d][0], $aulas[$d][1]) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </section>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="sched__foot">
      <p class="sched__legend"><span class="sched__key sched__key--kenpo">Kenpo</span><span class="sched__key sched__key--jujitsu">Ju-Jitsu</span></p>
      <p class="form-note">Em vigor a partir de <?= e($h['em_vigor']) ?>. Horários sujeitos a alteração, mediante aviso prévio.</p>
    </div>
    <a class="btn btn--red" href="#contactos" data-modal-close="go">Inscreve-te</a>
  </dialog>

  <?php
    /* Horário de uma classe, a partir da tabela de horários: «seg. e qua., 18:00–18:45». No Ju-Jitsu há uma só classe. */
    $horarioDe = static function (string $mod, string $classe) use ($h): string {
        $curtos = ['seg.', 'ter.', 'qua.', 'qui.', 'sex.'];
        $partes = [];
        foreach ($h['blocos'] as [$ini, $fim, $aulas]) {
            $dias = [];
            foreach ($aulas as $d => [$nome, $m]) {
                if ($m === $mod && ($mod !== 'Kenpo' || $nome === $classe)) { $dias[] = $curtos[$d]; }
            }
            if ($dias) {
                $last = array_pop($dias);
                $partes[] = ($dias ? implode(', ', $dias) . ' e ' : '') . $last . ', ' . $ini . '–' . $fim;
            }
        }
        return $partes ? implode('; ', $partes) : '[HORÁRIO]';
    };
  ?>
  <?php foreach ($c['modalidades'] as $url => $m): $mid = 'modalidade-' . basename($url); ?>
  <dialog class="modal modal--wide" id="<?= e($mid) ?>" aria-labelledby="<?= e($mid) ?>-title">
    <div class="modal__head">
      <h2 id="<?= e($mid) ?>-title"><?= e($m['nome']) ?></h2>
      <a class="modal__close" href="#modalidades" data-modal-close aria-label="Fechar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    </div>
    <div class="mod">
      <div class="mod__intro">
        <div class="prose">
          <?php foreach ($m['texto'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
        </div>
        <div class="ph mod__photo"><?= e($m['foto']) ?></div>
      </div>
      <div class="modal__group">
        <h3>Benefícios da prática</h3>
        <ul>
          <?php foreach ($m['beneficios'] as [$t, $d]): ?><li><strong><?= e($t) ?></strong> — <?= e($d) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="modal__group">
        <h3>Classes disponíveis</h3>
        <?php if ($m['classes_intro']): ?><p class="modal__text"><?= e($m['classes_intro']) ?></p><?php endif; ?>
        <ul>
          <?php foreach ($m['classes'] as $classe): ?><li class="mod__class"><strong><?= e($classe) ?></strong><span><?= e($c['idades'][$m['nome']][$classe] ?? '[IDADES]') ?> · <?= e($horarioDe($m['nome'], $classe)) ?></span></li><?php endforeach; ?>
        </ul>
      </div>
      <a class="btn btn--red" href="#contactos" data-modal-close="go">Inscreve-te</a>
    </div>
  </dialog>
  <?php endforeach; ?>
</main>
