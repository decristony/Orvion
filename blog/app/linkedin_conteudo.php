<?php
declare(strict_types=1);

// O "post filho": cada matéria tem um texto isca e um cartão 4:5 para o LinkedIn.
// Nos textos guardados, {link} é trocado pelo endereço da matéria na hora de mostrar ou publicar.

const LI_ITENS = 5;
const LI_MAX = 3000;

const LI_FRASES = [
    'pt' => [
        'mais' => 'Mais informações em:',
        'curta' => "Matéria nova no blog: {titulo}\n\n{resumo}\n\nLeia completa:\n{link}",
        'abre_n' => 'Alguns exemplos:', 'abre_perguntas' => 'Algumas perguntas que valem a resposta:',
        'abre' => 'Alguns pontos para começar:', 'fecha_n' => 'E o melhor: são coisas simples de aplicar no dia a dia. Separei {n} dicas práticas no artigo completo.',
        'fecha_perguntas' => 'E o melhor: as respostas são diretas. Reuni todas, com exemplos práticos, no artigo completo.',
        'fecha' => 'E o melhor: são coisas simples de aplicar no dia a dia. Reuni tudo, com exemplos práticos, no artigo completo.',
       
    ],
    'en' => [
        'mais' => 'More information:',
        'curta' => "New on the blog: {titulo}\n\n{resumo}\n\nRead the full story:\n{link}",
        'abre_n' => 'A few examples:', 'abre_perguntas' => 'Some questions worth answering:',
        'abre' => 'A few points to get started:', 'fecha_n' => 'And the best part: these are simple to apply day to day. I gathered {n} practical tips in the full article.',
        'fecha_perguntas' => 'And the best part: the answers are straightforward. They are all in the full article, with practical examples.',
        'fecha' => 'And the best part: these are simple to apply day to day. It is all in the full article, with practical examples.',
       
    ],
    'es' => [
        'mais' => 'Más información en:',
        'curta' => "Nuevo en el blog: {titulo}\n\n{resumo}\n\nLee el artículo completo:\n{link}",
        'abre_n' => 'Algunos ejemplos:', 'abre_perguntas' => 'Algunas preguntas que vale la pena responder:',
        'abre' => 'Algunos puntos para empezar:', 'fecha_n' => 'Y lo mejor: son cosas simples de aplicar en el día a día. Reuní {n} consejos prácticos en el artículo completo.',
        'fecha_perguntas' => 'Y lo mejor: las respuestas son directas. Están todas en el artículo completo, con ejemplos prácticos.',
        'fecha' => 'Y lo mejor: son cosas simples de aplicar en el día a día. Está todo en el artículo completo, con ejemplos prácticos.',
       
    ],
];

const LI_TAGS = [
    'ia-para-negocios' => '#InteligenciaArtificial #Negocios #PequenasEmpresas',
    'marketing-digital' => '#MarketingDigital #Negocios #PequenasEmpresas',
    'vendas-online' => '#VendasOnline #Ecommerce #PequenasEmpresas',
    'sites' => '#Sites #PresencaDigital #PequenasEmpresas',
    'seo' => '#SEO #Google #MarketingDigital',
    'performance' => '#Performance #Sites #SEO',
    'novidades' => '#Tecnologia #Negocios #Novidades',
];

