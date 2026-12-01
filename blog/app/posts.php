<?php
declare(strict_types=1);

const NO_AR = "status = 'publicado' AND publicado_em <= ?";

const LARGURAS_FOTO = [480, 960];

/** Cria (uma vez) as versões menores de uma foto enviada e devolve o srcset; vazio se não der. */
function srcset_foto(string $url): string
{
    if (!preg_match('~^/uploads/\d{4}/\d{2}/[a-z0-9-]+\.jpg$~', $url) || !is_file($arquivo = pasta_publica() . $url)) {
        return '';
    }
    $largura = getimagesize($arquivo)[0] ?? 0;
    $lista = [];
    foreach (LARGURAS_FOTO as $w) {
        if ($largura <= $w) {
            continue;
        }
        $menor = substr($url, 0, -4) . "-w$w.jpg";
        if (!is_file(pasta_publica() . $menor)) {
            $origem = @imagecreatefromjpeg($arquivo);
            if (!$origem) {
                return '';
            }
            // reamostragem por área: reduz sem serrilhar texto e linhas finas
            $h = (int) round(imagesy($origem) * $w / imagesx($origem));
            $copia = imagecreatetruecolor($w, $h);
            imagecopyresampled($copia, $origem, 0, 0, 0, 0, $w, $h, imagesx($origem), imagesy($origem));
            imageinterlace($copia, true);
            imagejpeg($copia, pasta_publica() . $menor, 84);
        }
        $lista[] = "$menor {$w}w";
    }
    $lista[] = "$url {$largura}w";
    return implode(', ', $lista);
}

/** Endereço da versão de uma largura (ou o original, se não existir). */
function foto_menor(string $url, int $w): string
{
    srcset_foto($url);
    $menor = substr($url, 0, -4) . "-w$w.jpg";
    return is_file(pasta_publica() . $menor) ? $menor : $url;
}

function url_post(array $p): string
{
    return "/{$p['lang']}/{$p['slug']}/";
}

function minutos(string $html): int
{
    return max(1, (int) ceil(count(preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY)) / 210));
}

/** Posts no ar, do mais novo para o mais antigo. */
function listar(string $lang, int $limite, int $pular = 0, ?string $categoria = null, string $busca = ''): array
{
    $sql = 'SELECT * FROM posts WHERE lang = ? AND ' . NO_AR;
    $p = [$lang, agora()];
    if ($categoria) {
        $sql .= ' AND categoria = ?';
        $p[] = $categoria;
    }
    if ($busca !== '') {
        $sql .= " AND (titulo LIKE ? ESCAPE '\\' OR resumo LIKE ? ESCAPE '\\' OR html LIKE ? ESCAPE '\\')";
        $termo = '%' . addcslashes($busca, '%_\\') . '%';
        array_push($p, $termo, $termo, $termo);
    }
    $sql .= ' ORDER BY publicado_em DESC, id DESC LIMIT ' . $limite . ' OFFSET ' . $pular;
    return q($sql, $p)->fetchAll();
}

function achar_post(string $lang, string $slug): ?array
{
    return q('SELECT * FROM posts WHERE lang = ? AND slug = ? AND ' . NO_AR, [$lang, $slug, agora()])->fetch() ?: null;
}

/** [lang => url] das versões publicadas do mesmo artigo (para hreflang e seletor de idioma). */
function traducoes(string $chave): array
{
    $saida = [];
    foreach (q('SELECT lang, slug FROM posts WHERE chave = ? AND ' . NO_AR, [$chave, agora()]) as $r) {
        $saida[$r['lang']] = url_post($r);
    }
    return $saida;
}

/** Categorias que têm artigo no ar neste idioma (menu sem página vazia). */
function categorias_com_posts(string $lang): array
{
    $com = q('SELECT DISTINCT categoria FROM posts WHERE lang = ? AND ' . NO_AR, [$lang, agora()])->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_intersect(array_keys(CATEGORIAS), $com));
}

/**
 * Banner de capa: a mais nova abre, a mais lida vem em seguida e as próximas novas completam.
 * $posts vem do mais novo para o mais antigo. Sem nenhuma leitura ainda, ficam as mais novas.
 */
