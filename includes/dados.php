<?php
/**
 * Dados do site.
 *
 * Os conteúdos (cursos, aulas, questões, provas, acervos, artigos, notificações e planos)
 * vêm do banco MySQL — ver includes/repositorio.php e database/alexandria.sql.
 * Aqui ficam só as configurações de tela e as funções auxiliares usadas pelas páginas.
 */
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/repositorio.php';

$tipos_acervo = ['vestibular' => 'Vestibular', 'concurso' => 'Concurso público'];

$categorias_artigos_disponiveis = ['Antiguidade', 'Idade Média', 'História Moderna', 'História Contemporânea', 'História do Brasil'];

$niveis_curso = ['basico' => 'Básico', 'intermediario' => 'Intermediário', 'avancado' => 'Avançado'];

$bannerTipos = [
    'modulo'      => ['inicio' => '#5e1220', 'fim' => '#a0283a', 'destaque' => '#d4af37', 'icone' => 'fa-solid fa-book-open',        'rotulo' => 'Novo módulo'],
    'simulado'    => ['inicio' => '#5c4611', 'fim' => '#a8841f', 'destaque' => '#f0d060', 'icone' => 'fa-solid fa-clipboard-list',   'rotulo' => 'Simulado'],
    'atualizacao' => ['inicio' => '#6b1f15', 'fim' => '#b0463a', 'destaque' => '#f1c3bc', 'icone' => 'fa-solid fa-building-columns', 'rotulo' => 'Atualização'],
    'conquista'   => ['inicio' => '#1f5132', 'fim' => '#3d8b57', 'destaque' => '#cbe8d3', 'icone' => 'fa-solid fa-trophy',           'rotulo' => 'Conquista'],
    'chat'        => ['inicio' => '#352c6b', 'fim' => '#6a5cb8', 'destaque' => '#dcd6f0', 'icone' => 'fa-solid fa-robot',            'rotulo' => 'Chat AI'],
];

$tiposConfig = [
    'modulo'      => ['bg' => '#F6DCE1', 'fg' => '#9C3B52', 'icon' => 'book'],
    'simulado'    => ['bg' => '#F4E7B8', 'fg' => '#8A6D1B', 'icon' => 'clipboard'],
    'atualizacao' => ['bg' => '#F1C3BC', 'fg' => '#A23F31', 'icon' => 'landmark'],
    'conquista'   => ['bg' => '#CBE8D3', 'fg' => '#2F7A45', 'icon' => 'check'],
    'chat'        => ['bg' => '#DCD6F0', 'fg' => '#584C9C', 'icon' => 'chat'],
];

$statusConfig = [
    'urgente'  => '#B3273E',
    'nao_lida' => '#D9A824',
    'lida'     => '#B9B2A8',
];

function icone_svg($nome) {
    $icones = [
        'book' => '<path d="M4 5.5C4 4.67 4.67 4 5.5 4H11v14H5.5A1.5 1.5 0 0 1 4 16.5v-11Z"/><path d="M20 5.5c0-.83-.67-1.5-1.5-1.5H13v14h5.5c.83 0 1.5-.67 1.5-1.5v-11Z"/>',
        'clipboard' => '<rect x="6" y="4" width="12" height="16" rx="1.5"/><path d="M9 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1"/><path d="M9 11h6M9 15h6"/>',
        'landmark' => '<path d="M4 21h16"/><path d="M5 21V10M9 21V10M15 21V10M19 21V10"/><path d="M3 10 12 4l9 6"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.6-5A8 8 0 1 1 21 12Z"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'pencil' => '<path d="m15 4 5 5-11 11H4v-5L15 4Z"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
        'x' => '<path d="M18 6 6 18"/><path d="M6 6l12 12"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
    ];
    return $icones[$nome] ?? '';
}

$textos_dificuldade = ['facil' => 'Fácil', 'medio' => 'Médio', 'dificil' => 'Difícil'];
$textos_tipo        = ['alternativa' => 'Alternativa', 'dissertativo' => 'Dissertativo'];