/** Itens que viram a isca: [lista, tipo: 'itens' | 'perguntas']. */
function li_itens(array $post): array
{
    [, $raiz] = carregar_html($post['html']);
    $limpo = function (string $t): string {
        $t = trim(preg_replace('/\s+/u', ' ', $t));
        $t = preg_replace('/^\d{1,3}\s*[.)\-:]\s*/u', '', $t);
        if (preg_match('/^(.{8,80}?):\s/u', $t, $m)) {
            $t = $m[1];                                   // "Nome da ferramenta: explicação" vira o nome
        }
        if (mb_strlen($t) > 100) {
            $t = preg_replace('/\s+\S*$/u', '', mb_substr($t, 0, 97)) . '...';
        }
        return rtrim($t, ' ;.,');
    };
    $faq = '/perguntas frequentes|frequently asked|preguntas frecuentes|^então|^conclus|^pontos principais|^neste artigo/iu';
    $grupos = ['numerados' => [], 'ol' => [], 'h3' => [], 'h2' => []];
    $na_faq = false;
    foreach ((new DOMXPath($raiz->ownerDocument))->query('.//h2|.//h3|.//ol/li', $raiz) as $no) {
        $texto = trim($no->textContent);
        if ($no->nodeName === 'h2') {
            $na_faq = (bool) preg_match($faq, $texto);
        }
        // subtítulo de uma palavra ("Comparativo") não serve de isca
        if ($na_faq || $texto === '' || ($no->nodeName === 'h2' && !preg_match('/\s/u', $texto))) {
            continue;
        }
        if ($no->nodeName === 'li') {
            $grupos['ol'][] = $limpo($texto);
            continue;
        }
        if (preg_match('/^\d{1,3}\s*[.)]/', $texto)) {
            $grupos['numerados'][] = $limpo($texto);
        }
        $grupos[$no->nodeName][] = $limpo($texto);
    }
    $tem_numero = preg_match('/\b\d{1,3}\b(?!\s*(%|min))/u', preg_replace('/\b20\d\d\b|R\$\s*[\d.,]+/u', '', $post['titulo']));
    if ($tem_numero) {
        foreach (['numerados', 'ol', 'h3'] as $g) {
            if (count($grupos[$g]) >= LI_ITENS) {
                return [$grupos[$g], 'itens'];
            }
        }
    }
    $perguntas = array_values(array_filter($grupos['h2'], fn($t) => str_ends_with($t, '?')));
    if (count($perguntas) >= 3) {
        return [$perguntas, 'perguntas'];
    }
    foreach (['numerados', 'h2', 'ol'] as $g) {
        if (count($grupos[$g]) >= 3) {
            return [$grupos[$g], 'itens'];
        }
    }
    return [[], 'itens'];
}

/** $modelo: 'nota' (nota informativa, o padrão), 'isca' (5 itens + "quer ver o resto?") ou 'curta' (chamada de uma frase). */
function li_texto(array $post, string $modelo): string
{
    $f = LI_FRASES[$post['lang']];
    $tags = LI_TAGS[$post['categoria']] ?? '';
    if ($modelo === 'nota') {
        return trim($post['resumo']) . "

{$f['mais']} {link}

$tags";
    }
    [$itens, $tipo] = li_itens($post);
    if ($modelo === 'curta' || !$itens) {
        $texto = strtr($f['curta'], ['{titulo}' => $post['titulo'], '{resumo}' => $post['resumo']]);
        return "$texto\n\n$tags";
    }
    $mostrar = array_slice($itens, 0, LI_ITENS);
    // só promete "N dicas" quando o N do título bate com o que foi encontrado no texto
    $n = preg_match('/\b(\d{1,3})\b/', preg_replace('/\b20\d\d\b/', '', $post['titulo']), $m) ? (int) $m[1] : 0;
    if ($tipo === 'perguntas') {
        [$abre, $fecha] = [$f['abre_perguntas'], $f['fecha_perguntas']];
    } elseif ($n > count($mostrar) && $n === count($itens)) {
        [$abre, $fecha] = [$f['abre_n'], strtr($f['fecha_n'], ['{n}' => (string) $n])];
    } else {
        [$abre, $fecha] = [$f['abre'], $f['fecha']];
    }
    $lista = implode("\n", array_map(fn($k, $t) => ($k + 1) . ". $t", array_keys($mostrar), $mostrar));
    return "{$post['titulo']}\n\n$abre\n\n$lista\n\n$fecha\n\n{link}\n\n$tags";
}

function li_link(array $post): string
{
    return cfg('url') . url_post($post) . '?utm_source=linkedin&utm_medium=social&utm_campaign=' . rawurlencode($post['slug']);
}

