<?php
declare(strict_types=1);

/*
 * Formulário de contacto (página inicial, secção «Vem treinar connosco»).
 *
 * Cada mensagem fica guardada (painel → Mensagens) e é enviada por email à associação, com resposta automática
 * curta a quem a enviou. Proteções:
 *  - token assinado no formulário (o site público não usa sessões): impede envios de outros sites e envios
 *    automáticos feitos em menos de 3 segundos;
 *  - campo-armadilha (honeypot) invisível para pessoas;
 *  - limite de 5 envios por IP e 3 por email por hora;
 *  - consentimento obrigatório (RGPD), guardado com a data.
 * A resposta automática tem texto fixo (sem nada do que foi escrito no formulário), para o site não poder ser
 * usado para enviar mensagens a terceiros.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';

const CONTACT_MODALITIES = ['Kenpo', 'Ju-Jitsu', 'Ainda não sei'];
const CONTACT_MAX_PER_IP = 5;
const CONTACT_MAX_PER_EMAIL = 3;
const CONTACT_WINDOW_SECONDS = 3600;
const CONTACT_MIN_SECONDS = 3;               // mais depressa do que isto é um robô
const CONTACT_MAX_AGE_SECONDS = 21600;       // página aberta há mais de 6 h: pede para voltar a enviar

function contact_key(): string
{
    return hash_hmac('sha256', 'contacto', app_secret());
}

/** Token do formulário: momento em que a página foi gerada, assinado. */
function contact_token(): string
{
    $t = (string) time();
    return $t . '.' . hash_hmac('sha256', 'contacto|' . $t, contact_key());
}

function contact_token_problem(string $token): ?string
{
    [$t, $sig] = array_pad(explode('.', $token, 2), 2, '');
    if (!ctype_digit($t) || !hash_equals(hash_hmac('sha256', 'contacto|' . $t, contact_key()), $sig)) {
        return 'O pedido não é válido. Recarrega a página e tenta outra vez.';
    }
    $age = time() - (int) $t;
    if ($age < CONTACT_MIN_SECONDS) {
        return 'Foi demasiado rápido. Espera um momento e volta a enviar.';
    }
    if ($age > CONTACT_MAX_AGE_SECONDS) {
        return 'A página esteve aberta muito tempo. Volta a enviar, por favor.';
    }
    return null;
}

/** O pedido vem de outro site? (o browser envia Origin nos POST) */
function contact_foreign_origin(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    return $origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
}

function contact_post(string $key, int $max): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim(mb_scrub($v, 'UTF-8')), 0, $max) : '';   // texto mal codificado não passa
}

/**
 * Trata o envio do formulário.
 * @return array{ok:bool, errors:array<string,string>, values:array<string,string>, renew?:bool}
 */
