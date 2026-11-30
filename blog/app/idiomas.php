<?php
declare(strict_types=1);

const IDIOMAS = [
    'pt' => ['hreflang' => 'pt-BR', 'nome' => 'Português', 'categoria' => 'categoria'],
    'en' => ['hreflang' => 'en', 'nome' => 'English', 'categoria' => 'category'],
    'es' => ['hreflang' => 'es', 'nome' => 'Español', 'categoria' => 'categoria'],
];

// chave interna => [slug e nome em cada idioma]
const CATEGORIAS = [
    'ia-para-negocios' => ['pt' => ['ia-para-negocios', 'Inteligência Artificial'], 'en' => ['ai-for-business', 'Artificial Intelligence'], 'es' => ['ia-para-negocios', 'Inteligencia Artificial']],
    'marketing-digital' => ['pt' => ['marketing-digital', 'Marketing'], 'en' => ['marketing', 'Marketing'], 'es' => ['marketing-digital', 'Marketing']],
    'vendas-online' => ['pt' => ['vendas-online', 'Vendas Online'], 'en' => ['online-sales', 'Online Sales'], 'es' => ['ventas-online', 'Ventas Online']],
    'sites' => ['pt' => ['sites', 'Sites'], 'en' => ['websites', 'Websites'], 'es' => ['sitios-web', 'Sitios Web']],
    'seo' => ['pt' => ['seo', 'SEO'], 'en' => ['seo', 'SEO'], 'es' => ['seo', 'SEO']],
    'performance' => ['pt' => ['performance', 'Performance'], 'en' => ['performance', 'Performance'], 'es' => ['rendimiento', 'Rendimiento']],
    'novidades' => ['pt' => ['novidades', 'Notícias'], 'en' => ['news', 'News'], 'es' => ['noticias', 'Noticias']],
];