function li_mostrar(string $texto, array $post): string
{
    return str_replace('{link}', li_link($post), $texto);
}

function li_guardar(string $texto, array $post): string
{
    return str_replace(li_link($post), '{link}', str_replace("\r\n", "\n", trim($texto)));
}

const LI_SELO_PADRAO = ['pt' => 'ATENÇÃO', 'en' => 'HEADS UP', 'es' => 'ATENCIÓN'];
const LI_SELO_MAX = 24;
const LI_CHAMADA_MAX = 110;

/** Linhas opcionais "SELO: ..." e "CHAMADA: ..." no começo do texto da automação. */
function li_separar(string $texto): array
{
    $texto = ltrim(str_replace("\r\n", "\n", $texto));
    $dados = ['SELO' => '', 'CHAMADA' => ''];
    while (preg_match('/^(SELO|CHAMADA):[ \t]*([^\n]*)\n?/u', $texto, $m)) {
        $dados[$m[1]] = trim($m[2]);
        $texto = ltrim(substr($texto, strlen($m[0])), "\n");
    }
    return [mb_substr($dados['SELO'], 0, LI_SELO_MAX), mb_substr($dados['CHAMADA'], 0, LI_CHAMADA_MAX), trim($texto)];
}

/*
 * A fonte disponível (Sora, licença livre) é a regular. O peso pesado da manchete é feito
 * repetindo o traço em um raio pequeno, com folga entre as letras. O cartão é desenhado
 * em dobro e reduzido, o que deixa as bordas lisas.
 */
const LI_FONTE = __DIR__ . '/fontes/sora.ttf';

function li_avanco(float $tam, string $texto): int
{
    // só a borda direita, medida a partir da origem: assim a margem da primeira letra não entra na conta
    return imagettfbbox($tam, 0, LI_FONTE, $texto . '|')[2] - imagettfbbox($tam, 0, LI_FONTE, '|')[2];
}

function li_raio(float $tam): int
{
    return max(1, (int) round($tam * 0.045));
}

function li_largura(float $tam, string $texto): int
{
    return li_avanco($tam, $texto) + max(0, mb_strlen($texto) - 1) * li_raio($tam) + 2 * li_raio($tam);
}

function li_escrever(GdImage $img, float $tam, int $x, int $y, int $cor, string $texto): void
{
    $r = li_raio($tam);
    $letras = mb_str_split($texto);
    $antes = '';
    foreach ($letras as $i => $letra) {
        if ($letra !== ' ') {
            $px = $x + $r + li_avanco($tam, $antes) + $i * $r;
            for ($dx = -$r; $dx <= $r; $dx++) {
                for ($dy = -$r; $dy <= $r; $dy++) {
                    if ($dx * $dx + $dy * $dy <= $r * $r + 1) {
                        imagettftext($img, $tam, 0, $px + $dx, $y + (int) round($dy * 0.6), $cor, LI_FONTE, $letra);
                    }
                }
            }
        }
        $antes .= $letra;
    }
}

/** Foto deitada em cartão em pé: escolhe o recorte horizontal com mais detalhe (onde costuma estar o assunto). */
function li_recorte_x(GdImage $base, int $largura_corte): int
{
    $fw = imagesx($base);
    if ($fw <= $largura_corte) {
        return 0;
    }
    $mw = 120;
    $mh = max(2, (int) round(imagesy($base) * $mw / $fw));
    $mini = imagecreatetruecolor($mw, $mh);
    imagecopyresampled($mini, $base, 0, 0, 0, 0, $mw, $mh, $fw, imagesy($base));
    $coluna = array_fill(0, $mw, 0.0);
    for ($x = 1; $x < $mw; $x++) {
        for ($y = 1; $y < $mh; $y++) {
            $c = imagecolorat($mini, $x, $y) >> 8 & 255;     // canal verde basta como claridade
            $coluna[$x] += abs($c - (imagecolorat($mini, $x - 1, $y) >> 8 & 255)) + abs($c - (imagecolorat($mini, $x, $y - 1) >> 8 & 255));
        }
    }
    $janela = max(1, (int) round($largura_corte * $mw / $fw));
    $melhor = intdiv($mw - $janela, 2);
    $nota = -1.0;
    for ($i = 0; $i <= $mw - $janela; $i++) {
        // leve preferência pelo centro, para não ir à borda por um detalhe do fundo
        $centro = 1 - 0.25 * abs($i - ($mw - $janela) / 2) / max(1, ($mw - $janela) / 2);
        $n = array_sum(array_slice($coluna, $i, $janela)) * $centro;
        if ($n > $nota) {
            [$nota, $melhor] = [$n, $i];
        }
    }
    return min($fw - $largura_corte, (int) round($melhor * $fw / $mw));
}

