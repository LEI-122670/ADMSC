<?php
declare(strict_types=1);

/* Painel: mensagens do formulário de contacto (também enviadas por email, se o SMTP estiver configurado). */

function messages_unread(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE read_at IS NULL')->fetchColumn();
}

function messages_routes(string $sub, string $method, array $base): void
{
    if ($sub === '/') {
        $all = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC')->fetchAll();
        admin_render('messages-list', $base + ['title' => 'Mensagens', 'section' => 'mensagens', 'messages' => $all]);
    }

    if (preg_match('#^/(\d+)(/apagar|/por-ler)?$#', $sub, $m) !== 1) {
        return;
    }
    $st = db()->prepare('SELECT * FROM contact_messages WHERE id = ?');
    $st->execute([(int) $m[1]]);
    $msg = $st->fetch() ?: null;
    if ($msg === null) {
        return;
    }
    $action = $m[2] ?? '';

    if ($action !== '' && $method !== 'POST') {
        redirect('/admin/mensagens/' . $msg['id']);
    }
    if ($action === '/apagar') {
        db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$msg['id']]);
        flash('ok', 'Mensagem de ' . $msg['name'] . ' apagada.');
        redirect('/admin/mensagens');
    }
    if ($action === '/por-ler') {
        db()->prepare('UPDATE contact_messages SET read_at = NULL WHERE id = ?')->execute([$msg['id']]);
        flash('ok', 'Mensagem marcada como por ler.');
        redirect('/admin/mensagens');
    }

    if ($msg['read_at'] === null) {
        db()->prepare('UPDATE contact_messages SET read_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$msg['id']]);
    }
    admin_render('message-view', $base + ['title' => 'Mensagem de ' . $msg['name'], 'section' => 'mensagens', 'msg' => $msg]);
}

/** Data e hora (Portugal) de uma mensagem. */
function message_when(string $utc): string
{
    $d = utc_to_local($utc);
    return date_long($d) . ', ' . $d->format('H:i');
}