function montar_timeline_modulo(array $modulo, string $slug_curso): array {
    $itens = $modulo['itens'] ?? [];

    $numero_conteudo  = 0;
    $numero_exercicio = 0;
    $timeline        = [];
    $itens_numerados = [];

    foreach ($itens as $item) {
        $tipo      = $item['tipo'] ?? 'texto';
        $titulo    = $item['titulo'] ?? '';
        $subtitulo = $item['subtitulo'] ?? '';
        $rotulo    = trim($titulo . ' ' . $subtitulo);

        if ($tipo === 'principal') {
            $parametros = array_filter(['curso' => $slug_curso, 'titulo' => $titulo, 'subtitulo' => $subtitulo]);
            $timeline[] = [
                'tipo'   => 'principal',
                'rotulo' => $rotulo,
                'href'   => 'visualizar-aula.php?' . http_build_query($parametros),
                'extra'  => '',
                'icone'  => 'fa-solid fa-graduation-cap',
            ];
            continue;
        }

        if ($tipo === 'exercicio') {
            $numero_exercicio++;
            $parametros = array_filter(['curso' => $slug_curso, 'titulo' => $titulo, 'lista' => $numero_exercicio]);
            $timeline[] = [
                'tipo'   => 'exercicio',
                'rotulo' => $titulo !== '' ? $titulo : ('Lista de exercícios ' . $numero_exercicio),
                'href'   => 'questao.php?' . http_build_query($parametros),
                'extra'  => 'Lista',
                'icone'  => 'fa-solid fa-clipboard-list',
            ];
            continue;
        }

        $numero_conteudo++;
        $destino    = $tipo === 'video' ? 'visualizar-video.php' : 'visualizar-aula.php';
        $parametros = array_filter(['curso' => $slug_curso, 'titulo' => $titulo, 'subtitulo' => $subtitulo, 'numero' => $numero_conteudo]);
        $href       = $destino . '?' . http_build_query($parametros);

        $timeline[] = [
            'tipo'   => $tipo,
            'rotulo' => $rotulo,
            'href'   => $href,
            'extra'  => $tipo === 'video' ? ($item['duracao'] ?? '') : 'Leitura',
            'icone'  => $tipo === 'video' ? 'fa-solid fa-play' : 'fa-solid fa-book-open',
            'numero' => $numero_conteudo,
        ];

        $itens_numerados[$numero_conteudo] = array_merge($item, [
            'numero' => $numero_conteudo,
            'href'   => $href,
        ]);
    }

    return ['timeline' => $timeline, 'itens_numerados' => $itens_numerados];
}

function questao_por_id(int $id): ?array {
    global $todas_questoes;
    return $todas_questoes[$id] ?? null;
}

function lista_exercicios_do_curso(string $slug_curso, int $numero_lista): ?array {
    global $modulos_aulas;
    $numero = 0;
    foreach ($modulos_aulas[$slug_curso]['itens'] ?? [] as $indice => $item) {
        if (($item['tipo'] ?? '') !== 'exercicio') {
            continue;
        }
        $numero++;
        if ($numero === $numero_lista) {
            return ['indice' => $indice, 'numero' => $numero, 'item' => $item];
        }
    }
    return null;
}

function contexto_questoes(array $parametros): array {
    global $questoes, $provas, $cursos;

    $indice = isset($parametros['q']) ? max(0, (int) $parametros['q']) : 0;

    if (isset($parametros['prova']) && isset($provas[(int) $parametros['prova']])) {
        $id_prova  = (int) $parametros['prova'];
        $prova     = $provas[$id_prova];
        $perguntas = array_values($prova['perguntas'] ?? []);
        $contexto  = [
            'origem'        => 'prova',
            'titulo'        => $prova['titulo'] ?? ('Prova ' . ($prova['ano'] ?? '')),
            'perguntas'     => $perguntas,
            'base'          => ['prova' => $id_prova],
            'chave'         => 'prova-' . $id_prova,
            'link_voltar'   => 'visualizar-prova.php?banca=' . rawurlencode($prova['banca'] ?? ''),
            'rotulo_voltar' => 'Voltar para o acervo',
        ];
    }
    elseif (!empty($parametros['curso']) && !empty($parametros['lista'])) {
        $slug  = (string) $parametros['curso'];
        $lista = lista_exercicios_do_curso($slug, (int) $parametros['lista']);
        $perguntas = [];
        foreach ($lista['item']['questoes'] ?? [] as $id_questao) {
            $questao = questao_por_id((int) $id_questao);
            if ($questao !== null) {
                $perguntas[] = $questao;
            }
        }
        $titulo_curso = '';
        foreach ($cursos as $curso) {
            if ($curso['slug'] === $slug) {
                $titulo_curso = $curso['titulo'];
                break;
            }
        }
        $contexto = [
            'origem'        => 'lista',
            'titulo'        => trim($titulo_curso . ' · ' . ($lista['item']['titulo'] ?? 'Lista de exercícios'), ' ·'),
            'perguntas'     => $perguntas,
            'base'          => ['curso' => $slug, 'lista' => (int) $parametros['lista']],
            'chave'         => 'lista-' . $slug . '-' . (int) $parametros['lista'],
            'link_voltar'   => 'visualizar-aulas.php?slug=' . rawurlencode($slug),
            'rotulo_voltar' => 'Voltar para o curso',
        ];
    }
    else {
        $questao = isset($parametros['id']) ? questao_por_id((int) $parametros['id']) : null;
        if ($questao === null) {
            $questao = array_values($questoes)[0] ?? null;
        }
        $perguntas = $questao !== null ? [$questao] : [];
        $indice    = 0;
        $contexto  = [
            'origem'        => 'banco',
            'titulo'        => 'Banco de questões',
            'perguntas'     => $perguntas,
            'base'          => [],
            'chave'         => 'banco-' . (int) ($questao['id'] ?? 0),
            'link_voltar'   => 'visualizar-questoes.php',
            'rotulo_voltar' => 'Voltar para o Banco de questões',
        ];
    }

    $total  = count($contexto['perguntas']);
    $indice = $total > 0 ? min($indice, $total - 1) : 0;

    return $contexto + [
        'indice'   => $indice,
        'total'    => $total,
        'pergunta' => $contexto['perguntas'][$indice] ?? null,
    ];
}

