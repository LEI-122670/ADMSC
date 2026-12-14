<?php
declare(strict_types=1);

/* Painel: senseis da secção «Senseis» (árvore por dan, foto de corpo inteiro, graduações e percurso). */

const SENSEI_MAX_RANKS = 12;

function senseis_routes(string $sub, string $method, array $base): void
{
    if ($sub === '/') {
        $senseis = db()->query(
            'SELECT s.*, (SELECT COUNT(*) FROM sensei_ranks r WHERE r.sensei_id = s.id) AS ranks
             FROM senseis s ORDER BY s.is_active DESC, s.main_dan DESC, s.sort_order, s.name'
        )->fetchAll();
        admin_render('senseis-list', $base + ['title' => 'Senseis', 'section' => 'senseis', 'senseis' => $senseis]);
    }

    if ($sub === '/novo') {
        if ($method === 'POST') {
            sensei_save(null, $base);
        }
        sensei_form($base, null, sensei_values(null, []));
    }

    if (preg_match('#^/(\d+)(/apagar)?$#', $sub, $m) !== 1) {
        return;
    }
    $st = db()->prepare('SELECT * FROM senseis WHERE id = ?');
    $st->execute([(int) $m[1]]);
    $sensei = $st->fetch() ?: null;
    if ($sensei === null) {
        return;
    }

    if (($m[2] ?? '') === '/apagar') {
        if ($method !== 'POST') {
            redirect('/admin/senseis/' . $sensei['id']);
        }
        db()->prepare('DELETE FROM senseis WHERE id = ?')->execute([$sensei['id']]);   // as graduações saem em cascata
        delete_upload($sensei['photo_body']);
        flash('ok', 'Sensei «' . trim($sensei['title'] . ' ' . $sensei['name']) . '» apagado.');
        redirect('/admin/senseis');
    }

    if ($method === 'POST') {
        sensei_save($sensei, $base);
    }
    sensei_form($base, $sensei, sensei_values($sensei, sensei_ranks((int) $sensei['id'])));
}

