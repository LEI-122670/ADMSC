<?php
declare(strict_types=1);

/*
 * Site público: é uma só página (a landing). Carrinho, notícias, modalidades, associação e contas abrem em pop-ups
 * dentro dela; os endereços antigos levam à landing com o pop-up certo aberto. À parte ficam só os textos legais
 * e o painel da direção (/admin).
 */

$content_data = require __DIR__ . '/content.php';
$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require __DIR__ . '/admin/routes.php';
    return;
}

$legal = [
    '/privacidade' => 'Política de privacidade',
    '/cookies' => 'Política de cookies',
    '/termos' => 'Termos e condições',
    '/trocas-e-devolucoes' => 'Trocas e devoluções',
];

// Endereços que eram páginas: levam à landing, com o pop-up (ou a secção) certo.
$moved = [
    '/loja' => '/#loja',
    '/carrinho' => '/#carrinho',
    '/checkout' => '/#carrinho',
    '/login' => '/#conta',
    '/associacao' => '/#corpos-sociais',
    '/noticias' => '/#noticias-todas',
];
foreach ($content_data['modalidades'] as $url => $m) {
    $moved[$url] = '/#modalidade-' . basename($url);
}
if (isset($moved[$path])) {
    redirect($moved[$path], 302);
}
if (preg_match('#^/noticias/([a-z0-9-]+)$#', $path, $m) === 1) {
    redirect("/#noticia-" . $m[1], 302);
}

$base = ['c' => $content_data];
$jsonOut = static function (array $data, int $status): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
};

/** Carrinho com os avisos de um envio sem JavaScript (cookie de 1 minuto, criado pelo site). */
$cartState = static function (): array {
    $cart = try_db(static fn () => cart_lines(), ['lines' => [], 'total' => 0, 'notices' => ['Não foi possível carregar o carrinho. Tenta mais tarde.']]);
    $aviso = $_COOKIE['admsc_aviso'] ?? '';
    if (is_string($aviso) && $aviso !== '') {
        $cart['notices'][] = mb_substr($aviso, 0, 200);
        setcookie('admsc_aviso', '', ['expires' => time() - 3600, 'path' => '/']);
    }
    return $cart;
};

// Carrinho. Com JavaScript, as alterações respondem em JSON e o conteúdo do pop-up vem de /carrinho/conteudo;
// sem JavaScript, voltam à landing com o pop-up do carrinho aberto.
if ($path === '/carrinho/adicionar' || $path === '/carrinho/atualizar') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/#carrinho');
    }
    $result = same_site_request()
        ? try_db(static fn () => cart_change((int) ($_POST['variante'] ?? 0), (int) ($_POST['quantidade'] ?? 1), $path === '/carrinho/adicionar'),
            ['ok' => false, 'error' => 'Não foi possível atualizar o carrinho. Tenta outra vez.', 'count' => cart_count()])
        : ['ok' => false, 'error' => 'O pedido não é válido. Recarrega a página e tenta outra vez.', 'count' => cart_count()];
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        $jsonOut($result, $result['ok'] ? 200 : 422);
    }
    if (!empty($result['error'])) {
        setcookie('admsc_aviso', $result['error'], ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()]);
    }
    redirect('/#carrinho');
}
if ($path === '/carrinho/conteudo') {
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: text/html; charset=utf-8');
    partial('cart-body', ['cart' => $cartState()]);
    exit;
}