function respostas_prova_da_url(array $contexto, array $parametros): string {
    if ($contexto['origem'] !== 'prova' || !isset($parametros['respostas'])) {
        return '';
    }
    $respostas = preg_replace('/[^A-Z*\-]/', '', strtoupper((string) $parametros['respostas']));
    return substr(str_pad($respostas, $contexto['total'], '-'), 0, $contexto['total']);
}

function situacao_respostas_prova(array $contexto, string $respostas): array {
    $situacoes = [];
    foreach ($contexto['perguntas'] as $posicao => $pergunta) {
        $marcada = $respostas[$posicao] ?? '-';
        if ($marcada === '-') {
            $situacoes[] = 'branco';
        } elseif (($pergunta['tipo'] ?? 'alternativa') === 'dissertativo') {
            $situacoes[] = 'enviada';
        } else {
            $situacoes[] = $marcada === chr(65 + (int) ($pergunta['correta'] ?? -1)) ? 'acerto' : 'erro';
        }
    }
    return $situacoes;
}

function url_questao(array $contexto, int $indice, string $pagina = 'questao.php', array $extra = []): string {
    $parametros = $contexto['base'];
    if ($contexto['origem'] === 'banco') {
        $parametros['id'] = $contexto['perguntas'][$indice]['id'] ?? null;
    } else {
        $parametros['q'] = $indice;
    }
    return $pagina . '?' . http_build_query(array_filter($parametros + $extra, fn($v) => $v !== null && $v !== ''));
}

function perguntas_para_editor(array $perguntas): array {
    $resultado = ['perguntas' => [], 'dissertativas' => [], 'contador_perguntas' => 0, 'contador_alternativas' => 0];

    foreach ($perguntas as $pergunta) {
        if (($pergunta['tipo'] ?? 'alternativa') === 'dissertativo') {
            $resultado['dissertativas'][] = $pergunta;
            continue;
        }
        $resultado['contador_perguntas']++;
        $alternativas_js = [];
        $id_correta_js   = null;
        foreach (array_values($pergunta['alternativas'] ?? []) as $indice_alternativa => $texto_alternativa) {
            $resultado['contador_alternativas']++;
            $id_alternativa_js = 'alt-' . $resultado['contador_alternativas'];
            $alternativas_js[] = ['id' => $id_alternativa_js, 'texto' => $texto_alternativa];
            if (isset($pergunta['correta']) && (int) $pergunta['correta'] === $indice_alternativa) {
                $id_correta_js = $id_alternativa_js;
            }
        }
        $resultado['perguntas'][] = [
            'id'           => 'pergunta-' . $resultado['contador_perguntas'],
            'id_questao'   => $pergunta['id'] ?? null,
            'fonte'        => $pergunta['fonte'] ?? '',
            'enunciado'    => $pergunta['enunciado'] ?? '',
            'alternativas' => $alternativas_js,
            'corretaId'    => $id_correta_js,
            'explicacao'   => $pergunta['explicacao'] ?? '',
            'referencia'   => $pergunta['referencia'] ?? '',
            'imagem'       => !empty($pergunta['imagem']) ? ['nome' => basename($pergunta['imagem']), 'url' => $pergunta['imagem']] : null,
        ];
    }

    return $resultado;
}

