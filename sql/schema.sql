-- ADMSC: estrutura da base de dados (MySQL 8 / MariaDB 10.6+).
-- Executar numa base de dados vazia, criada com utf8mb4.
-- Datas de registo (created_at, published_at...) em UTC.
-- Datas/horas de eventos e promoções são hora local de Portugal (são datas de calendário).

SET NAMES utf8mb4;

-- Direção: acesso ao painel de administração.
CREATE TABLE admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,          -- password_hash() (bcrypt/argon2); nunca a password em claro
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clientes da loja (conta opcional: também se pode comprar sem conta).
CREATE TABLE customers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    password_hash VARCHAR(255) NOT NULL,
    email_verified_at DATETIME NULL,
    privacy_accepted_at DATETIME NOT NULL,        -- consentimento RGPD no registo
    last_login_at DATETIME NULL,
    cart TEXT NULL,                               -- carrinho guardado na conta (JSON: tamanho => quantidade)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessões dos clientes (cookie com um código aleatório; aqui só o SHA-256). 30 dias, renovados com o uso.
CREATE TABLE customer_sessions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_sessions_hash (token_hash),
    KEY ix_customer_sessions_customer (customer_id),
    CONSTRAINT fk_customer_sessions_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pedidos de reposição de password e de confirmação de email.