// Conta de cliente (pop-ups #conta e #nova-password). Com JavaScript, as ações respondem em JSON; sem JavaScript,
// voltam à landing com o pop-up aberto e o aviso (cookie de 1 minuto, criado pelo site).
$accountNotice = static function (?string $text): void {
    if ($text !== null && $text !== '') {
        setcookie('admsc_aviso_conta', $text, ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()]);
    }
};
if (str_starts_with($path, '/conta/')) {
    $action = substr($path, strlen('/conta/'));
    $code = $_GET['codigo'] ?? '';
    $code = is_string($code) ? $code : '';
    if ($action === 'confirmar') {                          // link do email de confirmação
        $ok = try_db(static fn () => customer_confirm($code), false);
        $accountNotice($ok ? 'Conta confirmada. Bem-vindo!' : 'Este link de confirmação já não é válido. Se a conta ainda não está ativa, volta a criá-la com o mesmo email.');
        redirect('/#conta');
    }
    if ($action === 'nova-password') {                      // link do email «Esqueci-me da password»
        header('Referrer-Policy: no-referrer');
        redirect('/?repor=' . rawurlencode($code) . '#nova-password');
    }
    $actions = ['entrar', 'registar', 'recuperar', 'repor', 'sair', 'dados', 'password', 'apagar'];
    if (!in_array($action, $actions, true) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/#conta');
    }
    $me = try_db(static fn () => current_customer(), null);
    $needsLogin = in_array($action, ['sair', 'dados', 'password', 'apagar'], true);
    if (!same_site_request()) {
        $result = customer_result(false, ['_form' => 'O pedido não é válido. Recarrega a página e tenta outra vez.']);
    } elseif ($needsLogin && $me === null) {
        $result = customer_result(false, ['_form' => 'A sessão terminou. Entra outra vez.']) + ['reload' => true];
    } else {
        $result = try_db(static fn () => match ($action) {
            'entrar' => customer_login(),
            'registar' => customer_register(),
            'recuperar' => customer_recover(),
            'repor' => customer_reset(),
            'sair' => (customer_end_session() ?? customer_result(true)),
            'dados' => customer_update($me),
            'password' => customer_change_password($me),
            'apagar' => customer_delete($me),
        }, customer_result(false, ['_form' => 'Não foi possível concluir. Tenta mais tarde.']));
        // depois destas, a página recarrega (cabeçalho, carrinho e pop-up mudam)
        if ($result['ok'] && in_array($action, ['entrar', 'repor', 'sair', 'apagar'], true)) {
            $result['reload'] = true;
        }
    }
    $go = $action === 'sair' && $result['ok'] ? '/' : '/#conta';
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        if (!empty($result['reload'])) {
            $accountNotice($result['message']);           // a mensagem aparece depois de recarregar
            $result['go'] = $go;
        }
        $jsonOut($result, $result['ok'] ? 200 : 422);
    }
    $errors = $result['errors'];
    $accountNotice($result['message'] ?? ($errors['_form'] ?? ($errors ? reset($errors) : null)));
    redirect($action === 'repor' && !$result['ok'] ? '/?repor=' . rawurlencode(customer_post('codigo', 64)) . '#nova-password' : $go);
}

// Encomendas: finalizar a compra (no pop-up do carrinho) e enviar o comprovativo (no pop-up #encomenda).
// Com JavaScript respondem em JSON (como as da conta); sem JavaScript voltam à landing com o aviso.
$orderNotice = static function (?string $text): void {
    if ($text !== null && $text !== '') {
        setcookie('admsc_aviso_encomenda', $text, ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()]);
    }
};
if ($path === '/encomenda/criar' || $path === '/encomenda/comprovativo') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/#carrinho');
    }
    $creating = $path === '/encomenda/criar';
    $key = customer_post('encomenda', 64);
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $result = customer_result(false, ['comprovativo' => 'O ficheiro é demasiado grande (máximo 8 MB).']);
    } elseif (!same_site_request()) {
        $result = customer_result(false, ['_form' => 'O pedido não é válido. Recarrega a página e tenta outra vez.']);
    } else {
        $me = try_db(static fn () => current_customer(), null);
        $result = try_db(
            static fn () => $creating ? order_create($me) : order_upload_proof($key, $me),
            customer_result(false, ['_form' => 'Não foi possível concluir. Tenta mais tarde.'])
        );
    }
    $back = $creating ? '/#carrinho' : ($key !== '' ? '/?encomenda=' . rawurlencode($key) . '#encomenda' : '/');
    if (!empty($result['go'])) {
        $result['reload'] = true;                         // a página recarrega com o pop-up da encomenda aberto
        $orderNotice($result['message']);
    }
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        $jsonOut($result, $result['ok'] ? 200 : 422);
    }
    if (!$result['ok']) {
        $errors = $result['errors'];
        $text = $errors['_form'] ?? ($errors ? reset($errors) : 'Não foi possível concluir.');
        $creating ? setcookie('admsc_aviso', $text, ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()]) : $orderNotice($text);
    }
    header('Referrer-Policy: no-referrer');
    redirect($result['go'] ?? $back);
}