function html_artigo_seguro($conteudo): string {
    if (is_array($conteudo)) {
        return implode('', array_map(fn($p) => '<p>' . htmlspecialchars((string) $p) . '</p>', $conteudo));
    }
    $conteudo = trim((string) $conteudo);
    if ($conteudo === '') {
        return '';
    }

    $tags_permitidas = [
        'p', 'br', 'div', 'span', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'del',
        'sub', 'sup', 'font', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
        'blockquote', 'pre', 'code', 'hr', 'a', 'img', 'mark',
    ];
    $atributos_permitidos = ['href', 'target', 'src', 'alt', 'title', 'style', 'color', 'size', 'face', 'align'];
    $estilos_permitidos   = ['color', 'background-color', 'text-align', 'font-weight', 'font-style', 'text-decoration', 'font-size', 'font-family'];

    if (!class_exists('DOMDocument')) {
        return strip_tags(preg_replace('/<(\w+)[^>]*>/', '<$1>', $conteudo), '<p><br><b><strong><i><em><u><s><h3><h4><ul><ol><li><blockquote>');
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="raiz-artigo">' . $conteudo . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $limpar = function (DOMNode $no) use (&$limpar, $tags_permitidas, $atributos_permitidos, $estilos_permitidos) {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if ($filho instanceof DOMComment || $filho instanceof DOMProcessingInstruction) {
                $no->removeChild($filho);
                continue;
            }
            if (!($filho instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($filho->nodeName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                $no->removeChild($filho);
                continue;
            }
            $limpar($filho);
            if (!in_array($tag, $tags_permitidas, true)) {
                while ($filho->firstChild) {
                    $no->insertBefore($filho->firstChild, $filho);
                }
                $no->removeChild($filho);
                continue;
            }
            foreach (iterator_to_array($filho->attributes) as $atributo) {
                $nome  = strtolower($atributo->nodeName);
                $valor = trim($atributo->nodeValue);
                if (!in_array($nome, $atributos_permitidos, true)) {
                    $filho->removeAttribute($atributo->nodeName);
                } elseif (in_array($nome, ['href', 'src'], true) && !preg_match('#^(https?:|mailto:|\.{0,2}/|[\w\-]+\.(php|html?|png|jpe?g|gif|webp)|\#|data:image/)#i', $valor)) {
                    $filho->removeAttribute($atributo->nodeName);
                } elseif ($nome === 'style') {
                    $regras = [];
                    foreach (explode(';', $valor) as $regra) {
                        [$propriedade, $conteudo_regra] = array_pad(array_map('trim', explode(':', $regra, 2)), 2, '');
                        if (in_array(strtolower($propriedade), $estilos_permitidos, true)
                            && $conteudo_regra !== ''
                            && !preg_match('/url\s*\(|expression|javascript/i', $conteudo_regra)) {
                            $regras[] = strtolower($propriedade) . ': ' . $conteudo_regra;
                        }
                    }
                    if ($regras) {
                        $filho->setAttribute('style', implode('; ', $regras));
                    } else {
                        $filho->removeAttribute('style');
                    }
                }
            }
            if ($tag === 'a') {
                $filho->setAttribute('rel', 'noopener');
            }
        }
    };

    $raiz = $dom->getElementById('raiz-artigo') ?? $dom->documentElement;
    $limpar($raiz);

    $html = '';
    foreach ($raiz->childNodes as $filho) {
        $html .= $dom->saveHTML($filho);
    }
    return $html;
}
$empresa = [
    'nome_fantasia'     => 'Alexandria',
    'razao_social'      => 'Alexandria Educação Online Ltda.',
    'cnpj'              => '00.000.000/0001-00',
    'endereco'          => 'Rua da Biblioteca, 100, sala 12 - Centro, São Paulo/SP - CEP 01000-000',
    'telefone'          => '+55 11 4002-8922',
    'email'             => 'plataformalexandria@gmail.com',
    'email_privacidade' => 'plataformalexandria@gmail.com',
    'encarregado'       => 'Helena Martins',
    'horario_atendimento' => 'segunda a sexta, das 9h às 18h',
    'prazo_reembolso_dias' => 10,
    'idade_minima'      => 18, // cadastro só para maiores (autodeclaração + data de nascimento)
];


$metodos_pagamento = [
    'cartao' => ['nome' => 'Cartão de Crédito', 'icone' => 'fa-regular fa-credit-card'],
    'pix'    => ['nome' => 'PIX',               'icone' => 'fa-brands fa-pix icone-pix'],
    'boleto' => ['nome' => 'Boleto',            'icone' => 'fa-solid fa-barcode'],
];

function preco_formatado(float $valor): string {
    return 'R$' . number_format($valor, 2, ',', '.');
}

function nivel_do_plano(?string $slug): int {
    global $planos_alexandria;
    return $planos_alexandria[$slug]['nivel'] ?? 0;
}

