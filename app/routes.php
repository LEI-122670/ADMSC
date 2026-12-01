<?php
declare(strict_types=1);

$content_data = require __DIR__ . '/content.php';
$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require __DIR__ . '/admin/routes.php';
    return;
}

$stubs = [
    '/loja' => ['Loja', 'loja'],
    '/checkout' => ['Checkout', 'loja'],
    '/login' => ['Login', 'none'],
];

$legal = [
    '/privacidade' => 'Política de privacidade',
    '/cookies' => 'Política de cookies',
    '/termos' => 'Termos e condições',
    '/trocas-e-devolucoes' => 'Trocas e devoluções',
];

$base = ['c' => $content_data];

// Carrinho. Com JavaScript, as alterações respondem em JSON; sem JavaScript, voltam à página do carrinho.
if ($path === '/carrinho/adicionar' || $path === '/carrinho/atualizar') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/carrinho');
    }
    $json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    $result = same_site_request()
        ? try_db(static fn () => cart_change((int) ($_POST['variante'] ?? 0), (int) ($_POST['quantidade'] ?? 1), $path === '/carrinho/adicionar'),
            ['ok' => false, 'error' => 'Não foi possível atualizar o carrinho. Tenta outra vez.', 'count' => cart_count()])
        : ['ok' => false, 'error' => 'O pedido não é válido. Recarrega a página e tenta outra vez.', 'count' => cart_count()];
    if ($json) {
        http_response_code($result['ok'] ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!empty($result['error'])) {                    // aviso para mostrar no carrinho (cookie de 1 minuto, criado pelo site)
        setcookie('admsc_aviso', $result['error'], ['expires' => time() + 60, 'path' => '/carrinho', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()]);
    }
    redirect('/carrinho');
}

// Formulário de contacto. Com JavaScript, responde em JSON e a página não recarrega; sem JavaScript, volta à
// página inicial (com os erros, ou com a confirmação).
$contactForm = null;
$status = 200;
if ($path === '/contacto') {
    require __DIR__ . '/contact.php';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/#contactos');
    }
    $result = contact_submit($content_data);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code($result['ok'] ? 200 : 422);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        $json = ['ok' => $result['ok'], 'errors' => $result['errors']];
        if (!empty($result['renew'])) {
            $json['token'] = contact_token();          // só quando o token deixou de servir
        }
        echo json_encode($json, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($result['ok']) {
        redirect('/?contacto=enviado#contactos');
    }
    $contactForm = $result;
    $path = '/';
    $status = 422;
}

if ($path === '/') {
    require_once __DIR__ . '/contact.php';
    render('home', $base + [
        'contact' => ($contactForm ?? ['errors' => [], 'values' => []]) + [
            'sent' => ($_GET['contacto'] ?? '') === 'enviado',
            'token' => contact_token(),
        ],
        'title' => 'ADMSC — Associação Desportiva Marcial Samora Correia',
        'description' => 'Escola de Kenpo e Ju-Jitsu em Samora Correia. Representantes do Kuroishi Ryu Bujutsu em Portugal.',
        'header' => 'overlay',
        'active' => 'inicio',
        'portal' => true,
        'calendar' => calendar_month($_GET['mes'] ?? null, static fn (string $from, string $to): array => try_db(static fn () => events_by_day($from, $to), [])),
        'upcoming' => try_db(static fn () => upcoming_events(5), []),
        'news' => try_db(static fn () => published_news(5), []),
        'showcase' => try_db(static fn () => showcase_products(), []),
    ], $status);
} elseif (isset($content_data['modalidades'][$path])) {
    $m = $content_data['modalidades'][$path];
    render('modalidade', $base + [
        'm' => $m,
        'title' => $m['nome'] . ' — ADMSC',
        'description' => $m['resumo'],
        'active' => 'modalidades',
    ]);
} elseif ($path === '/noticias') {
    $perPage = 12;
    $page = max(1, (int) ($_GET['pagina'] ?? 1));
    $total = try_db(static fn () => published_news_count(), 0);
    render('news', $base + [
        'title' => 'Notícias — ADMSC',
        'description' => 'Notícias da Associação Desportiva Marcial Samora Correia.',
        'active' => 'none',
        'news' => try_db(static fn () => published_news($perPage, ($page - 1) * $perPage), []),
        'page' => $page,
        'pages' => max(1, (int) ceil($total / $perPage)),
    ]);
} elseif (preg_match('#^/noticias/([a-z0-9-]+)$#', $path, $m) === 1 && ($article = try_db(static fn () => published_news_by_slug($m[1]), null)) !== null) {
    render('news-article', $base + [
        'title' => $article['title'] . ' — ADMSC',
        'description' => excerpt($article['body'], 155),
        'active' => 'none',
        'article' => $article,
    ]);
} elseif ($path === '/carrinho') {
    $cartData = try_db(static fn () => cart_lines(), ['lines' => [], 'total' => 0, 'notices' => ['Não foi possível carregar o carrinho. Tenta mais tarde.']]);
    $aviso = $_COOKIE['admsc_aviso'] ?? '';
    if (is_string($aviso) && $aviso !== '') {               // aviso de um envio sem JavaScript
        $cartData['notices'][] = mb_substr($aviso, 0, 200);
        setcookie('admsc_aviso', '', ['expires' => time() - 3600, 'path' => '/carrinho']);
    }
    header('Cache-Control: no-store');
    render('cart', $base + [
        'title' => 'Carrinho — ADMSC',
        'description' => 'O teu carrinho na loja da ADMSC.',
        'active' => 'loja',
        'noindex' => true,
        'cart' => $cartData,
    ]);
} elseif ($path === '/associacao') {
    render('simple', $base + [
        'title' => 'Associação — ADMSC',
        'description' => 'Direção e informação institucional da ADMSC.',
        'heading' => 'Associação',
        'body' => '[A PREENCHER — direção e informação institucional]',
        'active' => 'associacao',
    ]);
} elseif (isset($legal[$path])) {
    render('simple', $base + [
        'title' => $legal[$path] . ' — ADMSC',
        'description' => $legal[$path] . ' da ADMSC.',
        'heading' => $legal[$path],
        'body' => '[A PREENCHER]',
    ]);
} elseif (isset($stubs[$path])) {
    render('simple', $base + [
        'title' => $stubs[$path][0] . ' — ADMSC',
        'description' => $stubs[$path][0] . ' da ADMSC.',
        'heading' => $stubs[$path][0],
        'body' => 'Esta página estará disponível em breve.',
        'active' => $stubs[$path][1],
        'noindex' => true,
    ]);
} else {
    render('simple', $base + [
        'title' => 'Página não encontrada — ADMSC',
        'description' => 'Página não encontrada.',
        'heading' => 'Página não encontrada',
        'body' => 'A página que procura não existe ou foi movida.',
        'noindex' => true,
    ], 404);
}
