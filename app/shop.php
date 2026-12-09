<?php
declare(strict_types=1);

/*
 * Loja: montra da página inicial e carrinho.
 *
 * O carrinho fica num cookie assinado (sem sessões no site público): só guarda os tamanhos (variantes) e as
 * quantidades. Preços, nomes e stock são sempre lidos da base de dados, por isso mexer no cookie não muda preços.
 * Os pedidos que alteram o carrinho só são aceites vindos do próprio site (Origin/Referer) e o cookie é SameSite=Lax.
 * Finalizar a compra (pagamento e entrega) fica para quando estiverem decididos.
 */

const SHOWCASE_MAX = 12;         // lugares de ordem no painel
const SHOWCASE_LIMIT = 40;       // produtos na montra (as miniaturas deslizam)
const CART_COOKIE = 'admsc_carrinho';
const CART_MAX_LINES = 20;
const CART_MAX_QTY = 10;           // por tamanho
const CART_DAYS = 30;

/* ---------- Montra ---------- */

/** Produtos da montra: todos os visíveis, primeiro os que têm ordem definida no painel, depois por nome. */
function showcase_products(): array
{
    $products = db()->query(
        'SELECT p.*,
                (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort_order, id LIMIT 1) AS cover
         FROM products p
         WHERE p.is_active = 1
         ORDER BY p.showcase_position IS NULL, p.showcase_position, p.name
         LIMIT ' . SHOWCASE_LIMIT
    )->fetchAll();
    if (!$products) {
        return [];
    }
    $ids = array_column($products, 'id');
    $st = db()->prepare('SELECT id, product_id, label, stock FROM product_variants WHERE product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY sort_order, id');
    $st->execute($ids);
    $variants = [];
    foreach ($st->fetchAll() as $v) {
        $variants[$v['product_id']][] = ['id' => (int) $v['id'], 'label' => $v['label'], 'stock' => (int) $v['stock']];
    }
    return array_map(static function (array $p) use ($variants): array {
        $onSale = sale_active($p);
        return [
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'price' => money(current_price($p)),
            'was' => $onSale ? money((int) $p['price_cents']) : null,
            'image' => $p['cover'] !== null ? upload_url($p['cover']) : null,
            'variants' => $variants[$p['id']] ?? [],
        ];
    }, $products);
}

/* ---------- Carrinho (cookie assinado) ---------- */

/** @return array<int,int> id do tamanho => quantidade */
function cart_read(): array
{
    $raw = $_COOKIE[CART_COOKIE] ?? '';
    [$data, $sig] = array_pad(explode('.', is_string($raw) ? $raw : '', 2), 2, '');
    if ($data === '' || !hash_equals(hash_hmac('sha256', 'carrinho|' . $data, app_secret()), $sig)) {
        return [];
    }
    $items = json_decode((string) base64_decode(strtr($data, '-_', '+/'), true), true);
    if (!is_array($items)) {
        return [];
    }
    $cart = [];
    foreach ($items as $id => $qty) {
        if (ctype_digit((string) $id) && is_int($qty) && $qty > 0) {
            $cart[(int) $id] = min($qty, CART_MAX_QTY);
        }
    }
    return array_slice($cart, 0, CART_MAX_LINES, true);
}

/** Grava o carrinho no cookie e, com sessão de cliente iniciada, também na conta ($account = false: só o cookie). */
function cart_write(array $cart, bool $account = true): void
{
    if ($account && function_exists('customer_save_cart')) {
        customer_save_cart($cart);
    }
    $opts = ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()];
    if (!$cart) {
        setcookie(CART_COOKIE, '', ['expires' => time() - 3600] + $opts);
        $_COOKIE[CART_COOKIE] = '';
        return;
    }
    $data = rtrim(strtr(base64_encode(json_encode($cart, JSON_FORCE_OBJECT)), '+/', '-_'), '=');
    $value = $data . '.' . hash_hmac('sha256', 'carrinho|' . $data, app_secret());
    setcookie(CART_COOKIE, $value, ['expires' => time() + CART_DAYS * 86400] + $opts);
    $_COOKIE[CART_COOKIE] = $value;
}

function is_https_request(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (config()['env'] ?? '') === 'production';
}

/** Número de artigos (para o cabeçalho). Só lê o cookie. */
function cart_count(): int
{
    return array_sum(cart_read());
}