function li_quebrar(string $texto, float $tam, int $largura): array
{
    $linhas = [''];
    foreach (preg_split('/\s+/u', trim($texto)) as $palavra) {
        $i = count($linhas) - 1;
        $teste = trim($linhas[$i] . ' ' . $palavra);
        if ($linhas[$i] !== '' && li_largura($tam, $teste) > $largura) {
            $linhas[] = $palavra;
        } else {
            $linhas[$i] = $teste;
        }
    }
    return $linhas;
}

/**
 * Cartão 1080x1350: foto ocupando tudo, faixa azul Orvion com a palavra-chave e a manchete embaixo.
 * $foto é opcional; sem ela usa a capa da matéria. Devolve o endereço em /uploads.
 */
function li_cartao(array $post, string $selo, string $chamada, string $foto = ''): string
{
    $e = 2;                                   // escala de desenho
    $w = 1080 * $e;
    $h = 1350 * $e;
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 30, 32, 38));

    $arquivo = pasta_publica() . ($foto ?: $post['imagem']);
    if (($foto || $post['imagem']) && is_file($arquivo) && ($base = @imagecreatefromjpeg($arquivo))) {
        $fw = imagesx($base);
        $fh = imagesy($base);
        $escala = max($w / $fw, $h / $fh);
        $cw = (int) round($w / $escala);
        $ch = (int) round($h / $escala);
        imagecopyresampled($img, $base, 0, 0, li_recorte_x($base, $cw), intdiv($fh - $ch, 2), $w, $h, $cw, $ch);
    }
    imagealphablending($img, true);
    $branco = imagecolorallocate($img, 255, 255, 255);

    // manchete: maior corpo em que cabe em até 4 linhas
    $margem = 64 * $e;
    for ($tam = 56 * $e; $tam >= 36 * $e; $tam -= 2 * $e) {
        $linhas = li_quebrar($chamada, $tam, $w - 2 * $margem);
        if (count($linhas) <= 4) {
            break;
        }
    }
    $passo = (int) round($tam * 1.5);
    $primeira = $h - 70 * $e - (count($linhas) - 1) * $passo;   // linha de base da 1ª linha

    // escurece a base para a manchete ficar legível
    $inicio = max(0, $primeira - 330 * $e);
    $cheio = $primeira - 40 * $e;
    for ($y = $inicio; $y < $h; $y++) {
        $p = $y >= $cheio ? 1 : (($y - $inicio) / max(1, $cheio - $inicio)) ** 1.5;
        imageline($img, 0, $y, $w, $y, imagecolorallocatealpha($img, 8, 8, 10, 127 - (int) round(113 * $p)));
    }
    foreach ($linhas as $i => $linha) {
        li_escrever($img, $tam, $margem, $primeira + $i * $passo, $branco, $linha);
    }

    // faixa no azul da Orvion (#0a58d6), centralizada no topo
    $selo = mb_strtoupper(trim($selo));
    if ($selo !== '') {
        for ($st = 70 * $e; $st > 30 * $e && li_largura($st, $selo) > $w - 220 * $e; $st -= 2 * $e);
        $largura = li_largura($st, $selo) + 80 * $e;
        $x = intdiv($w - $largura, 2);
        $topo = 62 * $e;
        $altura = (int) round($st * 1.9);
        imagefilledrectangle($img, $x, $topo, $x + $largura, $topo + $altura, imagecolorallocate($img, 10, 88, 214));
        // centraliza pelas maiúsculas sem acento, para o acento não empurrar a palavra
        $caixa = imagettfbbox($st, 0, LI_FONTE, 'H');
        $maiuscula = $caixa[1] - $caixa[7];
        li_escrever($img, $st, $x + 40 * $e, $topo + intdiv($altura + $maiuscula, 2) + 3 * $e, $branco, $selo);
    }

    $final = imagecreatetruecolor(1080, 1350);
    imagecopyresampled($final, $img, 0, 0, 0, 0, 1080, 1350, $w, $h);

    $pasta = '/uploads/' . gmdate('Y/m');
    if (!is_dir(pasta_publica() . $pasta)) {
        mkdir(pasta_publica() . $pasta, 0755, true);
    }
    $url = $pasta . '/li-' . substr($post['slug'], 0, 50) . '-' . bin2hex(random_bytes(4)) . '.jpg';
    imagejpeg($final, pasta_publica() . $url, 90);
    return $url;
}