$recursos_plano = [
    'simulados' => [
        'nome'      => 'Simulados',
        'chamada'   => 'os simulados',
        'descricao' => 'Provas completas do acervo, com resultado ao final.',
        'icone'     => 'fa-solid fa-box-archive',
        'plano'     => 'avancado',
    ],
    'artigos' => [
        'nome'      => 'Artigos exclusivos',
        'chamada'   => 'os artigos exclusivos',
        'descricao' => 'Textos aprofundados escritos pelos professores da Alexandria.',
        'icone'     => 'fa-regular fa-newspaper',
        'plano'     => 'avancado',
    ],
    'chatai' => [
        'nome'      => 'Alexandr.IA',
        'chamada'   => 'a Alexandr.IA',
        'descricao' => 'A inteligência artificial que tira suas dúvidas depois dos simulados.',
        'icone'     => 'fa-solid fa-robot',
        'plano'     => 'premium',
    ],
];

/** Ícone (Bootstrap Icons) do material para download, pelo tipo ("PDF · 120 KB", "Word · 15 KB"...). */
function icone_material(?string $tipo): string {
    $tipo = (string) $tipo;
    if (stripos($tipo, 'pdf') !== false) {
        return 'bi-file-earmark-pdf';
    }
    if (stripos($tipo, 'word') !== false || stripos($tipo, 'doc') !== false) {
        return 'bi-file-earmark-word';
    }
    if (stripos($tipo, 'excel') !== false || stripos($tipo, 'planilha') !== false) {
        return 'bi-file-earmark-excel';
    }
    if (stripos($tipo, 'powerpoint') !== false || stripos($tipo, 'slide') !== false) {
        return 'bi-file-earmark-ppt';
    }
    return 'bi-file-earmark';
}

/**
 * Como tocar o vídeo de uma aula, a partir do que o editor salvou (arquivo enviado ou link).
 * Devolve null (sem vídeo) ou um destes:
 *   ['tipo' => 'arquivo', 'url' => '../arquivos/videos/x.mp4', 'mime' => 'video/mp4']
 *   ['tipo' => 'youtube' | 'vimeo', 'embed' => 'https://...', 'url' => link original]
 *   ['tipo' => 'link', 'url' => 'https://...']   (outro site: abre em nova aba)
 */
function fonte_video_aula(?string $video): ?array {
    $video = trim((string) $video);
    if ($video === '') {
        return null;
    }
    $mimes = ['mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'ogg' => 'video/ogg', 'mov' => 'video/mp4'];
    $extensao = strtolower(pathinfo((string) parse_url($video, PHP_URL_PATH), PATHINFO_EXTENSION));

    // Arquivo enviado pelo editor de aula (arquivos/videos) ou link direto para um arquivo de vídeo.
    if (str_starts_with($video, '../arquivos/videos/') && !str_contains(substr($video, 3), '..')) {
        return ['tipo' => 'arquivo', 'url' => $video, 'mime' => $mimes[$extensao] ?? 'video/mp4'];
    }
    if (!preg_match('#^https?://#i', $video)) {
        return null;
    }
    if (isset($mimes[$extensao])) {
        return ['tipo' => 'arquivo', 'url' => $video, 'mime' => $mimes[$extensao]];
    }

    $host = strtolower((string) parse_url($video, PHP_URL_HOST));
    $host = preg_replace('/^(www\.|m\.)/', '', $host);
    $caminho = (string) parse_url($video, PHP_URL_PATH);
    parse_str((string) parse_url($video, PHP_URL_QUERY), $query);

    // YouTube: watch?v=ID, youtu.be/ID, /embed/ID, /shorts/ID, /live/ID
    $id_youtube = null;
    if ($host === 'youtu.be') {
        $id_youtube = trim($caminho, '/');
    } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
        $id_youtube = $query['v'] ?? (preg_match('#^/(?:embed|shorts|live|v)/([^/?]+)#', $caminho, $m) ? $m[1] : null);
    }
    if ($id_youtube !== null && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id_youtube)) {
        $inicio = (int) preg_replace('/\D/', '', (string) ($query['t'] ?? $query['start'] ?? ''));
        return ['tipo' => 'youtube', 'url' => $video,
            'embed' => 'https://www.youtube-nocookie.com/embed/' . $id_youtube . '?autoplay=1&rel=0' . ($inicio ? '&start=' . $inicio : '')];
    }

    // Vimeo: vimeo.com/123456 ou player.vimeo.com/video/123456
    if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('#/(?:video/)?(\d{5,12})#', $caminho, $m)) {
        return ['tipo' => 'vimeo', 'url' => $video, 'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1'];
    }

    return ['tipo' => 'link', 'url' => $video];
}

