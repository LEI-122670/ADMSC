<?php
declare(strict_types=1);

/*
 * Envio de email por SMTP (PHPMailer, em app/vendor/phpmailer/).
 * A conta de envio está em app/config.php → 'mail'. Sem 'host', o envio fica desligado e send_mail() devolve false.
 * Os emails são só texto (sem HTML): mais simples e nada do que o visitante escreve é interpretado.
 */

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/vendor/phpmailer/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/SMTP.php';

/** Configuração do envio, ou null se não estiver preenchida. */
function mail_settings(): ?array
{
    // Testes locais: com env 'local' e a variável ADMSC_SMTP_TEST=host:porta, envia para um servidor de teste.
    $test = getenv('ADMSC_SMTP_TEST');
    if ((config()['env'] ?? '') === 'local' && is_string($test) && preg_match('/^([\w.-]+):(\d+)$/', $test, $t) === 1) {
        return ['host' => $t[1], 'port' => (int) $t[2], 'secure' => '', 'user' => 'teste', 'pass' => 'teste', 'from' => 'teste@example.com', 'from_name' => 'ADMSC (teste)'];
    }
    $m = config()['mail'] ?? [];
    // sem a palavra-passe conta como não configurado (as mensagens ficam no painel e o painel avisa)
    return !empty($m['host']) && !empty($m['user']) && !empty($m['pass']) && !empty($m['from']) ? $m : null;
}

/**
 * Envia um email de texto.
 *
 * @param array{to:string, subject:string, body:string, reply_to?:string, reply_name?:string, attachments?:list<array{0:string,1:string}>} $mail
 * @param array|null $settings  para testes; por omissão, app/config.php
 */
function send_mail(array $mail, ?array $settings = null): bool
{
    $s = $settings ?? mail_settings();
    if ($s === null) {
        return false;
    }
    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host = $s['host'];
        $m->Port = (int) ($s['port'] ?? 587);
        $m->SMTPAuth = ($s['user'] ?? '') !== '';
        $m->Username = $s['user'] ?? '';
        $m->Password = $s['pass'] ?? '';
        $secure = $s['secure'] ?? 'tls';                   // tls (porta 587) | ssl (porta 465) | '' (sem cifra: só testes)
        $m->SMTPSecure = $secure === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($secure === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
        $m->SMTPAutoTLS = $secure !== '';
        $m->Timeout = 10;
        $m->CharSet = PHPMailer::CHARSET_UTF8;
        $m->setFrom($s['from'], $s['from_name'] ?? 'ADMSC');
        $m->addAddress($mail['to']);
        if (!empty($mail['reply_to'])) {
            $m->addReplyTo($mail['reply_to'], $mail['reply_name'] ?? '');
        }
        $m->Subject = $mail['subject'];
        $m->isHTML(false);
        $m->Body = $mail['body'];
        foreach ($mail['attachments'] ?? [] as [$file, $name]) {
            if (is_file($file)) {
                $m->addAttachment($file, $name);
            }
        }
        return $m->send();
    } catch (MailException $e) {
        error_log('ADMSC email: ' . $m->ErrorInfo);
        return false;
    }
}
