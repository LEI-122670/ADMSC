# ADMSC — Ponto de situação (handoff)

Site e loja da Associação Desportiva Marcial Samora Correia (Samora Correia). Atualizado a 14 de dezembro de 2026 (estandarte 3D no hero e secção «Senseis» gerida no painel).

**Resumo.** Os sites públicos de apresentação, o painel da direção, o cinto 3D e o formulário de contacto estão feitos e testados no XAMPP. Do formulário falta só preencher os dados de envio de email. A loja já aceita encomendas (falta o IBAN no painel); falta a publicação na Hostinger. Há bastante conteúdo por preencher (fotos, FAQ, páginas legais). **O site público é uma só landing page** (sem páginas separadas; tudo em secções e pop-ups), exceto os textos legais e o painel. O último commit é `0a998f9` («loja e formulário de contacto»); a passagem para página única e as contas de cliente ainda não foram commitadas.

---

## 1. Como correr o projeto

- **Stack:** PHP 8 puro, MariaDB/MySQL com PDO, HTML/CSS/JS sem frameworks. Front controller em `public_html/index.php` → `app/routes.php`.
- **Local:** XAMPP, Apache na porta 8080 (http://localhost:8080). Os passos de instalação estão no `README.md`: vhost, base de dados `admsc`, `app/config.php` a partir de `app/config.example.php`, `extension=gd` no `php.ini` e criação da conta da direção com `C:\xampp\php\php.exe app/cli/create-admin.php`.
- **Base de dados:** `sql/schema.sql`. Tabelas: `admins`, `customers`, `customer_sessions`, `account_tokens`, `rate_limits`, `news`, `news_images`, `events`, `products`, `product_variants`, `product_images`, `contact_messages`, `orders`, `order_items`, `settings`, `senseis`, `sensei_ranks`. Para ver as tabelas: phpMyAdmin do XAMPP.
- **3D (cinto e estandarte):** em `tools/cinto3d`, `npm install` e `npm run build` geram `public_html/assets/js/3d/` (`cinto3d.js`, `estandarte.js` e um único `three-*.js` partilhado pelos dois). Só se mudar o modelo ou a animação do cinto: `node kimono.mjs` e `node bake.mjs` antes. Texturas do estandarte: `python estandarte_tex.py` (precisa de numpy, opencv-python-headless e pillow). Mais detalhes nas secções 3.3 e 3.4.
- **Fora do Git** (`.gitignore`): `app/config.php`, `app/vendor/`, `public_html/uploads/`, `.env`, `tools/cinto3d/node_modules/` e `.versoes/` (cópias das versões do cinto).

## 2. Regras do projeto (vêm do handoff original e continuam a valer)

- **Interface em português de Portugal.**
- **Cores:** `--bg #0B0B0C`, `--surface #151516`, `--line #2A2A2C`, `--red #B3201F`, `--yellow #F2B705` (só detalhes pequenos), `--text #F2F0EC`, `--muted #A5A29B`.
- **Formas:** cantos de 2px; sem pílulas, gradientes, sombras grandes ou emojis. Foco `0 2px 0 #F2B705`; zonas de toque com ≥ 44px.
- **Conteúdo:** não inventar estatísticas, preços, produtos, horários ou factos. Os marcadores `[A PREENCHER]` e `[A CONFIRMAR]` ficam visíveis até haver informação real.
- **Segurança:**
  - PDO com prepared statements e `password_hash`;
  - sessão renovada no login; cookies HttpOnly/Secure/SameSite=Lax;
  - CSRF em todos os POST e `htmlspecialchars` em tudo o que se mostra;
  - uploads validados pelo conteúdo, renomeados e sem execução de PHP;
  - preços em cêntimos; limites de tentativas, honeypot e consentimento RGPD.
- **Bibliotecas:** só o PHPMailer (6.9.3, em `app/vendor/phpmailer/`) e o Three.js (aceite para o cinto 3D). O glTF-Transform, o meshoptimizer e o sharp são só ferramentas de preparação em `tools/` e não vão para o site.

---

## 3. O que já está feito

### 3.1 Site público (uma só página)
- **Estrutura da página inicial, por ordem:** início (hero) → boas-vindas → notícias → modalidades (cinto 3D) → **conhece os membros** → a nossa academia → sobre nós → calendário → FAQ → **loja (montra)** → contactos.
- **Loja na página inicial (design L2, «Montra um produto de cada vez»):**
  - Sem produto escolhido, alternam 3 fotos de atletas com os produtos vestidos, com uma barra de progresso vermelha. Por agora estão os espaços «[FOTO 1/2/3 — atleta com produto vestido]» (`fotos_montra` em `app/content.php`).
  - Ao escolher um produto aparecem a foto dele (a primeira carregada no painel), o número grande («01»…), o nome, o preço (com a promoção riscada) e os tamanhos. Os esgotados ficam riscados; um produto todo esgotado mostra «Esgotado».
  - Escolher outra vez o mesmo produto volta às fotos dos atletas.
  - «Adicionar ao carrinho» funciona, e os contadores da montra e do cabeçalho atualizam-se.
- **Carrinho (pop-up `#carrinho`):**
  - Mostra os produtos, o tamanho, o preço, a quantidade (que se pode mudar), «Remover» e o total.
  - Fica guardado num cookie assinado; preços e stock são sempre lidos da base de dados.
  - O botão «Finalizar compra» está desativado, com a nota «disponível em breve», até haver pagamento e entrega.
- **Textos:** vêm do PDF «Textos para Website 2026» e estão em `app/content.php` (boas-vindas, destaques, Kenpo e Ju-Jitsu, classes, história, visão, valores, 110 atletas, percurso do Shihan, FAQ, contactos).
- **Modalidades:** «Saber mais sobre Kenpo / Ju-Jitsu» abre um pop-up com o texto, os benefícios, as classes (horário da tabela 2026/2027; idades em `app/content.php` → `idades`, enviadas a 14/12/2026) e «Inscreve-te» (fecha e leva aos contactos). O design destes pop-ups pode ainda ser afinado.
- **Horários:** «Ver horários» (secção da academia) abre o pop-up `#horarios` com a tabela da época 2026/2027 (dados em `app/content.php` → `horarios`; lista por dia no telemóvel). Telefone/WhatsApp (+351) 912 849 179 nos contactos e no rodapé. O email público continua a ser associacaodesportivamarcialsc@gmail.com (decisão do utilizador; o PDF tem outro).
- **Notícias:** cada notícia abre num pop-up (texto e fotos); «Ver todas» abre um pop-up com a lista (as 60 mais recentes). Alimentadas pelo painel.
- **Associação:** o menu abre o pop-up dos corpos sociais.
- **Contas de cliente (pop-up `#conta`; o menu mostra «Login» ou «Conta»):**
  - Criar conta com nome, email e password; a conta só fica ativa ao confirmar o email (link de 48 h). Protegido contra alguém criar a conta com o email de outra pessoa.
  - Entrar com email e password; «Esqueci-me da password» (link de 1 h, pop-up `#nova-password`).
  - Área de cliente: dados (nome e telefone), encomendas (vazio até haver encomendas), carrinho, mudar a password, terminar sessão e apagar a conta.
  - O carrinho fica guardado na conta (junta-se ao do dispositivo ao entrar). O formulário de contacto vem preenchido.
  - Enquanto o email não estiver configurado, criar conta e recuperar a password aparecem como «em breve».
- **Endereços antigos** (`/loja`, `/carrinho`, `/checkout`, `/login`, `/associacao`, `/noticias`, `/noticias/{slug}`, `/modalidades/...`): levam à landing com o pop-up certo aberto (redirecionamento temporário).
- **Calendário:** mostra os eventos criados no painel e os próximos eventos. Muda de mês sem recarregar nem saltar a página (AJAX com `replaceState`); sem JavaScript, as setas recarregam a página.
- **Secção «Conhece os membros»** (PDF, página 2):
  - 5 caras em octógono e «+ 7 membros», calculado como 12 − 5;
  - por trás, um espaço para uma foto de grupo muito esbatida;
  - o botão abre um pop-up com a estrutura de admsamora.com/direcao: Direção (6), Mesa da Assembleia Geral (3) e Conselho Fiscal (3), com nomes e cargos do site antigo.
  - As fotos entram em `app/content.php`: `membros_fundo` e o 3.º campo de cada pessoa em `corpos_sociais`.
- **Contactos («Vem treinar connosco», título e texto em «tu»):** morada, email, mapa, redes e **formulário de contacto**.
  - Cada mensagem fica no painel (Mensagens) e vai por email à associação. O «Responder» do email responde a quem escreveu.
  - Quem escreve recebe uma confirmação curta, com texto fixo (o site não pode ser usado para mandar mensagens a terceiros).
  - Proteções: token assinado (outros sites não conseguem enviar; envios em menos de 3 s são recusados), campo-armadilha para robôs, 5 envios por IP e 3 por email por hora, consentimento RGPD guardado com a data. O IP não é guardado.
  - Funciona com e sem JavaScript, com os erros junto de cada campo.
- **Textos legais (as únicas páginas à parte):** `/privacidade`, `/cookies`, `/termos` e `/trocas-e-devolucoes` existem mas têm `[A PREENCHER]`.

### 3.2 Painel da direção (`/admin`)
- **Login com o email da associação**, com as proteções da secção 2 e mais:
  - limite de 5 tentativas por email e 20 por IP em 15 minutos;
  - a sessão termina ao fim de 2 h sem atividade;
  - mudar a password termina as sessões noutros dispositivos;
  - cabeçalhos CSP.
- **Notícias:** título, descrição e várias fotos. A data é a do momento da publicação. Podem ficar em rascunho.
- **Eventos:** data, horas, local e descrição. Aparecem no calendário e nos próximos eventos.
- **Loja:** produtos com preço, promoção (com datas opcionais), tamanhos com stock, fotos e opção de ficar oculto. O stock é ajustado por diferença, para não perder vendas feitas entretanto.
  - A loja da landing mostra todos os produtos visíveis. «Ordem na loja» (1 a 12) põe um produto à frente; os outros seguem por nome.
- **Fotos:** validadas pelo conteúdo e reduzidas a 2000px com o GD (sem metadados, orientação corrigida). Ficam em `public_html/uploads/{noticias,loja}/` com nome aleatório.
- **Mensagens:** as do formulário de contacto, por ler ou lidas; responder por email e apagar. O painel inicial mostra quantas estão por ler.
- **Conta:** mudar a password.

### 3.3 Cinto 3D (secção de modalidades)
- **Animação:** o nó já feito e folgado aperta, as mãos largam e as pontas descaem e assentam, uma para cada lado. Dura 3,9 s.
  - É pré-calculada por `tools/cinto3d/bake.mjs` com física: o cinto não estica (máximo de 2,2%), nunca se atravessa a si próprio, tem peso, inércia, rigidez de fita, atrito e o amortecimento interno do algodão.
  - O nó segue o desenho do modelo original (poses K2 → K3); as pontas são física.
- **Rato:** depois da animação, a mesma física corre no browser. O rato funciona como uma mão leve que move as pontas ~1,5 cm, sem tremer. O cálculo para quando o cinto assenta.
- **Kimono** (modelo enviado pelo utilizador, `tools/cinto3d/modelo/kimono.glb`, 4,9 MB). O script `kimono.mjs` prepara-o:
  - apaga a parte de trás, que a câmara fixa nunca vê;
  - aperta o tecido debaixo do cinto e encosta-o às bordas, sem buraco nem tecido a atravessar;
  - comprime tudo; no site fica com **693 KB**.
- **Realismo:** trama de algodão gerada no browser, brilho de tecido (sheen) e sombras suaves do cinto sobre o kimono.
- **Carregamento:** só quando a secção se aproxima do ecrã. Com WebGL 2, o cinto antigo em SVG nunca aparece de relance; sem WebGL, ou se o 3D falhar, aparece o SVG. Com «reduzir movimento» ativo, mostra logo o nó final, sem física.
- **Peso total da secção do cinto:** ~1,9 MB. Inclui o código do cinto com o Three.js (675 KB), as texturas do cinto (420 KB), a animação (144 KB) e o kimono (693 KB).
- **Versões guardadas:** `.versoes/cinto-v1-original` … `cinto-v16-kimono-novo` (a atual).

---

### 3.4 Estandarte 3D (faixa preta do hero)
- O pendão 黒石流武術 em tecido 3D (vara, cordão e argola), **parado, sem vento** (a pedido). É desenhado uma vez e não corre nenhum ciclo; só volta a desenhar se a janela mudar de tamanho.
- O bordado usa a caligrafia do `pendao.png` (não uma fonte). Texturas: 76 KB em `public_html/assets/img/estandarte/`.
- **Carregamento sem prejudicar a página:** o PNG do pendão aparece logo; o 3D só é pedido depois do evento `load`, quando o browser está livre, e substitui o PNG com um fade quando as texturas chegam. Sem WebGL 2, com «reduzir movimento» ou «poupar dados» (ou rede 2G), fica o PNG.
- O Three.js é **partilhado com o cinto** (um só ficheiro, ~148 KB comprimido): quando se chega ao cinto, só falta o código do cinto. Os dois passaram a módulos ES (`assets/js/3d/`).
- Para voltar a ter vento: `data-vento="1"` no `<div class="hero__flag">` (a física foi otimizada: ~10× mais leve que o original e a 60 passos/s).

### 3.5 Senseis (variação «Linhagem»)
- Palco à esquerda (foto de corpo inteiro, dan em kanji, nome, cargo, graduações, «Descobrir mais») e árvore à direita, agrupada por dan (maior em cima). Passar o rato mostra; ao sair volta ao fixado (ou ao palco vazio com 先生) ao fim de 300 ms; se o rato passar para o palco, mantém-se. Clicar fixa (marcador amarelo); voltar a clicar ou Esc solta. Teclado: foco = passar o rato, Enter = clicar. Telemóvel: árvore em cima, tocar fixa e desce até ao palco.
- «Descobrir mais» só aparece com percurso; abre um pop-up (foto, dan, graduações, «Percurso»), com o scroll da página bloqueado.
- **Dados no painel → Senseis:** título, nome, cargo, dan principal, ordem dentro do mesmo dan, graduações (lista), percurso e foto (guardada em WebP, mantém o fundo recortado). Só o Shihan Luís Coelho está preenchido (texto do PDF); o percurso que estava em `content.php` passou para a base de dados. A frase de introdução da secção está `[A PREENCHER]` em `home.php`.
- Kanji dos dans: subconjunto próprio da Yuji Boku (`yuji-boku-senseis-400-normal.woff2`, 4 KB).
- Não implementado (do handoff dos senseis): a foto de avatar (só servia a variação 3). Os nomes das colunas seguem o resto da base de dados (em inglês).

## 4. O que falta fazer (por prioridade)

### 4.1 Git
- Tudo commitado no `main` até `6c87918` (encomendas e pagamentos incluídos).
- **Teste preto/branco** (secções alternadas, pedido do chefe): **decidido a 14/12/2026 manter as cores atuais.** O ramo `teste-preto-branco` (commit `8a2ae1c`) já não é preciso e pode ser apagado.
- O `kimono.glb` original (4,9 MB) já está no Git.

### 4.2 Formulário de contacto — falta só configurar o email
- O formulário está feito e testado, incluindo o envio por SMTP com um servidor de teste.
- Em `app/config.php` (local) já estão o `app_key` e o bloco `'mail'` (Gmail da associação, avisos para o mesmo email). **Falta só a palavra-passe de aplicação** em `'pass'`; sem ela o site considera o email por configurar.
  - Com o Gmail da associação: ativar a verificação em 2 passos e criar uma palavra-passe de aplicação.
  - Valores: host `smtp.gmail.com`, porta 587, `tls`.
- Até lá, as mensagens ficam guardadas no painel (Mensagens), e o painel avisa que o email não está configurado.
- Na base de dados da Hostinger, criar também a tabela `contact_messages` (no fim de `sql/schema.sql`).

### 4.3 Contas de clientes — feitas; falta configurar o email
- Registo, confirmação por email, entrar, recuperar a password, área de cliente e carrinho na conta estão feitos e testados (com um servidor de email de teste).
- Criar conta e recuperar a password só funcionam depois de configurar o email (ver 4.2).
- A área de cliente mostra as encomendas (cada uma abre o pop-up da encomenda). Ao apagar a conta, as encomendas ficam guardadas, sem ligação à conta.

### 4.4 Loja — encomendas feitas (9 de dezembro de 2026)
- **Decisões da associação:** pagamento só por transferência bancária; titular = nome da associação; prazo de 5 dias úteis; levantamento na academia (sem envios).
- **Como funciona** (`app/orders.php`, `app/admin/orders.php`):
  - «Finalizar compra» no pop-up do carrinho: nome, email, telefone, observações e aceitação dos termos/trocas/privacidade. O stock fica reservado logo ao encomendar.
  - O cliente vê (e recebe por email) titular, IBAN, valor, número da encomenda (`ADMSC-00001`) para o descritivo e o prazo (5 dias úteis, sem fins de semana nem feriados nacionais).
  - Envia o comprovativo (PDF/JPG/PNG/WebP, 8 MB) no pop-up `#encomenda` (link do email ou área de cliente). Fica em `storage/comprovativos/` (fora de `public_html`, fora do Git) e só se vê no painel.
  - A gestão recebe email a cada encomenda nova e a cada comprovativo (com o ficheiro em anexo).
  - Painel → **Encomendas**: confirmar pagamento, pedir outro comprovativo, «pronta para levantar» (email ao cliente com a morada da academia e o horário), «levantada», cancelar (o stock volta). O painel inicial mostra as encomendas por tratar.
  - Sem pagamento no prazo, a encomenda é cancelada automaticamente e o stock volta (verificado sempre que se abre o site ou o painel).
- **Falta:**
  - **IBAN:** preenchido a 14/12/2026 na base de dados local (PT50 0007 0000 0048 1001 2732 3, validado). **Na Hostinger** é preciso voltar a pô-lo em Painel → Encomendas → Pagamento e levantamento (fica na tabela `settings`, que não passa com o código).
  - Horário de levantamento: por definir (mesma página; opcional).
  - Configurar o email (4.2): sem ele, as encomendas funcionam mas ninguém recebe avisos.
  - **Trocas e devoluções:** há uma proposta de texto em `app/content.php` (`trocas_devolucoes`) para a direção rever; falta o centro de arbitragem `[A PREENCHER]`. Termos e privacidade continuam por escrever (devem falar das encomendas e dos comprovativos).
  - O site não emite faturas/recibos fiscais: se forem precisos, a associação emite-os no seu sistema.
- **Na base de dados da Hostinger:** criar as tabelas `orders`, `order_items`, `settings`, `senseis` e `sensei_ranks` (com o INSERT do Shihan; tudo no fim de `sql/schema.sql`), além das colunas já referidas (`products.showcase_position`, `customers.cart`, `account_tokens.payload`, tabela `customer_sessions`). Criar a pasta `storage/` ao lado de `app/`, com escrita para o PHP.

### 4.5 Design por fazer (adiado pelo utilizador)
- FAQ, contactos e rodapé.
- Design dos pop-ups das modalidades (já funcionam, com um design simples a partir dos textos do PDF).

### 4.6 Conteúdos por preencher (pedir à associação)
- **Respostas das FAQ** (`[A PREENCHER]` em `app/content.php`):
  - idade mínima;
  - experiência prévia;
  - equipamento necessário;
  - mensalidade e inscrição;
  - seguro desportivo;
  - detalhes da aula experimental.
- **Textos na página inicial** (`app/views/pages/home.php`):
  - frase de introdução às modalidades;
  - frase de introdução aos senseis;
- **Páginas legais:** as quatro têm proposta de texto (14/12/2026) em `app/content.php` (`privacidade`, `cookies`, `termos`, `trocas_devolucoes`), escrita a partir do que o site faz. Falta: o NIF da associação; confirmar o centro de arbitragem (provavelmente o CNIACC); prazos de conservação das mensagens e encomendas; enquadramento do IVA e como se emitem faturas/recibos; data de publicação. A direção deve rever tudo.
- **Fotos em falta:**
  - hero (torii ao pôr do sol), treino de grupo no dojo, retrato do Shihan Luís Coelho;
  - fotos das secções Sobre Nós (história, valores, atletas em `fotos_sobre`);
  - fotos de Kenpo e de Ju-Jitsu;
  - foto de grupo para o fundo dos membros e fotos dos 12 membros;
  - 3 fotos de atletas com os produtos vestidos, para a montra da loja (`fotos_montra` em `app/content.php`);
  - produtos da loja (carregados pela direção no painel).
- **Número de membros:** confirmar se os «+ 7 membros» (12 dos corpos sociais) é o que se quer mostrar, ou outro número de sócios.

### 4.7 Cinto 3D — pontas soltas
- **Mangas cortadas:** ficam cortadas nas margens do enquadramento. A alternativa é afastar a câmara, mas o nó fica mais pequeno.
- **Testes por fazer:** em telemóveis reais e em computadores com placa gráfica fraca, por causa do brilho de tecido, das sombras e da física ao passar o rato. Os testes foram feitos com uma placa gráfica simulada.
- **Se o kimono mudar outra vez:**
  - substituir `tools/cinto3d/modelo/kimono.glb`;
  - correr `node kimono.mjs`, `node bake.mjs` e `npm run build`;
  - confirmar que a cintura do modelo não passa de ~16,5 cm de meia-largura e ~12,4 cm à frente na altura do cinto (o script aperta o tecido, mas medidas parecidas dão melhor resultado).

### 4.8 Publicar na Hostinger
- Criar a base de dados, importar `sql/schema.sql` e criar `app/config.php` com as credenciais.
- A raiz pública tem de ser `public_html/`, com `app/` fora dela.
- Confirmar o PHP 8.2+ e a extensão GD.
- Confirmar que o PHP não executa em `uploads/`.
- Ativar HTTPS (as cookies ficam `Secure` automaticamente).
- Criar a conta da direção com `create-admin.php` (por SSH) ou de outra forma.
- Enviar também `app/vendor/phpmailer/`, que não está no Git.
- Preencher `mail` e `app_key` em `app/config.php`.

### 4.9 Pequenos
- (feito) `public_html/favicon.ico` criado a partir do `favicon-48.png`.

---

## 5. Ficheiros principais

| Onde | O quê |
|---|---|
| `app/routes.php` | Rotas do site público |
| `app/admin/routes.php`, `app/admin/*.php` | Painel da direção |
| `app/content.php` | Todos os textos e listas fixas, incluindo os membros |
| `app/views/pages/home.php` | Página inicial |
| `app/views/layout/base.php` | `<head>`; deteção do 3D (classe `gl3d`) |
| `app/auth.php`, `app/uploads.php`, `app/repo.php`, `app/helpers.php` | Sessões/CSRF, fotos, consultas, utilitários |
| `app/contact.php`, `app/mail.php`, `app/admin/messages.php` | Formulário de contacto, envio de email, mensagens no painel |
| `app/shop.php`, `app/views/partials/cart-body.php` | Loja da landing e carrinho (pop-up) |
| `app/customer.php`, `app/views/partials/account.php` | Contas de cliente (pop-up) |
| `app/orders.php`, `app/admin/orders.php`, `app/views/partials/order.php` | Encomendas, comprovativos e painel das encomendas |
| `public_html/assets/css/site.css`, `js/site.js` | Estilos e interações do site |
| `public_html/assets/css/admin.css`, `js/admin.js` | Estilos e interações do painel |
| `tools/cinto3d/` | Cinto 3D: `bake.mjs` (animação), `kimono.mjs` (preparação do kimono), `src/` (código do site: `site.js`, `physics.js`, `fabric.js`, `belt.js`) |
| `tools/cinto3d/src/estandarte.js`, `tools/cinto3d/estandarte_tex.py` | Estandarte 3D do hero (código e gerador das texturas) |
| `public_html/assets/js/3d/`, `public_html/assets/img/cinto3d/`, `public_html/assets/img/estandarte/` | Ficheiros gerados para o site (não editar à mão) |
| `app/admin/senseis.php`, `app/views/admin/sensei*.php` | Senseis no painel |
| `sql/schema.sql` | Estrutura da base de dados |
| `README.md` | Instalação e decisões técnicas |
