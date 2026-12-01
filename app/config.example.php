<?php
// Modelo de configuração. Copiar para app/config.php e preencher.
// app/config.php não vai para o Git (tem credenciais).
declare(strict_types=1);

return [
    'env' => 'local',                 // local | staging | production
    'base_url' => 'http://localhost:8080',

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'admsc',
        'user' => 'admsc',
        'pass' => '',
    ],

    // Chave secreta do site (assina o token do formulário de contacto). Gerar uma vez, por exemplo com:
    //   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
    // Sem ela, é derivada das credenciais da base de dados.
    'app_key' => '',

    // Envio de email (formulário de contacto). Sem 'host', as mensagens ficam só no painel (/admin/mensagens).
    // Gmail: é preciso a verificação em 2 passos e uma "palavra-passe de aplicação" (Conta Google → Segurança);
    //        host smtp.gmail.com, porta 587, secure 'tls'.
    // Email da Hostinger: host smtp.hostinger.com, porta 465, secure 'ssl'.
    'mail' => [
        'host' => '',                 // ex.: smtp.gmail.com
        'port' => 587,
        'secure' => 'tls',            // tls (587) | ssl (465)
        'user' => '',                 // ex.: associacaodesportivamarcialsc@gmail.com
        'pass' => '',                 // palavra-passe de aplicação / da caixa de correio
        'from' => '',                 // remetente (normalmente igual a 'user')
        'from_name' => 'ADMSC',
        'to' => '',                   // para onde vão as mensagens; vazio = o email da associação em app/content.php
    ],
];
