<?php
/**
 * Gravações feitas pelas telas de administração (pasta adm/). Chamado só por adm/salvar.php,
 * que já conferiu se quem pede é ADM e o token da página.
 *
 * Cada função adm_salvar_*() recebe os dados enviados pela tela (já decodificados do JSON)
 * e devolve ['id' => ..., 'redirecionar' => ...].
 */
require_once __DIR__ . '/db.php';

class ErroAdm extends RuntimeException {}

function adm_texto($valor, int $limite = 0): string {
    $texto = trim((string) $valor);
    return $limite > 0 ? mb_substr($texto, 0, $limite) : $texto;
}

function adm_obrigatorio(array $dados, array $campos): void {
    foreach ($campos as $campo => $rotulo) {
        if (adm_texto($dados[$campo] ?? '') === '') {
            throw new ErroAdm("Preencha o campo $rotulo.");
        }
    }
}

function adm_status($valor): string {
    return $valor === 'rascunho' ? 'rascunho' : 'publicado';
}

function adm_tags($valor): string {
    $tags = is_array($valor) ? $valor : explode(',', (string) $valor);
    $tags = array_values(array_unique(array_filter(array_map(fn($t) => adm_texto($t, 60), $tags), 'strlen')));
    return json_encode($tags, JSON_UNESCAPED_UNICODE);
}

/** Texto -> "texto-sem-acento" único na tabela. */
function adm_slug(string $texto, string $tabela, string $coluna, string $coluna_id, ?int $id_atual): string {
    $sem_acento = strtr(mb_strtolower($texto), [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
    ]);
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', $sem_acento), '-');
    $base = substr($base !== '' ? $base : 'item', 0, 70);
    $slug = $base;
    for ($n = 2; db("SELECT 1 FROM $tabela WHERE $coluna = ? AND $coluna_id <> ?", [$slug, (int) $id_atual])->fetchColumn(); $n++) {
        $slug = $base . '-' . $n;
    }
    return $slug;
}

// ---------------------------------------------------------------------
// Arquivos enviados
// ---------------------------------------------------------------------

const ADM_TIPOS_ARQUIVO = [
    'imagem' => ['pasta' => 'imagens/uploads',   'mb' => 5,   'tipos' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif']],
    'video'  => ['pasta' => 'arquivos/videos',    'mb' => 500, 'tipos' => ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogv']],
    'pdf'    => ['pasta' => 'arquivos/materiais', 'mb' => 20,  'tipos' => ['application/pdf' => 'pdf']],
    // Materiais para download: PDF e Word (.doc antigo aparece como application/CDFV2 no PHP do XAMPP).
    'material' => ['pasta' => 'arquivos/materiais', 'mb' => 20, 'tipos' => [
        'application/pdf'    => 'pdf',
        'application/msword' => 'doc',
        'application/CDFV2'  => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ]],
];

/** "PDF" / "Word" pela extensão salva. */
function adm_tipo_material(string $caminho): string {
    return strtolower(pathinfo($caminho, PATHINFO_EXTENSION)) === 'pdf' ? 'PDF' : 'Word';
}

/** 123456 bytes -> "121 KB". */
function adm_tamanho_legivel(int $bytes): string {
    return $bytes >= 1048576 ? str_replace('.', ',', (string) round($bytes / 1048576, 1)) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

/** Alguns .docx são vistos só como ZIP: confirma pelo conteúdo antes de aceitar. */
function adm_mime_arquivo(string $caminho, string $nome_original): string {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($caminho);
    if (in_array($mime, ['application/zip', 'application/octet-stream'], true)
        && strtolower(pathinfo($nome_original, PATHINFO_EXTENSION)) === 'docx'
        && str_starts_with((string) file_get_contents($caminho, false, null, 0, 4), "PK\x03\x04")
        && str_contains((string) file_get_contents($caminho), 'word/document.xml')) {
        return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    }
    return $mime;
}

/**
 * Salva um arquivo de $_FILES[$campo] e devolve o caminho a partir da raiz do projeto
 * (ex.: "imagens/uploads/abc.jpg"), ou null quando nada foi enviado.
 */
function adm_receber_arquivo(string $campo, string $tipo): ?string {
    $arquivo = $_FILES[$campo] ?? null;
    if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $regra = ADM_TIPOS_ARQUIVO[$tipo];
    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new ErroAdm('O arquivo "' . $arquivo['name'] . '" é maior do que o servidor aceita (upload_max_filesize no php.ini).');
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        throw new ErroAdm('Não foi possível receber o arquivo "' . $arquivo['name'] . '".');
    }
    if ($arquivo['size'] > $regra['mb'] * 1024 * 1024) {
        throw new ErroAdm('O arquivo "' . $arquivo['name'] . '" passa de ' . $regra['mb'] . ' MB.');
    }
    $mime = adm_mime_arquivo($arquivo['tmp_name'], (string) $arquivo['name']);
    if (!isset($regra['tipos'][$mime]) || ($tipo === 'imagem' && @getimagesize($arquivo['tmp_name']) === false)) {
        throw new ErroAdm('O arquivo "' . $arquivo['name'] . '" não é de um tipo aceito.');
    }

    $pasta = __DIR__ . '/../' . $regra['pasta'];
    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }
    $nome = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $regra['tipos'][$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], "$pasta/$nome")) {
        throw new ErroAdm('Não foi possível guardar o arquivo "' . $arquivo['name'] . '".');
    }
    return $regra['pasta'] . '/' . $nome;
}

/** Caminho usado pelas páginas (que ficam um nível abaixo da raiz): "../imagens/uploads/abc.jpg". */
function adm_caminho_pagina(?string $caminho): ?string {
    return $caminho === null ? null : '../' . $caminho;
}

// ---------------------------------------------------------------------
// Texto rico -> resumo + seções (aulas e notificações)
// ---------------------------------------------------------------------

/**
 * Converte o HTML do editor em ['introducao' => [parágrafos], 'secoes' => [[titulo, paragrafos]]].
 * Cada <h1>–<h4> abre uma seção; parágrafos, itens de lista e citações viram parágrafos de texto.
 */
