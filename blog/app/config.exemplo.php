<?php
// Padrões da revista. Para mudar algo ou guardar segredos, crie um config.php com apenas as chaves
// alteradas, na pasta de dados do servidor (orvion-blog-dados/). Ele nunca vai para o repositório.
return [
    'url' => 'https://orvionweb.com/blog',   // sem barra no final; o caminho define a subpasta
    // Idiomas que os buscadores podem indexar: true (todos), false (nenhum) ou uma lista.
    'indexar' => true,
    'fuso' => 'America/Sao_Paulo',
    // Chave pedida em /painel/instalar para criar o primeiro editor. Gere uma longa e aleatória.
    'chave_instalacao' => '',
    // SHA-256 de uma segunda chave aceita na instalação, para não depender do gerenciador de arquivos.
    // Só o resumo fica aqui (a chave é longa e aleatória). Vale apenas enquanto não há nenhum editor.
    // SHA-256 da chave de recuperação (/painel/recuperar): troca a senha de um editor quando ninguém
    // consegue entrar. Vale uma vez só; para outra, gere chave nova e publique o resumo novo.
    'chave_recuperacao_hash' => '8f91ebd213e8c45685c6f69f1517eea29fdfc0e1506feaa734abfbaac8236f01',
    'chave_instalacao_hash' => 'e8c55f2829b022e81d954fe6a406e4bfe874994839534157df505e405b8b1a49',
    // true apenas em desenvolvimento (mostra erros na tela).
    'depurar' => false,
    // Publicação no LinkedIn (veja o README). Sem esses dados, o painel oferece só a publicação manual.
    'linkedin' => [
        'client_id' => '',
        'client_secret' => '',
        'chave_cifra' => '',                  // 32+ caracteres aleatórios; protege os tokens salvos no banco
    ],
    'adsense' => [
        'ativo' => false,                     // false mostra anúncios da própria Orvion nos espaços
        'cliente' => 'ca-pub-3056386409890854',
        'slots' => [
            'topo' => ['slot' => '2411625975', 'formato' => 'auto'],
            'lateral' => ['slot' => '2411625975', 'formato' => 'auto'],
            'feed' => ['slot' => '9990908107', 'formato' => 'fluid', 'layout_key' => '-64+cd-k-7b+ol'],
            'artigo' => ['slot' => '5041833755', 'formato' => 'fluid', 'layout' => 'in-article'],
            'fim' => ['slot' => '2032527034', 'formato' => 'autorelaxed'],
        ],
    ],
];
