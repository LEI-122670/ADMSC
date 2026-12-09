<?php
declare(strict_types=1);

/*
 * Encomendas da loja. Pagamento só por transferência bancária; levantamento na academia (sem envios).
 *
 * 1. Finalizar compra (pop-up do carrinho): nome, email, telefone, observações e aceitação dos termos.
 *    A encomenda fica «a aguardar pagamento» e o stock fica reservado (descontado) logo nesse momento.
 * 2. O cliente recebe (no ecrã e por email) o titular, o IBAN, o valor e o número da encomenda para pôr no
 *    descritivo da transferência. Tem 5 dias úteis para pagar.
 * 3. Envia o comprovativo no pop-up da encomenda (link do email, ou área de cliente). O ficheiro fica fora de
 *    public_html e só se vê no painel. A gestão recebe um email com o comprovativo em anexo.
 * 4. No painel, a direção confirma o pagamento, marca «pronta para levantar» (o cliente recebe um email com a
 *    morada da academia) e, por fim, «levantada».
 * 5. Sem pagamento no prazo, a encomenda é cancelada e o stock volta. Esta verificação corre quando alguém abre o
 *    site ou o painel (não é precisa uma tarefa agendada).
 *
 * O link da encomenda leva um código aleatório; na base de dados fica só o SHA-256 (como nos links das contas).
 * Se o email não estiver configurado, tudo funciona na mesma: os avisos só não são enviados.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/uploads.php';

const ORDER_PAY_BUSINESS_DAYS = 5;
const ORDER_NEW_PROOF_BUSINESS_DAYS = 2;     // prazo mínimo quando se pede outro comprovativo
const ORDER_MAX_PER_IP_HOUR = 5;
const PROOF_MAX_BYTES = 8 * 1024 * 1024;
const PROOF_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];

const ORDER_STATUS = [
    'awaiting_payment' => 'A aguardar pagamento',
    'proof_received' => 'Comprovativo recebido',
    'paid' => 'Paga',
    'ready' => 'Pronta para levantar',
    'collected' => 'Levantada',
    'cancelled' => 'Cancelada',
];

/* ---------- Definições (painel → Encomendas → Pagamento e levantamento) ---------- */

function settings_all(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT name, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache;
}

function settings_save(array $values): void
{
    $st = db()->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
    foreach ($values as $name => $value) {
        $st->execute([$name, $value]);
    }
}

/** Dados do pagamento e do levantamento, com os valores por omissão. */
function shop_settings(): array
{
    $c = require __DIR__ . '/content.php';
    $s = settings_all();
    return [
        'holder' => ($s['pay_holder'] ?? '') ?: $c['nome'],
        'iban' => $s['pay_iban'] ?? '',
        'notify_email' => ($s['notify_email'] ?? '') ?: ((config()['mail']['to'] ?? '') ?: $c['email']),
        'pickup' => $s['pickup_info'] ?? '',
        'address' => $c['morada1'] . ', ' . $c['morada2'],
    ];
}

/** A loja só aceita encomendas depois de o IBAN estar preenchido no painel. */
function checkout_open(): bool
{
    return iban_valid(shop_settings()['iban']);
}

function iban_clean(string $iban): string
{
    return strtoupper((string) preg_replace('/[\s.-]+/', '', $iban));
}

/** IBAN válido (formato e dígitos de controlo, ISO 13616). */
function iban_valid(string $iban): bool
{
    $iban = iban_clean($iban);
    if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban) !== 1 || (str_starts_with($iban, 'PT') && strlen($iban) !== 25)) {
        return false;
    }
    $digits = '';
    foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $ch) {
        $digits .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
    }
    $rest = 0;
    foreach (str_split($digits, 7) as $part) {
        $rest = (int) ($rest . $part) % 97;
    }
    return $rest === 1;
}

/** "PT50000201231234567890154" → "PT50 0002 0123 1234 5678 9015 4" */
function iban_format(string $iban): string
{
    return trim(chunk_split(iban_clean($iban), 4, ' '));
}

/* ---------- Prazo de pagamento (dias úteis) ---------- */