function sensei_ranks(int $id): array
{
    $st = db()->prepare('SELECT rank_label, art, school FROM sensei_ranks WHERE sensei_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    return $st->fetchAll();
}

/** Valores do formulário a partir da base de dados (ou vazios, para um sensei novo). */
function sensei_values(?array $s, array $ranks): array
{
    $rows = [];
    foreach ($ranks as $i => $r) {
        $rows[(string) $i] = ['label' => $r['rank_label'], 'art' => $r['art'], 'school' => $r['school']];
    }
    if (!$rows) {
        $rows['0'] = ['label' => '', 'art' => '', 'school' => 'Kuroishi Ryu Bujutsu'];
    }
    return [
        'title' => $s['title'] ?? 'Sensei',
        'name' => $s['name'] ?? '',
        'role' => $s['role'] ?? '',
        'main_dan' => (string) ($s['main_dan'] ?? ''),
        'sort_order' => (string) ($s['sort_order'] ?? '0'),
        'bio' => $s['bio'] ?? '',
        'is_active' => (bool) ($s['is_active'] ?? true),
        'ranks' => $rows,
    ];
}

function sensei_form(array $base, ?array $sensei, array $values, array $errors = []): never
{
    admin_render('sensei-form', $base + [
        'title' => $sensei ? 'Editar sensei' : 'Novo sensei',
        'section' => 'senseis',
        'sensei' => $sensei,
        'v' => $values,
        'errors' => $errors,
    ], $errors ? 422 : 200);
}

function sensei_save(?array $sensei, array $base): never
{
    $rows = [];
    foreach (is_array($_POST['ranks'] ?? null) ? $_POST['ranks'] : [] as $key => $row) {
        if (!is_array($row)) {
            continue;
        }
        $clean = static fn (string $k, int $max): string => is_string($row[$k] ?? null) ? mb_substr(trim($row[$k]), 0, $max) : '';
        $rows[(string) $key] = ['label' => $clean('label', 60), 'art' => $clean('art', 80), 'school' => $clean('school', 120)];
    }
    $v = [
        'title' => post_string('title', 40),
        'name' => post_string('name', 120),
        'role' => post_string('role', 160),
        'main_dan' => post_string('main_dan', 2),
        'sort_order' => post_string('sort_order', 6),
        'bio' => post_string('bio', 20000),
        'is_active' => isset($_POST['is_active']),
        'ranks' => $rows ?: ['0' => ['label' => '', 'art' => '', 'school' => '']],
    ];
    $files = uploaded_files('photo');
    $removePhoto = $sensei !== null && isset($_POST['remove_photo']);

    $errors = [];
    if ($v['title'] === '') {
        $errors['title'] = 'Escreva o título (ex.: Sensei, Shihan).';
    }
    if ($v['name'] === '') {
        $errors['name'] = 'Escreva o nome.';
    }
    $dan = filter_var($v['main_dan'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
    if ($dan === false) {
        $errors['main_dan'] = 'Escolha o dan (1 a 10).';
    }
    $order = filter_var($v['sort_order'] === '' ? '0' : $v['sort_order'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -999, 'max_range' => 999]]);
    if ($order === false) {
        $errors['sort_order'] = 'Use um número entre -999 e 999.';
    }
    // linhas com a graduação vazia são ignoradas (é assim que se remove uma)
    $ranks = array_values(array_filter($rows, static fn (array $r): bool => $r['label'] !== ''));
    if (count($ranks) > SENSEI_MAX_RANKS) {
        $errors['ranks'] = 'Pode ter no máximo ' . SENSEI_MAX_RANKS . ' graduações.';
    }
    if (count($files) > 1) {
        $errors['photo'] = 'Escolha só uma foto.';
    } elseif ($files && ($problem = image_problem($files[0])) !== null) {
        $errors['photo'] = $problem;
    }
    if ($errors) {
        if ($files) {
            $errors['photo'] ??= 'A foto escolhida não foi guardada. Volte a escolhê-la.';
        }
        sensei_form($base, $sensei, $v, $errors);
    }

    $stored = null;
    $pdo = db();
    try {
        // Corpo inteiro: WebP (mantém o fundo recortado), no máximo 1400 px de altura.
        $stored = $files ? store_image($files[0], 'senseis', true, 1400) : null;
        $photo = $stored ?? ($removePhoto ? null : ($sensei['photo_body'] ?? null));
        $pdo->beginTransaction();
        $fields = [$v['title'], $v['name'], $v['role'] !== '' ? $v['role'] : null, $dan, $order, $photo, $v['bio'] !== '' ? $v['bio'] : null, $v['is_active'] ? 1 : 0];
        if ($sensei === null) {
            $pdo->prepare('INSERT INTO senseis (title, name, role, main_dan, sort_order, photo_body, bio, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute($fields);
            $id = (int) $pdo->lastInsertId();
        } else {
            $id = (int) $sensei['id'];
            $pdo->prepare('UPDATE senseis SET title = ?, name = ?, role = ?, main_dan = ?, sort_order = ?, photo_body = ?, bio = ?, is_active = ? WHERE id = ?')->execute([...$fields, $id]);
            $pdo->prepare('DELETE FROM sensei_ranks WHERE sensei_id = ?')->execute([$id]);
        }
        $insert = $pdo->prepare('INSERT INTO sensei_ranks (sensei_id, rank_label, art, school, sort_order) VALUES (?, ?, ?, ?, ?)');
        foreach ($ranks as $i => $r) {
            $insert->execute([$id, $r['label'], $r['art'], $r['school'], $i]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        delete_upload($stored);
        throw $ex;
    }
    // a foto antiga só se apaga depois de a nova estar guardada
    if ($sensei !== null && $sensei['photo_body'] !== null && $sensei['photo_body'] !== $photo) {
        delete_upload($sensei['photo_body']);
    }

    flash('ok', $sensei ? 'Alterações guardadas.' : 'Sensei adicionado.');
    redirect('/admin/senseis');
}
