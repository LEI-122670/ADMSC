# ADMSC

Site e loja da Associação Desportiva Marcial Samora Correia. PHP 8 puro, MySQL/MariaDB (PDO), HTML/CSS/JS sem frameworks. Alojamento: Hostinger (Apache).

## Estrutura

**O site público é uma só página (landing).** Carrinho, notícias, modalidades, associação e conta abrem em pop-ups
(`<dialog class="modal">`) dentro dela; os endereços antigos (`/loja`, `/carrinho`, `/noticias/...`, `/modalidades/...`,
`/associacao`, `/login`, `/checkout`) levam à landing com o pop-up certo aberto. À parte ficam só os textos legais
(`/privacidade`, `/cookies`, `/termos`, `/trocas-e-devolucoes`) e o painel (`/admin`).


- `public_html/` — raiz pública (front controller `index.php`, `assets/`, `uploads/`)
- `app/` — código fora da raiz pública (rotas, vistas, conteúdos, base de dados)
- `sql/schema.sql` — estrutura da base de dados

## Ambiente local (XAMPP)

1. Instalar o XAMPP (PHP 8.2+) e ligar **Apache** e **MySQL** no XAMPP Control Panel.
2. Acrescentar a `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

   ```apache
   Listen 8080
   <VirtualHost *:8080>
       ServerName localhost
       DocumentRoot "C:/caminho/para/ADMSC/public_html"
       <Directory "C:/caminho/para/ADMSC/public_html">
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   e reiniciar o Apache. O site fica em http://localhost:8080.
3. Criar a base de dados `admsc` (utf8mb4) e um utilizador só com acesso a ela, e carregar `sql/schema.sql`.
4. Copiar `app/config.example.php` para `app/config.php` e preencher as credenciais. Este ficheiro não vai para o Git.
5. No `php.ini` do XAMPP, ativar `extension=gd` (as fotos carregadas são reduzidas e perdem os metadados, como a localização GPS) e reiniciar o Apache.
6. Criar a conta da direção: `C:\xampp\php\php.exe app/cli/create-admin.php` (pede email, nome e password; a password não aparece no ecrã). Correr outra vez com o mesmo email serve para mudar a password.

## Painel de administração

Em `/admin` (login em `/admin/login`). Tem:

- **Notícias:** título, descrição e fotos. A data é o momento em que se publica. Podem ficar em rascunho.
- **Eventos:** data, horas, local e descrição. Vão alimentar o calendário.
- **Loja:** produtos com preço, promoção (com datas opcionais), tamanhos com stock, fotos e opção de ficar oculto.
- **Mensagens:** mensagens do formulário de contacto (por ler / lidas, responder por email, apagar).
- **Conta:** mudar a password (termina as sessões noutros dispositivos).

Segurança: sessões com cookie HttpOnly/SameSite=Lax (Secure em HTTPS), sessão renovada no login e termina após 2 h sem atividade, CSRF em todos os POST, limite de 5 tentativas falhadas por email e 20 por IP em 15 minutos, fotos validadas pelo conteúdo e gravadas com nome aleatório em `public_html/uploads/` (onde o PHP não executa).

## Formulário de contacto

Na página inicial, secção «Vem treinar connosco». Cada mensagem fica guardada no painel (`/admin/mensagens`) e é enviada
por email à associação (o «Responder» do email responde a quem escreveu); quem a envia recebe uma confirmação curta,
com texto fixo. Funciona com e sem JavaScript.

- **Envio de email:** PHPMailer 6.9.3 em `app/vendor/phpmailer/` (fora do Git: ao publicar, enviar esta pasta também).
  Preencher `'mail'` em `app/config.php` (ver `app/config.example.php`). Com o Gmail é preciso a verificação em 2 passos
  e uma palavra-passe de aplicação. Sem `'mail'`, as mensagens ficam só no painel.
- **`'app_key'`** em `app/config.php`: chave secreta que assina o formulário (há um comando no exemplo para a gerar).
- **Base de dados:** tabela `contact_messages` (no fim de `sql/schema.sql`).
- **Proteções:** token assinado (outros sites não conseguem enviar; envios em menos de 3 s são recusados), campo-armadilha
  para robôs, 5 envios por IP e 3 por email por hora, consentimento obrigatório (guardado com a data). Não se guarda o IP.

## Loja

- **Montra na página inicial** (design L2, «um produto de cada vez»):
  - Sem produto escolhido, alternam as fotos de atletas com os produtos vestidos (`fotos_montra` em `app/content.php`).
  - Ao escolher um produto aparecem a primeira foto dele, o preço (com a promoção) e os tamanhos; os esgotados ficam riscados.
  - Mostra todos os produtos visíveis (as miniaturas deslizam quando são muitos). No painel, «Ordem na loja» (1 a 12)
    põe um produto à frente; os outros seguem por nome.
- **Carrinho** (pop-up `#carrinho`; o conteúdo vem de `/carrinho/conteudo`):
  - Fica num cookie assinado com a `app_key` (sem sessões no site público). Guarda só os tamanhos e as quantidades.
  - Preços e stock são sempre lidos da base de dados; as quantidades ficam limitadas ao stock (e a 10 por tamanho).
  - Só aceita alterações vindas do próprio site (Origin/Referer) e o cookie é SameSite=Lax.
  - Funciona com e sem JavaScript.