/** Feriados nacionais de Portugal num ano (Y-m-d). */
function pt_holidays(int $year): array
{
    // Domingo de Páscoa (algoritmo de Meeus/Jones/Butcher, calendário gregoriano)
    $a = $year % 19;
    $b = intdiv($year, 100);
    $c = $year % 100;
    $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
    $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $month = intdiv($h + $l - 7 * $m + 114, 31);
    $day = ($h + $l - 7 * $m + 114) % 31 + 1;
    $easter = new DateTimeImmutable(sprintf('%d-%02d-%02d', $year, $month, $day));
    $fixed = ['01-01', '04-25', '05-01', '06-10', '08-15', '10-05', '11-01', '12-01', '12-08', '12-25'];
    $list = array_map(static fn (string $d) => "$year-$d", $fixed);
    $list[] = $easter->modify('-2 days')->format('Y-m-d');     // Sexta-feira Santa
    $list[] = $easter->format('Y-m-d');                        // Páscoa
    $list[] = $easter->modify('+60 days')->format('Y-m-d');    // Corpo de Deus
    return $list;
}

/** Fim (23:59:59, hora de Portugal) do N.º dia útil a seguir a $from. */
function business_deadline(DateTimeImmutable $from, int $days): DateTimeImmutable
{
    $d = $from->setTimezone(new DateTimeZone('Europe/Lisbon'))->setTime(0, 0);
    while ($days > 0) {
        $d = $d->modify('+1 day');
        if ((int) $d->format('N') <= 5 && !in_array($d->format('Y-m-d'), pt_holidays((int) $d->format('Y')), true)) {
            $days--;
        }
    }
    return $d->setTime(23, 59, 59);
}