/** Nome do arquivo baixado: "Exercícios da aula.pdf" em vez do nome aleatório salvo no servidor. */
function nome_download_material(array $material): string {
    $extensao = strtolower(pathinfo((string) ($material['arquivo'] ?? ''), PATHINFO_EXTENSION));
    // Tira os caracteres que o Windows não aceita em nome de arquivo: \ / : * ? " < > |
    $nome = trim(preg_replace(['#[\\\\/:*?"<>|]+#', '/\s+/'], ' ', (string) ($material['nome'] ?? 'material')));
    return ($nome !== '' ? $nome : 'material') . ($extensao !== '' ? '.' . $extensao : '');
}

function rotulo_fonte_questao(array $questao): string {
    $fonte = $questao['fonte'] ?? trim(($questao['banca'] ?? '') . ' ' . ($questao['ano'] ?? ''));
    return !empty($questao['inedita']) ? 'Inédita · estilo ' . $fonte : $fonte;
}

function aviso_questoes_ineditas(): string {
    return '<p class="aviso-ineditas" role="note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> '
        . 'As questões marcadas como <strong>inéditas</strong> foram elaboradas pela equipe Alexandria no estilo de cada banca '
        . 'e não são reproduções de provas oficiais. Questões oficiais aparecem com a banca e o ano de origem.</p>';
}

function idade_em_anos(?string $data_nascimento): ?int {
    if (!$data_nascimento) {
        return null;
    }
    $nascimento = DateTime::createFromFormat('!Y-m-d', $data_nascimento);
    if (!$nascimento || $nascimento->format('Y-m-d') !== $data_nascimento || $nascimento > new DateTime('today')) {
        return null;
    }
    return $nascimento->diff(new DateTime('today'))->y;
}

function conta_pode_acessar(string $recurso, ?array $conta = null): bool {
    global $recursos_plano;
    $conta = $conta ?? ($_SESSION['conta'] ?? []);

    if (($conta['tipo'] ?? '') === 'ADM') {
        return true;
    }
    if (!isset($recursos_plano[$recurso])) {
        return true;
    }

    return nivel_do_plano($conta['plano'] ?? '') >= nivel_do_plano($recursos_plano[$recurso]['plano']);
}

/**
 * O que a pessoa pode ler de um artigo.
 *   - visitante sem conta: nada; vê um trecho borrado e o convite para criar a conta gratuita ("cadastro");
 *   - conta sem o plano dos artigos, em artigo exclusivo: só o primeiro parágrafo ("previa");
 *   - os demais casos (artigo gratuito com conta, assinante Avançado/Premium, ADM): o texto inteiro ("completo").
 * O texto completo nunca vai para o HTML de quem não pode lê-lo.
 * Devolve ['modo' => 'completo'|'previa'|'cadastro', 'html' => ..., 'exclusivo' => bool].
 */
function leitura_artigo(array $artigo): array {
    $conta     = $_SESSION['conta'] ?? [];
    $exclusivo = !empty($artigo['exclusivo']);
    $html      = html_artigo_seguro($artigo['conteudo'] ?? '');
    if ($html === '') {
        $html = '<p>' . htmlspecialchars((string) ($artigo['resumo'] ?? '')) . '</p>';
    }

    if (empty($conta['id'])) {
        // Visitante: o trecho borrado é o começo do artigo e o resumo (que já é público no catálogo).
        $trecho = primeiro_paragrafo_artigo($html) . '<p>' . htmlspecialchars((string) ($artigo['resumo'] ?? '')) . '</p>';
        return ['modo' => 'cadastro', 'html' => $trecho, 'exclusivo' => $exclusivo];
    }
    if ($exclusivo && !conta_pode_acessar('artigos', $conta)) {
        return ['modo' => 'previa', 'html' => primeiro_paragrafo_artigo($html), 'exclusivo' => true];
    }
    return ['modo' => 'completo', 'html' => $html, 'exclusivo' => $exclusivo];
}

/** Começo do artigo até o primeiro parágrafo com texto (inclui o título de seção que vier antes dele). */
/**
 * Texto completo de uma notificação em HTML seguro: o que foi formatado no editor ou,
 * nas notificações salvas antes disso, as seções (título em negrito + parágrafos).
 */
