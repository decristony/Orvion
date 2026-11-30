<?php
declare(strict_types=1);

// Termos de Uso e Política de Privacidade da revista, nos três idiomas.
// Descrevem o que o código faz: mudou a coleta de dados, mude o texto e a data em LEGAL_VERSAO.

/** ['titulo', 'resumo', 'atualizado', 'secoes' => [[âncora, título, [parágrafo | lista]]]] */
function texto_legal(string $lang, string $doc): array
{
    $email = '<a href="mailto:' . CONTATO_EMAIL . '">' . CONTATO_EMAIL . '</a>';
    $link = fn(string $d, string $rotulo) => '<a href="' . url_legal($lang, $d) . '">' . $rotulo . '</a>';
    $anuncios = !empty(cfg('adsense', [])['ativo']);
    $funcao = "legal_$lang";
    return $funcao($doc, $email, $link, $anuncios);
}

function legal_pt(string $doc, string $email, callable $link, bool $anuncios): array
{
    $atualizado = 'Atualizado em 30/11/2026';
    if ($doc === 'termos') {
        return ['titulo' => 'Termos de Uso', 'atualizado' => $atualizado,
            'resumo' => 'Regras para ler, compartilhar e usar a revista ORVION com segurança.',
            'secoes' => [
                ['sobre', 'O que é a revista', [
                    'A revista ORVION é uma publicação gratuita da Orvion Web, disponível em orvionweb.com/blog. Não é um software por assinatura: para ler não há cadastro, senha nem cobrança. Ao navegar, você concorda com estes termos e com a ' . $link('privacidade', 'Política de Privacidade') . '.']],
                ['conteudo', 'Conteúdo informativo', [
                    'As matérias têm caráter informativo e não substituem consultoria técnica, jurídica, financeira ou de qualquer outra área. Os textos podem ser produzidos com apoio de ferramentas de inteligência artificial. Preços, recursos e regras de terceiros mudam: confira as fontes antes de decidir.']],
                ['autoria', 'Direitos autorais', [
                    'Textos, cartões e identidade visual pertencem à Orvion Web, salvo indicação em contrário. Imagens e marcas de terceiros pertencem aos respectivos donos.',
                    ['Você pode compartilhar o link e citar trechos curtos, com crédito e link para a matéria.',
                     'Não é permitido copiar matérias inteiras ou usar o conteúdo comercialmente sem autorização por escrito.']]],
                ['seguranca', 'Uso permitido e segurança', [
                    'Para proteger leitores e editores, não é permitido:',
                    ['tentar acessar o painel, contas ou áreas restritas sem autorização;',
                     'testar vulnerabilidades, sobrecarregar o servidor ou burlar limites de tentativas sem autorização por escrito;',
                     'enviar código malicioso, spam ou cadastrar o e-mail de outra pessoa na lista;',
                     'coletar dados em massa ou fazer-se passar pela Orvion Web.'],
                    'Encontrou uma falha de segurança? Avise por ' . $email . ' e não a divulgue antes da correção. Tentativas de acesso indevido podem ser bloqueadas e comunicadas às autoridades.']],
                ['editores', 'Área dos editores', [
                    'O painel é restrito a pessoas autorizadas pela Orvion Web. O login é pessoal e não pode ser emprestado. Use uma senha exclusiva, saia ao usar um aparelho compartilhado e avise na hora se suspeitar de uso indevido. O acesso pode ser suspenso a qualquer momento.']],
                ['linkedin', 'Compartilhamento e LinkedIn', [
                    'Os botões de compartilhar abrem o serviço escolhido (WhatsApp, LinkedIn ou Facebook), que tem termos e política próprios.',
                    'O editor que conecta a própria conta do LinkedIn aceita estes termos e a ' . $link('privacidade', 'Política de Privacidade') . ', e declara que:',
                    ['autoriza a revista a identificar a conta e a publicar somente quando ele clicar para publicar; nada é publicado automaticamente;',
                     'revisa o texto e a imagem e responde pelo que publicar;',
                     'cumpre também os termos do LinkedIn e pode desconectar a conta quando quiser.'],
                    'A revista ORVION não é afiliada nem endossada pelo LinkedIn.']],
                ['publicidade', 'Publicidade e links externos', [
                    'A revista exibe anúncios e links para sites de terceiros. Não controlamos esses sites e não respondemos pelo conteúdo ou pelas ofertas deles.']],
                ['responsabilidade', 'Disponibilidade e responsabilidade', [
                    'A revista é oferecida como está e pode ficar fora do ar ou mudar sem aviso. Na medida permitida pela lei, a Orvion Web não responde por decisões tomadas apenas com base nas matérias.']],
                ['mudancas', 'Mudanças, lei e contato', [
                    'Estes termos podem ser atualizados; a data no topo indica a versão em vigor. Aplica-se a lei brasileira. Dúvidas: ' . $email . '.']],
            ]];
    }
    $secoes = [
        ['responsavel', 'Quem é responsável', [
            'A Orvion Web é a responsável pelos dados tratados na revista ORVION (orvionweb.com/blog). Contato: ' . $email . '.']],
        ['leitores', 'Quem só lê', [
            'Não há cadastro e a revista não usa ferramentas de análise nem pixels de rede social.' . ($anuncios ? '' : ' Leitores não recebem cookies da revista.'),
            ['<strong>Visitas:</strong> somamos um total por matéria, sem identificar quem leu.',
             '<strong>Curtidas:</strong> guardamos um código irreversível gerado a partir do IP, só para contar uma curtida por rede.',
             '<strong>Lista de e-mail:</strong> se você entrar, guardamos o e-mail, o idioma e a data do aceite. O IP é usado por pouco tempo (janela de 15 minutos) para barrar abusos.',
             '<strong>No seu aparelho:</strong> matérias salvas, curtidas, tamanho da letra e modo escuro ficam no armazenamento do navegador.',
             '<strong>Servidor:</strong> o provedor de hospedagem pode registrar acessos (IP, navegador e horário) para operação e segurança.']]],
        ['editores', 'Editores', [
            'Do editor autorizado guardamos nome, login, a senha somente como resumo criptográfico (nunca o texto dela), a data do último acesso e, por pouco tempo, o IP de tentativas de entrada. O painel usa um cookie de sessão necessário (expira após 2 horas sem uso ou 12 horas no total) e uma marca no navegador para mostrar os atalhos de editor.']],
        ['linkedin', 'Dados do LinkedIn', [
            'Só tratamos dados do LinkedIn quando um editor conecta a própria conta, depois de aceitar os termos. Pedimos o mínimo: identificação básica (openid e profile) e permissão para publicar (w_member_social).',
            ['Guardamos o nome, o identificador da conta, a chave de acesso cifrada e a validade dela, além do registro do aceite (data e versão).',
             'Ao publicar, guardamos o identificador do post, a data e quem publicou.',
             'Não recebemos a sua senha do LinkedIn, e-mail, contatos nem mensagens.',
             'Nada é publicado sem um clique do próprio editor.']]],
        ['finalidade', 'Para que usamos e com que base', [
            ['Enviar destaques da revista: com o seu consentimento.',
             'Conectar e publicar no LinkedIn: com o consentimento do editor.',
             'Proteger o site, controlar o acesso ao painel e medir a leitura: legítimo interesse.']]],
        ['terceiros', 'Com quem há compartilhamento', [
            'Não vendemos dados. Participam do funcionamento:',
            array_merge(['a Hostinger, que hospeda o site;',
                'o Google Fonts: seu navegador busca as fontes nos servidores do Google, que recebem o seu IP;',
                'o LinkedIn, quando um editor conecta a conta;',
                'WhatsApp, LinkedIn ou Facebook, somente quando você clica para compartilhar ou falar conosco.'],
                $anuncios ? ['o Google AdSense, que pode usar cookies para exibir e medir anúncios. Você controla isso em adssettings.google.com.'] : [])]],
        ['prazo', 'Por quanto tempo', [
            ['Tentativas de entrada e de cadastro: apagadas após a janela de 15 minutos.',
             'E-mail da lista: até você pedir para sair.',
             'Conexão com o LinkedIn: até o editor desconectar.',
             'Conta de editor e registro de aceite: enquanto o acesso existir ou for preciso comprovar o consentimento.']]],
        ['apagar', 'Como apagar dados ou revogar o acesso', [
            ['<strong>LinkedIn:</strong> use o botão Desconectar na tela de compartilhamento do painel (apaga a chave e os dados da conta) e, se quiser, remova o aplicativo nas configurações de privacidade do LinkedIn.',
             '<strong>Lista de e-mail ou conta de editor:</strong> peça a exclusão por ' . $email . '.',
             '<strong>No aparelho:</strong> limpe os dados do site no navegador.']]],
        ['direitos', 'Seus direitos (LGPD)', [
            'Pela Lei 13.709/2018 você pode confirmar o tratamento, acessar, corrigir, apagar e levar seus dados, saber com quem foram compartilhados e revogar o consentimento. Escreva para ' . $email . '. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).']],
        ['seguranca', 'Segurança', [
            'Usamos conexão HTTPS, senhas protegidas por resumo criptográfico, chaves do LinkedIn cifradas, limite de tentativas e banco de dados fora da pasta pública. Nenhum sistema é infalível: se algo afetar seus dados, avisaremos como a lei exige.']],
        ['mudancas', 'Mudanças', ['Se o tratamento mudar, atualizaremos esta página e a data no topo. Veja também os ' . $link('termos', 'Termos de Uso') . '.']],
    ];
    return ['titulo' => 'Política de Privacidade', 'atualizado' => $atualizado,
        'resumo' => 'Quais dados a revista ORVION trata, para quê e como apagar.', 'secoes' => $secoes];
}