/** DateTime → texto UTC para a base de dados. */
function to_utc(DateTimeImmutable $d): string
{
    return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/* ---------- Leitura ---------- */

function order_ref(int|string $id): string
{
    return 'ADMSC-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function order_items(int $orderId): array
{
    $st = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $st->execute([$orderId]);
    return $st->fetchAll();
}

function order_find(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * Encomenda a mostrar no pop-up #encomenda: pelo código do link, ou pelo número quando é do cliente com sessão.
 */
function order_for_view(string $key, ?array $customer): ?array
{
    if (ctype_xdigit($key) && strlen($key) === 64) {
        $st = db()->prepare('SELECT * FROM orders WHERE access_hash = ?');
        $st->execute([hash('sha256', $key)]);
        $order = $st->fetch() ?: null;
    } elseif (ctype_digit($key) && $customer !== null) {
        $st = db()->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
        $st->execute([(int) $key, $customer['id']]);
        $order = $st->fetch() ?: null;
    } else {
        return null;
    }
    if ($order === null) {
        return null;
    }
    $order['items'] = order_items((int) $order['id']);
    $order['key'] = $key;
    return $order;
}

function orders_for_customer(int $customerId): array
{
    $st = db()->prepare('SELECT id, status, total_cents, created_at FROM orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
    $st->execute([$customerId]);
    return $st->fetchAll();
}

function order_link(string $key): string
{
    return rtrim((string) (config()['base_url'] ?? ''), '/') . '/?encomenda=' . $key . '#encomenda';
}

/** "até sexta-feira, 12 de dezembro de 2026" */
function order_deadline_text(string $utc): string
{
    $days = ['segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado', 'domingo'];
    $d = utc_to_local($utc);
    return $days[(int) $d->format('N') - 1] . ', ' . date_long($d);
}

/* ---------- Finalizar compra ---------- */

function order_post(string $key, int $max): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim(mb_scrub($v, 'UTF-8')), 0, $max) : '';
}

/**
 * Cria a encomenda a partir do carrinho.
 * @return array{ok:bool, errors:array<string,string>, message:?string, go?:string}
 */
function order_create(?array $customer): array
{
    $fail = static fn (array $errors) => ['ok' => false, 'errors' => $errors, 'message' => null];
    if (order_post('website', 200) !== '') {                       // campo-armadilha para robôs
        return $fail(['_form' => 'O pedido não é válido. Recarrega a página e tenta outra vez.']);
    }
    if (!checkout_open()) {
        return $fail(['_form' => 'A finalização da compra ainda não está disponível. Tenta mais tarde.']);
    }
    $v = [
        'nome' => (string) preg_replace('/\s+/u', ' ', order_post('nome', 120)),
        'email' => mb_strtolower(order_post('email', 255)),
        'telefone' => order_post('telefone', 40),
        'notas' => str_replace("\r\n", "\n", order_post('notas', 600)),
    ];
    $errors = [];
    if (mb_strlen($v['nome']) < 2 || mb_strlen($v['nome']) > 100) {
        $errors['nome'] = 'Escreve o teu nome.';
    }
    if (filter_var($v['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Escreve um email válido.';
    }
    $digits = preg_replace('/\D/', '', $v['telefone']);
    if (preg_match('/^[0-9 +().-]+$/', $v['telefone']) !== 1 || strlen($digits) < 9 || strlen($digits) > 15) {
        $errors['telefone'] = 'Escreve um telefone válido (para combinarmos o levantamento).';
    }
    if (mb_strlen($v['notas']) > 500) {
        $errors['notas'] = 'As observações são demasiado longas (máximo de 500 caracteres).';
    }
    if (!isset($_POST['termos'])) {
        $errors['termos'] = 'Para encomendar, tens de aceitar as condições.';
    }
    if ($errors) {
        return $fail($errors);
    }

    $ip = 'ip:' . substr(hash('sha256', client_ip()), 0, 32);
    if (rate_limited('order', $ip, ORDER_MAX_PER_IP_HOUR, 3600)) {
        return $fail(['_form' => 'Foram feitas demasiadas encomendas a partir desta ligação. Tenta daqui a uma hora.']);
    }

    $cart = cart_read();
    if (!$cart) {
        return $fail(['_form' => 'O carrinho está vazio.']);
    }
    $pay = shop_settings();
    $token = bin2hex(random_bytes(32));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // bloqueia os tamanhos até ao fim, para duas encomendas ao mesmo tempo não venderem o mesmo artigo
        $ids = array_keys($cart);
        $st = $pdo->prepare(
            'SELECT v.id AS variant_id, v.label, v.stock, p.*
             FROM product_variants v JOIN products p ON p.id = v.product_id
             WHERE v.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND p.is_active = 1
             ORDER BY v.id FOR UPDATE'
        );
        $st->execute($ids);
        $rows = [];
        foreach ($st->fetchAll() as $r) {
            $rows[(int) $r['variant_id']] = $r;
        }
        $lines = [];
        $total = 0;
        foreach ($cart as $id => $qty) {
            $r = $rows[$id] ?? null;
            if ($r === null || (int) $r['stock'] < $qty) {
                $pdo->rollBack();
                cart_lines();                                       // acerta o carrinho e mostra o aviso
                $what = $r === null ? 'Um artigo do carrinho deixou de estar disponível' : 'Já não há ' . $qty . ' de ' . $r['name'] . ' (' . $r['label'] . ')';
                return $fail(['_form' => $what . '. Revê o carrinho e volta a finalizar.']) + ['refresh' => true];
            }
            $unit = current_price($r);
            $total += $unit * $qty;
            $lines[] = [$id, $r['name'], $r['label'], $unit, $qty];
        }
        $payBy = business_deadline(new DateTimeImmutable('now'), ORDER_PAY_BUSINESS_DAYS);
        $pdo->prepare(
            'INSERT INTO orders (customer_id, access_hash, name, email, phone, notes, total_cents, pay_holder, pay_iban, pay_by, consent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
        )->execute([$customer['id'] ?? null, hash('sha256', $token), $v['nome'], $v['email'], $v['telefone'], $v['notas'] ?: null, $total, $pay['holder'], iban_clean($pay['iban']), to_utc($payBy)]);
        $orderId = (int) $pdo->lastInsertId();
        $item = $pdo->prepare('INSERT INTO order_items (order_id, variant_id, product_name, variant_label, unit_cents, qty) VALUES (?, ?, ?, ?, ?, ?)');
        $stock = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ?');
        foreach ($lines as [$variantId, $name, $label, $unit, $qty]) {
            $item->execute([$orderId, $variantId, $name, $label, $unit, $qty]);
            $stock->execute([$qty, $variantId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    rate_record('order', $ip, false);
    cart_write([]);

    $order = order_find($orderId);
    order_mail_created($order, $token);
    return ['ok' => true, 'errors' => [], 'message' => 'Encomenda feita.', 'go' => '/?encomenda=' . $token . '#encomenda'];
}

/* ---------- Comprovativo ---------- */

function storage_path(string $relative): string
{
    return dirname(__DIR__) . '/storage/' . $relative;
}

/** Valida e guarda o comprovativo; devolve [caminho relativo, nome original] ou a mensagem de erro. */
function proof_store(array|null $file): array|string
{
    if (!is_array($file) || !isset($file['error']) || is_array($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Escolhe o ficheiro do comprovativo.';
    }
    if (in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) $file['size'] > PROOF_MAX_BYTES) {
        return 'O ficheiro é demasiado grande (máximo 8 MB).';
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Não foi possível receber o ficheiro. Tenta outra vez.';
    }
    $tmp = $file['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset(PROOF_TYPES[$mime])) {
        return 'O comprovativo tem de ser um PDF ou uma imagem (JPG, PNG ou WebP).';
    }
    if ($mime === 'application/pdf') {
        if (file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
            return 'O PDF não parece válido.';
        }
    } else {
        $size = @getimagesize($tmp);
        if ($size === false || $size[0] < 1 || $size[0] * $size[1] > 50_000_000) {
            return 'A imagem não parece válida.';
        }
    }
    $folder = storage_path('comprovativos');
    if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) {
        throw new RuntimeException('Não foi possível criar a pasta dos comprovativos.');
    }
    $relative = 'comprovativos/' . bin2hex(random_bytes(16)) . '.' . PROOF_TYPES[$mime];
    // as imagens são gravadas de novo (sem metadados); os PDF ficam como vieram
    $saved = $mime !== 'application/pdf' && reencode_image($tmp, $mime, storage_path($relative));
    if (!$saved && !move_uploaded_file($tmp, storage_path($relative))) {
        throw new RuntimeException('Não foi possível guardar o comprovativo.');
    }
    $name = mb_substr((string) preg_replace('/[^\p{L}\p{N} ._()-]+/u', '_', basename((string) $file['name'])), 0, 150) ?: 'comprovativo';
    return [$relative, $name];
}

function proof_delete(?string $relative): void
{
    if ($relative !== null && preg_match('~^comprovativos/[a-f0-9]{32}\.(jpg|png|webp|pdf)$~', $relative) === 1) {
        @unlink(storage_path($relative));
    }
}

/** Recebe o comprovativo de uma encomenda (pelo código do link, ou pelo número com a sessão do cliente). */
function order_upload_proof(string $key, ?array $customer): array
{
    $order = order_for_view($key, $customer);
    if ($order === null) {
        return ['ok' => false, 'errors' => ['_form' => 'Não encontrámos esta encomenda. Abre outra vez o link do email.'], 'message' => null];
    }
    if (!in_array($order['status'], ['awaiting_payment', 'proof_received'], true)) {
        return ['ok' => false, 'errors' => ['_form' => 'Esta encomenda já não precisa de comprovativo.'], 'message' => null];
    }
    $ip = 'ip:' . substr(hash('sha256', client_ip()), 0, 32);
    if (rate_limited('order_proof', $ip, 10, 3600)) {
        return ['ok' => false, 'errors' => ['_form' => 'Foram enviados demasiados ficheiros. Tenta daqui a uma hora.'], 'message' => null];
    }
    rate_record('order_proof', $ip, false);
    $stored = proof_store($_FILES['comprovativo'] ?? null);
    if (is_string($stored)) {
        return ['ok' => false, 'errors' => ['comprovativo' => $stored], 'message' => null];
    }
    [$path, $name] = $stored;
    db()->prepare("UPDATE orders SET proof_path = ?, proof_name = ?, proof_at = UTC_TIMESTAMP(), status = 'proof_received' WHERE id = ?")
        ->execute([$path, $name, $order['id']]);
    proof_delete($order['proof_path']);                    // um comprovativo novo substitui o anterior
    $order = order_find((int) $order['id']);
    order_mail_proof($order);
    return ['ok' => true, 'errors' => [], 'message' => 'Comprovativo enviado. Vamos confirmar o pagamento e avisamos-te por email.', 'go' => '/?encomenda=' . $key . '#encomenda'];
}

/* ---------- Mudanças de estado (painel) ---------- */

/** Devolve o stock dos artigos de uma encomenda (dentro de uma transação). */
function order_restock(int $orderId): void
{
    db()->prepare('UPDATE product_variants v JOIN order_items i ON i.variant_id = v.id SET v.stock = v.stock + i.qty WHERE i.order_id = ?')
        ->execute([$orderId]);
}

/**
 * Aplica uma ação do painel. Devolve a mensagem para o painel, ou lança DomainException se não for permitida.
 * Ações: pago, novo-comprovativo, pronta, levantada, cancelar.
 */
function order_apply(array $order, string $action, string $note): string
{
    $id = (int) $order['id'];
    $s = $order['status'];
    $allowed = [
        'pago' => ['awaiting_payment', 'proof_received'],
        'novo-comprovativo' => ['proof_received'],
        'pronta' => ['paid'],
        'levantada' => ['paid', 'ready'],
        'cancelar' => ['awaiting_payment', 'proof_received', 'paid', 'ready'],
    ];
    if (!in_array($s, $allowed[$action] ?? [], true)) {
        throw new DomainException('Esta ação já não se aplica a esta encomenda (estado: ' . ORDER_STATUS[$s] . ').');
    }
    $pdo = db();
    $told = mail_settings() !== null ? ' O cliente foi avisado por email.' : ' O email do site não está configurado: o cliente não foi avisado.';
    switch ($action) {
        case 'pago':
            $pdo->prepare("UPDATE orders SET status = 'paid', paid_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$id]);
            order_mail_customer($order, 'Pagamento confirmado — encomenda ' . order_ref($id),
                "Confirmámos o pagamento da tua encomenda " . order_ref($id) . ". Obrigado!\n\nVamos prepará-la e avisamos-te por email quando estiver pronta para levantar na academia.");
            return 'Pagamento confirmado.' . $told;
        case 'novo-comprovativo':
            $payBy = max(strtotime($order['pay_by'] . ' UTC'), business_deadline(new DateTimeImmutable('now'), ORDER_NEW_PROOF_BUSINESS_DAYS)->getTimestamp());
            $pdo->prepare("UPDATE orders SET status = 'awaiting_payment', pay_by = ? WHERE id = ?")->execute([gmdate('Y-m-d H:i:s', $payBy), $id]);
            order_mail_customer($order, 'Precisamos de outro comprovativo — encomenda ' . order_ref($id),
                "Não conseguimos confirmar o pagamento da tua encomenda " . order_ref($id) . " com o comprovativo que enviaste."
                . ($note !== '' ? "\n\nMotivo: $note" : '')
                . "\n\nPor favor, envia outro comprovativo até " . order_deadline_text(gmdate('Y-m-d H:i:s', $payBy)) . ", no link da encomenda (no email que recebeste quando encomendaste) ou na tua conta no site.");
            return 'A encomenda volta a aguardar pagamento.' . $told;
        case 'pronta':
            $pdo->prepare("UPDATE orders SET status = 'ready', ready_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$id]);
            $pay = shop_settings();
            order_mail_customer($order, 'A tua encomenda está pronta para levantar — ' . order_ref($id),
                "A tua encomenda " . order_ref($id) . " está pronta e podes levantá-la na academia:\n\n" . $pay['address']
                . ($pay['pickup'] !== '' ? "\n\n" . $pay['pickup'] : '')
                . ($note !== '' ? "\n\n$note" : '')
                . "\n\nAo levantar, indica o número da encomenda (" . order_ref($id) . ").\n\nArtigos:\n" . order_items_text($id));
            return 'Encomenda marcada como pronta para levantar.' . $told;
        case 'levantada':
            $pdo->prepare("UPDATE orders SET status = 'collected', collected_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$id]);
            return 'Encomenda marcada como levantada.';
        case 'cancelar':
            order_cancel($order, $note !== '' ? $note : 'Cancelada pela associação.');
            return 'Encomenda cancelada. Os artigos voltaram ao stock.' . $told . (in_array($s, ['paid', 'ready'], true) ? ' Atenção: esta encomenda estava paga, o reembolso tem de ser feito por transferência.' : '');
    }
    throw new DomainException('Ação desconhecida.');
}

/** Cancela a encomenda, devolve o stock e avisa o cliente. */
function order_cancel(array $order, string $reason): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("UPDATE orders SET status = 'cancelled', cancelled_at = UTC_TIMESTAMP(), cancel_reason = ? WHERE id = ? AND status <> 'cancelled' AND status <> 'collected'");
        $st->execute([mb_substr($reason, 0, 255), $order['id']]);
        if ($st->rowCount() === 1) {                        // só devolve o stock uma vez
            order_restock((int) $order['id']);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    order_mail_customer($order, 'Encomenda cancelada — ' . order_ref($order['id']),
        "A tua encomenda " . order_ref($order['id']) . " foi cancelada.\n\nMotivo: $reason\n\nSe já fizeste a transferência, responde a este email para tratarmos do reembolso.");
}

/** Cancela as encomendas por pagar cujo prazo já passou (sem comprovativo). */
function orders_expire(): void
{
    $rows = db()->query("SELECT * FROM orders WHERE status = 'awaiting_payment' AND pay_by < UTC_TIMESTAMP() LIMIT 20")->fetchAll();
    foreach ($rows as $order) {
        order_cancel($order, 'O prazo de pagamento (' . ORDER_PAY_BUSINESS_DAYS . ' dias úteis) terminou sem recebermos o pagamento.');
    }
}

/* ---------- Emails ---------- */

function order_items_text(int $orderId): string
{
    $out = '';
    foreach (order_items($orderId) as $i) {
        $out .= '- ' . $i['qty'] . ' × ' . $i['product_name'] . ' (' . $i['variant_label'] . '), ' . money((int) $i['unit_cents'] * (int) $i['qty']) . "\n";
    }
    return rtrim($out);
}

function order_payment_text(array $order): string
{
    return "Titular: {$order['pay_holder']}\n"
        . 'IBAN: ' . iban_format($order['pay_iban']) . "\n"
        . 'Valor: ' . money((int) $order['total_cents']) . "\n"
        . 'Descritivo da transferência: ' . order_ref($order['id']) . "\n"
        . 'Prazo: até ' . order_deadline_text($order['pay_by']);
}

function order_mail_customer(array $order, string $subject, string $text): void
{
    $c = require __DIR__ . '/content.php';
    send_mail([
        'to' => $order['email'],
        'subject' => $subject,
        'body' => 'Olá ' . strtok($order['name'], ' ') . ",\n\n" . $text . "\n\n" . $c['nome'] . "\n" . $c['morada1'] . ', ' . $c['morada2'] . "\n" . $c['email'] . "\n",
        'reply_to' => shop_settings()['notify_email'],
    ]);
}

function order_mail_created(array $order, string $token): void
{
    $ref = order_ref($order['id']);
    order_mail_customer($order, 'Encomenda ' . $ref . ' — dados para pagamento',
        "Recebemos a tua encomenda $ref:\n\n" . order_items_text((int) $order['id']) . "\n\nTotal: " . money((int) $order['total_cents'])
        . "\n\nPara a concluir, faz uma transferência bancária com estes dados:\n\n" . order_payment_text($order)
        . "\n\nDepois de pagares, envia o comprovativo aqui:\n" . order_link($token)
        . "\n\nSe o pagamento não chegar dentro do prazo, a encomenda é cancelada.\n\nA encomenda é levantada na academia: avisamos-te por email quando estiver pronta.");
    $admin = rtrim((string) (config()['base_url'] ?? ''), '/') . '/admin/encomendas/' . $order['id'];
    send_mail([
        'to' => shop_settings()['notify_email'],
        'subject' => 'Nova encomenda ' . $ref . ' (' . money((int) $order['total_cents']) . ') — aguarda pagamento',
        'body' => "Nova encomenda feita no site.\n\nCliente: {$order['name']}\nEmail: {$order['email']}\nTelefone: {$order['phone']}\n\n"
            . order_items_text((int) $order['id']) . "\n\nTotal: " . money((int) $order['total_cents'])
            . ($order['notes'] ? "\n\nObservações:\n{$order['notes']}" : '')
            . "\n\nAguarda pagamento até " . order_deadline_text($order['pay_by']) . ".\nNo painel: $admin\n",
        'reply_to' => $order['email'],
        'reply_name' => $order['name'],
    ]);
}

/** Comprovativo recebido: aviso à gestão (com o ficheiro em anexo) e ao cliente. */
function order_mail_proof(array $order): void
{
    $ref = order_ref($order['id']);
    $admin = rtrim((string) (config()['base_url'] ?? ''), '/') . '/admin/encomendas/' . $order['id'];
    send_mail([
        'to' => shop_settings()['notify_email'],
        'subject' => 'Comprovativo de pagamento recebido — ' . $ref . ' (' . money((int) $order['total_cents']) . ')',
        'body' => "O cliente enviou o comprovativo de pagamento da encomenda $ref (em anexo).\n\n"
            . "Cliente: {$order['name']}\nEmail: {$order['email']}\nTelefone: {$order['phone']}\n"
            . 'Valor a receber: ' . money((int) $order['total_cents']) . "\nDescritivo esperado: $ref\n\n"
            . order_items_text((int) $order['id'])
            . "\n\nDepois de confirmares que a transferência entrou na conta, confirma o pagamento no painel:\n$admin\n",
        'reply_to' => $order['email'],
        'reply_name' => $order['name'],
        'attachments' => [[storage_path($order['proof_path']), $order['proof_name'] ?: 'comprovativo']],
    ]);
    order_mail_customer($order, 'Recebemos o teu comprovativo — ' . $ref,
        "Recebemos o comprovativo de pagamento da encomenda $ref. Vamos confirmar a transferência e avisamos-te por email.");
}
