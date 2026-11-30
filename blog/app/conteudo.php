<?php
declare(strict_types=1);

// Limpeza do HTML dos posts e tratamento de imagens.

const TAGS = ['a', 'abbr', 'aside', 'b', 'blockquote', 'br', 'caption', 'cite', 'code', 'col', 'colgroup', 'dd', 'del',
    'details', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'iframe', 'img',
    'ins', 'kbd', 'li', 'mark', 'ol', 'p', 'picture', 'pre', 'q', 's', 'section', 'small', 'source', 'span', 'strong', 'sub',
    'summary', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul', 'video'];
const ATRIBUTOS = ['class', 'id', 'style', 'title', 'lang', 'dir', 'href', 'src', 'srcset', 'sizes', 'alt', 'width',
    'height', 'loading', 'decoding', 'target', 'rel', 'colspan', 'rowspan', 'scope', 'open', 'start', 'type', 'controls',
    'poster', 'allow', 'allowfullscreen', 'frameborder', 'aria-label', 'aria-hidden', 'role'];
const VIDEOS = '~^https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/~i';
const MAIOR_UPLOAD = 6 * 1024 * 1024;

function carregar_html(string $html): array
{
    $doc = new DOMDocument();
    $antes = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="__raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($antes);
    return [$doc, $doc->getElementById('__raiz') ?? $doc->getElementsByTagName('div')->item(0)];
}

function salvar_html(DOMDocument $doc, DOMNode $raiz): string
{
    $saida = '';
    foreach ($raiz->childNodes as $n) {
        $saida .= $doc->saveHTML($n);
    }
    return trim($saida);
}

/** Lista permitida de tags e atributos: remove scripts, eventos e URLs perigosas. */
function limpar_html(string $html): string
{
    [$doc, $raiz] = carregar_html($html);
    $visitar = function (DOMNode $no) use (&$visitar) {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if ($filho instanceof DOMText) {
                continue;
            }
            if (!$filho instanceof DOMElement) {      // comentários, instruções
                $no->removeChild($filho);
                continue;
            }
            $tag = strtolower($filho->nodeName);
            if (in_array($tag, ['script', 'style', 'object', 'embed', 'form', 'svg', 'math', 'template', 'noscript'], true)
                || ($tag === 'iframe' && !preg_match(VIDEOS, $filho->getAttribute('src')))) {
                $no->removeChild($filho);
                continue;
            }
            $visitar($filho);
            if (!in_array($tag, TAGS, true)) {        // desembrulha: mantém o texto
                while ($filho->firstChild) {
                    $no->insertBefore($filho->firstChild, $filho);
                }
                $no->removeChild($filho);
                continue;
            }
            foreach (iterator_to_array($filho->attributes) as $a) {
                $nome = strtolower($a->nodeName);
                $valor = preg_replace('/[\x00-\x20]+/', '', $a->nodeValue);
                $ok = in_array($nome, ATRIBUTOS, true) || str_starts_with($nome, 'data-');
                if ($ok && in_array($nome, ['href', 'src', 'poster'], true) && preg_match('~^[a-z][a-z0-9+.-]*:~i', $valor)) {
                    $ok = (bool) preg_match('~^(https?|mailto|tel):~i', $valor);
                }
                if ($ok && $nome === 'style') {
                    $ok = !preg_match('~expression|javascript:|@import|behavior:|url\(|\\\\|position:(fixed|absolute)~i', $valor);
                }
                if (!$ok) {
                    $filho->removeAttributeNode($a);
                }
            }
            if ($tag === 'a' && $filho->getAttribute('target') === '_blank') {
                $filho->setAttribute('rel', trim($filho->getAttribute('rel') . ' noopener'));
            }
        }
    };
    $visitar($raiz);
    // os comentários removidos deixam buracos: junta as linhas em branco para o editor ficar legível
    return preg_replace('/\R(?:[ \t]*\R){2,}/', "\n\n", salvar_html($doc, $raiz));
}