// Formulário de contacto. Com JavaScript, responde em JSON e a página não recarrega; sem JavaScript, volta à
// landing (com os erros, ou com a confirmação).
$contactForm = null;
$status = 200;
if ($path === '/contacto') {
    require __DIR__ . '/contact.php';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('/#contactos');
    }
    $result = contact_submit($content_data);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        $json = ['ok' => $result['ok'], 'errors' => $result['errors']];
        if (!empty($result['renew'])) {
            $json['token'] = contact_token();          // só quando o token deixou de servir
        }
        $jsonOut($json, $result['ok'] ? 200 : 422);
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
    header('Cache-Control: no-store');                  // o carrinho e o contador mudam
    $allNews = try_db(static fn () => news_for_popups(60), []);
    $me = try_db(static fn () => current_customer(), null);
    $notice = $_COOKIE['admsc_aviso_conta'] ?? '';
    if (is_string($notice) && $notice !== '') {
        setcookie('admsc_aviso_conta', '', ['expires' => time() - 3600, 'path' => '/']);
    }
    $repor = $_GET['repor'] ?? null;
    $encomenda = $_GET['encomenda'] ?? null;
    if (is_string($repor) || is_string($encomenda)) {
        header('Referrer-Policy: no-referrer');            // o código do link não sai para outros sites
    }
    try_db(static fn () => orders_expire(), null);       // cancela as encomendas cujo prazo de pagamento passou
    $order = is_string($encomenda) ? try_db(static fn () => order_for_view($encomenda, $me), null) : null;
    $orderNote = $_COOKIE['admsc_aviso_encomenda'] ?? '';
    if (is_string($orderNote) && $orderNote !== '') {
        setcookie('admsc_aviso_encomenda', '', ['expires' => time() - 3600, 'path' => '/']);
    }
    // Formulário de contacto: com sessão iniciada, vem preenchido com os dados da conta.
    $contactValues = $contactForm['values'] ?? ($me ? ['nome' => $me['name'], 'email' => $me['email'], 'telefone' => (string) $me['phone']] : []);
    render('home', $base + [
        'customer' => $me,
        'order' => $order,
        'orderAsked' => is_string($encomenda),
        'orderNote' => is_string($orderNote) ? mb_substr($orderNote, 0, 300) : '',
        'myOrders' => $me ? try_db(static fn () => orders_for_customer((int) $me['id']), []) : [],
        'shop' => try_db(static fn () => shop_settings() + ['open' => checkout_open()], ['open' => false]),
        'account' => [
            'notice' => is_string($notice) ? mb_substr($notice, 0, 300) : '',
            'mail' => mail_settings() !== null,
            'reset' => is_string($repor) ? ['code' => $repor, 'valid' => try_db(static fn () => customer_token_row($repor, 'password_reset') !== null, false)] : null,
        ],
        'contact' => ['errors' => $contactForm['errors'] ?? [], 'values' => $contactValues] + [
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
        'news' => array_slice($allNews, 0, 5),
        'allNews' => $allNews,
        'showcase' => try_db(static fn () => showcase_products(), []),
        'senseis' => try_db(static fn () => active_senseis(), []),
        'cart' => $cartState(),
    ], $status);
} elseif (isset($legal[$path])) {
    render('simple', $base + [
        'title' => $legal[$path] . ' — ADMSC',
        'description' => $legal[$path] . ' da ADMSC.',
        'heading' => $legal[$path],
        'body' => '[A PREENCHER]',
        'sections' => $content_data[['/privacidade' => 'privacidade', '/cookies' => 'cookies', '/termos' => 'termos', '/trocas-e-devolucoes' => 'trocas_devolucoes'][$path]] ?? [],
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