function html_notificacao(array $notificacao): string {
    if (!empty($notificacao['texto_html'])) {
        return html_artigo_seguro($notificacao['texto_html']);
    }
    $html = '';
    foreach ($notificacao['secoes'] ?? [] as $secao) {
        if (($secao['titulo'] ?? '') !== '') {
            $html .= '<h3>' . htmlspecialchars($secao['titulo']) . '</h3>';
        }
        foreach ($secao['paragrafos'] ?? [] as $paragrafo) {
            $html .= '<p>' . htmlspecialchars($paragrafo) . '</p>';
        }
    }
    return $html;
}

function primeiro_paragrafo_artigo(string $html): string {
    if (trim($html) === '' || !class_exists('DOMDocument')) {
        return '';
    }
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $raiz = $dom->getElementById('raiz') ?? $dom->documentElement;

    $saida = '';
    foreach ($raiz->childNodes as $no) {
        $saida .= $dom->saveHTML($no);
        if ($no instanceof DOMElement && strtolower($no->nodeName) === 'p' && trim($no->textContent) !== '') {
            break;
        }
        if ($no instanceof DOMText && trim($no->textContent) !== '') {
            break;
        }
    }
    return $saida;
}

function exige_recurso_do_plano(string $recurso): void {
    if (conta_pode_acessar($recurso)) {
        return;
    }
    header('Location: plano-insuficiente.php?recurso=' . urlencode($recurso));
    exit;
}

/**
 * Destino seguro para voltar depois do login/cadastro.
 * Aceita apenas caminhos relativos do próprio projeto (?redirecionar=...).
 */
function destino_redirecionamento(string $padrao = ''): string {
    $destino = $_GET['redirecionar'] ?? $_POST['redirecionar'] ?? '';
    $destino = trim((string) $destino);

    // Recusa tudo que o navegador trataria como outro site: "//x", "https:x" (com ou sem barras),
    // "javascript:", "/\x" e caminhos absolutos. Só ficam caminhos relativos como "../web/artigo.php?id=1".
    if ($destino === '' || str_starts_with($destino, '/') || str_contains($destino, '\\')
        || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $destino) || preg_match('/[\x00-\x1F\x7F]/', $destino)) {
        return $padrao;
    }

    return $destino;
}

/**
 * Regras de troca de plano no checkout.
 *
 * - Até 7 dias após a contratação, o aluno paga apenas a diferença de valor e
 *   o novo plano vale na hora.
 * - Depois de 7 dias, paga o valor cheio e o novo plano só começa quando
 *   terminar o período de 30 dias do plano atual.
 * - Sem plano ativo, paga o valor cheio e o acesso é imediato.
 *
 * @return array{tipo:string, valor:float, valor_cheio:float, dias_de_plano:int,
 *               inicio_acesso:?string, fim_plano_atual:?string, imediato:bool}
 */
function fim_do_ciclo_atual(?string $plano_desde): ?string {
    $inicio = $plano_desde ? DateTime::createFromFormat('!Y-m-d', $plano_desde) : false;
    if (!$inicio) {
        return null;
    }
    $hoje = new DateTime('today');
    $fim  = (clone $inicio)->modify('+30 days');
    while ($fim <= $hoje) {
        $fim->modify('+30 days');
    }
    return $fim->format('Y-m-d');
}

function proxima_cobranca(array $troca, ?string $plano_desde = null): string {
    if ($troca['tipo'] === 'agendado' && $troca['inicio_acesso']) {
        $base = DateTime::createFromFormat('!Y-m-d', $troca['inicio_acesso']);
    } else {
        $base = new DateTime('today');
    }
    return ($base ?: new DateTime('today'))->modify('+30 days')->format('Y-m-d');
}

function calculo_troca_de_plano(?string $plano_atual, string $plano_novo, ?string $plano_desde): array {
    global $planos_alexandria;

    $valor_cheio = $planos_alexandria[$plano_novo]['preco'] ?? 0.0;
    $resultado = [
        'tipo'            => 'novo',
        'valor'           => $valor_cheio,
        'valor_cheio'     => $valor_cheio,
        'dias_de_plano'   => 0,
        'inicio_acesso'   => null,
        'fim_plano_atual' => null,
        'imediato'        => true,
    ];

    if (!$plano_atual || !isset($planos_alexandria[$plano_atual])) {
        return $resultado;
    }

    $inicio = $plano_desde ? DateTime::createFromFormat('Y-m-d', $plano_desde) : false;
    if (!$inicio) {
        return $resultado;
    }

    $hoje = new DateTime('today');
    $dias = (int) $inicio->diff($hoje)->days;
    $fim  = DateTime::createFromFormat('!Y-m-d', fim_do_ciclo_atual($plano_desde));

    $resultado['dias_de_plano']   = $dias;
    $resultado['fim_plano_atual'] = $fim->format('Y-m-d');

    if ($dias <= 7) {
        $resultado['tipo']  = 'diferenca';
        $resultado['valor'] = max(0.0, $valor_cheio - $planos_alexandria[$plano_atual]['preco']);
        return $resultado;
    }

    $resultado['tipo']          = 'agendado';
    $resultado['imediato']      = false;
    $resultado['inicio_acesso'] = $fim->format('Y-m-d');
    return $resultado;
}