function adm_html_para_secoes(string $html): array {
    $resultado = ['introducao' => [], 'secoes' => []];
    $html = trim($html);
    if ($html === '') {
        return $resultado;
    }
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $raiz = $dom->getElementById('raiz') ?? $dom->documentElement;

    $atual = null;
    $adicionar = function (string $texto) use (&$resultado, &$atual) {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        if ($texto === '') {
            return;
        }
        if ($atual === null) {
            $resultado['introducao'][] = $texto;
        } else {
            $resultado['secoes'][$atual]['paragrafos'][] = $texto;
        }
    };

    $percorrer = function (DOMNode $no) use (&$percorrer, &$resultado, &$atual, $adicionar) {
        foreach ($no->childNodes as $filho) {
            if ($filho instanceof DOMText) {
                $adicionar($filho->textContent);
                continue;
            }
            if (!($filho instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($filho->nodeName);
            if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
                $resultado['secoes'][] = ['titulo' => trim(preg_replace('/\s+/u', ' ', $filho->textContent)), 'paragrafos' => []];
                $atual = array_key_last($resultado['secoes']);
            } elseif (in_array($tag, ['ul', 'ol', 'div', 'section', 'blockquote'], true) && $filho->getElementsByTagName('*')->length) {
                $percorrer($filho);
            } elseif (in_array($tag, ['script', 'style'], true)) {
                continue;
            } else {
                $adicionar($filho->textContent);
            }
        }
    };
    $percorrer($raiz);
    return $resultado;
}

// ---------------------------------------------------------------------
// Artigo
// ---------------------------------------------------------------------

/** "17 maio 2025", "17/05/2025" ou "2025-05-17" -> "2025-05-17". */
function adm_data_artigo(string $texto): string {
    $texto = trim($texto);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
        return $texto;
    }
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $texto, $m)) {
        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    $meses = ['jan' => 1, 'fev' => 2, 'mar' => 3, 'abr' => 4, 'mai' => 5, 'jun' => 6, 'jul' => 7, 'ago' => 8, 'set' => 9, 'out' => 10, 'nov' => 11, 'dez' => 12];
    if (preg_match('/^(\d{1,2})\s+(?:de\s+)?(\p{L}+)\.?\s+(?:de\s+)?(\d{4})$/u', $texto, $m)) {
        $mes = $meses[mb_substr(mb_strtolower($m[2]), 0, 3)] ?? null;
        if ($mes) {
            return sprintf('%04d-%02d-%02d', $m[3], $mes, $m[1]);
        }
    }
    return date('Y-m-d');
}

function adm_salvar_artigo(array $d): array {
    adm_obrigatorio($d, ['titulo' => 'título', 'conteudo' => 'texto do artigo', 'autor' => 'autor']);
    $id = (int) ($d['id'] ?? 0);
    if ($id && !db('SELECT 1 FROM artigo WHERE id_artigo = ?', [$id])->fetchColumn()) {
        throw new ErroAdm('Artigo não encontrado.');
    }

    $conteudo = html_artigo_seguro((string) $d['conteudo']);
    $tempo = adm_texto($d['tempo_leitura'] ?? '', 20);
    if ($tempo === '') {
        $palavras = str_word_count(strip_tags($conteudo));
        $tempo = max(1, (int) ceil($palavras / 200)) . ' min';
    }
    $capa = adm_receber_arquivo('capa', 'imagem');
    $campos = [
        'titulo_artigo'    => adm_texto($d['titulo'], 200),
        'resumo_artigo'    => adm_texto($d['resumo'] ?? ''),
        'conteudo_artigo'  => $conteudo,
        'categoria_artigo' => adm_texto($d['categoria'] ?? '', 80) ?: null,
        'tags_artigo'      => adm_tags($d['tags'] ?? ''),
        'autor_artigo'     => adm_texto($d['autor'], 120),
        'tempo_leitura'    => $tempo,
        'data_publicacao'  => adm_data_artigo((string) ($d['data'] ?? '')),
        'status_artigo'    => adm_status($d['status'] ?? ''),
        'exclusivo_artigo' => !empty($d['exclusivo']) ? 1 : 0,
    ];
    if ($capa !== null) {
        $campos['imagem_capa'] = substr($capa, strlen('imagens/')); // os artigos guardam o caminho dentro de imagens/
    }
    $id = adm_gravar('artigo', 'id_artigo', $id, $campos);
    return ['id' => $id, 'redirecionar' => '../comuns/visualizar-artigos.php'];
}

/** INSERT (id 0) ou UPDATE de uma linha; devolve o id. */
function adm_gravar(string $tabela, string $coluna_id, int $id, array $campos): int {
    if ($id) {
        $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($campos)));
        db("UPDATE $tabela SET $sets WHERE $coluna_id = ?", [...array_values($campos), $id]);
        return $id;
    }
    $colunas = implode(', ', array_keys($campos));
    $marcas  = implode(', ', array_fill(0, count($campos), '?'));
    db("INSERT INTO $tabela ($colunas) VALUES ($marcas)", array_values($campos));
    return (int) alexandria_pdo()->lastInsertId();
}

// ---------------------------------------------------------------------
// Notificação
// ---------------------------------------------------------------------

