<?php
$header = $header ?? 'solid';
$active = $active ?? 'none';
$portal = $portal ?? false;
?>
<!doctype html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex">
<?php endif; ?>
<link rel="icon" href="<?= e(asset('img/favicon-48.png')) ?>" type="image/png" sizes="48x48">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="preload" href="/assets/fonts/montserrat-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script>
document.documentElement.classList.add('js');
/* Com WebGL 2, o cinto aparece só em 3D: o cinto em SVG (alternativa) não chega a ser desenhado. */
if ('WebGL2RenderingContext' in window && 'IntersectionObserver' in window) {
  document.documentElement.classList.add('gl3d');
  /* Estandarte 3D do hero: se vai ser carregado, o PNG do pendão antigo nunca aparece (volta só se o 3D falhar). */
  var net = navigator.connection;
  if ('ResizeObserver' in window && !(net && (net.saveData || /(^|-)2g$/.test(net.effectiveType || '')))) document.documentElement.classList.add('flag3d');
}
</script>
<?php if ($portal): ?>
<script>
try {
  if (!location.hash && !sessionStorage.getItem('admsc-portal')) document.documentElement.classList.add('portal-on');
} catch (err) {}
</script>
<?php endif; ?>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</head>
<body>
<?php if ($portal) partial('portal'); ?>
<?php if ($header !== 'overlay') partial('header', ['variant' => 'solid', 'active' => $active]); ?>
<?= $content ?>
<?php partial('footer', ['c' => $c]); ?>
</body>
</html>