const TEXTOS = [
    'pt' => [
        'para_voce' => 'Para você', 'escolhas' => 'Em órbita', 'salvos' => 'Salvos', 'artigos' => 'Artigos', 'contato' => 'Contato', 'salvar' => 'Salvar para depois', 'sem_salvos' => 'Você ainda não salvou nenhum artigo. Toque no marcador para guardar um.', 'curtir' => 'Curtir', 'letra' => 'Tamanho da letra', 'escuro' => 'Modo escuro', 'voltar_pag' => 'Voltar', 'todos' => 'Todos os artigos', 'fechar' => 'Fechar',
        'lema' => 'Tecnologia aplicada ao seu negócio', 'revista' => 'Revista de tecnologia e negócios',
        'destaque' => 'Matéria de capa', 'em_orbita' => 'Em órbita', 'recentes' => 'Recém-publicados',
        'explore' => 'Explore por assunto', 'ver_tudo' => 'Ver tudo', 'ler' => 'Ler matéria', 'min' => 'min de leitura',
        'buscar' => 'Buscar', 'busca_ph' => 'O que você quer resolver?', 'resultados' => 'Resultados para',
        'nada' => 'Nada por aqui ainda.', 'nada_idioma' => 'Estamos preparando os primeiros artigos neste idioma.',
        'neste' => 'Neste artigo', 'compartilhar' => 'Compartilhar', 'copiar' => 'Copiar link', 'copiado' => 'Link copiado',
        'continue' => 'Continue explorando', 'proximo' => 'Leia em seguida', 'publicidade' => 'Publicidade',
        'atualizado' => 'Atualizado em', 'por' => 'Por', 'equipe' => 'Equipe Orvion', 'inicio' => 'Início',
        'anterior' => 'Anteriores', 'mais' => 'Mais artigos', 'menu' => 'Menu', 'pular' => 'Ir para o conteúdo',
        'cta_titulo' => 'Seu site pode trabalhar tanto quanto você', 'cta_texto' => 'A Orvion cria sites, landing pages e lojas virtuais pensados para aparecer no Google e gerar contatos.',
        'cta_botao' => 'Falar no WhatsApp', 'nao_achou' => 'Página não encontrada', 'voltar' => 'Voltar para a capa',
    ],
    'en' => [
        'para_voce' => 'For you', 'escolhas' => 'In orbit', 'salvos' => 'Saved', 'artigos' => 'Stories', 'contato' => 'Contact', 'salvar' => 'Save for later', 'sem_salvos' => 'No saved stories yet. Tap the bookmark to keep one.', 'curtir' => 'Like', 'letra' => 'Text size', 'escuro' => 'Dark mode', 'voltar_pag' => 'Back', 'todos' => 'All stories', 'fechar' => 'Close',
        'lema' => 'Technology put to work for your business', 'revista' => 'Technology and business magazine',
        'destaque' => 'Cover story', 'em_orbita' => 'In orbit', 'recentes' => 'Latest',
        'explore' => 'Explore by topic', 'ver_tudo' => 'See all', 'ler' => 'Read story', 'min' => 'min read',
        'buscar' => 'Search', 'busca_ph' => 'What do you want to solve?', 'resultados' => 'Results for',
        'nada' => 'Nothing here yet.', 'nada_idioma' => 'We are preparing the first articles in this language.',
        'neste' => 'In this article', 'compartilhar' => 'Share', 'copiar' => 'Copy link', 'copiado' => 'Link copied',
        'continue' => 'Keep exploring', 'proximo' => 'Read next', 'publicidade' => 'Advertisement',
        'atualizado' => 'Updated on', 'por' => 'By', 'equipe' => 'Orvion Team', 'inicio' => 'Home',
        'anterior' => 'Newer', 'mais' => 'Older', 'menu' => 'Menu', 'pular' => 'Skip to content',
        'cta_titulo' => 'Your website can work as hard as you do', 'cta_texto' => 'Orvion builds websites, landing pages and online stores designed to rank on Google and bring in leads.',
        'cta_botao' => 'Chat on WhatsApp', 'nao_achou' => 'Page not found', 'voltar' => 'Back to the cover',
    ],
    'es' => [
        'para_voce' => 'Para ti', 'escolhas' => 'En órbita', 'salvos' => 'Guardados', 'artigos' => 'Artículos', 'contato' => 'Contacto', 'salvar' => 'Guardar para después', 'sem_salvos' => 'Todavía no guardaste ningún artículo. Toca el marcador para guardar uno.', 'curtir' => 'Me gusta', 'letra' => 'Tamaño de letra', 'escuro' => 'Modo oscuro', 'voltar_pag' => 'Volver', 'todos' => 'Todos los artículos', 'fechar' => 'Cerrar',
        'lema' => 'Tecnología aplicada a tu negocio', 'revista' => 'Revista de tecnología y negocios',
        'destaque' => 'Artículo de portada', 'em_orbita' => 'En órbita', 'recentes' => 'Recién publicados',
        'explore' => 'Explora por tema', 'ver_tudo' => 'Ver todo', 'ler' => 'Leer artículo', 'min' => 'min de lectura',
        'buscar' => 'Buscar', 'busca_ph' => '¿Qué quieres resolver?', 'resultados' => 'Resultados para',
        'nada' => 'Todavía no hay nada aquí.', 'nada_idioma' => 'Estamos preparando los primeros artículos en este idioma.',
        'neste' => 'En este artículo', 'compartilhar' => 'Compartir', 'copiar' => 'Copiar enlace', 'copiado' => 'Enlace copiado',
        'continue' => 'Sigue explorando', 'proximo' => 'Lee a continuación', 'publicidade' => 'Publicidad',
        'atualizado' => 'Actualizado el', 'por' => 'Por', 'equipe' => 'Equipo Orvion', 'inicio' => 'Inicio',
        'anterior' => 'Más nuevos', 'mais' => 'Más antiguos', 'menu' => 'Menú', 'pular' => 'Ir al contenido',
        'cta_titulo' => 'Tu sitio puede trabajar tanto como tú', 'cta_texto' => 'Orvion crea sitios, landing pages y tiendas en línea pensadas para aparecer en Google y generar contactos.',
        'cta_botao' => 'Escribir por WhatsApp', 'nao_achou' => 'Página no encontrada', 'voltar' => 'Volver a la portada',
    ],
];

const MESES = [
    'pt' => ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'],
    'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    'es' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'],
];

function t(string $lang, string $chave): string
{
    return TEXTOS[$lang][$chave] ?? $chave;
}

function data_curta(string $utc, string $lang): string
{
    $d = local($utc);
    return $d->format('j') . ' ' . MESES[$lang][(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

function categoria_nome(string $cat, string $lang): string
{
    return CATEGORIAS[$cat][$lang][1] ?? $cat;
}

function url_categoria(string $cat, string $lang): string
{
    return "/$lang/" . IDIOMAS[$lang]['categoria'] . '/' . (CATEGORIAS[$cat][$lang][0] ?? $cat) . '/';
}

function categoria_por_slug(string $slug, string $lang): ?string
{
    foreach (CATEGORIAS as $chave => $nomes) {
        if ($nomes[$lang][0] === $slug) {
            return $chave;
        }
    }
    return null;
}