- **Ainda por fazer:** finalizar a compra (pagamento e entrega, por decidir) e encomendas.
- **Base de dados:** coluna `products.showcase_position`.

## Contas de cliente

Opcionais, em pop-ups na landing (`#conta`, `#nova-password`). Código em `app/customer.php` e `app/views/partials/account.php`.

- **Criar conta:** nome, email e password (mínimo de 10 caracteres) e aceitar a política de privacidade. A conta só fica
  ativa ao abrir o link enviado por email (48 h). O nome e a password ficam guardados no próprio link e só são aplicados
  ao confirmar: quem criar uma conta com o email de outra pessoa não fica com acesso a ela.
- **Entrar:** email e password (5 falhas por email e 20 por IP em 15 minutos). «Esqueci-me da password» envia um link
  (1 hora, só serve uma vez). As respostas não revelam se um email tem conta.
- **Sessão:** cookie com um código aleatório (na base de dados só o SHA-256, tabela `customer_sessions`), 30 dias renovados
  com o uso. Não usa as sessões do PHP (as do painel têm outras regras). Mudar a password termina as outras sessões.
- **Área de cliente:** dados (nome e telefone), encomendas (vazio até haver encomendas), carrinho, mudar a password, terminar
  sessão e apagar a conta (com a password).
- **Carrinho na conta** (`customers.cart`): ao entrar junta-se ao do dispositivo; ao sair, sai do dispositivo.
- **Formulário de contacto:** com sessão iniciada vem preenchido.
- **Sem email configurado**, criar conta e recuperar a password aparecem como «em breve».
- **Testes locais do email:** com `env` = `local` e a variável de ambiente `ADMSC_SMTP_TEST=host:porta`, os emails vão para
  um servidor SMTP de teste (ex.: `php -S` arrancado com essa variável).

## Decisões

- **Contas:** têm conta a direção (painel de administração) e, opcionalmente, os clientes da loja. Também se pode comprar sem conta. (Alteração ao handoff, que previa só a conta da direção na v1.)
- **Passwords:** só se guarda o `password_hash()`. Os tokens de reposição/confirmação guardam-se como SHA-256.
- **Datas:** a base de dados trabalha em UTC; a apresentação converte para Europe/Lisbon.

## Cinto 3D (secção de modalidades)

A animação do nó é feita com Three.js (exceção à regra de não usar bibliotecas, aprovada para este efeito).
O código-fonte está em `tools/cinto3d/src/` e gera `public_html/assets/js/3d/` (cinto, estandarte do hero e o Three.js partilhado, em módulos ES):

```
cd tools/cinto3d
npm install
node kimono.mjs   # modelo/kimono.glb -> site + superfície do kimono para a física
node bake.mjs     # simulação física do nó -> public_html/assets/img/cinto3d/cinto_anim.bin
npm run build     # -> public_html/assets/js/3d/
```

A animação (passos 3 e 4: o nó a apertar e o nó final) é pré-calculada por `bake.mjs`:

- o nó segue o desenho do modelo, do laço largo (K2) ao nó apertado (K3), sem voltas a atravessarem-se;
- as pontas são física (`src/physics.js`): comprimento fixo, peso, inércia, rigidez de fita (quase não dobra de lado),
  atrito e colisões com o corpo, com o nó e uma com a outra. Cada parte da fita lembra-se de que lado da outra estava,
  por isso nunca a atravessa;
- a animação começa com o nó já feito e folgado, com as mãos a segurar as pontas para os lados (este estado também é
  obtido por física, numa preparação que não é gravada); o nó aperta, as mãos largam e o nó trava com o ângulo de
  saída das pontas, que descaem com o peso;
- o algodão tem amortecimento interno: a fita balança mas não vibra.

No fim da animação a mesma física continua no browser: o rato funciona como uma mão que roça nas pontas e as leva
consigo (força contínua, sem choques), e o cálculo pára quando o cinto assenta. `DEBUG=1 node bake.mjs` mostra o esticamento, os atravessamentos corrigidos
e a maior aceleração (tremor).

O kimono vem de `tools/cinto3d/modelo/kimono.glb` (modelo original). `kimono.mjs` prepara-o para o site: apaga a parte de trás (a câmara é fixa, de frente), aperta o tecido debaixo do cinto e encosta-o às bordas, completa as normais que faltem, guarda o tamanho da trama de cada peça, simplifica a malha, converte as texturas para WebP (relevo a 512 px, o resto a 1024 px) e comprime a geometria (meshopt), com o glTF-Transform e o sharp (só ferramentas de preparação, não vão para o site). Também gera `src/kimonoSurface.js`, a frente do tecido onde as pontas do cinto assentam. No site, `src/fabric.js` junta ao tecido uma trama de algodão gerada no browser e o brilho aveludado do algodão (sheen); o cinto projeta sombras suaves no kimono. Se o kimono não carregar, aparece o manequim.

As texturas estão em `public_html/assets/img/cinto3d/`. O ficheiro só é descarregado quando a secção se aproxima;
sem WebGL 2 (ou enquanto carrega) aparece o cinto em SVG.