/** <script> do modal padrão (js/modal.js, que também carrega estilo/modal.css). Uma vez por página. */
function script_modal(): string {
    static $incluido = false;
    if ($incluido) {
        return '';
    }
    $incluido = true;
    return '<script src="../js/modal.js?v=' . filemtime(__DIR__ . '/../js/modal.js') . '"></script>';
}

/** 'AAAA-MM-DD' -> 'DD/MM/AAAA'. */
function data_br(?string $data): string {
    $dt = $data ? DateTime::createFromFormat('Y-m-d', $data) : false;
    return $dt ? $dt->format('d/m/Y') : '—';
}

/**
 * Guarda de etapa das telas de auth.
 *
 * Marca, na sessão, em qual ponto do fluxo (cadastro ou recuperação de senha)
 * a pessoa está, e impede o acesso direto por URL a uma etapa interna.
 *
 * $etapas_liberadas: as etapas que PODEM exibir esta tela.
 * $etapa_que_concede: etapa a gravar na sessão ao exibir esta tela (a próxima
 *                     tela vai exigi-la). Passe null para não gravar nada.
 * $permite_get_email: se true, um e-mail vindo por GET/POST também libera o
 *                     acesso (usado pela recuperação de senha, que começa
 *                     informando o e-mail).
 *
 * Quem chega sem a marca certa é mandado para confirmacao-conta.php.
 */
function exige_etapa_auth(array $etapas_liberadas, ?string $etapa_que_concede, bool $permite_get_email = false): void {
    if (session_status() === PHP_SESSION_NONE) {
        require_once __DIR__ . '/sessao.php';
    }

    $etapa_atual = $_SESSION['fluxo_auth'] ?? '';
    $tem_email_externo = $permite_get_email
        && trim((string) ($_POST['email'] ?? $_GET['email'] ?? '')) !== '';

    $pode = in_array($etapa_atual, $etapas_liberadas, true) || $tem_email_externo;

    if (!$pode) {
        header('Location: confirmacao-conta.php');
        exit;
    }

    if ($etapa_que_concede !== null) {
        $_SESSION['fluxo_auth'] = $etapa_que_concede;
    }
}

// ---------------------------------------------------------------------
// Carga dos dados do banco (mesmo formato dos antigos arrays fixos)
// ---------------------------------------------------------------------
try {
    $planos_alexandria = repo_planos();
    $acervos           = repo_acervos();
    $artigos           = repo_artigos();
    $cursos            = repo_cursos();
    $modulos_aulas     = repo_modulos_aulas();
    $todas_questoes    = repo_todas_questoes();
    $questoes          = array_values(array_filter($todas_questoes, fn($q) => !empty($q['no_banco'])));
    $provas            = repo_provas($todas_questoes);
    $bancas_questoes   = repo_bancas_questoes();
    $notificacoes      = repo_notificacoes();
} catch (PDOException $erro_banco) {
    error_log('Alexandria - banco indisponível: ' . $erro_banco->getMessage());
    http_response_code(503);
    exit('<!DOCTYPE html><html lang="pt-BR"><meta charset="UTF-8"><title>Alexandria</title>'
        . '<body style="font-family:sans-serif;max-width:560px;margin:80px auto;padding:0 16px">'
        . '<h1>Estamos fora do ar por um instante</h1>'
        . '<p>Não foi possível falar com o banco de dados. Confira se o MySQL do XAMPP está ligado '
        . 'e se o banco <code>alexandria_db</code> foi criado com <code>database/alexandria.sql</code>.</p></body></html>');
}

$categorias_artigos_disponiveis = array_values(array_unique(array_merge(
    $categorias_artigos_disponiveis,
    array_filter(array_column($artigos, 'categoria'))
)));

foreach ($acervos as $indice_acervo_calc => $acervo_calc) {
    $provas_acervo_calc = array_filter($provas, fn($p) => ($p['banca'] ?? '') === $acervo_calc['slug']);
    $acervos[$indice_acervo_calc]['total_provas']    = count($provas_acervo_calc);
    $acervos[$indice_acervo_calc]['total_perguntas'] = array_sum(array_column($provas_acervo_calc, 'total_perguntas'));
}
