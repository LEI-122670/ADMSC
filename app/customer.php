<?php
declare(strict_types=1);

/*
 * Contas de cliente (opcionais). Tudo acontece em pop-ups na landing (#conta, #nova-password).
 *
 * - Registo: nome, email, password (o telefone junta-se depois). A conta só fica ativa ao confirmar o email.
 *   O nome e a password escolhidos ficam no próprio link de confirmação e só são aplicados ao clicar: quem criar
 *   uma conta com o email de outra pessoa não fica com acesso a ela.
 * - Entrar: email e password; «Esqueci-me da password» envia um link (1 hora).
 * - Sessão: cookie com um código aleatório (só o SHA-256 fica na base de dados), 30 dias renovados com o uso.
 *   Não usa as sessões do PHP (as do painel têm outras regras). Mudar a password termina as outras sessões.
 * - O carrinho fica também na conta: ao entrar junta-se ao deste dispositivo; ao sair, sai deste dispositivo.
 * - Pedidos que alteram dados só são aceites vindos do próprio site (Origin/Referer); cookies SameSite=Lax.
 * - Mensagens iguais para email inexistente e password errada (não se revela quem tem conta).
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';

const CUSTOMER_COOKIE = 'admsc_cliente';
const CUSTOMER_DAYS = 30;
const CUSTOMER_PW_MIN = 10;
const CUSTOMER_VERIFY_HOURS = 48;
const CUSTOMER_RESET_MINUTES = 60;

/* ---------- Sessão ---------- */