/** [['src' => ..., 'alt' => ...], ...] na ordem em que aparecem no texto. */
function imagens_do_html(string $html): array
{
    [, $raiz] = carregar_html($html);
    $saida = [];
    foreach ($raiz->getElementsByTagName('img') as $img) {
        $saida[] = ['src' => $img->getAttribute('src'), 'alt' => $img->getAttribute('alt')];
    }
    return $saida;
}

/** Troca (novo endereço) ou remove (null) as imagens do texto que usam o endereço $src. */
function alterar_imagem_html(string $html, string $src, ?string $novo): string
{
    [$doc, $raiz] = carregar_html($html);
    foreach (iterator_to_array($raiz->getElementsByTagName('img')) as $img) {
        if ($img->getAttribute('src') !== $src) {
            continue;
        }
        if ($novo !== null) {
            $img->setAttribute('src', $novo);
            foreach (['srcset', 'sizes', 'width', 'height'] as $a) {
                $img->removeAttribute($a);
            }
            continue;
        }
        $alvo = $img;
        while ($alvo->parentNode && in_array($alvo->parentNode->nodeName, ['a', 'picture'], true)) {
            $alvo = $alvo->parentNode;
        }
        $pai = $alvo->parentNode;
        if ($pai->nodeName === 'figure' && $pai->getElementsByTagName('img')->length === 1) {
            $alvo = $pai;                              // leva a legenda junto
        }
        $alvo->parentNode->removeChild($alvo);
    }
    return salvar_html($doc, $raiz);
}

/**
 * Valida e regrava a imagem enviada. Recriar os pixels descarta metadados (GPS, autor)
 * e qualquer código escondido no arquivo. Devolve a URL pública.
 */
function guardar_imagem(array $arquivo, string $base): string
{
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        throw new RuntimeException('Falha no envio da imagem.');
    }
    if ($arquivo['size'] > MAIOR_UPLOAD) {
        throw new RuntimeException('A imagem passa de 6 MB.');
    }
    $info = @getimagesize($arquivo['tmp_name']);
    $leitor = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$info[2] ?? 0] ?? null;
    if (!$info || !$leitor) {
        throw new RuntimeException('Envie uma imagem JPG, PNG ou WEBP.');
    }
    [$w, $h] = $info;
    if ($w * $h > 30_000_000) {
        throw new RuntimeException('Imagem grande demais (máximo de 30 megapixels).');
    }
    $origem = @$leitor($arquivo['tmp_name']);
    if (!$origem) {
        throw new RuntimeException('Não consegui ler a imagem.');
    }
    $largura = min($w, 1600);
    $altura = (int) round($h * $largura / $w);
    $destino = imagecreatetruecolor($largura, $altura);
    imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
    imagecopyresampled($destino, $origem, 0, 0, 0, 0, $largura, $altura, $w, $h);

    $pasta = '/uploads/' . gmdate('Y/m');
    if (!is_dir(pasta_publica() . $pasta)) {
        mkdir(pasta_publica() . $pasta, 0755, true);
    }
    $nome = trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower($base)), '-') ?: 'imagem';
    $url = $pasta . '/' . substr($nome, 0, 60) . '-' . bin2hex(random_bytes(4)) . '.jpg';
    imageinterlace($destino, true);
    if (!imagejpeg($destino, pasta_publica() . $url, 89)) {
        throw new RuntimeException('Não consegui salvar a imagem.');
    }
    return $url;
}

/** Apaga o arquivo só se estiver em /uploads e nenhum post ainda usar. */
function apagar_se_orfa(string $url): void
{
    if (!preg_match('~^/uploads/\d{4}/\d{2}/[a-z0-9-]+\.jpg$~', $url)) {
        return;
    }
    if (q('SELECT 1 FROM posts WHERE imagem = ? OR instr(html, ?) > 0 UNION ALL SELECT 1 FROM linkedin WHERE imagem = ? OR foto = ? LIMIT 1', [$url, $url, $url, $url])->fetch()) {
        return;
    }
    $arquivo = pasta_publica() . $url;
    foreach (array_merge([$arquivo], array_map(fn($w) => substr($arquivo, 0, -4) . "-w$w.jpg", LARGURAS_FOTO)) as $f) {
        if (is_file($f)) {
            unlink($f);
        }
    }
}