function legal_en(string $doc, string $email, callable $link, bool $anuncios): array
{
    $atualizado = 'Updated on November 30, 2026';
    if ($doc === 'termos') {
        return ['titulo' => 'Terms of Use', 'atualizado' => $atualizado,
            'resumo' => 'Rules for reading, sharing and using ORVION magazine safely.',
            'secoes' => [
                ['sobre', 'What the magazine is', [
                    'ORVION magazine is a free publication by Orvion Web at orvionweb.com/blog. It is not subscription software: reading requires no account, password or payment. By browsing you agree to these terms and to the ' . $link('privacidade', 'Privacy Policy') . '.']],
                ['conteudo', 'Informational content', [
                    'Articles are informational and do not replace technical, legal, financial or any other professional advice. Texts may be produced with the help of artificial intelligence tools. Third-party prices, features and rules change: check the sources before deciding.']],
                ['autoria', 'Copyright', [
                    'Texts, cards and visual identity belong to Orvion Web unless stated otherwise. Third-party images and brands belong to their owners.',
                    ['You may share the link and quote short excerpts, with credit and a link to the article.',
                     'Copying whole articles or using the content commercially requires written permission.']]],
                ['seguranca', 'Acceptable use and security', [
                    'To protect readers and editors, you may not:',
                    ['try to access the editor panel, accounts or restricted areas without permission;',
                     'test vulnerabilities, overload the server or bypass attempt limits without written permission;',
                     'send malicious code or spam, or add someone else\'s email to the list;',
                     'harvest data in bulk or impersonate Orvion Web.'],
                    'Found a security flaw? Report it to ' . $email . ' and do not disclose it before it is fixed. Unauthorized access attempts may be blocked and reported to authorities.']],
                ['editores', 'Editor area', [
                    'The panel is restricted to people authorized by Orvion Web. Logins are personal and must not be shared. Use a unique password, sign out on shared devices and report any suspected misuse at once. Access may be suspended at any time.']],
                ['linkedin', 'Sharing and LinkedIn', [
                    'The share buttons open the chosen service (WhatsApp, LinkedIn or Facebook), which has its own terms and policy.',
                    'An editor who connects their own LinkedIn account accepts these terms and the ' . $link('privacidade', 'Privacy Policy') . ', and declares that they:',
                    ['authorize the magazine to identify the account and to publish only when they click to publish; nothing is published automatically;',
                     'review the text and image and are responsible for what they publish;',
                     'also follow LinkedIn\'s terms and may disconnect the account at any time.'],
                    'ORVION magazine is not affiliated with or endorsed by LinkedIn.']],
                ['publicidade', 'Advertising and external links', [
                    'The magazine shows ads and links to third-party sites. We do not control them and are not responsible for their content or offers.']],
                ['responsabilidade', 'Availability and liability', [
                    'The magazine is provided as is and may be unavailable or change without notice. To the extent permitted by law, Orvion Web is not liable for decisions based solely on its articles.']],
                ['mudancas', 'Changes, law and contact', [
                    'These terms may be updated; the date at the top shows the version in force. Brazilian law applies. Questions: ' . $email . '.']],
            ]];
    }
    $secoes = [
        ['responsavel', 'Who is responsible', [
            'Orvion Web is the controller of the data processed by ORVION magazine (orvionweb.com/blog). Contact: ' . $email . '.']],
        ['leitores', 'If you only read', [
            'There is no sign-up and the magazine uses no analytics tools or social media pixels.' . ($anuncios ? '' : ' Readers get no cookies from the magazine.'),
            ['<strong>Visits:</strong> we keep a total per article, without identifying readers.',
             '<strong>Likes:</strong> we store an irreversible code derived from the IP address, only to count one like per network.',
             '<strong>Email list:</strong> if you join, we store your email, language and consent date. Your IP is used briefly (15 minute window) to stop abuse.',
             '<strong>On your device:</strong> saved articles, likes, font size and dark mode stay in the browser storage.',
             '<strong>Server:</strong> the hosting provider may log accesses (IP, browser and time) for operation and security.']]],
        ['editores', 'Editors', [
            'For authorized editors we store name, login, the password only as a cryptographic hash, last access date and, briefly, the IP of sign-in attempts. The panel uses one necessary session cookie (it expires after 2 idle hours or 12 hours in total) and a browser flag to show editor shortcuts.']],
        ['linkedin', 'LinkedIn data', [
            'We process LinkedIn data only when an editor connects their own account, after accepting the terms. We ask for the minimum: basic identification (openid and profile) and permission to publish (w_member_social).',
            ['We store the name, account identifier, the encrypted access token and its expiry, plus the consent record (date and version).',
             'When publishing, we store the post identifier, the date and who published.',
             'We do not receive your LinkedIn password, email, contacts or messages.',
             'Nothing is published without the editor\'s own click.']]],
        ['finalidade', 'Why we use data and on what basis', [
            ['Sending magazine highlights: your consent.',
             'Connecting and publishing on LinkedIn: the editor\'s consent.',
             'Protecting the site, controlling panel access and measuring readership: legitimate interest.']]],
        ['terceiros', 'Who the data is shared with', [
            'We do not sell data. These services take part:',
            array_merge(['Hostinger, which hosts the site;',
                'Google Fonts: your browser fetches fonts from Google servers, which receive your IP;',
                'LinkedIn, when an editor connects an account;',
                'WhatsApp, LinkedIn or Facebook, only when you click to share or contact us.'],
                $anuncios ? ['Google AdSense, which may use cookies to show and measure ads. You can control this at adssettings.google.com.'] : [])]],
        ['prazo', 'How long we keep it', [
            ['Sign-in and sign-up attempts: deleted after the 15 minute window.',
             'List email: until you ask to leave.',
             'LinkedIn connection: until the editor disconnects.',
             'Editor account and consent record: while access exists or consent must be proven.']]],
        ['apagar', 'How to delete data or revoke access', [
            ['<strong>LinkedIn:</strong> use the Disconnect button on the panel sharing screen (it deletes the token and account data) and, if you wish, remove the app in LinkedIn privacy settings.',
             '<strong>Email list or editor account:</strong> request deletion at ' . $email . '.',
             '<strong>On your device:</strong> clear the site data in your browser.']]],
        ['direitos', 'Your rights', [
            'Under Brazil\'s data protection law (LGPD, Law 13.709/2018) you may confirm processing, access, correct, delete and port your data, learn who received it and withdraw consent. Write to ' . $email . '. You may also complain to the Brazilian data protection authority (ANPD).']],
        ['seguranca', 'Security', [
            'We use HTTPS, hashed passwords, encrypted LinkedIn tokens, attempt limits and a database outside the public folder. No system is flawless: if something affects your data, we will notify as the law requires.']],
        ['mudancas', 'Changes', ['If processing changes, we will update this page and the date at the top. See also the ' . $link('termos', 'Terms of Use') . '.']],
    ];
    return ['titulo' => 'Privacy Policy', 'atualizado' => $atualizado,
        'resumo' => 'What data ORVION magazine processes, why, and how to delete it.', 'secoes' => $secoes];
}