function li_registro(int $post_id): ?array
{
    return q('SELECT * FROM linkedin WHERE post_id = ?', [$post_id])->fetch() ?: null;
}

/**
 * Cria ou atualiza o post filho. Texto, manchete e imagem ajustados por um editor são preservados.
 * $pronto é o que a automação escreveu (SELO, CHAMADA e o texto com {link}).
 */
function li_sincronizar(int $post_id, string $pronto = ''): array
{
    $post = q('SELECT * FROM posts WHERE id = ?', [$post_id])->fetch();
    $r = li_registro($post_id);
    [$selo_pronto, $chamada_pronta, $texto_pronto] = li_separar($pronto);
    $texto = $r['texto'] ?? '';
    $imagem = $r['imagem'] ?? '';
    // quem escreveu: 0 = revista (pode regerar), 1 = editor, 2 = automação
    $autor = (int) ($r['texto_manual'] ?? 0);
    if ($autor !== 1 && $texto_pronto !== '') {
        $texto = str_contains($texto_pronto, '{link}') ? $texto_pronto : "$texto_pronto\n\n{link}";
        $autor = 2;
    } elseif ($autor === 0) {
        $texto = li_texto($post, 'nota');
    }
    $arte = (int) ($r['arte_manual'] ?? 0);
    $selo = $r['selo'] ?? '';
    $chamada = $r['chamada'] ?? '';
    if ($arte !== 1 && ($selo_pronto !== '' || $chamada_pronta !== '')) {
        $selo = $selo_pronto ?: LI_SELO_PADRAO[$post['lang']];
        $chamada = $chamada_pronta ?: $post['titulo'];
        $arte = 2;
    } elseif ($arte === 0) {
        $selo = LI_SELO_PADRAO[$post['lang']];
        $chamada = mb_substr($post['titulo'], 0, LI_CHAMADA_MAX);
    }
    $foto = $r['foto'] ?? '';
    $origem = md5(implode('|', ['v5', $selo, $chamada, $foto, $post['imagem']]));
    if (empty($r['imagem_manual']) && (($r['origem'] ?? '') !== $origem || !is_file(pasta_publica() . $imagem))) {
        $antiga = $imagem;
        $imagem = li_cartao($post, $selo, $chamada, $foto);
    }
    q('INSERT INTO linkedin (post_id, texto, texto_manual, selo, chamada, arte_manual, imagem, origem) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
       ON CONFLICT(post_id) DO UPDATE SET texto = excluded.texto, texto_manual = excluded.texto_manual, selo = excluded.selo,
       chamada = excluded.chamada, arte_manual = excluded.arte_manual, imagem = excluded.imagem, origem = excluded.origem',
        [$post_id, $texto, $autor, $selo, $chamada, $arte, $imagem, $origem]);
    if (!empty($antiga)) {
        apagar_se_orfa($antiga);
    }
    return li_registro($post_id);
}