/**
 * Linhas do carrinho com os dados atuais da base de dados. Tira o que já não existe ou deixou de estar visível
 * e limita as quantidades ao stock. Se algo mudou, regrava o cookie e devolve avisos.
 * @return array{lines:list<array>, total:int, notices:list<string>}
 */
function cart_lines(): array
{
    $cart = cart_read();
    $lines = [];
    $notices = [];
    $total = 0;
    if ($cart) {
        $ids = array_keys($cart);
        $st = db()->prepare(
            'SELECT v.id AS variant_id, v.label, v.stock, p.*,
                    (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort_order, id LIMIT 1) AS cover
             FROM product_variants v JOIN products p ON p.id = v.product_id
             WHERE v.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND p.is_active = 1'
        );
        $st->execute($ids);
        $rows = [];
        foreach ($st->fetchAll() as $r) {
            $rows[(int) $r['variant_id']] = $r;
        }
        $clean = [];
        foreach ($cart as $id => $qty) {
            $r = $rows[$id] ?? null;
            if ($r === null) {
                $notices[] = 'Um artigo deixou de estar disponível e foi retirado do carrinho.';
                continue;
            }
            $stock = (int) $r['stock'];
            if ($stock === 0) {
                $notices[] = $r['name'] . ' (' . $r['label'] . ') esgotou e foi retirado do carrinho.';
                continue;
            }
            if ($qty > $stock) {
                $qty = $stock;
                $notices[] = 'Só há ' . $stock . ' de ' . $r['name'] . ' (' . $r['label'] . '): a quantidade foi ajustada.';
            }
            $clean[$id] = $qty;
            $unit = current_price($r);
            $total += $unit * $qty;
            $lines[] = [
                'variant_id' => $id,
                'name' => $r['name'],
                'label' => $r['label'],
                'qty' => $qty,
                'max' => min($stock, CART_MAX_QTY),
                'unit' => $unit,
                'was' => sale_active($r) ? (int) $r['price_cents'] : null,
                'line' => $unit * $qty,
                'image' => $r['cover'] !== null ? upload_url($r['cover']) : null,
            ];
        }
        if ($clean !== $cart) {
            cart_write($clean);
        }
    }
    return ['lines' => $lines, 'total' => $total, 'notices' => array_values(array_unique($notices))];
}

/** O pedido vem do próprio site? (Origin, ou Referer se o browser não enviar Origin) */
function same_site_request(): bool
{
    $host = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    $from = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    return $from !== '' && parse_url($from, PHP_URL_HOST) === $host;
}

/**
 * Altera a quantidade de um tamanho. $add = true soma à que já está; senão, define-a (0 tira do carrinho).
 * @return array{ok:bool, error?:string, count:int}
 */
function cart_change(int $variantId, int $qty, bool $add): array
{
    $cart = cart_read();
    if ($variantId <= 0) {
        return ['ok' => false, 'error' => 'Escolhe um tamanho.', 'count' => array_sum($cart)];
    }
    $st = db()->prepare('SELECT v.stock, p.name, v.label FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.id = ? AND p.is_active = 1');
    $st->execute([$variantId]);
    $row = $st->fetch();
    if ($row === false) {
        return ['ok' => false, 'error' => 'Este artigo já não está disponível.', 'count' => array_sum($cart)];
    }
    $want = $add ? ($cart[$variantId] ?? 0) + max(1, $qty) : max(0, $qty);
    $limit = min((int) $row['stock'], CART_MAX_QTY);
    if ($want > 0 && $limit === 0) {
        return ['ok' => false, 'error' => 'Este tamanho está esgotado.', 'count' => array_sum($cart)];
    }
    $error = null;
    if ($want > $limit) {
        $want = $limit;
        $error = 'Só há ' . $limit . ' deste tamanho' . ($limit === CART_MAX_QTY ? ' por encomenda' : '') . '.';
    }
    if ($want === 0) {
        unset($cart[$variantId]);
    } else {
        if (!isset($cart[$variantId]) && count($cart) >= CART_MAX_LINES) {
            return ['ok' => false, 'error' => 'O carrinho está cheio.', 'count' => array_sum($cart)];
        }
        $cart[$variantId] = $want;
    }
    cart_write($cart);
    return ['ok' => $error === null || $add, 'error' => $error, 'count' => array_sum($cart)];
}