function contact_submit(array $content): array
{
    $values = [
        'nome' => preg_replace('/\s+/u', ' ', contact_post('nome', 120)),
        'email' => contact_post('email', 255),
        'telefone' => contact_post('telefone', 40),
        'modalidade' => contact_post('modalidade', 40),
        'mensagem' => str_replace("\r\n", "\n", contact_post('mensagem', 3100)),
        'consentimento' => isset($_POST['consentimento']) ? '1' : '',
    ];
    $fail = static fn (array $errors) => ['ok' => false, 'errors' => $errors, 'values' => $values];
    $later = 'Não foi possível enviar agora. Tenta mais tarde ou escreve-nos para ' . $content['email'] . '.';

    // Robôs: o campo-armadilha vem preenchido. Responde como se tivesse corrido bem e não guarda nada.
    if (contact_post('website', 200) !== '') {
        return ['ok' => true, 'errors' => [], 'values' => []];
    }
    if (contact_foreign_origin()) {
        return $fail(['_form' => 'O pedido não é válido. Recarrega a página e tenta outra vez.']);
    }
    if (($problem = contact_token_problem(contact_post('_token', 200))) !== null) {
        // Token inválido ou expirado: vai um novo na resposta. Se foi só «demasiado rápido», o mesmo token serve
        // daqui a pouco (um token novo voltaria a contar os 3 segundos a partir de agora).
        return $fail(['_form' => $problem]) + ['renew' => !str_starts_with($problem, 'Foi demasiado')];
    }

    $errors = [];
    $len = mb_strlen($values['nome']);
    if ($len < 2) {
        $errors['nome'] = 'Escreve o teu nome.';
    } elseif ($len > 100) {
        $errors['nome'] = 'O nome é demasiado longo.';
    }
    if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Escreve um email válido.';
    }
    if ($values['telefone'] !== '') {
        $digits = preg_replace('/\D/', '', $values['telefone']);
        if (preg_match('/^[0-9 +().-]+$/', $values['telefone']) !== 1 || strlen($digits) < 9 || strlen($digits) > 15) {
            $errors['telefone'] = 'O telefone não parece válido.';
        }
    }
    if (!in_array($values['modalidade'], CONTACT_MODALITIES, true)) {
        $errors['modalidade'] = 'Escolhe uma opção.';
    }
    $len = mb_strlen($values['mensagem']);
    if ($len < 5) {
        $errors['mensagem'] = 'Escreve a tua mensagem.';
    } elseif ($len > 3000) {
        $errors['mensagem'] = 'A mensagem é demasiado longa (máximo de 3000 caracteres).';
    }
    if ($values['consentimento'] === '') {
        $errors['consentimento'] = 'Para te podermos responder, tens de aceitar.';
    }
    if ($errors) {
        return $fail($errors);
    }

    try {
        $byIp = 'ip:' . substr(hash('sha256', client_ip()), 0, 32);
        $byEmail = 'em:' . substr(hash('sha256', mb_strtolower($values['email'])), 0, 32);
        if (rate_limited('contact', $byIp, CONTACT_MAX_PER_IP, CONTACT_WINDOW_SECONDS)
            || rate_limited('contact', $byEmail, CONTACT_MAX_PER_EMAIL, CONTACT_WINDOW_SECONDS)) {
            return $fail(['_form' => 'Já recebemos várias mensagens tuas na última hora. Tenta mais tarde ou escreve-nos para ' . $content['email'] . '.']);
        }
        db()->prepare('INSERT INTO contact_messages (name, email, phone, modality, message, consent_at) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())')
            ->execute([$values['nome'], $values['email'], $values['telefone'] ?: null, $values['modalidade'], $values['mensagem']]);
        $id = (int) db()->lastInsertId();
        rate_record('contact', $byIp, false);                  // contam todos os envios
        rate_record('contact', $byEmail, false);
    } catch (Throwable $e) {
        error_log('ADMSC contacto: ' . $e->getMessage());
        return $fail(['_form' => $later]);
    }

    contact_notify($id, $values, $content);
    return ['ok' => true, 'errors' => [], 'values' => []];
}

/** Email para a associação e resposta automática. Se o envio falhar, a mensagem continua guardada no painel. */
function contact_notify(int $id, array $v, array $content, ?array $settings = null): void
{
    $settings ??= mail_settings();
    if ($settings === null) {
        return;
    }
    $to = (config()['mail']['to'] ?? '') ?: $content['email'];
    $when = date_long(utc_to_local(gmdate('Y-m-d H:i:s'))) . ', ' . utc_to_local(gmdate('Y-m-d H:i:s'))->format('H:i');
    $admin = rtrim((string) (config()['base_url'] ?? ''), '/') . '/admin/mensagens/' . $id;
    $body = "Nova mensagem enviada pelo formulário do site.\n\n"
        . "Nome: {$v['nome']}\n"
        . "Email: {$v['email']}\n"
        . 'Telefone: ' . ($v['telefone'] !== '' ? $v['telefone'] : '—') . "\n"
        . "Modalidade: {$v['modalidade']}\n\n"
        . "Mensagem:\n{$v['mensagem']}\n\n"
        . "Enviada a $when. Para responder, basta responder a este email.\n"
        . "Também está no painel: $admin\n";
    $sent = send_mail([
        'to' => $to,
        'subject' => 'Mensagem do site: ' . $v['nome'] . ' (' . $v['modalidade'] . ')',
        'body' => $body,
        'reply_to' => $v['email'],
        'reply_name' => $v['nome'],
    ], $settings);
    if ($sent) {
        db()->prepare('UPDATE contact_messages SET mail_sent = 1 WHERE id = ?')->execute([$id]);
    }

    send_mail([
        'to' => $v['email'],
        'subject' => 'Recebemos a tua mensagem — ADMSC',
        'body' => "Olá,\n\n"
            . "Obrigado pelo teu contacto. Recebemos a tua mensagem e vamos responder-te em breve.\n\n"
            . "Se não foste tu a enviar esta mensagem, podes ignorar este email.\n\n"
            . $content['nome'] . "\n"
            . $content['morada1'] . ', ' . $content['morada2'] . "\n"
            . $content['email'] . "\n",
        'reply_to' => $to,
    ], $settings);
}
