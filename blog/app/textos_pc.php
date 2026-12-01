<?php
declare(strict_types=1);

// Textos que só aparecem no layout de computador.
const TEXTOS_PC = [
    'pt' => [
        'slogan' => 'Tecnologia, negócios e conhecimento aplicado.', 'busca' => 'Buscar guias, tutoriais, comparativos...', 'mais_menu' => 'Mais',
        'ultimos' => 'Últimos artigos', 'perguntas' => 'Perguntas que a revista responde', 'assunto' => 'Explore por assunto', 'artigo_um' => 'artigo', 'artigo_varios' => 'artigos', 'ver_todos' => 'Ver todos', 'mais_lidas' => 'Mais lidas', 'recomendados' => 'Para você',
        'guias' => 'Guias em destaque', 'todos_filtro' => 'Todos', 'dica' => 'Dica do dia', 'ver_dica' => 'Ver dica',
        'faixa' => [['noticia', 'Artigos novos', 'toda semana'], ['tutorial', 'Passo a passo', 'com exemplos práticos'], ['estrela', 'Fontes citadas', 'para você conferir'], ['pessoa', 'Feito para', 'pequenas empresas']],
        'news_titulo' => 'Entre na lista da revista', 'news_texto' => 'Deixe seu e-mail para receber nossos destaques. Sem spam e você pode sair quando quiser.',
        'news_campo' => 'Seu melhor e-mail', 'news_botao' => 'Quero entrar', 'news_aceite' => 'Aceito receber e-mails da Orvion e li a',
        'news_ok' => 'Pronto, seu e-mail entrou na lista.', 'news_erro' => 'Não deu certo. Confira o e-mail e o aceite.',
        'privacidade' => 'Política de Privacidade', 'categorias' => 'Categorias', 'empresa' => 'Empresa', 'fale' => 'Fale conosco',
        'sobre' => 'Sobre a Orvion', 'anuncie' => 'Anuncie', 'termos' => 'Termos de Uso', 'direitos' => 'Todos os direitos reservados.',
        'indice' => 'Índice do artigo', 'relacionados' => 'Artigos relacionados', 'anterior_s' => 'Destaque anterior', 'proximo_s' => 'Próximo destaque',
    ],
    'en' => [
        'slogan' => 'Technology, business and applied knowledge.', 'busca' => 'Search guides, tutorials, comparisons...', 'mais_menu' => 'More',
        'ultimos' => 'Latest articles', 'perguntas' => 'Questions the magazine answers', 'assunto' => 'Explore by topic', 'artigo_um' => 'article', 'artigo_varios' => 'articles', 'ver_todos' => 'See all', 'mais_lidas' => 'Most read', 'recomendados' => 'For you',
        'guias' => 'Featured guides', 'todos_filtro' => 'All', 'dica' => 'Tip of the day', 'ver_dica' => 'See the tip',
        'faixa' => [['noticia', 'New articles', 'every week'], ['tutorial', 'Step by step', 'with practical examples'], ['estrela', 'Sources cited', 'so you can check'], ['pessoa', 'Made for', 'small businesses']],
        'news_titulo' => 'Join the magazine list', 'news_texto' => 'Leave your email to get our highlights. No spam, leave whenever you want.',
        'news_campo' => 'Your best email', 'news_botao' => 'Join', 'news_aceite' => 'I agree to receive emails from Orvion and have read the',
        'news_ok' => 'Done, your email is on the list.', 'news_erro' => 'That did not work. Check the email and the consent box.',
        'privacidade' => 'Privacy Policy', 'categorias' => 'Categories', 'empresa' => 'Company', 'fale' => 'Contact us',
        'sobre' => 'About Orvion', 'anuncie' => 'Advertise', 'termos' => 'Terms of Use', 'direitos' => 'All rights reserved.',
        'indice' => 'In this article', 'relacionados' => 'Related articles', 'anterior_s' => 'Previous highlight', 'proximo_s' => 'Next highlight',
    ],
    'es' => [
        'slogan' => 'Tecnología, negocios y conocimiento aplicado.', 'busca' => 'Buscar guías, tutoriales, comparativas...', 'mais_menu' => 'Más',
        'ultimos' => 'Últimos artículos', 'perguntas' => 'Preguntas que responde la revista', 'assunto' => 'Explora por tema', 'artigo_um' => 'artículo', 'artigo_varios' => 'artículos', 'ver_todos' => 'Ver todos', 'mais_lidas' => 'Lo más leído', 'recomendados' => 'Para ti',
        'guias' => 'Guías destacadas', 'todos_filtro' => 'Todos', 'dica' => 'Consejo del día', 'ver_dica' => 'Ver consejo',
        'faixa' => [['noticia', 'Artículos nuevos', 'cada semana'], ['tutorial', 'Paso a paso', 'con ejemplos prácticos'], ['estrela', 'Fuentes citadas', 'para que compruebes'], ['pessoa', 'Hecho para', 'pequeñas empresas']],
        'news_titulo' => 'Únete a la lista de la revista', 'news_texto' => 'Deja tu correo para recibir lo destacado. Sin spam y puedes salir cuando quieras.',
        'news_campo' => 'Tu mejor correo', 'news_botao' => 'Quiero entrar', 'news_aceite' => 'Acepto recibir correos de Orvion y he leído la',
        'news_ok' => 'Listo, tu correo está en la lista.', 'news_erro' => 'No funcionó. Revisa el correo y la aceptación.',
        'privacidade' => 'Política de Privacidad', 'categorias' => 'Categorías', 'empresa' => 'Empresa', 'fale' => 'Contáctanos',
        'sobre' => 'Sobre Orvion', 'anuncie' => 'Anúnciate', 'termos' => 'Términos de Uso', 'direitos' => 'Todos los derechos reservados.',
        'indice' => 'En este artículo', 'relacionados' => 'Artículos relacionados', 'anterior_s' => 'Destacado anterior', 'proximo_s' => 'Destacado siguiente',
    ],
];

function tp(string $lang, string $chave): string
{
    return TEXTOS_PC[$lang][$chave];
}

// Dados reais da empresa (os mesmos publicados em orvionweb.com).
const CONTATO_EMAIL = 'weborvion@gmail.com';
const REDE_INSTAGRAM = 'https://www.instagram.com/orvionweb/';
const REDE_LINKEDIN = 'https://www.linkedin.com/company/orvion-web/';

// Páginas legais da própria revista. A versão fica registrada no aceite do editor.
const LEGAL_VERSAO = '2026-11-30';
const LEGAL_SLUGS = [
    'pt' => ['termos' => 'termos-de-uso', 'privacidade' => 'politica-de-privacidade'],
    'en' => ['termos' => 'terms-of-use', 'privacidade' => 'privacy-policy'],
    'es' => ['termos' => 'terminos-de-uso', 'privacidade' => 'politica-de-privacidad'],
];

function url_legal(string $lang, string $doc): string
{
    return "/$lang/" . LEGAL_SLUGS[$lang][$doc] . '/';
}
