<?php
declare(strict_types=1);

// Textos do PDF "Textos para Website 2026". Classes, FAQ, notícias e eventos passam para a BD na Fase 2.

$kenpoP = 'O Kenpo é um sistema de artes marciais com origens históricas ligadas ao Chuan-Fa ou "Lei do Punho". Com raízes associadas à tradição do Templo Shaolin e aos exercícios originais desenvolvidos para fortalecer o corpo e a mente dos praticantes, o Kenpo é uma disciplina completa de autodefesa e desenvolvimento pessoal.';
$jujitsuP = 'O Ju-Jitsu é uma arte marcial tradicional japonesa cujo significado se traduz em "arte da flexibilidade" ou "arte da doçura". Esta disciplina baseia-se na aplicação de técnicas eficientes de projeções, alavancas articulares, estrangulamentos e controlo do oponente, permitindo maximizar a eficácia através do aproveitamento da força do adversário.';

$morada1 = 'Rua Almirante Cândido dos Reis, 36-B';
$morada2 = '2135-259 Samora Correia, Portugal';

return [
    'nome' => 'Associação Desportiva Marcial Samora Correia',
    'morada1' => $morada1,
    'morada2' => $morada2,
    'email' => 'associacaodesportivamarcialsc@gmail.com',
    'telefone' => '(+351) 912 849 179',
    'whatsapp' => '351912849179',          // mesmo número, para a ligação wa.me
    'facebook' => 'https://facebook.com/admsc19',
    'instagram' => 'https://instagram.com/admsc__',

    'boas_vindas' => [
        'Bem-vindo à Associação Desportiva Marcial Samora Correia (ADMSC). Somos uma escola de artes marciais dedicada ao ensino, desenvolvimento e formação humana através da prática de Kenpo e Ju-Jitsu.',
        'Representantes do Kuroishi Ryu Bujutsu em Portugal, promovemos a saúde, a disciplina, o respeito e a autodefesa para todas as idades num ambiente seguro e familiar.',
    ],

    'destaques' => [
        ['Formação Marcial e Humana', 'Treino técnico aliado ao desenvolvimento de valores éticos, disciplina e autocontrolo.'],
        ['Representação Nacional', 'Escola representativa da linha Kuroishi Ryu Bujutsu em Portugal (Kuroishi Ryu Kenpo e Kuroishi Ryu Ju-Jitsu).'],
        ['Para Todas as Idades', 'Classes estruturadas desde a infância até ao escalão sénior, com acompanhamento adaptado.'],
    ],

    'kenpo_texto' => $kenpoP,
    'jujitsu_texto' => $jujitsuP,
    'classes_kenpo' => ['Infantis', 'Iniciados', 'Juvenis', 'Seniores'],
    'classes_jujitsu' => ['Sénior'],
    /* Idades de cada classe (enviadas pela associação a 14/12/2026). */
    'idades' => [
        'Kenpo' => ['Infantis' => '3–6 anos', 'Iniciados' => '7–10 anos', 'Juvenis' => '11–13 anos', 'Seniores' => '14+ anos'],
        'Ju-Jitsu' => ['Sénior' => 'Todas as idades', 'Ju-Jitsu Sénior' => 'Todas as idades'],   // o pop-up chama-lhe «Ju-Jitsu Sénior»
    ],

    'historia' => [
        'A Associação Desportiva Marcial Samora Correia tem como propósito a promoção e o ensino das artes marciais na comunidade, aliando a preparação física à transmissão de valores morais fundamentais.',
        'Como representantes do Kuroishi Ryu Bujutsu em Portugal, enquadramos a nossa prática em duas linhas marciais de excelência: Kuroishi Ryu Kenpo e Kuroishi Ryu Ju-Jitsu. Atualmente, a nossa escola acolhe cerca de 110 atletas de diversos escalões etários, consolidando um percurso de dedicação, espírito de equipa e compromisso com o bem-estar dos nossos alunos.',
    ],
    'visao' => 'Acreditamos que a prática das artes marciais é um caminho contínuo de autoaperfeiçoamento. O nosso trabalho foca-se na formação integral do cidadão, promovendo:',
    'valores' => [
        ['Respeito e Humildade', 'Valorização dos colegas, treinadores e comunidade.'],
        ['Disciplina e Autocontrolo', 'Desenvolvimento da capacidade de concentração, resiliência e gestão emocional.'],
        ['Saúde e Bem-Estar', 'Promoção da condição física, equilíbrio mental e hábitos de vida saudáveis.'],
    ],
    'atletas' => '110',
    /* Fotos da secção Sobre Nós, em public_html/assets/img/ (ex.: 'sobre/historia-1.jpg').
       null mostra um espaço reservado. Em 'valores', uma foto por valor, pela mesma ordem. */
    'fotos_sobre' => [
        'historia' => [null, null, null],
        'valores' => ['sobre/valores-respeito.jpg', null, null],
        'atletas' => [null, null, null],
    ],
    /* Montra da loja (página inicial): fotos de atletas com os produtos vestidos, que vão alternando enquanto não
       se escolhe um produto. Em public_html/assets/img/ (ex.: 'loja/montra-1.jpg'); null mostra um espaço reservado. */
    'fotos_montra' => [null, null, null],

    /* Secção "Conhece os membros" e pop-up dos corpos sociais (fonte: admsamora.com/direcao).
       Fotos em public_html/assets/img/ (ex.: 'membros/luis-coelho.jpg'); null mostra um espaço reservado. */
    'membros_fundo' => null,   // foto de grupo da associação, por trás da secção (fica muito esbatida)
    'corpos_sociais' => [
        'Direção' => [
            ['Luís da Silva Coelho', 'Presidente', null],
            ['Gonçalo Ferreira Coelho', 'Vice-Presidente', null],
            ['Sofia Silva', 'Tesoureira', null],
            ['Fábio Miguel Ferreiro do Carmo', 'Vogal', null],
            ['João Paulo Matos Nascimento Ferreira', 'Vogal', null],
            ['João Paulo do Carmo David Ganhão', 'Vogal', null],
        ],
        'Mesa da Assembleia Geral' => [
            ['Paulo Silva Esfola', 'Presidente', null],
            ['Rodrigo Amaral Rego', 'Secretário', null],
            ['João Paulo Almeida Marques Pinto', 'Vogal', null],
        ],
        'Conselho Fiscal' => [
            ['Sílvia Marisa Soares Maximiliano de Oliveira', 'Presidente', null],
            ['David José dos Santos Albino', 'Secretário', null],
            ['Samuel Alexandre Monteiro Soares', 'Vogal', null],
        ],
    ],

    'faq' => [
        ['Qual é a idade mínima para começar?', '[A PREENCHER]'],
        ['Preciso de experiência prévia?', '[A PREENCHER]'],
        ['Qual a diferença entre Kenpo e Ju-Jitsu?', 'O Kenpo é um sistema de artes marciais com origens ligadas ao Chuan-Fa e à tradição do Templo Shaolin, uma disciplina completa de autodefesa e desenvolvimento pessoal. O Ju-Jitsu é uma arte marcial tradicional japonesa baseada em projeções, alavancas articulares, estrangulamentos e controlo do oponente, aproveitando a força do adversário.'],
        ['Onde são os treinos?', $morada1 . ', ' . $morada2 . '.'],
        ['Posso fazer uma aula experimental?', 'Visite as nossas instalações e conheça de perto a nossa escola, ou deixe-nos uma mensagem no formulário de contacto. [A PREENCHER — detalhes da aula experimental]'],
        ['Que equipamento preciso?', '[A PREENCHER]'],
        ['Quanto custa a mensalidade e a inscrição?', '[A PREENCHER]'],
        ['Os atletas têm seguro desportivo?', '[A PREENCHER]'],
    ],

    /* Página /trocas-e-devolucoes. Proposta de texto: rever com a direção antes de publicar. */
    'trocas_devolucoes' => [
        ['A quem se aplica', 'Estas condições aplicam-se às compras feitas na loja do site da ADMSC. O pagamento é feito por transferência bancária e as encomendas são levantadas na academia, em ' . $morada1 . ', ' . $morada2 . '. Não fazemos envios.'],
        ['Desistir da compra (14 dias)', "Nas compras feitas no site, tens 14 dias, a contar do dia em que levantas a encomenda, para desistir da compra sem teres de indicar o motivo (Decreto-Lei n.º 24/2014).\n\nPara isso, envia-nos um email para associacaodesportivamarcialsc@gmail.com com o número da encomenda (ex.: ADMSC-00012) e os artigos que queres devolver. Depois, entrega os artigos na academia nos 14 dias seguintes. Como a devolução é feita na academia, não tem custos."],
        ['Trocas de tamanho', 'Podes trocar um artigo por outro tamanho nos 14 dias a seguir ao levantamento, na academia, desde que o artigo esteja por usar, com as etiquetas e na embalagem original. A troca depende de haver stock do tamanho pretendido; se não houver, podes optar pela devolução e pelo reembolso.'],
        ['Estado dos artigos devolvidos', 'Os artigos devem ser devolvidos por usar, com as etiquetas e na embalagem original. Se um artigo for devolvido usado ou danificado para além do necessário para o experimentar, podemos descontar ao reembolso a perda de valor.'],
        ['Reembolsos', 'O reembolso é feito por transferência bancária, para o IBAN que nos indicares, no prazo de 14 dias a contar do dia em que nos comunicas a desistência. Podemos aguardar a entrega dos artigos na academia antes de fazer o reembolso.'],
        ['Encomendas por pagar ou por levantar', "Se ainda não pagaste, não precisas de fazer nada: a encomenda é cancelada automaticamente se o pagamento não chegar em 5 dias úteis. Se já pagaste e queres cancelar antes de levantar, envia-nos um email com o número da encomenda e devolvemos o valor pago nos 14 dias seguintes."],
        ['Artigos com defeito', 'Os artigos têm a garantia legal de conformidade de 3 anos (Decreto-Lei n.º 84/2021). Se um artigo tiver defeito, fala connosco por email, com o número da encomenda e, se possível, uma fotografia. Conforme o caso, reparamos, trocamos o artigo, reduzimos o preço ou devolvemos o valor pago.'],
        ['Exceções', 'Não aceitamos a devolução de artigos feitos por medida ou personalizados a teu pedido (por exemplo, com nome bordado), exceto se tiverem defeito.'],
        ['Reclamações', "Podes apresentar reclamação no Livro de Reclamações Eletrónico (www.livroreclamacoes.pt).\n\nEm caso de litígio, podes recorrer a uma entidade de resolução alternativa de litígios de consumo: [A CONFIRMAR — centro de arbitragem competente para a zona de Samora Correia]."],
    ],

    /* Páginas /privacidade, /cookies e /termos. Propostas de texto (14/12/2026), escritas a partir do que o site faz:
       rever com a direção antes de publicar. Falta o NIF e confirmar o centro de arbitragem e os prazos marcados. */
    'privacidade' => [
        ['Quem trata os teus dados', "A Associação Desportiva Marcial Samora Correia (ADMSC), NIF [A PREENCHER], com sede em " . $morada1 . ', ' . $morada2 . ", é a responsável pelo tratamento dos dados pessoais recolhidos neste site.\n\nPara qualquer assunto sobre os teus dados, escreve para associacaodesportivamarcialsc@gmail.com."],
        ['Que dados recolhemos e para quê', "Formulário de contacto: nome, email, telefone (se o indicares), a modalidade de interesse e a mensagem. Servem só para te responder. Só os tratamos com o teu consentimento, que dás ao enviar o formulário e que fica registado com a data.\n\nConta de cliente: nome, email, telefone (se o indicares), a password (guardada de forma cifrada, que nem nós conseguimos ler) e o carrinho. Servem para entrares na conta, veres as tuas encomendas e guardares o carrinho.\n\nEncomendas: nome, email, telefone, observações, os artigos encomendados e o comprovativo de pagamento que envias (que pode mostrar dados da tua conta bancária). Servem para processar a encomenda, confirmar o pagamento e avisar-te quando está pronta para levantar. A base legal é a execução do contrato de compra.\n\nSegurança: para evitar abusos (por exemplo, tentativas repetidas de adivinhar uma password), registamos durante pouco tempo o endereço IP ou o email usados nos envios e nas entradas. Estes registos são apagados automaticamente ao fim de cerca de um dia."],
        ['Durante quanto tempo', "Mensagens de contacto: até o assunto estar resolvido; depois são apagadas pela direção [A CONFIRMAR — prazo, por exemplo 12 meses].\n\nConta de cliente: enquanto a conta existir. Podes apagá-la quando quiseres, na tua área de cliente.\n\nEncomendas e comprovativos: pelo tempo necessário para cumprir as obrigações legais e contabilísticas da associação [A CONFIRMAR — prazo com o contabilista]. Se apagares a conta, as encomendas ficam guardadas, sem ligação à conta, por esse motivo."],
        ['Quem tem acesso', "Só a direção da ADMSC, no painel de gestão do site. Os comprovativos de pagamento ficam guardados numa área do servidor que não é acessível pela internet.\n\nPara o site funcionar recorremos a duas empresas que tratam os dados por nossa conta: o alojamento do site (Hostinger) e o serviço de email (Google, através do Gmail da associação), que entrega as mensagens do formulário e os avisos das encomendas.\n\nNão vendemos nem cedemos os teus dados a terceiros e não os usamos para publicidade."],
        ['Mapa', 'O mapa da secção «A nossa academia» só é carregado do Google Maps se carregares em «Mostrar mapa». Nesse momento, o Google recebe o teu endereço IP e pode usar cookies próprios, segundo a política de privacidade do Google. As ligações «Como chegar» abrem o Google Maps numa nova janela.'],
        ['Menores', 'Se tens menos de 13 anos, pede a um pai, mãe ou encarregado de educação que nos contacte ou faça a compra por ti.'],
        ['Os teus direitos', "Podes pedir para aceder aos teus dados, corrigi-los, apagá-los, limitar ou opor-te ao seu tratamento e recebê-los num formato de uso corrente. Quando o tratamento se baseia no consentimento, podes retirá-lo a qualquer momento, sem afetar o que foi feito antes.\n\nPara isso, escreve para associacaodesportivamarcialsc@gmail.com. Respondemos no prazo de um mês.\n\nSe achares que os teus dados não estão a ser bem tratados, podes apresentar reclamação à Comissão Nacional de Proteção de Dados (www.cnpd.pt)."],
        ['Alterações', 'Esta política pode ser atualizada. A versão em vigor é sempre a que está nesta página. Última atualização: [A PREENCHER — data de publicação].'],
    ],
    'cookies' => [
        ['O que são', 'Cookies são pequenos ficheiros que um site guarda no teu browser para se lembrar de informação entre páginas ou visitas.'],
        ['Que cookies usamos', "Este site usa apenas cookies técnicos, necessários para funcionar. Não usamos cookies de estatísticas, de publicidade nem de redes sociais, por isso não te pedimos consentimento para eles.\n\nadmsc_carrinho — guarda os artigos do carrinho. Dura 30 dias.\n\nadmsc_cliente — mantém-te com sessão iniciada na tua conta de cliente. Dura 30 dias e é apagado quando terminas a sessão.\n\nadmsc_aviso, admsc_aviso_conta e admsc_aviso_encomenda — mostram uma mensagem de confirmação depois de enviares um formulário. Duram 1 minuto.\n\nadmsc_sid — sessão do painel de gestão; só é usado pela direção da ADMSC. Dura até fechares o browser.\n\nAlém dos cookies, o site guarda no browser (sessionStorage) uma indicação de que já viste a animação de entrada, para não a repetir. É apagada quando fechas o separador."],
        ['Cookies de terceiros', 'O site não carrega conteúdos de outras empresas, com uma exceção: se carregares em «Mostrar mapa», o mapa é carregado do Google Maps, e o Google pode guardar os seus próprios cookies, segundo a política de cookies do Google.'],
        ['Como gerir os cookies', 'Podes apagar ou bloquear cookies nas definições do teu browser. Se bloqueares os cookies deste site, o carrinho e a conta de cliente deixam de funcionar.'],
    ],
    'termos' => [
        ['Quem somos', "Este site pertence à Associação Desportiva Marcial Samora Correia (ADMSC), NIF [A PREENCHER], com sede em " . $morada1 . ', ' . $morada2 . ".\n\nContactos: associacaodesportivamarcialsc@gmail.com · (+351) 912 849 179."],
        ['Utilização do site', 'Ao usar este site, aceitas estes termos. Os textos, fotografias, logótipos e restantes conteúdos pertencem à ADMSC ou são usados com autorização, e não podem ser copiados para outros fins sem a nossa autorização.'],
        ['Loja: preços e artigos', "Os preços estão em euros e são os preços finais a pagar [A CONFIRMAR — enquadramento do IVA com o contabilista]. Não há custos de envio, porque as encomendas são levantadas na academia.\n\nAs fotografias dos artigos são ilustrativas; podem existir pequenas diferenças de cor."],
        ['Como funciona uma encomenda', "1. Escolhes os artigos e o tamanho, e finalizas a compra com o teu nome, email e telefone. Os artigos ficam reservados para ti.\n\n2. Recebes por email o número da encomenda (por exemplo, ADMSC-00012), o valor e os dados para a transferência bancária. Tens 5 dias úteis para pagar. Põe o número da encomenda no descritivo da transferência.\n\n3. Envias o comprovativo de pagamento pelo link do email ou na tua área de cliente.\n\n4. Quando confirmarmos o pagamento e a encomenda estiver pronta, avisamos-te por email para a levantares na academia.\n\nSe o pagamento não chegar em 5 dias úteis, a encomenda é cancelada automaticamente e os artigos voltam a ficar disponíveis."],
        ['Pagamento', 'O pagamento é feito apenas por transferência bancária para a conta da associação. Não aceitamos pagamentos no site e nunca te pedimos dados do cartão.'],
        ['Levantamento', 'As encomendas são levantadas na academia, em ' . $morada1 . ', ' . $morada2 . ', depois do aviso por email. Não fazemos envios.'],
        ['Faturas', 'O site não emite faturas nem recibos. [A CONFIRMAR — como a associação emite a fatura ou o recibo, e se é preciso indicar o NIF nas observações da encomenda.]'],
        ['Trocas, devoluções e garantia', 'As condições de desistência, trocas, devoluções e garantia estão na página «Trocas e devoluções».'],
        ['Conta de cliente', 'És responsável por manter a tua password em segurança. Podes apagar a conta quando quiseres, na tua área de cliente.'],
        ['Reclamações e litígios', "Estes termos regem-se pela lei portuguesa.\n\nPodes apresentar reclamação no Livro de Reclamações Eletrónico (www.livroreclamacoes.pt). Em caso de litígio, podes recorrer a uma entidade de resolução alternativa de litígios de consumo: [A CONFIRMAR — centro de arbitragem competente para a zona de Samora Correia]."],
        ['Alterações', 'Estes termos podem ser atualizados. Aplicam-se a cada encomenda os termos em vigor no momento em que foi feita. Última atualização: [A PREENCHER — data de publicação].'],
    ],

    /* Horários dos treinos (pop-up #horarios), da tabela «Horários — Época Desportiva 2026/2027», versão 1.0
       (com os nomes das classes do PDF de textos: Infantis, Iniciados, Juvenis, Seniores).
       Cada bloco: [início, fim, [dia (0 = segunda) => [classe ou null, modalidade]]]. */
    'horarios' => [
        'epoca' => '2026/2027',
        'em_vigor' => '31 de agosto de 2026',
        'dias' => ['Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira'],
        'blocos' => [
            ['18:00', '18:45', [0 => ['Infantis', 'Kenpo'], 2 => ['Infantis', 'Kenpo']]],
            ['19:00', '20:00', [0 => ['Iniciados', 'Kenpo'], 1 => ['Juvenis', 'Kenpo'], 2 => ['Iniciados', 'Kenpo'], 3 => ['Juvenis', 'Kenpo']]],
            ['20:00', '21:15', [0 => [null, 'Ju-Jitsu'], 1 => ['Seniores', 'Kenpo'], 2 => [null, 'Ju-Jitsu'], 3 => ['Seniores', 'Kenpo']]],
        ],
    ],

    'venha_treinar' => 'Visita as nossas instalações e conhece de perto a nossa escola. O nosso empenho reside em proporcionar um ambiente seguro, profissional e focado no crescimento desportivo e pessoal de cada atleta.',

    'modalidades' => [
        '/modalidades/kenpo' => [
            'nome' => 'Kenpo',
            'foto' => '[FOTO — Kenpo]',
            'resumo' => 'Kenpo na ADMSC, em Samora Correia: disciplina completa de autodefesa e desenvolvimento pessoal, com classes dos Infantis aos Seniores.',
            'texto' => [$kenpoP],
            'beneficios' => [
                ['Para Crianças', 'Promove a disciplina, o autocontrolo, o respeito pelas regras e a coordenação motora fundamental para o crescimento saudável. Fortalece a confiança e o espírito de equipa.'],
                ['Para Adultos', 'Melhora a condição física geral, a força e a flexibilidade. Desenvolve técnicas eficazes de autodefesa, auxiliando igualmente na redução do stresse e no reforço da autoconfiança e resiliência diárias.'],
            ],
            'classes_intro' => 'A oferta formativa de Kenpo está organizada em quatro classes preparadas para responder às exigências de cada etapa de desenvolvimento:',
            'classes' => ['Infantis', 'Iniciados', 'Juvenis', 'Seniores'],
        ],
        '/modalidades/ju-jitsu' => [
            'nome' => 'Ju-Jitsu',
            'foto' => '[FOTO — Ju-Jitsu]',
            'resumo' => 'Ju-Jitsu na ADMSC, em Samora Correia: arte marcial tradicional japonesa com um estudo abrangente de autodefesa pessoal.',
            'texto' => [
                $jujitsuP,
                'Distingue-se de abordagens desportivas modernas por integrar um estudo abrangente de autodefesa pessoal, incluindo trabalho a mãos vazias e o conhecimento de técnicas tradicionais.',
            ],
            'beneficios' => [
                ['Condicionamento Físico', 'Treino integral que desenvolve equilíbrio, agilidade, coordenação e resistência.'],
                ['Autodefesa Eficaz', 'Aprendizagem de conceitos e técnicas pragmáticas para neutralizar agressões de forma segura.'],
                ['Equilíbrio Mental', 'Exercício focado na gestão do stresse, no foco, na tomada de decisão sob pressão e no fortalecimento da autoestimulação positiva.'],
            ],
            'classes_intro' => null,
            'classes' => ['Ju-Jitsu Sénior'],
        ],
    ],
];