function legal_es(string $doc, string $email, callable $link, bool $anuncios): array
{
    $atualizado = 'Actualizado el 30/11/2026';
    if ($doc === 'termos') {
        return ['titulo' => 'Términos de Uso', 'atualizado' => $atualizado,
            'resumo' => 'Reglas para leer, compartir y usar la revista ORVION con seguridad.',
            'secoes' => [
                ['sobre', 'Qué es la revista', [
                    'La revista ORVION es una publicación gratuita de Orvion Web en orvionweb.com/blog. No es un software por suscripción: para leer no hace falta cuenta, contraseña ni pago. Al navegar aceptas estos términos y la ' . $link('privacidade', 'Política de Privacidad') . '.']],
                ['conteudo', 'Contenido informativo', [
                    'Los artículos son informativos y no sustituyen el asesoramiento técnico, jurídico, financiero ni de ninguna otra área. Los textos pueden producirse con ayuda de herramientas de inteligencia artificial. Los precios, funciones y reglas de terceros cambian: revisa las fuentes antes de decidir.']],
                ['autoria', 'Derechos de autor', [
                    'Los textos, tarjetas e identidad visual pertenecen a Orvion Web, salvo indicación contraria. Las imágenes y marcas de terceros pertenecen a sus dueños.',
                    ['Puedes compartir el enlace y citar fragmentos cortos, con crédito y enlace al artículo.',
                     'Copiar artículos completos o usar el contenido comercialmente requiere autorización escrita.']]],
                ['seguranca', 'Uso permitido y seguridad', [
                    'Para proteger a lectores y editores, no está permitido:',
                    ['intentar acceder al panel, cuentas o áreas restringidas sin autorización;',
                     'probar vulnerabilidades, sobrecargar el servidor o saltarse los límites de intentos sin autorización escrita;',
                     'enviar código malicioso o spam, o inscribir el correo de otra persona;',
                     'recopilar datos en masa o hacerse pasar por Orvion Web.'],
                    '¿Encontraste un fallo de seguridad? Avisa a ' . $email . ' y no lo divulgues antes de la corrección. Los intentos de acceso indebido pueden bloquearse y denunciarse a las autoridades.']],
                ['editores', 'Área de editores', [
                    'El panel está restringido a personas autorizadas por Orvion Web. El acceso es personal y no se presta. Usa una contraseña única, cierra sesión en equipos compartidos y avisa de inmediato si sospechas un uso indebido. El acceso puede suspenderse en cualquier momento.']],
                ['linkedin', 'Compartir y LinkedIn', [
                    'Los botones de compartir abren el servicio elegido (WhatsApp, LinkedIn o Facebook), que tiene sus propios términos y política.',
                    'El editor que conecta su cuenta de LinkedIn acepta estos términos y la ' . $link('privacidade', 'Política de Privacidad') . ', y declara que:',
                    ['autoriza a la revista a identificar la cuenta y a publicar solo cuando haga clic para publicar; nada se publica automáticamente;',
                     'revisa el texto y la imagen y responde por lo que publica;',
                     'cumple también los términos de LinkedIn y puede desconectar la cuenta cuando quiera.'],
                    'La revista ORVION no está afiliada ni respaldada por LinkedIn.']],
                ['publicidade', 'Publicidad y enlaces externos', [
                    'La revista muestra anuncios y enlaces a sitios de terceros. No los controlamos ni respondemos por su contenido u ofertas.']],
                ['responsabilidade', 'Disponibilidad y responsabilidad', [
                    'La revista se ofrece tal como está y puede dejar de estar disponible o cambiar sin aviso. En la medida permitida por la ley, Orvion Web no responde por decisiones basadas solo en los artículos.']],
                ['mudancas', 'Cambios, ley y contacto', [
                    'Estos términos pueden actualizarse; la fecha de arriba indica la versión vigente. Se aplica la ley brasileña. Dudas: ' . $email . '.']],
            ]];
    }
    $secoes = [
        ['responsavel', 'Quién es responsable', [
            'Orvion Web es responsable de los datos tratados en la revista ORVION (orvionweb.com/blog). Contacto: ' . $email . '.']],
        ['leitores', 'Si solo lees', [
            'No hay registro y la revista no usa herramientas de analítica ni píxeles de redes sociales.' . ($anuncios ? '' : ' Los lectores no reciben cookies de la revista.'),
            ['<strong>Visitas:</strong> sumamos un total por artículo, sin identificar quién leyó.',
             '<strong>Me gusta:</strong> guardamos un código irreversible generado a partir de la IP, solo para contar uno por red.',
             '<strong>Lista de correo:</strong> si te apuntas, guardamos el correo, el idioma y la fecha del consentimiento. La IP se usa poco tiempo (ventana de 15 minutos) para frenar abusos.',
             '<strong>En tu dispositivo:</strong> artículos guardados, me gusta, tamaño de letra y modo oscuro quedan en el almacenamiento del navegador.',
             '<strong>Servidor:</strong> el proveedor de alojamiento puede registrar accesos (IP, navegador y hora) para operación y seguridad.']]],
        ['editores', 'Editores', [
            'De cada editor autorizado guardamos nombre, usuario, la contraseña solo como resumen criptográfico, la fecha del último acceso y, por poco tiempo, la IP de los intentos de entrada. El panel usa una cookie de sesión necesaria (caduca tras 2 horas sin uso o 12 horas en total) y una marca en el navegador para mostrar los atajos de editor.']],
        ['linkedin', 'Datos de LinkedIn', [
            'Solo tratamos datos de LinkedIn cuando un editor conecta su cuenta, tras aceptar los términos. Pedimos lo mínimo: identificación básica (openid y profile) y permiso para publicar (w_member_social).',
            ['Guardamos el nombre, el identificador de la cuenta, la clave de acceso cifrada y su validez, además del registro del consentimiento (fecha y versión).',
             'Al publicar, guardamos el identificador de la publicación, la fecha y quién publicó.',
             'No recibimos tu contraseña de LinkedIn, correo, contactos ni mensajes.',
             'Nada se publica sin un clic del propio editor.']]],
        ['finalidade', 'Para qué los usamos y con qué base', [
            ['Enviar lo destacado de la revista: con tu consentimiento.',
             'Conectar y publicar en LinkedIn: con el consentimiento del editor.',
             'Proteger el sitio, controlar el acceso al panel y medir la lectura: interés legítimo.']]],
        ['terceiros', 'Con quién se comparten', [
            'No vendemos datos. Participan en el funcionamiento:',
            array_merge(['Hostinger, que aloja el sitio;',
                'Google Fonts: tu navegador descarga las fuentes de servidores de Google, que reciben tu IP;',
                'LinkedIn, cuando un editor conecta su cuenta;',
                'WhatsApp, LinkedIn o Facebook, solo cuando haces clic para compartir o contactarnos.'],
                $anuncios ? ['Google AdSense, que puede usar cookies para mostrar y medir anuncios. Puedes controlarlo en adssettings.google.com.'] : [])]],
        ['prazo', 'Cuánto tiempo', [
            ['Intentos de entrada y de registro: se borran tras la ventana de 15 minutos.',
             'Correo de la lista: hasta que pidas salir.',
             'Conexión con LinkedIn: hasta que el editor se desconecte.',
             'Cuenta de editor y registro de consentimiento: mientras exista el acceso o deba probarse el consentimiento.']]],
        ['apagar', 'Cómo borrar datos o revocar el acceso', [
            ['<strong>LinkedIn:</strong> usa el botón Desconectar en la pantalla de compartir del panel (borra la clave y los datos de la cuenta) y, si quieres, quita la aplicación en la privacidad de LinkedIn.',
             '<strong>Lista de correo o cuenta de editor:</strong> pide el borrado en ' . $email . '.',
             '<strong>En tu dispositivo:</strong> borra los datos del sitio en el navegador.']]],
        ['direitos', 'Tus derechos', [
            'Según la ley brasileña de protección de datos (LGPD, Ley 13.709/2018) puedes confirmar el tratamiento, acceder, corregir, borrar y portar tus datos, saber con quién se compartieron y retirar el consentimiento. Escribe a ' . $email . '. También puedes reclamar ante la autoridad brasileña (ANPD).']],
        ['seguranca', 'Seguridad', [
            'Usamos HTTPS, contraseñas protegidas con resumen criptográfico, claves de LinkedIn cifradas, límite de intentos y base de datos fuera de la carpeta pública. Ningún sistema es infalible: si algo afecta tus datos, avisaremos como exige la ley.']],
        ['mudancas', 'Cambios', ['Si cambia el tratamiento, actualizaremos esta página y la fecha de arriba. Consulta también los ' . $link('termos', 'Términos de Uso') . '.']],
    ];
    return ['titulo' => 'Política de Privacidad', 'atualizado' => $atualizado,
        'resumo' => 'Qué datos trata la revista ORVION, para qué y cómo borrarlos.', 'secoes' => $secoes];
}