function adm_salvar_notificacao(array $d): array {
    global $bannerTipos;
    adm_obrigatorio($d, ['titulo' => 'título', 'descricao' => 'resumo']);
    $tipos = ['modulo', 'simulado', 'atualizacao', 'conquista', 'chat'];
    $tipo = in_array($d['tipo'] ?? '', $tipos, true) ? $d['tipo'] : 'modulo';
    $status = in_array($d['status'] ?? '', ['urgente', 'nao_lida', 'lida'], true) ? $d['status'] : 'nao_lida';
    $id = (int) ($d['id'] ?? 0);
    if ($id && !db('SELECT 1 FROM notificacao WHERE id_notificacao = ?', [$id])->fetchColumn()) {
        throw new ErroAdm('Notificação não encontrada.');
    }
    $atualizado = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($d['atualizado_em'] ?? '')) ? $d['atualizado_em'] : date('Y-m-d');

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        $id = adm_gravar('notificacao', 'id_notificacao', $id, [
            'tipo'          => $tipo,
            'titulo'        => adm_texto($d['titulo'], 200),
            'descricao'     => adm_texto($d['descricao']),
            // Texto como foi formatado no editor (negrito, listas, alinhamento...), filtrado como nos artigos.
            'texto_html'    => html_artigo_seguro((string) ($d['texto_html'] ?? '')) ?: null,
            'status'        => $status,
            'autor'         => adm_texto($d['autor'] ?? '', 120) ?: null,
            'categoria'     => adm_texto($d['categoria'] ?? '', 80) ?: null,
            'tempo_leitura' => max(1, (int) ($d['tempo_leitura'] ?? 1)) . ' min',
            'acao_rotulo'   => adm_texto($d['acao_rotulo'] ?? '', 80) ?: null,
            'acao_link'     => adm_texto($d['acao_link'] ?? '', 255) ?: null,
            'banner_imagem' => adm_texto($d['banner_imagem'] ?? '', 255) ?: null,
            'atualizado_em' => $atualizado,
        ]);

        // O texto completo vira seções (título + parágrafos). Texto antes do primeiro título entra numa seção sem título.
        $partes = adm_html_para_secoes((string) ($d['texto_html'] ?? ''));
        $secoes = $partes['secoes'];
        if ($partes['introducao']) {
            array_unshift($secoes, ['titulo' => '', 'paragrafos' => $partes['introducao']]);
        }
        // Seções que mantêm o título mantêm o ícone; as novas usam o ícone do tipo de notificação.
        $icones_antigos = db('SELECT titulo_secao, icone FROM secao_notificacao WHERE fk_notificacao_id_notificacao = ?', [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
        db('DELETE FROM secao_notificacao WHERE fk_notificacao_id_notificacao = ?', [$id]);
        $icone_padrao = $bannerTipos[$tipo]['icone'] ?? 'fa-solid fa-circle-info';
        foreach (array_values($secoes) as $i => $secao) {
            $titulo_secao = mb_substr($secao['titulo'], 0, 200);
            db('INSERT INTO secao_notificacao (fk_notificacao_id_notificacao, titulo_secao, icone, texto_secao, ordem_secao) VALUES (?, ?, ?, ?, ?)',
                [$id, $titulo_secao, $icones_antigos[$titulo_secao] ?? $icone_padrao, implode("\n\n", $secao['paragrafos']), $i + 1]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'redirecionar' => '../comuns/visualizar-notificacoes.php'];
}

// ---------------------------------------------------------------------
// Acervo e prova
// ---------------------------------------------------------------------

function adm_salvar_acervo(array $d): array {
    adm_obrigatorio($d, ['sigla' => 'título (sigla)', 'nome_completo' => 'nome completo']);
    $id = (int) ($d['id'] ?? 0);
    if ($id && !db('SELECT 1 FROM acervo WHERE id_acervo = ?', [$id])->fetchColumn()) {
        throw new ErroAdm('Acervo não encontrado.');
    }
    $sigla = adm_texto($d['sigla'], 30);
    $slug  = adm_slug(adm_texto($d['slug'] ?? '') ?: $sigla, 'acervo', 'slug_acervo', 'id_acervo', $id);
    $site  = adm_texto($d['site'] ?? '', 255);
    if ($site !== '' && !preg_match('#^https?://#i', $site)) {
        $site = 'https://' . $site;
    }
    $logo = adm_receber_arquivo('logo', 'imagem');
    $campos = [
        'sigla_acervo'     => $sigla,
        'nome_acervo'      => adm_texto($d['nome_completo'], 160),
        'descricao_acervo' => adm_texto($d['descricao'] ?? '') ?: null,
        'slug_acervo'      => $slug,
        'tipo_acervo'      => ($d['tipo'] ?? '') === 'concurso' ? 'concurso' : 'vestibular',
        'site_acervo'      => $site ?: null,
    ];
    if ($logo !== null) {
        $campos['logo_acervo'] = adm_caminho_pagina($logo);
    }
    $novo = $id === 0;
    $id = adm_gravar('acervo', 'id_acervo', $id, $campos);

    // A banca de mesma sigla acompanha o acervo (as questões das provas apontam para ela).
    db('INSERT INTO banca (nome_banca, sigla_banca, tipo_banca, descricao_banca) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE nome_banca = VALUES(nome_banca), tipo_banca = VALUES(tipo_banca), descricao_banca = VALUES(descricao_banca)',
        [$campos['nome_acervo'], $sigla, $campos['tipo_acervo'], $campos['descricao_acervo']]);

    return ['id' => $id, 'redirecionar' => $novo ? 'editar-acervo.php?id=' . $id : '../comuns/visualizar-acervo.php'];
}

function adm_excluir_acervo(array $d): array {
    $id = (int) ($d['id'] ?? 0);
    // As provas do acervo saem junto; questões próprias dessas provas (fora do banco) também.
    $ids_provas = db('SELECT id_prova FROM prova WHERE fk_acervo_id_acervo = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids_provas as $id_prova) {
        adm_excluir_prova(['id' => $id_prova]);
    }
    db('DELETE FROM acervo WHERE id_acervo = ?', [$id]);
    return ['id' => $id];
}

/**
 * Grava a lista de perguntas de uma prova ou lista de exercícios e devolve os ids em ordem.
 * Pergunta com id_questao existente é atualizada; sem id, é criada com os $padroes.
 * Cada pergunta: fonte, enunciado, alternativas[], correta (índice), explicacao, referencia,
 * imagem (caminho já salvo, ou null) e arquivo (nome do campo de upload, opcional).
 */
function adm_salvar_perguntas(array $perguntas, array $padroes): array {
    $ids = [];
    foreach (array_values($perguntas) as $i => $p) {
        $numero = $i + 1;
        $enunciado = adm_texto($p['enunciado'] ?? '');
        $alternativas = array_values(array_map(fn($a) => adm_texto(is_array($a) ? ($a['texto'] ?? '') : $a), (array) ($p['alternativas'] ?? [])));
        $correta = isset($p['correta']) ? (int) $p['correta'] : -1;
        if ($enunciado === '') {
            throw new ErroAdm("Preencha o enunciado da pergunta Q$numero.");
        }
        if (count($alternativas) < 2 || in_array('', $alternativas, true)) {
            throw new ErroAdm("Preencha todas as alternativas da pergunta Q$numero (mínimo 2).");
        }
        if ($correta < 0 || $correta >= count($alternativas)) {
            throw new ErroAdm("Marque a alternativa correta da pergunta Q$numero.");
        }

        $imagem = !empty($p['arquivo']) ? adm_caminho_pagina(adm_receber_arquivo((string) $p['arquivo'], 'imagem')) : null;
        $imagem = $imagem ?? (adm_texto($p['imagem'] ?? '', 255) ?: null);

        $campos = [
            'tipo_questao'      => 'alternativa', // o editor de prova/exercício só trata questões objetivas
            'enunciado_questao' => $enunciado,
            'fonte_questao'     => adm_texto($p['fonte'] ?? '', 120) ?: null,
            'explicacao'        => adm_texto($p['explicacao'] ?? '') ?: null,
            'referencia'        => adm_texto($p['referencia'] ?? '', 255) ?: null,
            'imagem_questao'    => $imagem,
        ];
        $id = (int) ($p['id_questao'] ?? 0);
        if ($id && db('SELECT 1 FROM questao WHERE id_questao = ?', [$id])->fetchColumn()) {
            adm_gravar('questao', 'id_questao', $id, $campos);
        } else {
            $id = adm_gravar('questao', 'id_questao', 0, $campos + $padroes);
        }
        adm_gravar_alternativas($id, $alternativas, $correta);
        $ids[] = $id;
    }
    return $ids;
}

function adm_gravar_alternativas(int $id_questao, array $alternativas, int $correta): void {
    db('DELETE FROM alternativa WHERE fk_questao_id_questao = ?', [$id_questao]);
    foreach ($alternativas as $i => $texto) {
        db('INSERT INTO alternativa (fk_questao_id_questao, letra, texto_alternativa, correta) VALUES (?, ?, ?, ?)',
            [$id_questao, chr(65 + $i), $texto, $i === $correta ? 1 : 0]);
    }
}

/** Ids enviados em "manter" (dissertativas que o editor não mostra) continuam no fim da lista. */
function adm_ids_mantidos(array $d): array {
    return array_values(array_filter(array_map('intval', (array) ($d['manter'] ?? []))));
}

function adm_salvar_prova(array $d): array {
    adm_obrigatorio($d, ['acervo' => 'acervo', 'titulo' => 'título', 'ano' => 'ano']);
    $acervo = db('SELECT * FROM acervo WHERE slug_acervo = ?', [$d['acervo']])->fetch();
    if (!$acervo) {
        throw new ErroAdm('Acervo não encontrado.');
    }
    $id = (int) ($d['id'] ?? 0);
    if ($id && !db('SELECT 1 FROM prova WHERE id_prova = ?', [$id])->fetchColumn()) {
        throw new ErroAdm('Prova não encontrada.');
    }
    if (empty($d['perguntas']) && !adm_ids_mantidos($d)) {
        throw new ErroAdm('Adicione pelo menos uma pergunta.');
    }
    $dificuldades = ['facil' => 'Facil', 'medio' => 'Medio', 'dificil' => 'Dificil'];
    $ano = (int) $d['ano'];

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        $id = adm_gravar('prova', 'id_prova', $id, [
            'titulo_prova'        => adm_texto($d['titulo'], 200),
            'dificuldade_prova'   => $dificuldades[strtolower((string) ($d['dificuldade'] ?? ''))] ?? 'Medio',
            'ano_prova'           => $ano ?: null,
            'fase_prova'          => adm_texto($d['fase'] ?? '', 40) ?: null,
            'versao_prova'        => adm_texto($d['versao'] ?? '', 40) ?: null,
            'status_prova'        => adm_status($d['status'] ?? ''),
            'fk_acervo_id_acervo' => (int) $acervo['id_acervo'],
        ]);
        db('UPDATE prova SET link_prova = ? WHERE id_prova = ?', ['questao.php?prova=' . $id, $id]);

        $id_banca = db('SELECT id_banca FROM banca WHERE sigla_banca = ?', [$acervo['sigla_acervo']])->fetchColumn() ?: null;
        $ids = adm_salvar_perguntas((array) ($d['perguntas'] ?? []), [
            'fk_prova_id_prova' => $id, 'fk_banca_id_banca' => $id_banca, 'ano_questao' => $ano ?: null,
            'dificuldade_questao' => strtolower($dificuldades[strtolower((string) ($d['dificuldade'] ?? ''))] ?? 'medio'),
            'inedita' => 1, 'no_banco' => 0,
        ]);
        $ids = array_values(array_unique([...$ids, ...adm_ids_mantidos($d)]));

        $antigas = db('SELECT fk_questao_id_questao FROM prova_questao WHERE fk_prova_id_prova = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        db('DELETE FROM prova_questao WHERE fk_prova_id_prova = ?', [$id]);
        foreach ($ids as $i => $id_questao) {
            db('INSERT INTO prova_questao (fk_prova_id_prova, fk_questao_id_questao, ordem) VALUES (?, ?, ?)', [$id, $id_questao, $i + 1]);
        }
        adm_apagar_questoes_soltas(array_diff(array_map('intval', $antigas), $ids));
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'redirecionar' => 'editar-acervo.php?id=' . $acervo['id_acervo']];
}

function adm_excluir_prova(array $d): array {
    $id = (int) ($d['id'] ?? 0);
    $questoes = db('SELECT fk_questao_id_questao FROM prova_questao WHERE fk_prova_id_prova = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
    db('DELETE FROM prova WHERE id_prova = ?', [$id]);
    adm_apagar_questoes_soltas(array_map('intval', $questoes));
    return ['id' => $id];
}

/**
 * Apaga questões que ficaram sem uso: fora do banco de questões e sem nenhuma prova ou lista.
 * Questões do banco nunca são apagadas aqui (só saem da prova/lista).
 */
function adm_apagar_questoes_soltas(array $ids): void {
    foreach ($ids as $id) {
        db('DELETE FROM questao WHERE id_questao = ? AND no_banco = 0
              AND NOT EXISTS (SELECT 1 FROM prova_questao WHERE fk_questao_id_questao = ?)
              AND NOT EXISTS (SELECT 1 FROM lista_questao WHERE fk_questao_id_questao = ?)', [$id, $id, $id]);
    }
}

// ---------------------------------------------------------------------
// Questão do banco
// ---------------------------------------------------------------------

function adm_salvar_questao(array $d): array {
    adm_obrigatorio($d, ['banca' => 'vestibular', 'ano' => 'ano', 'assunto' => 'assunto', 'enunciado' => 'enunciado']);
    $id = (int) ($d['id'] ?? 0);
    if ($id && !db('SELECT 1 FROM questao WHERE id_questao = ?', [$id])->fetchColumn()) {
        throw new ErroAdm('Questão não encontrada.');
    }
    $tipo = ($d['tipo'] ?? '') === 'dissertativa' || ($d['tipo'] ?? '') === 'dissertativo' ? 'dissertativo' : 'alternativa';
    $alternativas = array_values(array_map('adm_texto', (array) ($d['alternativas'] ?? [])));
    $correta = isset($d['correta']) ? (int) $d['correta'] : -1;
    if ($tipo === 'alternativa') {
        if (count($alternativas) < 2 || in_array('', $alternativas, true)) {
            throw new ErroAdm('Preencha todas as alternativas (mínimo 2).');
        }
        if ($correta < 0 || $correta >= count($alternativas)) {
            throw new ErroAdm('Marque a alternativa correta.');
        }
    }
    $id_banca = $d['banca'] === 'outro' ? null
        : (db('SELECT id_banca FROM banca WHERE LOWER(sigla_banca) = ?', [strtolower($d['banca'])])->fetchColumn() ?: null);
    $id_curso = !empty($d['curso']) ? (db('SELECT id_curso FROM curso WHERE slug_curso = ?', [$d['curso']])->fetchColumn() ?: null) : null;
    $dificuldade = in_array($d['dificuldade'] ?? '', ['facil', 'medio', 'dificil'], true) ? $d['dificuldade'] : 'medio';

    $imagem = adm_caminho_pagina(adm_receber_arquivo('imagem', 'imagem')) ?? (adm_texto($d['imagem'] ?? '', 255) ?: null);

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        $id = adm_gravar('questao', 'id_questao', $id, [
            'tipo_questao'        => $tipo,
            'dificuldade_questao' => $dificuldade,
            'assunto_questao'     => adm_texto($d['assunto'], 120),
            'ano_questao'         => (int) $d['ano'] ?: null,
            'fk_banca_id_banca'   => $id_banca,
            'fk_curso_id_curso'   => $id_curso,
            'fonte_questao'       => adm_texto($d['fonte'] ?? '', 120) ?: null,
            'enunciado_questao'   => adm_texto($d['enunciado']),
            'resposta_esperada'   => $tipo === 'dissertativo' ? (adm_texto($d['resposta_esperada'] ?? '') ?: null) : null,
            'explicacao'          => adm_texto($d['explicacao'] ?? '') ?: null,
            'referencia'          => adm_texto($d['referencia'] ?? '', 255) ?: null,
            'imagem_questao'      => $imagem,
            'inedita'             => 1,
            'no_banco'            => 1,
            'status_questao'      => adm_status($d['status'] ?? ''),
        ]);
        if ($tipo === 'alternativa') {
            adm_gravar_alternativas($id, $alternativas, $correta);
        } else {
            db('DELETE FROM alternativa WHERE fk_questao_id_questao = ?', [$id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'redirecionar' => '../comuns/visualizar-questoes.php'];
}

function adm_excluir_questao(array $d): array {
    $id = (int) ($d['id'] ?? 0);
    db('DELETE FROM questao WHERE id_questao = ?', [$id]); // alternativas e vínculos com provas/listas saem junto
    return ['id' => $id];
}

// ---------------------------------------------------------------------
// Curso, aula e lista de exercícios
// ---------------------------------------------------------------------

function adm_curso_por_slug(string $slug): array {
    $curso = db('SELECT * FROM curso WHERE slug_curso = ?', [$slug])->fetch();
    if (!$curso) {
        throw new ErroAdm('Curso não encontrado.');
    }
    return $curso;
}

/**
 * Salva o curso, a descrição do módulo e a lista de aulas/exercícios na ordem da tela.
 * itens: [{ref: "conteudo-12" | "lista-3" | "" (novo), tipo: "aula" | "exercicio", titulo}]
 * Itens existentes que saíram da lista são apagados.
 */
function adm_salvar_curso(array $d): array {
    adm_obrigatorio($d, ['titulo' => 'título do curso']);
    $id = (int) ($d['id'] ?? 0);
    if ($id && !db('SELECT 1 FROM curso WHERE id_curso = ?', [$id])->fetchColumn()) {
        throw new ErroAdm('Curso não encontrado.');
    }
    $titulo = adm_texto($d['titulo'], 160);
    $capa = adm_receber_arquivo('capa', 'imagem');

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        $campos = [
            'titulo_curso'    => $titulo,
            'descricao_curso' => adm_texto($d['descricao'] ?? '') ?: null,
            'categoria_curso' => adm_texto($d['categoria'] ?? '', 80) ?: null,
            'nivel_curso'     => in_array($d['nivel'] ?? '', ['basico', 'intermediario', 'avancado'], true) ? $d['nivel'] : 'basico',
            'carga_horaria'   => adm_texto($d['carga_horaria'] ?? '', 20) ?: null,
            'professor_curso' => adm_texto($d['professor'] ?? '', 120) ?: null,
            'status_curso'    => adm_status($d['status'] ?? ''),
            'tags_curso'      => adm_tags($d['tags'] ?? ''),
        ];
        if ($capa !== null) {
            $campos['imagem_curso'] = adm_caminho_pagina($capa);
        }
        if (!$id) {
            $campos['slug_curso']        = adm_slug($titulo, 'curso', 'slug_curso', 'id_curso', null);
            $campos['fk_conta_id_conta'] = (int) ($_SESSION['conta']['id'] ?? 0) ?: null;
        }
        $id = adm_gravar('curso', 'id_curso', $id, $campos);
        $slug = db('SELECT slug_curso FROM curso WHERE id_curso = ?', [$id])->fetchColumn();

        // Módulo único do curso. O título do módulo nasce igual ao do curso e depois é mantido
        // (a tela de curso não edita o título do módulo, só a descrição).
        $id_modulo = (int) db('SELECT id_modulo FROM modulo WHERE fk_curso_id_curso = ? ORDER BY ordem_modulo LIMIT 1', [$id])->fetchColumn();
        $descricao_modulo = adm_texto($d['descricao_modulo'] ?? '') ?: null;
        if ($id_modulo) {
            adm_gravar('modulo', 'id_modulo', $id_modulo, ['descricao_modulo' => $descricao_modulo]);
        } else {
            adm_gravar('modulo', 'id_modulo', 0, ['titulo_modulo' => $titulo, 'descricao_modulo' => $descricao_modulo, 'ordem_modulo' => 1, 'fk_curso_id_curso' => $id]);
        }

        // Itens do curso, na ordem enviada.
        $conteudos_atuais = array_map('intval', db('SELECT fk_conteudo_id_conteudo FROM contam WHERE fk_curso_id_curso = ?', [$id])->fetchAll(PDO::FETCH_COLUMN));
        $listas_atuais    = array_map('intval', db('SELECT fk_lista_exercicios_id_lista FROM inclui WHERE fk_curso_id_curso = ?', [$id])->fetchAll(PDO::FETCH_COLUMN));
        $mantidos_conteudo = [];
        $mantidos_lista    = [];
        $ordem_aula = 0;
        $ordem_lista = 0;
        foreach ((array) ($d['itens'] ?? []) as $item) {
            $ref = (string) ($item['ref'] ?? '');
            $titulo_item = adm_texto($item['titulo'] ?? '', 160);
            if (preg_match('/^conteudo-(\d+)$/', $ref, $m) && in_array((int) $m[1], $conteudos_atuais, true)) {
                db('UPDATE conteudo SET ordem_conteudo = ? WHERE id_conteudo = ?', [++$ordem_aula, (int) $m[1]]);
                $mantidos_conteudo[] = (int) $m[1];
            } elseif (preg_match('/^lista-(\d+)$/', $ref, $m) && in_array((int) $m[1], $listas_atuais, true)) {
                db('UPDATE lista_exercicios SET ordem_lista = ? WHERE id_lista = ?', [++$ordem_lista, (int) $m[1]]);
                $mantidos_lista[] = (int) $m[1];
            } elseif (($item['tipo'] ?? '') === 'exercicio') {
                $ordem_lista++;
                $novo = adm_gravar('lista_exercicios', 'id_lista', 0, [
                    'titulo_lista' => $titulo_item ?: 'Lista de exercícios ' . $ordem_lista,
                    'ordem_lista'  => $ordem_lista,
                    'status_lista' => 'rascunho', // fica oculta para os alunos até ganhar perguntas e ser publicada
                ]);
                db('INSERT INTO inclui (fk_curso_id_curso, fk_lista_exercicios_id_lista) VALUES (?, ?)', [$id, $novo]);
            } else {
                $ordem_aula++;
                $novo = adm_gravar('conteudo', 'id_conteudo', 0, [
                    'titulo_conteudo'  => $titulo_item ?: 'Aula ' . $ordem_aula,
                    'tipo_conteudo'    => 'texto',
                    'assunto_conteudo' => $titulo,
                    'ordem_conteudo'   => $ordem_aula,
                    'status_conteudo'  => 'rascunho',
                ]);
                db('INSERT INTO contam (fk_conteudo_id_conteudo, fk_curso_id_curso) VALUES (?, ?)', [$novo, $id]);
            }
        }
        foreach (array_diff($conteudos_atuais, $mantidos_conteudo) as $id_conteudo) {
            db('DELETE FROM conteudo WHERE id_conteudo = ?', [$id_conteudo]);
        }
        foreach (array_diff($listas_atuais, $mantidos_lista) as $id_lista) {
            adm_excluir_lista($id_lista);
        }
        db('UPDATE curso SET aula_curso = (SELECT COUNT(*) FROM contam WHERE fk_curso_id_curso = ?) WHERE id_curso = ?', [$id, $id]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'slug' => $slug, 'redirecionar' => 'editar-curso.php?curso=' . rawurlencode($slug)];
}

function adm_excluir_lista(int $id_lista): void {
    $questoes = db('SELECT fk_questao_id_questao FROM lista_questao WHERE fk_lista_exercicios_id_lista = ?', [$id_lista])->fetchAll(PDO::FETCH_COLUMN);
    db('DELETE FROM lista_exercicios WHERE id_lista = ?', [$id_lista]);
    adm_apagar_questoes_soltas(array_map('intval', $questoes));
}

function adm_excluir_curso(array $d): array {
    $curso = adm_curso_por_slug((string) ($d['slug'] ?? ''));
    $id = (int) $curso['id_curso'];
    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        // Aulas, listas e materiais só deste curso saem junto; o resto (módulo, matrículas, vínculos) cai pelo CASCADE.
        foreach (db('SELECT fk_conteudo_id_conteudo FROM contam WHERE fk_curso_id_curso = ?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $id_conteudo) {
            db('DELETE FROM conteudo WHERE id_conteudo = ? AND NOT EXISTS (SELECT 1 FROM contam WHERE fk_conteudo_id_conteudo = ? AND fk_curso_id_curso <> ?)', [$id_conteudo, $id_conteudo, $id]);
        }
        foreach (db('SELECT fk_lista_exercicios_id_lista FROM inclui WHERE fk_curso_id_curso = ?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $id_lista) {
            adm_excluir_lista((int) $id_lista);
        }
        foreach (db('SELECT m.id_material, m.arquivo_material FROM material_apoio m JOIN disponibiliza d ON d.fk_material_apoio_id_material = m.id_material WHERE d.fk_curso_id_curso = ?', [$id])->fetchAll() as $material) {
            $apagado = db('DELETE FROM material_apoio WHERE id_material = ? AND NOT EXISTS (SELECT 1 FROM disponibiliza WHERE fk_material_apoio_id_material = ? AND fk_curso_id_curso <> ?)',
                [$material['id_material'], $material['id_material'], $id])->rowCount();
            if ($apagado) {
                adm_apagar_arquivo_material($material['arquivo_material']);
            }
        }
        db('DELETE FROM curso WHERE id_curso = ?', [$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id];
}

/** Aula (conteúdo) de um curso: texto com seções ou vídeo. Arquivos: "video" e "material" (PDF ou Word). */
function adm_salvar_aula(array $d): array {
    adm_obrigatorio($d, ['titulo' => 'título da aula']);
    $curso = adm_curso_por_slug((string) ($d['curso'] ?? ''));
    $id = (int) ($d['id'] ?? 0);
    if (!$id || !db('SELECT 1 FROM contam WHERE fk_conteudo_id_conteudo = ? AND fk_curso_id_curso = ?', [$id, $curso['id_curso']])->fetchColumn()) {
        throw new ErroAdm('Aula não encontrada neste curso. Salve o curso antes de editar uma aula nova.');
    }
    $tipo = ($d['tipo'] ?? '') === 'video' ? 'video' : 'texto';
    $video = adm_receber_arquivo('video', 'video');
    $material = adm_receber_arquivo('material', 'material'); // PDF ou Word

    $partes = adm_html_para_secoes((string) ($d['texto_html'] ?? ''));
    if ($tipo === 'texto' && !$partes['introducao'] && !$partes['secoes']) {
        throw new ErroAdm('Escreva o texto da aula.');
    }

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        $campos = [
            'titulo_conteudo'    => adm_texto($d['titulo'], 160),
            'subtitulo_conteudo' => adm_texto($d['subtitulo'] ?? '', 80) ?: null,
            'tipo_conteudo'      => $tipo,
            'status_conteudo'    => adm_status($d['status'] ?? ''),
        ];
        if ($tipo === 'video') {
            $campos += [
                'resumo_conteudo'  => adm_texto($d['descricao_video'] ?? '') ?: null,
                'duracao_conteudo' => adm_texto($d['duracao'] ?? '', 20) ?: null,
                'imagem_conteudo'  => adm_texto($d['imagem'] ?? '', 255) ?: null,
                'alt_imagem'       => adm_texto($d['alt'] ?? '', 255) ?: null,
            ];
            $link = adm_texto($d['link_video'] ?? '', 255);
            if ($video !== null) {
                $campos['video_url'] = adm_caminho_pagina($video);
            } elseif ($link !== '') {
                $campos['video_url'] = preg_match('#^https?://#i', $link) ? $link : 'https://' . $link;
            }
        } else {
            $campos['resumo_conteudo'] = implode("\n\n", $partes['introducao']) ?: null;
            db('DELETE FROM secao_conteudo WHERE fk_conteudo_id_conteudo = ?', [$id]);
            foreach ($partes['secoes'] as $i => $secao) {
                db('INSERT INTO secao_conteudo (fk_conteudo_id_conteudo, titulo_secao, texto_secao, ordem_secao) VALUES (?, ?, ?, ?)',
                    [$id, mb_substr($secao['titulo'], 0, 200), implode("\n\n", $secao['paragrafos']), $i + 1]);
            }
        }
        adm_gravar('conteudo', 'id_conteudo', $id, $campos);

        // Categoria e tags mostradas na tela de aula são as do curso.
        if (isset($d['categoria']) || isset($d['tags'])) {
            db('UPDATE curso SET categoria_curso = COALESCE(NULLIF(?, \'\'), categoria_curso), tags_curso = ? WHERE id_curso = ?',
                [adm_texto($d['categoria'] ?? '', 80), adm_tags($d['tags'] ?? ''), $curso['id_curso']]);
        }

        if ($material !== null) {
            $nome = adm_texto($d['material_nome'] ?? '', 160) ?: 'Material da aula ' . $campos['titulo_conteudo'];
            $id_material = adm_gravar('material_apoio', 'id_material', 0, [
                'nome_material'    => $nome,
                'tipo_material'    => adm_tipo_material($material),
                'tamanho_ficheiro' => adm_tamanho_legivel((int) filesize(__DIR__ . '/../' . $material)),
                'arquivo_material' => adm_caminho_pagina($material),
            ]);
            db('INSERT INTO disponibiliza (fk_material_apoio_id_material, fk_curso_id_curso) VALUES (?, ?)', [$id_material, $curso['id_curso']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'redirecionar' => 'editar-curso.php?curso=' . rawurlencode($curso['slug_curso'])];
}

/** Lista de exercícios de um curso e suas perguntas. */
function adm_salvar_exercicio(array $d): array {
    adm_obrigatorio($d, ['titulo' => 'título do exercício']);
    $curso = adm_curso_por_slug((string) ($d['curso'] ?? ''));
    $id = (int) ($d['id'] ?? 0);
    if (!$id || !db('SELECT 1 FROM inclui WHERE fk_lista_exercicios_id_lista = ? AND fk_curso_id_curso = ?', [$id, $curso['id_curso']])->fetchColumn()) {
        throw new ErroAdm('Lista de exercícios não encontrada neste curso. Salve o curso antes de editar um exercício novo.');
    }
    if (empty($d['perguntas']) && !adm_ids_mantidos($d)) {
        throw new ErroAdm('Adicione pelo menos uma pergunta.');
    }

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        adm_gravar('lista_exercicios', 'id_lista', $id, [
            'titulo_lista'    => adm_texto($d['titulo'], 160),
            'descricao_lista' => adm_texto($d['descricao'] ?? '', 255) ?: null,
            'status_lista'    => adm_status($d['status'] ?? ''),
        ]);
        $ids = adm_salvar_perguntas((array) ($d['perguntas'] ?? []), [
            'fk_lista_exercicios_id_lista' => $id, 'fk_curso_id_curso' => $curso['id_curso'],
            'assunto_questao' => $curso['titulo_curso'], 'dificuldade_questao' => 'medio', 'inedita' => 1, 'no_banco' => 0,
        ]);
        $ids = array_values(array_unique([...$ids, ...adm_ids_mantidos($d)]));

        $antigas = db('SELECT fk_questao_id_questao FROM lista_questao WHERE fk_lista_exercicios_id_lista = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        db('DELETE FROM lista_questao WHERE fk_lista_exercicios_id_lista = ?', [$id]);
        foreach ($ids as $i => $id_questao) {
            db('INSERT INTO lista_questao (fk_lista_exercicios_id_lista, fk_questao_id_questao, ordem) VALUES (?, ?, ?)', [$id, $id_questao, $i + 1]);
        }
        adm_apagar_questoes_soltas(array_diff(array_map('intval', $antigas), $ids));
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id, 'redirecionar' => 'editar-curso.php?curso=' . rawurlencode($curso['slug_curso'])];
}

function adm_excluir_notificacao(array $d): array {
    $id = (int) ($d['id'] ?? 0);
    db('DELETE FROM notificacao WHERE id_notificacao = ?', [$id]);
    return ['id' => $id];
}

/** Apaga o artigo (e a capa, se ela foi enviada pelo editor; as imagens originais do site ficam). */
function adm_excluir_artigo(array $d): array {
    $id = (int) ($d['id'] ?? 0);
    $artigo = db('SELECT imagem_capa FROM artigo WHERE id_artigo = ?', [$id])->fetch();
    if (!$artigo) {
        throw new ErroAdm('Artigo não encontrado.');
    }
    db('DELETE FROM artigo WHERE id_artigo = ?', [$id]); // leituras (conta_artigo) saem junto
    $capa = (string) $artigo['imagem_capa'];
    if (str_starts_with($capa, 'uploads/') && !str_contains($capa, '..')) {
        $arquivo = __DIR__ . '/../imagens/' . $capa;
        if (is_file($arquivo)) {
            unlink($arquivo);
        }
    }
    return ['id' => $id];
}

// ---------------------------------------------------------------------
// Materiais para download (lista "Materiais do curso" na tela de aula)
// ---------------------------------------------------------------------

function adm_material_do_curso(int $id_material, string $slug_curso): array {
    $curso = adm_curso_por_slug($slug_curso);
    $material = db('SELECT m.* FROM material_apoio m JOIN disponibiliza d ON d.fk_material_apoio_id_material = m.id_material
                    WHERE m.id_material = ? AND d.fk_curso_id_curso = ?', [$id_material, $curso['id_curso']])->fetch();
    if (!$material) {
        throw new ErroAdm('Material não encontrado neste curso.');
    }
    return $material;
}

/** Apaga do disco um arquivo de material enviado pelo site (só dentro de arquivos/materiais). */
function adm_apagar_arquivo_material(?string $caminho_pagina): void {
    if (!$caminho_pagina || !str_starts_with($caminho_pagina, '../arquivos/materiais/')) {
        return;
    }
    $arquivo = realpath(__DIR__ . '/../' . substr($caminho_pagina, 3));
    $pasta   = realpath(__DIR__ . '/../arquivos/materiais');
    if ($arquivo && $pasta && str_starts_with($arquivo, $pasta . DIRECTORY_SEPARATOR) && is_file($arquivo)) {
        unlink($arquivo);
    }
}

/**
 * Envia ou troca o arquivo de um material (e/ou renomeia). Material novo: id 0 + arquivo obrigatório.
 * dados: id, curso (slug), nome. Arquivo: campo "arquivo" (PDF ou Word).
 */
function adm_salvar_material(array $d): array {
    $id = (int) ($d['id'] ?? 0);
    $curso = adm_curso_por_slug((string) ($d['curso'] ?? ''));
    $atual = $id ? adm_material_do_curso($id, $curso['slug_curso']) : null;
    $nome = adm_texto($d['nome'] ?? '', 160) ?: ($atual['nome_material'] ?? '');

    $novo_arquivo = adm_receber_arquivo('arquivo', 'material');
    if (!$atual && $novo_arquivo === null) {
        throw new ErroAdm('Escolha o arquivo do material.');
    }
    if ($nome === '') {
        $nome = pathinfo((string) ($_FILES['arquivo']['name'] ?? 'Material'), PATHINFO_FILENAME);
    }

    $campos = ['nome_material' => $nome];
    if ($novo_arquivo !== null) {
        $campos += [
            'tipo_material'    => adm_tipo_material($novo_arquivo),
            'tamanho_ficheiro' => adm_tamanho_legivel((int) filesize(__DIR__ . '/../' . $novo_arquivo)),
            'arquivo_material' => adm_caminho_pagina($novo_arquivo),
        ];
    }
    $id = adm_gravar('material_apoio', 'id_material', $id, $campos);
    if (!$atual) {
        db('INSERT INTO disponibiliza (fk_material_apoio_id_material, fk_curso_id_curso) VALUES (?, ?)', [$id, $curso['id_curso']]);
    } elseif ($novo_arquivo !== null) {
        adm_apagar_arquivo_material($atual['arquivo_material']); // o arquivo antigo não é mais usado
    }

    $salvo = db('SELECT * FROM material_apoio WHERE id_material = ?', [$id])->fetch();
    return ['id' => $id, 'material' => [
        'id'      => (int) $salvo['id_material'],
        'nome'    => $salvo['nome_material'],
        'tipo'    => implode(' · ', array_filter([$salvo['tipo_material'], $salvo['tamanho_ficheiro']])),
        'arquivo' => $salvo['arquivo_material'],
    ]];
}

function adm_excluir_material(array $d): array {
    $material = adm_material_do_curso((int) ($d['id'] ?? 0), (string) ($d['curso'] ?? ''));
    db('DELETE FROM material_apoio WHERE id_material = ?', [$material['id_material']]); // disponibiliza sai junto
    adm_apagar_arquivo_material($material['arquivo_material']);
    return ['id' => (int) $material['id_material']];
}
