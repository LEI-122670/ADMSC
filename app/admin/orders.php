<?php
declare(strict_types=1);

/*
 * Painel: encomendas da loja (pagamento por transferência, levantamento na academia) e as definições do pagamento.
 * A lógica (estados, emails, stock) está em app/orders.php.
 */

const ORDER_FILTERS = [
    'em-curso' => ['Em curso', "status IN ('awaiting_payment','proof_received','paid','ready')"],
    'por-tratar' => ['Por tratar', "status IN ('proof_received','paid')"],
    'aguardam' => ['A aguardar pagamento', "status = 'awaiting_payment'"],
    'prontas' => ['Prontas para levantar', "status = 'ready'"],
    'levantadas' => ['Levantadas', "status = 'collected'"],
    'canceladas' => ['Canceladas', "status = 'cancelled'"],
    'todas' => ['Todas', '1 = 1'],
];

/** Encomendas que pedem ação da direção (comprovativo para ver ou paga por preparar). */
function orders_to_handle(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('proof_received','paid')")->fetchColumn();
}

function orders_routes(string $sub, string $method, array $base): void
{
    try_db(static fn () => orders_expire(), null);

    if ($sub === '/definicoes') {
        orders_settings_page($method, $base);
    }

    if ($sub === '/') {
        $filter = $_GET['estado'] ?? 'em-curso';
        $filter = is_string($filter) && isset(ORDER_FILTERS[$filter]) ? $filter : 'em-curso';
        $orders = db()->query(
            'SELECT o.*, (SELECT SUM(qty) FROM order_items i WHERE i.order_id = o.id) AS items
             FROM orders o WHERE ' . ORDER_FILTERS[$filter][1] . ' ORDER BY o.created_at DESC, o.id DESC LIMIT 300'
        )->fetchAll();
        $counts = db()->query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        admin_render('orders-list', $base + [
            'title' => 'Encomendas', 'section' => 'encomendas', 'orders' => $orders, 'filter' => $filter, 'counts' => $counts,
            'open' => checkout_open(),
        ]);
    }

    if (preg_match('#^/(\d+)(/acao|/comprovativo)?$#', $sub, $m) !== 1) {
        return;
    }
    $order = order_find((int) $m[1]);
    if ($order === null) {
        return;
    }
    $what = $m[2] ?? '';

    if ($what === '/comprovativo') {
        order_send_proof($order);
    }
    if ($what === '/acao') {
        if ($method !== 'POST') {
            redirect('/admin/encomendas/' . $order['id']);
        }
        $action = post_string('acao', 40);
        $note = post_string('nota', 500);
        try {
            flash('ok', order_apply($order, $action, $note));
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/encomendas/' . $order['id']);
    }

    admin_render('order-view', $base + [
        'title' => 'Encomenda ' . order_ref($order['id']),
        'section' => 'encomendas',
        'order' => $order,
        'items' => order_items((int) $order['id']),
        'pickup' => shop_settings()['pickup'],
    ]);
}

/** Mostra o comprovativo (só no painel). Imagens e PDF abrem no browser; nada mais é servido. */
function order_send_proof(array $order): never
{
    $path = $order['proof_path'];
    $file = $path !== null && preg_match('~^comprovativos/[a-f0-9]{32}\.(jpg|png|webp|pdf)$~', $path, $m) === 1 ? storage_path($path) : null;
    if ($file === null || !is_file($file)) {
        flash('error', 'O comprovativo desta encomenda não foi encontrado.');
        redirect('/admin/encomendas/' . $order['id']);
    }
    $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
    $name = 'comprovativo-' . order_ref($order['id']) . '.' . $m[1];
    header('Content-Type: ' . $types[$m[1]]);
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: inline; filename="' . $name . '"');
    if ($m[1] !== 'pdf') {                           // o leitor de PDF do browser não funciona com sandbox
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
    }
    readfile($file);
    exit;
}

function orders_settings_page(string $method, array $base): never
{
    $s = shop_settings();
    $values = ['holder' => $s['holder'], 'iban' => $s['iban'] !== '' ? iban_format($s['iban']) : '', 'notify_email' => $s['notify_email'], 'pickup' => $s['pickup']];
    $errors = [];
    if ($method === 'POST') {
        $values = [
            'holder' => post_string('holder', 160),
            'iban' => post_string('iban', 60),
            'notify_email' => mb_strtolower(post_string('notify_email', 255)),
            'pickup' => str_replace("\r\n", "\n", post_string('pickup', 1000)),
        ];
        if (mb_strlen($values['holder']) < 2) {
            $errors['holder'] = 'Indique o titular da conta.';
        }
        if ($values['iban'] !== '' && !iban_valid($values['iban'])) {
            $errors['iban'] = 'Este IBAN não é válido. Confirme os números (um IBAN português tem PT50 e mais 21 algarismos).';
        }
        if (filter_var($values['notify_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['notify_email'] = 'Indique um email válido.';
        }
        if (!$errors) {
            settings_save([
                'pay_holder' => $values['holder'],
                'pay_iban' => iban_clean($values['iban']),
                'notify_email' => $values['notify_email'],
                'pickup_info' => $values['pickup'],
            ]);
            flash('ok', $values['iban'] === '' ? 'Definições guardadas. Sem IBAN, a loja continua sem aceitar encomendas.' : 'Definições guardadas. A loja aceita encomendas.');
            redirect('/admin/encomendas/definicoes');
        }
    }
    admin_render('orders-settings', $base + ['title' => 'Pagamento e levantamento', 'section' => 'encomendas', 'values' => $values, 'errors' => $errors], $errors ? 422 : 200);
}