function destaques_capa(string $lang, array $posts, int $quantos = 3): array
{
    if (!$posts) {
        return [];
    }
    $lida = q('SELECT p.* FROM posts p JOIN visitas v ON v.post_id = p.id WHERE p.lang = ? AND p.id <> ? AND ' . NO_AR
        . ' ORDER BY v.total DESC, p.publicado_em DESC LIMIT 1', [$lang, $posts[0]['id'], agora()])->fetch();
    $destaques = $lida ? [$posts[0], $lida] : [$posts[0]];
    foreach (array_slice($posts, 1) as $p) {
        if (count($destaques) < $quantos && !in_array($p['id'], array_column($destaques, 'id'), true)) {
            $destaques[] = $p;
        }
    }
    return $destaques;
}

/** [posts, mediu]: os mais lidos; completa com os recentes enquanto há poucas leituras. */
function mais_lidas(string $lang, int $limite): array
{
    $lidos = q('SELECT p.* FROM posts p JOIN visitas v ON v.post_id = p.id WHERE p.lang = ? AND ' . NO_AR
        . ' ORDER BY v.total DESC, p.publicado_em DESC LIMIT ' . $limite, [$lang, agora()])->fetchAll();
    $medido = count($lidos) >= 3;
    $ids = array_column($lidos, 'id');
    foreach (listar($lang, $limite * 2) as $p) {
        if (count($lidos) < $limite && !in_array($p['id'], $ids, true)) {
            $lidos[] = $p;
        }
    }
    return [$lidos, $medido];
}

function contar_visita(int $post_id): void
{
    if (!preg_match('/bot|crawl|spider|preview|curl|python/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot')) {
        q('INSERT INTO visitas (post_id, total) VALUES (?, 1) ON CONFLICT(post_id) DO UPDATE SET total = total + 1', [$post_id]);
    }
}

function curtidas(int $post_id): int
{
    return (int) q('SELECT COUNT(*) FROM curtidas WHERE post_id = ?', [$post_id])->fetchColumn();
}

/** Segredo do servidor, criado uma vez, para o resumo dos IPs das curtidas. */
function sal(): string
{
    $arquivo = pasta_dados() . '/sal.txt';
    if (!is_file($arquivo)) {
        file_put_contents($arquivo, bin2hex(random_bytes(32)), LOCK_EX);
    }
    return trim(file_get_contents($arquivo));
}

/** Fotos do texto: carregam só quando chegam perto e na largura certa para a tela. */
function com_fotos_leves(string $html): string
{
    return preg_replace_callback('~<img\b([^>]*?)\bsrc="(/uploads/[^"]+)"~', function ($m) {
        $conjunto = srcset_foto($m[2]);
        $extra = str_contains($m[0], 'loading=') ? '' : ' loading="lazy" decoding="async"';
        if ($conjunto && !str_contains($m[1], 'srcset')) {
            $extra .= ' srcset="' . $conjunto . '" sizes="(max-width: 767px) 100vw, 720px"';
        }
        return '<img' . $extra . $m[1] . 'src="' . $m[2] . '"';
    }, $html);
}

/** Link para matéria que ainda não está no ar vira texto, para o leitor não cair em página não encontrada. */
function sem_links_agendados(string $html): string
{
    return preg_replace_callback('~<a\b[^>]*href="/(pt|en|es)/([a-z0-9-]+)/"[^>]*>(.*?)</a>~s', function ($m) {
        [$tudo, $lang, $slug, $texto] = $m;
        // páginas da própria revista e traduções (que o roteador leva à versão publicada) continuam
        if (in_array($slug, ['todos', 'salvos', 'busca'], true) || achar_post($lang, $slug) || ($lang !== 'pt' && traducoes($slug))) {
            return $tudo;
        }
        return $texto;
    }, $html);
}

/** Coloca âncora em cada H2 e devolve [html, [[id, texto], ...]] para o sumário. */
function com_ancoras(string $html): array
{
    $indice = [];
    $html = preg_replace_callback('~<h2([^>]*)>(.*?)</h2>~si', function ($m) use (&$indice) {
        $texto = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('~\bid="([^"]+)"~', $m[1], $i)) {
            $id = $i[1];
            $attr = $m[1];
        } else {
            $id = 'secao-' . (count($indice) + 1);
            $attr = $m[1] . ' id="' . $id . '"';
        }
        $indice[] = [$id, $texto];
        return "<h2$attr>{$m[2]}</h2>";
    }, $html);
    return [$html, $indice];
}

/** Insere o anúncio de meio de artigo antes do 3º H2 (se o texto tiver tamanho para isso). */
function com_anuncio(string $html, string $anuncio): string
{
    if (preg_match_all('~<h2\b~i', $html, $m, PREG_OFFSET_CAPTURE) && count($m[0]) >= 3) {
        return substr_replace($html, $anuncio, $m[0][2][1], 0);
    }
    return $html;
}