function customer_cookie(string $value, int $expires): void
{
    setcookie(CUSTOMER_COOKIE, $value, ['expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https_request()]);
    $_COOKIE[CUSTOMER_COOKIE] = $value;
}

/** Cliente com sessão iniciada (só contas confirmadas), ou null. */
function current_customer(bool $reload = false): ?array
{
    static $cache = false;
    if ($cache !== false && !$reload) {
        return $cache;
    }
    $cache = null;
    $token = $_COOKIE[CUSTOMER_COOKIE] ?? '';
    if (!is_string($token) || !ctype_xdigit($token) || strlen($token) !== 64) {
        return null;
    }
    $st = db()->prepare(
        'SELECT c.id, c.email, c.name, c.phone, c.cart, s.id AS session_id, s.expires_at
         FROM customer_sessions s JOIN customers c ON c.id = s.customer_id
         WHERE s.token_hash = ? AND s.expires_at > UTC_TIMESTAMP() AND c.email_verified_at IS NOT NULL'
    );
    $st->execute([hash('sha256', $token)]);
    $row = $st->fetch();
    if (!$row) {
        customer_cookie('', time() - 3600);
        return null;
    }
    // renova (no máximo uma vez por dia)
    if (strtotime($row['expires_at'] . ' UTC') - time() < (CUSTOMER_DAYS - 1) * 86400) {
        db()->prepare('UPDATE customer_sessions SET expires_at = UTC_TIMESTAMP() + INTERVAL ? DAY WHERE id = ?')->execute([CUSTOMER_DAYS, $row['session_id']]);
        customer_cookie($token, time() + CUSTOMER_DAYS * 86400);
    }
    return $cache = $row;
}

function customer_start_session(int $customerId): void
{
    $token = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO customer_sessions (customer_id, token_hash, expires_at) VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL ? DAY)')
        ->execute([$customerId, hash('sha256', $token), CUSTOMER_DAYS]);
    db()->prepare('UPDATE customers SET last_login_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$customerId]);
    customer_cookie($token, time() + CUSTOMER_DAYS * 86400);
    if (random_int(1, 20) === 1) {
        db()->exec('DELETE FROM customer_sessions WHERE expires_at < UTC_TIMESTAMP()');
    }
    current_customer(true);
    // carrinho: junta o da conta com o deste dispositivo (fica a maior quantidade de cada tamanho)
    $st = db()->prepare('SELECT cart FROM customers WHERE id = ?');
    $st->execute([$customerId]);
    $saved = json_decode((string) $st->fetchColumn(), true);
    $cart = cart_read();
    if (is_array($saved)) {
        foreach ($saved as $id => $qty) {
            if (ctype_digit((string) $id) && is_int($qty) && $qty > 0) {
                $cart[(int) $id] = max($cart[(int) $id] ?? 0, min($qty, CART_MAX_QTY));
            }
        }
    }
    cart_write(array_slice($cart, 0, CART_MAX_LINES, true));
}

function customer_end_session(): void
{
    $token = $_COOKIE[CUSTOMER_COOKIE] ?? '';
    if (is_string($token) && $token !== '') {
        db()->prepare('DELETE FROM customer_sessions WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
    customer_cookie('', time() - 3600);
    cart_write([], false);                    // o carrinho fica guardado na conta, não neste dispositivo
}

/** Guarda o carrinho na conta (chamado por cart_write). */
function customer_save_cart(array $cart): void
{
    $c = current_customer();
    if ($c !== null) {
        db()->prepare('UPDATE customers SET cart = ? WHERE id = ?')->execute([$cart ? json_encode($cart, JSON_FORCE_OBJECT) : null, $c['id']]);
    }
}

/* ---------- Links por email (confirmar email, nova password) ---------- */

function customer_token(int $customerId, string $purpose, int $minutes, ?array $payload = null): string
{
    // um link novo anula os anteriores do mesmo tipo
    db()->prepare("UPDATE account_tokens SET used_at = UTC_TIMESTAMP() WHERE account_type = 'customer' AND account_id = ? AND purpose = ? AND used_at IS NULL")
        ->execute([$customerId, $purpose]);
    $token = bin2hex(random_bytes(32));
    db()->prepare("INSERT INTO account_tokens (account_type, account_id, purpose, token_hash, expires_at, payload) VALUES ('customer', ?, ?, ?, UTC_TIMESTAMP() + INTERVAL ? MINUTE, ?)")
        ->execute([$customerId, $purpose, hash('sha256', $token), $minutes, $payload !== null ? json_encode($payload) : null]);
    return $token;
}

/** Valida um link (sem o gastar); devolve a linha do token ou null. */
function customer_token_row(string $token, string $purpose): ?array
{
    if (!ctype_xdigit($token) || strlen($token) !== 64) {
        return null;
    }
    $st = db()->prepare("SELECT * FROM account_tokens WHERE token_hash = ? AND purpose = ? AND account_type = 'customer' AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()");
    $st->execute([hash('sha256', $token), $purpose]);
    return $st->fetch() ?: null;
}

function customer_link(string $path, string $token): string
{
    return rtrim((string) (config()['base_url'] ?? ''), '/') . $path . '?codigo=' . $token;
}

function customer_mail(string $to, string $subject, string $body): bool
{
    $c = require __DIR__ . '/content.php';
    return send_mail(['to' => $to, 'subject' => $subject, 'body' => $body . "\n\n" . $c['nome'] . "\n" . $c['email'] . "\n"]);
}

/* ---------- Ações (cada uma devolve ['ok' => bool, 'errors' => [...], 'message' => ?string]) ---------- */

function customer_post(string $key, int $max): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim(mb_scrub($v, 'UTF-8')), 0, $max) : '';
}

function customer_password_problem(string $password): ?string
{
    if (mb_strlen($password) < CUSTOMER_PW_MIN) {
        return 'A password tem de ter pelo menos ' . CUSTOMER_PW_MIN . ' caracteres.';
    }
    if (strlen($password) > 72) {
        return 'A password não pode ter mais de 72 caracteres.';
    }
    return null;
}

function customer_result(bool $ok, array $errors = [], ?string $message = null): array
{
    return ['ok' => $ok, 'errors' => $errors, 'message' => $message];
}

const CUSTOMER_NO_MAIL = 'Não é possível criar contas nem recuperar passwords neste momento. Tenta mais tarde.';

function customer_register(): array
{
    $name = preg_replace('/\s+/u', ' ', customer_post('nome', 120));
    $email = mb_strtolower(customer_post('email', 255));
    $password = (string) ($_POST['password'] ?? '');
    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['nome'] = 'Escreve o teu nome.';
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Escreve um email válido.';
    }
    if (($p = customer_password_problem($password)) !== null) {
        $errors['password'] = $p;
    }
    if (!isset($_POST['privacidade'])) {
        $errors['privacidade'] = 'Para criar conta, tens de aceitar a política de privacidade.';
    }
    if ($errors) {
        return customer_result(false, $errors);
    }
    if (mail_settings() === null) {
        return customer_result(false, ['_form' => CUSTOMER_NO_MAIL]);
    }
    $ip = 'ip:' . substr(hash('sha256', client_ip()), 0, 32);
    if (rate_limited('customer_register', $ip, 5, 3600) || rate_limited('customer_register', $email, 3, 3600)) {
        return customer_result(false, ['_form' => 'Foram feitos demasiados pedidos. Tenta daqui a uma hora.']);
    }
    rate_record('customer_register', $ip, false);
    rate_record('customer_register', $email, false);

    $done = 'Enviámos um email para ' . $email . '. Abre o link para confirmar a conta (válido durante ' . CUSTOMER_VERIFY_HOURS . ' horas).';
    $st = db()->prepare('SELECT id, email_verified_at FROM customers WHERE email = ?');
    $st->execute([$email]);
    $existing = $st->fetch();
    if ($existing && $existing['email_verified_at'] !== null) {
        // já tem conta: avisa por email (a resposta no site é a mesma, para não revelar quem tem conta)
        customer_mail($email, 'Já tens conta na ADMSC', "Olá,\n\nAlguém (talvez tu) tentou criar uma conta na loja da ADMSC com este email, mas já existe uma conta com ele.\n\nSe te esqueceste da password, usa «Esqueci-me da password» ao entrar.\nSe não foste tu, podes ignorar este email.");
        return customer_result(true, [], $done);
    }
    if ($existing) {
        $id = (int) $existing['id'];
    } else {
        // conta por confirmar: password aleatória (inutilizável) até se abrir o link
        db()->prepare('INSERT INTO customers (email, name, password_hash, privacy_accepted_at) VALUES (?, ?, ?, UTC_TIMESTAMP())')
            ->execute([$email, $name, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $id = (int) db()->lastInsertId();
    }
    $token = customer_token($id, 'email_verify', CUSTOMER_VERIFY_HOURS * 60, ['name' => $name, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    $sent = customer_mail($email, 'Confirma a tua conta na ADMSC', "Olá,\n\nPara ativar a tua conta na loja da ADMSC, abre este link (válido durante " . CUSTOMER_VERIFY_HOURS . " horas):\n\n" . customer_link('/conta/confirmar', $token) . "\n\nSe não foste tu a criar esta conta, ignora este email: a conta não fica ativa.");
    return $sent ? customer_result(true, [], $done) : customer_result(false, ['_form' => 'Não foi possível enviar o email de confirmação. Tenta mais tarde.']);
}

/** Link de confirmação: ativa a conta com os dados do registo e inicia sessão. */
function customer_confirm(string $token): bool
{
    $row = customer_token_row($token, 'email_verify');
    $data = $row ? json_decode((string) $row['payload'], true) : null;
    if (!$row || !is_array($data) || empty($data['hash'])) {
        return false;
    }
    db()->prepare('UPDATE account_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$row['id']]);
    db()->prepare('UPDATE customers SET name = ?, password_hash = ?, email_verified_at = UTC_TIMESTAMP(), privacy_accepted_at = UTC_TIMESTAMP() WHERE id = ?')
        ->execute([$data['name'], $data['hash'], $row['account_id']]);
    db()->prepare('DELETE FROM customer_sessions WHERE customer_id = ?')->execute([$row['account_id']]);
    customer_start_session((int) $row['account_id']);
    return true;
}

function customer_login(): array
{
    $email = mb_strtolower(customer_post('email', 255));
    $password = (string) ($_POST['password'] ?? '');
    $ip = client_ip();
    if (rate_limited('customer_login', $email, LOGIN_MAX_PER_EMAIL, LOGIN_WINDOW_SECONDS)
        || rate_limited('customer_login_ip', $ip, LOGIN_MAX_PER_IP, LOGIN_WINDOW_SECONDS)) {
        return customer_result(false, ['_form' => 'Demasiadas tentativas falhadas. Tenta daqui a 15 minutos.']);
    }
    $st = db()->prepare('SELECT id, password_hash, email_verified_at FROM customers WHERE email = ?');
    $st->execute([$email]);
    $c = $st->fetch();
    $valid = password_verify($password, $c['password_hash'] ?? DUMMY_PASSWORD_HASH);
    if (!$c || !$valid || $c['email_verified_at'] === null) {
        rate_record('customer_login', $email, false);
        rate_record('customer_login_ip', $ip, false);
        return customer_result(false, ['_form' => 'Email ou password incorretos. Se acabaste de criar conta, confirma primeiro o email.']);
    }
    if (password_needs_rehash($c['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $c['id']]);
    }
    db()->prepare("DELETE FROM rate_limits WHERE scope = 'customer_login' AND identifier = ?")->execute([$email]);
    customer_start_session((int) $c['id']);
    return customer_result(true);
}

function customer_recover(): array
{
    $email = mb_strtolower(customer_post('email', 255));
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return customer_result(false, ['email' => 'Escreve um email válido.']);
    }
    if (mail_settings() === null) {
        return customer_result(false, ['_form' => CUSTOMER_NO_MAIL]);
    }
    $ip = 'ip:' . substr(hash('sha256', client_ip()), 0, 32);
    if (rate_limited('customer_recover', $ip, 10, 3600) || rate_limited('customer_recover', $email, 3, 3600)) {
        return customer_result(false, ['_form' => 'Foram feitos demasiados pedidos. Tenta daqui a uma hora.']);
    }
    rate_record('customer_recover', $ip, false);
    rate_record('customer_recover', $email, false);
    $st = db()->prepare('SELECT id FROM customers WHERE email = ? AND email_verified_at IS NOT NULL');
    $st->execute([$email]);
    $id = $st->fetchColumn();
    if ($id !== false) {
        $token = customer_token((int) $id, 'password_reset', CUSTOMER_RESET_MINUTES);
        customer_mail($email, 'Nova password na ADMSC', "Olá,\n\nPara escolheres uma nova password, abre este link (válido durante " . CUSTOMER_RESET_MINUTES . " minutos):\n\n" . customer_link('/conta/nova-password', $token) . "\n\nSe não pediste uma nova password, ignora este email: a tua password não muda.");
    }
    return customer_result(true, [], 'Se houver uma conta com ' . $email . ', vais receber um email com um link para escolher uma nova password.');
}

function customer_reset(): array
{
    $row = customer_token_row(customer_post('codigo', 64), 'password_reset');
    if ($row === null) {
        return customer_result(false, ['_form' => 'Este link já não é válido. Pede outro em «Esqueci-me da password».']);
    }
    $password = (string) ($_POST['password'] ?? '');
    if (($p = customer_password_problem($password)) !== null) {
        return customer_result(false, ['password' => $p]);
    }
    db()->prepare('UPDATE account_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$row['id']]);
    db()->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['account_id']]);
    db()->prepare('DELETE FROM customer_sessions WHERE customer_id = ?')->execute([$row['account_id']]);   // termina as outras sessões
    customer_start_session((int) $row['account_id']);
    return customer_result(true, [], 'Password alterada. Já tens a sessão iniciada.');
}

function customer_update(array $c): array
{
    $name = preg_replace('/\s+/u', ' ', customer_post('nome', 120));
    $phone = customer_post('telefone', 40);
    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['nome'] = 'Escreve o teu nome.';
    }
    if ($phone !== '') {
        $digits = preg_replace('/\D/', '', $phone);
        if (preg_match('/^[0-9 +().-]+$/', $phone) !== 1 || strlen($digits) < 9 || strlen($digits) > 15) {
            $errors['telefone'] = 'O telefone não parece válido.';
        }
    }
    if ($errors) {
        return customer_result(false, $errors);
    }
    db()->prepare('UPDATE customers SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone ?: null, $c['id']]);
    return customer_result(true, [], 'Dados guardados.');
}

function customer_change_password(array $c): array
{
    $st = db()->prepare('SELECT password_hash FROM customers WHERE id = ?');
    $st->execute([$c['id']]);
    if (!password_verify((string) ($_POST['atual'] ?? ''), (string) $st->fetchColumn())) {
        return customer_result(false, ['atual' => 'A password atual está incorreta.']);
    }
    $new = (string) ($_POST['password'] ?? '');
    if (($p = customer_password_problem($new)) !== null) {
        return customer_result(false, ['password' => $p]);
    }
    db()->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $c['id']]);
    db()->prepare('DELETE FROM customer_sessions WHERE customer_id = ? AND id <> ?')->execute([$c['id'], $c['session_id']]);
    return customer_result(true, [], 'Password alterada. As sessões noutros dispositivos foram terminadas.');
}

function customer_delete(array $c): array
{
    $st = db()->prepare('SELECT password_hash FROM customers WHERE id = ?');
    $st->execute([$c['id']]);
    if (!password_verify((string) ($_POST['password'] ?? ''), (string) $st->fetchColumn())) {
        return customer_result(false, ['apagar_password' => 'A password está incorreta.']);
    }
    // Quando houver encomendas, estas terão de ser guardadas pelo prazo legal (sem a conta).
    db()->prepare("DELETE FROM account_tokens WHERE account_type = 'customer' AND account_id = ?")->execute([$c['id']]);
    db()->prepare('DELETE FROM customers WHERE id = ?')->execute([$c['id']]);   // apaga também as sessões
    customer_cookie('', time() - 3600);
    cart_write([], false);
    return customer_result(true, [], 'A tua conta foi apagada.');
}