-- Guarda-se só o hash (SHA-256) do token enviado por email.
CREATE TABLE account_tokens (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    account_type ENUM('admin','customer') NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    purpose ENUM('password_reset','email_verify') NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    payload TEXT NULL,                            -- registo: nome e password escolhidos (só aplicados ao confirmar o email)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_account_tokens_hash (token_hash),
    KEY ix_account_tokens_account (account_type, account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentativas (login, reposição, contacto) para limitar abusos por email e por IP.
CREATE TABLE rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scope VARCHAR(30) NOT NULL,                   -- ex.: admin_login, customer_login, password_reset, contact
    identifier VARCHAR(255) NOT NULL,             -- email em minúsculas ou IP
    succeeded TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_rate_limits_lookup (scope, identifier, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notícias. A data é a do momento em que é publicada.
CREATE TABLE news (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(160) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    published_at DATETIME NULL,                   -- NULL = rascunho
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_news_slug (slug),
    KEY ix_news_published (published_at),
    CONSTRAINT fk_news_admin FOREIGN KEY (created_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fotos das notícias (a primeira é a capa).
CREATE TABLE news_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    news_id INT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,                   -- relativo a public_html/uploads/
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_news_images_news (news_id, sort_order),
    CONSTRAINT fk_news_images_news FOREIGN KEY (news_id) REFERENCES news (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Eventos do calendário.
CREATE TABLE events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    location VARCHAR(200) NULL,
    starts_on DATE NOT NULL,
    start_time TIME NULL,                         -- NULL = sem hora definida
    ends_on DATE NULL,                            -- NULL = termina no próprio dia
    end_time TIME NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_events_starts (starts_on),
    CONSTRAINT fk_events_admin FOREIGN KEY (created_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Loja: produtos. Preços em cêntimos.
CREATE TABLE products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(160) NOT NULL,
    name VARCHAR(160) NOT NULL,
    description TEXT NULL,
    category VARCHAR(60) NULL,
    price_cents INT UNSIGNED NOT NULL,
    sale_price_cents INT UNSIGNED NULL,           -- promoção; NULL = sem promoção
    sale_starts_on DATE NULL,                     -- NULL = desde já
    sale_ends_on DATE NULL,                       -- NULL = sem fim
    is_active TINYINT(1) NOT NULL DEFAULT 0,      -- visível na loja
    showcase_position TINYINT UNSIGNED NULL,      -- ordem na loja da página inicial (1 a 12); NULL = depois dos outros, por nome
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_slug (slug),
    KEY ix_products_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tamanhos/variantes de cada produto, cada um com o seu stock.
CREATE TABLE product_variants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    label VARCHAR(40) NOT NULL,                   -- ex.: S, M, 140 cm, Único
    stock INT UNSIGNED NOT NULL DEFAULT 0,        -- reservado (descontado) quando se faz a encomenda
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_variants_label (product_id, label),
    CONSTRAINT fk_product_variants_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fotos dos produtos (a primeira é a principal).
CREATE TABLE product_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_product_images_product (product_id, sort_order),
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Encomendas (Fase 3). Pagamento só por transferência bancária e levantamento na academia.
-- O stock é reservado (descontado) quando a encomenda é feita e volta ao stock se for cancelada.
-- Os dados do cliente ficam copiados na encomenda: apagar a conta não apaga as encomendas (prazo legal).
CREATE TABLE orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT UNSIGNED NULL,                -- conta de cliente; NULL = compra sem conta (ou conta apagada)
    access_hash CHAR(64) NOT NULL,                -- SHA-256 do código do link da encomenda (enviado por email)
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    notes TEXT NULL,                              -- observações do cliente
    total_cents INT UNSIGNED NOT NULL,
    status ENUM('awaiting_payment','proof_received','paid','ready','collected','cancelled') NOT NULL DEFAULT 'awaiting_payment',
    pay_holder VARCHAR(160) NOT NULL,             -- titular e IBAN mostrados ao cliente (ficam como estavam nesse dia)
    pay_iban VARCHAR(40) NOT NULL,
    pay_by DATETIME NOT NULL,                     -- fim do prazo de pagamento (5 dias úteis), UTC
    proof_path VARCHAR(255) NULL,                 -- comprovativo, em storage/comprovativos/ (fora de public_html)
    proof_name VARCHAR(160) NULL,                 -- nome original do ficheiro
    proof_at DATETIME NULL,
    paid_at DATETIME NULL,
    ready_at DATETIME NULL,
    collected_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    cancel_reason VARCHAR(255) NULL,
    consent_at DATETIME NOT NULL,                 -- aceitou os termos, trocas e devoluções e a política de privacidade
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_access (access_hash),
    KEY ix_orders_status (status, pay_by),
    KEY ix_orders_customer (customer_id),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Artigos de cada encomenda (nome, tamanho e preço copiados no momento da compra).
CREATE TABLE order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NULL,                 -- para devolver o stock ao cancelar; NULL se o tamanho foi apagado
    product_name VARCHAR(160) NOT NULL,
    variant_label VARCHAR(40) NOT NULL,
    unit_cents INT UNSIGNED NOT NULL,
    qty SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY ix_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Definições editáveis no painel (pagamento por transferência, levantamento, email de avisos).
CREATE TABLE settings (
    name VARCHAR(60) NOT NULL,
    value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mensagens do formulário de contacto. Também são enviadas por email à associação (se o SMTP estiver configurado).
-- Não se guarda o IP: os limites de envio usam rate_limits (com o IP resumido), que se limpa ao fim de um dia.
CREATE TABLE contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    modality VARCHAR(30) NOT NULL,
    message TEXT NOT NULL,
    consent_at DATETIME NOT NULL,                 -- quando aceitou o tratamento dos dados (UTC)
    mail_sent TINYINT(1) NOT NULL DEFAULT 0,      -- 1 = email enviado à associação
    read_at DATETIME NULL,                        -- lida no painel
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_contact_messages_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Senseis (secção «Senseis» da página inicial; geridos no painel). A árvore ordena por main_dan e depois sort_order.
CREATE TABLE senseis (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(40) NOT NULL,                   -- Shihan, Sensei, Renshi…
    name VARCHAR(120) NOT NULL,
    role VARCHAR(160) NULL,                       -- ex.: «Diretor Técnico da ADMSC»
    main_dan TINYINT UNSIGNED NOT NULL,           -- 1 a 10: o nível na árvore
    sort_order INT NOT NULL DEFAULT 0,            -- desempate dentro do mesmo dan
    photo_body VARCHAR(255) NULL,                 -- foto de corpo inteiro (uploads/senseis/…)
    bio TEXT NULL,                                -- percurso; vazio = sem botão «Descobrir mais»
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_senseis_order (is_active, main_dan, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sensei_ranks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sensei_id INT UNSIGNED NOT NULL,
    rank_label VARCHAR(60) NOT NULL,              -- «6.º Dan», «Maestro»
    art VARCHAR(80) NOT NULL DEFAULT '',          -- «Kenpo»
    school VARCHAR(120) NOT NULL DEFAULT '',      -- «Kuroishi Ryu Bujutsu»
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY ix_sensei_ranks_sensei (sensei_id, sort_order),
    CONSTRAINT fk_sensei_ranks_sensei FOREIGN KEY (sensei_id) REFERENCES senseis (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Único sensei com dados confirmados (texto do percurso: «Textos para Website 2026»). Os outros entram pelo painel.
INSERT INTO senseis (title, name, role, main_dan, sort_order, bio) VALUES ('Shihan', 'Luís Coelho', 'Diretor Técnico da ADMSC', 6, 0,
'O Shihan Luís Coelho conta com um percurso dedicado ao ensino e desenvolvimento das artes marciais. Como Mestre, Treinador de Karate (certificado pelo IPDJ), Técnico de Exercício Físico (certificado pelo IPDJ) e Diretor Técnico da Associação Desportiva Marcial Samora Correia (ADMSC), orienta a formação técnica e filosófica de atletas de todas as idades, aliando a componente prática ao rigor e à disciplina marcial.

É o representante oficial do Kuroishi Ryu Bujutsu em Portugal, ostentando o 6.º Dan de Kenpo e o 3.º Dan de Ju-Jitsu pela mesma organização internacional, onde possui também a graduação de Maestro de Ju-Jitsu.

Ao longo da sua carreira, obteve diversas certificações e graduações de destaque, entre as quais o título de Shihan (6.º Dan) em Kuroishi Ryu Kenpo, Renshi Yodan (4.º Dan) em Chow Hoon Goshinjitsu / Kenpo Karate Jiu-Jitsu, o 3.º Dan em Kosho Ryu Kenpo, o 3.º Dan em TaihoJutsu e o 1.º Grau de Cinto Negro em Hawaiian Lua (Kaihewalu Lua). Conta igualmente com qualificação técnica em Bastão de Combate e Defesa Pessoal pela Federação Nacional do Jogo do Pau Português.

Possui formação profissional como Técnico de Exercício Físico, Formador Inicial de Treinadores e Instrutor de Defesa Pessoal e Dispositivos de Proteção e Segurança (certificado pelo Ministério da Justiça). Com uma vasta experiência no ensino individual e de grupo, iniciou o seu percurso de instrução marcial na Sociedade Filarmónica União Samorense (SFUS) em 2003, assumindo desde 2017 a liderança do corpo técnico da ADMSC, onde promove a autodefesa, o condicionamento físico e os valores éticos inerentes às artes marciais.');
INSERT INTO sensei_ranks (sensei_id, rank_label, art, school, sort_order) VALUES
    (LAST_INSERT_ID(), '6.º Dan', 'Kenpo', 'Kuroishi Ryu Bujutsu', 0),
    (LAST_INSERT_ID(), '3.º Dan', 'Ju-Jitsu', 'Kuroishi Ryu Bujutsu', 1),
    (LAST_INSERT_ID(), 'Maestro', 'Ju-Jitsu', 'Kuroishi Ryu Bujutsu', 2);
