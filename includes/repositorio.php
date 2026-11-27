<?php
/**
 * Consultas ao banco usadas pelo site.
 *
 * As funções repo_*() devolvem os dados no MESMO formato dos antigos arrays fixos
 * do includes/dados.php, para que as páginas continuem funcionando sem mudanças.
 * As funções conta_*() e pagamento_*() gravam no banco.
 */
require_once __DIR__ . '/db.php';

function repo_json_lista(?string $json): array {
    $valor = $json ? json_decode($json, true) : null;
    return is_array($valor) ? $valor : [];
}

function repo_paragrafos(?string $texto): array {
    return array_values(array_filter(array_map('trim', preg_split("/\R\R+/", (string) $texto)), 'strlen'));
}

/** 'AAAA-MM-DD' -> '17 maio 2025' (formato usado nos cartões de artigo). */
function repo_data_artigo(?string $data): string {
    if (!$data) {
        return '';
    }
    $meses = [1 => 'jan', 'fev', 'mar', 'abr', 'maio', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    $dt = DateTime::createFromFormat('!Y-m-d', $data);
    return $dt ? $dt->format('j') . ' ' . $meses[(int) $dt->format('n')] . ' ' . $dt->format('Y') : '';
}

/** DATETIME -> 'Há 2 horas', 'Há 1 dia'… */
function repo_tempo_relativo(string $datahora): string {
    $segundos = max(0, time() - strtotime($datahora));
    if ($segundos < 3600) {
        $min = max(1, intdiv($segundos, 60));
        return 'Há ' . $min . ($min === 1 ? ' minuto' : ' minutos');
    }
    if ($segundos < 86400) {
        $h = intdiv($segundos, 3600);
        return 'Há ' . $h . ($h === 1 ? ' hora' : ' horas');
    }
    $d = intdiv($segundos, 86400);
    return 'Há ' . $d . ($d === 1 ? ' dia' : ' dias');
}

/** Administradores veem rascunhos; alunos e visitantes, só o que está publicado. */
function repo_ver_rascunhos(): bool {
    return (($_SESSION ?? [])['conta']['tipo'] ?? '') === 'ADM';
}

/** Trecho de WHERE que esconde rascunhos de quem não é ADM. */
function repo_filtro_status(string $coluna): string {
    return repo_ver_rascunhos() ? '1 = 1' : "$coluna = 'publicado'";
}

// ---------------------------------------------------------------------
// Catálogo
// ---------------------------------------------------------------------

function repo_planos(): array {
    $planos = [];
    foreach (db('SELECT * FROM plano ORDER BY nivel')->fetchAll() as $p) {
        $planos[$p['slug']] = [
            'id'    => (int) $p['id_plano'],
            'slug'  => $p['slug'],
            'nome'  => $p['nome_plano'],
            'curto' => $p['nome_curto'],
            'preco' => (float) $p['preco'],
            'nivel' => (int) $p['nivel'],
            'itens' => repo_json_lista($p['descricao_plano']),
        ];
    }
    return $planos;
}

function repo_acervos(): array {
    $acervos = [];
    foreach (db('SELECT * FROM acervo ORDER BY id_acervo')->fetchAll() as $a) {
        $acervos[] = [
            'id'            => (int) $a['id_acervo'],
            'nome'          => $a['sigla_acervo'],
            'slug'          => $a['slug_acervo'],
            'nome_completo' => $a['nome_acervo'],
            'tipo'          => $a['tipo_acervo'],
            'site'          => $a['site_acervo'],
            'logo'          => $a['logo_acervo'],
            'descricao'     => $a['descricao_acervo'],
            'link'          => 'visualizar-prova.php?banca=' . $a['slug_acervo'],
        ];
    }
    return $acervos;
}

/** Artigos indexados pelo id do banco (as páginas usam a chave em ?id=). */
function repo_artigos(): array {
    $artigos = [];
    foreach (db('SELECT * FROM artigo WHERE ' . repo_filtro_status('status_artigo') . ' ORDER BY data_publicacao DESC, id_artigo')->fetchAll() as $a) {
        $artigos[(int) $a['id_artigo']] = [
            'id'            => (int) $a['id_artigo'],
            'titulo'        => $a['titulo_artigo'],
            'resumo'        => $a['resumo_artigo'],
            'categoria'     => $a['categoria_artigo'],
            'imagem'        => $a['imagem_capa'],
            'tempo_leitura' => $a['tempo_leitura'],
            'data'          => repo_data_artigo($a['data_publicacao']),
            'data_publicacao' => $a['data_publicacao'],
            'autor'         => $a['autor_artigo'],
            'tags'          => repo_json_lista($a['tags_artigo']),
            'conteudo'      => (string) $a['conteudo_artigo'],
            'status'        => $a['status_artigo'],
            'exclusivo'     => (bool) $a['exclusivo_artigo'], // texto completo só para quem tem o plano dos artigos
        ];
    }
    return $artigos;
}

function repo_cursos(): array {
    $sql = 'SELECT c.*,
                   (SELECT COUNT(*) FROM matricula m WHERE m.fk_curso_id_curso = c.id_curso) AS alunos,
                   (SELECT COUNT(*) FROM contam ct WHERE ct.fk_curso_id_curso = c.id_curso)  AS total_aulas,
                   (SELECT COUNT(*) FROM inclui i WHERE i.fk_curso_id_curso = c.id_curso)    AS total_listas,
                   (SELECT COUNT(*) FROM questao q WHERE q.fk_curso_id_curso = c.id_curso AND q.no_banco = 1) AS total_questoes
            FROM curso c WHERE ' . (repo_ver_rascunhos() ? '1 = 1' : "c.status_curso = 'publicado'") . ' ORDER BY c.id_curso';
    $cursos = [];
    foreach (db($sql)->fetchAll() as $c) {
        $cursos[] = [
            'id'             => (int) $c['id_curso'],
            'titulo'         => $c['titulo_curso'],
            'slug'           => $c['slug_curso'],
            'imagem'         => $c['imagem_curso'],
            'categoria'      => $c['categoria_curso'],
            'nivel'          => $c['nivel_curso'],
            'carga_horaria'  => $c['carga_horaria'],
            'professor'      => $c['professor_curso'],
            'descricao'      => $c['descricao_curso'],
            'tags'           => repo_json_lista($c['tags_curso']),
            'alunos'         => (int) $c['alunos'],
            'status'         => $c['status_curso'],
            'total_aulas'    => (int) $c['total_aulas'],
            'total_listas'   => (int) $c['total_listas'],
            'total_questoes' => (int) $c['total_questoes'],
        ];
    }
    return $cursos;
}

/** Módulo de cada curso no formato [slug => [descricao, itens, materiais]]. */
function repo_modulos_aulas(): array {
    $modulos = [];
    foreach (db('SELECT c.slug_curso, m.* FROM modulo m JOIN curso c ON c.id_curso = m.fk_curso_id_curso
                 ORDER BY c.id_curso, m.ordem_modulo')->fetchAll() as $m) {
        if (isset($modulos[$m['slug_curso']])) {
            continue; // o site mostra um módulo por curso
        }
        $principal = ['tipo' => 'principal', 'titulo' => $m['titulo_modulo']];
        if ($m['subtitulo_modulo'] !== null && $m['subtitulo_modulo'] !== '') {
            $principal['subtitulo'] = $m['subtitulo_modulo'];
        }
        $modulos[$m['slug_curso']] = ['descricao' => $m['descricao_modulo'], 'itens' => [$principal], 'materiais' => []];
    }

    $secoes = [];
    foreach (db('SELECT * FROM secao_conteudo ORDER BY fk_conteudo_id_conteudo, ordem_secao')->fetchAll() as $s) {
        $secoes[(int) $s['fk_conteudo_id_conteudo']][] = ['titulo' => $s['titulo_secao'], 'paragrafos' => repo_paragrafos($s['texto_secao'])];
    }

    foreach (db('SELECT c.slug_curso, ct.* FROM conteudo ct
                 JOIN contam x ON x.fk_conteudo_id_conteudo = ct.id_conteudo
                 JOIN curso c  ON c.id_curso = x.fk_curso_id_curso
                 WHERE ' . repo_filtro_status('ct.status_conteudo') . '
                 ORDER BY c.id_curso, ct.ordem_conteudo, ct.id_conteudo')->fetchAll() as $ct) {
        $item = ['id' => (int) $ct['id_conteudo'], 'tipo' => $ct['tipo_conteudo'], 'titulo' => $ct['titulo_conteudo'], 'status' => $ct['status_conteudo']];
        if ($ct['subtitulo_conteudo'] !== null && $ct['subtitulo_conteudo'] !== '') {
            $item['subtitulo'] = $ct['subtitulo_conteudo'];
        }
        if ($ct['tipo_conteudo'] === 'video') {
            $item += [
                'descricao' => $ct['resumo_conteudo'],
                'duracao'   => $ct['duracao_conteudo'],
                'imagem'    => $ct['imagem_conteudo'],
                'alt'       => $ct['alt_imagem'],
                'video'     => $ct['video_url'],
            ];
        } else {
            $item += ['resumo' => $ct['resumo_conteudo'], 'secoes' => $secoes[(int) $ct['id_conteudo']] ?? []];
        }
        $modulos[$ct['slug_curso']]['itens'][] = $item;
    }

    $questoes_lista = [];
    foreach (db('SELECT * FROM lista_questao ORDER BY fk_lista_exercicios_id_lista, ordem')->fetchAll() as $lq) {
        $questoes_lista[(int) $lq['fk_lista_exercicios_id_lista']][] = (int) $lq['fk_questao_id_questao'];
    }
    foreach (db('SELECT c.slug_curso, l.* FROM lista_exercicios l
                 JOIN inclui i ON i.fk_lista_exercicios_id_lista = l.id_lista
                 JOIN curso c  ON c.id_curso = i.fk_curso_id_curso
                 WHERE ' . repo_filtro_status('l.status_lista') . '
                 ORDER BY c.id_curso, l.ordem_lista, l.id_lista')->fetchAll() as $l) {
        $modulos[$l['slug_curso']]['itens'][] = [
            'id'        => (int) $l['id_lista'],
            'tipo'      => 'exercicio',
            'titulo'    => $l['titulo_lista'],
            'descricao' => $l['descricao_lista'],
            'status'    => $l['status_lista'],
            'questoes'  => $questoes_lista[(int) $l['id_lista']] ?? [],
        ];
    }

    foreach (db('SELECT c.slug_curso, ma.* FROM material_apoio ma
                 JOIN disponibiliza d ON d.fk_material_apoio_id_material = ma.id_material
                 JOIN curso c ON c.id_curso = d.fk_curso_id_curso
                 ORDER BY c.id_curso, ma.id_material')->fetchAll() as $ma) {
        $modulos[$ma['slug_curso']]['materiais'][] = [
            'id'      => (int) $ma['id_material'],
            'nome'    => $ma['nome_material'],
            'tipo'    => implode(' · ', array_filter([$ma['tipo_material'], $ma['tamanho_ficheiro']])),
            'arquivo' => $ma['arquivo_material'],
        ];
    }

    return $modulos;
}

/** Todas as questões (do banco e das provas), indexadas pelo id. */
function repo_todas_questoes(): array {
    $alternativas = [];
    foreach (db('SELECT * FROM alternativa ORDER BY fk_questao_id_questao, letra')->fetchAll() as $a) {
        $alternativas[(int) $a['fk_questao_id_questao']][] = $a;
    }

    $sql = 'SELECT q.*, b.sigla_banca, c.slug_curso
            FROM questao q
            LEFT JOIN banca b ON b.id_banca = q.fk_banca_id_banca
            LEFT JOIN curso c ON c.id_curso = q.fk_curso_id_curso
            WHERE ' . repo_filtro_status('q.status_questao') . '
            ORDER BY q.id_questao';
    $questoes = [];
    foreach (db($sql)->fetchAll() as $q) {
        $id = (int) $q['id_questao'];
        $questao = [
            'id'          => $id,
            'dificuldade' => $q['dificuldade_questao'],
            'assunto'     => $q['assunto_questao'],
            'banca'       => $q['sigla_banca'],
            'ano'         => $q['ano_questao'] !== null ? (int) $q['ano_questao'] : null,
            'tipo'        => $q['tipo_questao'],
            'curso'       => $q['slug_curso'],
            'fonte'       => $q['fonte_questao'],
            'inedita'     => (bool) $q['inedita'],
            'enunciado'   => $q['enunciado_questao'],
            'explicacao'  => $q['explicacao'],
            'referencia'  => $q['referencia'],
            'imagem'      => $q['imagem_questao'],
            'resposta_esperada' => $q['resposta_esperada'],
            'no_banco'    => (bool) $q['no_banco'],
            'status'      => $q['status_questao'],
        ];
        if ($q['tipo_questao'] === 'alternativa') {
            $questao['alternativas'] = [];
            foreach ($alternativas[$id] ?? [] as $indice => $alt) {
                $questao['alternativas'][] = $alt['texto_alternativa'];
                if ((int) $alt['correta'] === 1) {
                    $questao['correta'] = $indice;
                }
            }
        }
        // Chaves opcionais vazias somem, como nos arrays antigos (as páginas usam !empty/isset).
        $questoes[$id] = array_filter($questao, fn($v) => $v !== null && $v !== '');
    }
    return $questoes;
}

/** Provas indexadas pelo id (as páginas usam a chave em ?prova=). */
function repo_provas(array $todas_questoes): array {
    $ordem = [];
    foreach (db('SELECT * FROM prova_questao ORDER BY fk_prova_id_prova, ordem')->fetchAll() as $pq) {
        $ordem[(int) $pq['fk_prova_id_prova']][] = (int) $pq['fk_questao_id_questao'];
    }

    $provas = [];
    foreach (db('SELECT p.*, a.slug_acervo FROM prova p JOIN acervo a ON a.id_acervo = p.fk_acervo_id_acervo WHERE ' . repo_filtro_status('p.status_prova') . ' ORDER BY p.id_prova')->fetchAll() as $p) {
        $id = (int) $p['id_prova'];
        $perguntas = [];
        foreach ($ordem[$id] ?? [] as $id_questao) {
            if (isset($todas_questoes[$id_questao])) {
                $perguntas[] = $todas_questoes[$id_questao];
            }
        }
        $provas[$id] = [
            'id'              => $id,
            'banca'           => $p['slug_acervo'],
            'titulo'          => $p['titulo_prova'],
            'dificuldade'     => $p['dificuldade_prova'],
            'ano'             => $p['ano_prova'] !== null ? (int) $p['ano_prova'] : null,
            'fase'            => $p['fase_prova'],
            'versao'          => $p['versao_prova'],
            'link'            => 'questao.php?prova=' . $id,
            'perguntas'       => $perguntas,
            'total_perguntas' => count($perguntas),
            'status'          => $p['status_prova'],
        ];
    }
    return $provas;
}

function repo_bancas_questoes(): array {
    $bancas = [];
    foreach (db('SELECT sigla_banca FROM banca ORDER BY id_banca')->fetchAll() as $b) {
        $bancas[$b['sigla_banca']] = strtolower($b['sigla_banca']);
    }
    return $bancas;
}

function repo_notificacoes(): array {
    $secoes = [];
    foreach (db('SELECT * FROM secao_notificacao ORDER BY fk_notificacao_id_notificacao, ordem_secao')->fetchAll() as $s) {
        $secoes[(int) $s['fk_notificacao_id_notificacao']][] = [
            'titulo'     => $s['titulo_secao'],
            'icone'      => $s['icone'],
            'paragrafos' => repo_paragrafos($s['texto_secao']),
        ];
    }

    $notificacoes = [];
    foreach (db('SELECT * FROM notificacao ORDER BY criado_em DESC, id_notificacao')->fetchAll() as $n) {
        $id = (int) $n['id_notificacao'];
        $notificacao = [
            'id'            => $id,
            'tipo'          => $n['tipo'],
            'titulo'        => $n['titulo'],
            'descricao'     => $n['descricao'],
            'tempo'         => repo_tempo_relativo($n['criado_em']),
            'status'        => $n['status'],
            'autor'         => $n['autor'],
            'categoria'     => $n['categoria'],
            'tempo_leitura' => $n['tempo_leitura'],
            'atualizado_em' => $n['atualizado_em'] ?? substr($n['criado_em'], 0, 10),
            'secoes'        => $secoes[$id] ?? [],
            'texto_html'    => $n['texto_html'] ?? null,
            'banner_imagem' => $n['banner_imagem'],
        ];
        if ($n['acao_link']) {
            $notificacao['acao'] = ['rotulo' => $n['acao_rotulo'], 'link' => $n['acao_link']];
        }
        $notificacoes[] = $notificacao;
    }
    return $notificacoes;
}

// ---------------------------------------------------------------------
// Contas
// ---------------------------------------------------------------------

/** Plano em vigor e plano agendado de uma conta, a partir de pagamento_plano. */
function conta_planos(int $id_conta): array {
    $ativo = db("SELECT * FROM pagamento_plano
                 WHERE fk_conta_id_conta = ? AND status_pagamento = 'aprovado'
                   AND data_inicio <= CURDATE()
                   AND (renovacao_automatica = 1 OR data_fim IS NULL OR data_fim >= CURDATE())
                 ORDER BY data_inicio DESC, id_pagamento DESC LIMIT 1", [$id_conta])->fetch() ?: null;
    $agendado = db("SELECT * FROM pagamento_plano
                    WHERE fk_conta_id_conta = ? AND status_pagamento = 'aprovado' AND data_inicio > CURDATE()
                    ORDER BY data_inicio LIMIT 1", [$id_conta])->fetch() ?: null;
    return ['ativo' => $ativo, 'agendado' => $agendado];
}

/** Monta a conta no formato que as páginas guardam em $_SESSION['conta'] (sem a senha). */
function conta_formatar(array $linha): array {
    $id = (int) $linha['id_conta'];
    $conta = [
        'id'                   => $id,
        'nome'                 => $linha['nome'],
        'email'                => $linha['email'],
        'data_nascimento'      => $linha['data_nasc'],
        'telefone'             => $linha['telefone'],
        'tipo'                 => $linha['tipo_conta'],
        'membro_desde'         => $linha['membro_desde'],
        'questoes_respondidas' => (int) $linha['questoes_respondidas'],
        'simulados_realizados' => (int) $linha['simulados_realizados'],
        'aceita_promocoes_em'  => $linha['aceita_promocoes_em'] ?? null, // consentimento para ofertas (null = não aceita)
    ];
    if ($linha['tipo_conta'] === 'ADM') {
        return $conta;
    }

    $planos = conta_planos($id);
    $conta['plano']       = $planos['ativo']['slug'] ?? '';
    $conta['plano_desde'] = $planos['ativo']['data_inicio'] ?? '';
    $conta['renovacao_automatica'] = $planos['ativo'] ? (bool) $planos['ativo']['renovacao_automatica'] : true;
    if ($planos['agendado']) {
        $conta['plano_agendado']    = $planos['agendado']['slug'];
        $conta['plano_agendado_em'] = $planos['agendado']['data_inicio'];
    }
    $conta['cursos_iniciados'] = array_map(
        fn($m) => ['slug' => $m['slug_curso'], 'progresso' => (int) $m['progresso']],
        db('SELECT c.slug_curso, m.progresso FROM matricula m JOIN curso c ON c.id_curso = m.fk_curso_id_curso
            WHERE m.fk_conta_id_conta = ? ORDER BY m.iniciado_em', [$id])->fetchAll()
    );
    return $conta;
}

function conta_por_id(int $id): ?array {
    $linha = db('SELECT * FROM conta WHERE id_conta = ?', [$id])->fetch();
    return $linha ? conta_formatar($linha) : null;
}

function conta_por_email(string $email): ?array {
    $linha = db('SELECT * FROM conta WHERE email = ?', [trim($email)])->fetch();
    return $linha ? conta_formatar($linha) : null;
}

/** Confere e-mail e senha. Devolve a conta (sem senha) ou null. */
function conta_autenticar(string $email, string $senha): ?array {
    $linha = db('SELECT * FROM conta WHERE email = ?', [trim($email)])->fetch();
    if (!$linha || !password_verify($senha, $linha['senha'])) {
        return null;
    }
    return conta_formatar($linha);
}

function conta_criar(array $cadastro, string $senha): int {
    db('INSERT INTO conta (nome, email, tipo_conta, membro_desde, senha, data_nasc, telefone,
                           aceite_termos_em, versao_termos, maioridade_declarada_em, aceita_promocoes_em)
        VALUES (?, ?, \'USER\', CURDATE(), ?, ?, ?, ?, ?, ?, ?)', [
        $cadastro['nome'],
        $cadastro['email'],
        password_hash($senha, PASSWORD_BCRYPT),
        $cadastro['data_nascimento'] ?: null,
        $cadastro['telefone'] ?: null,
        isset($cadastro['aceite_termos']['em']) ? date('Y-m-d H:i:s', strtotime($cadastro['aceite_termos']['em'])) : null,
        $cadastro['aceite_termos']['versao'] ?? null,
        isset($cadastro['maioridade_declarada_em']) ? date('Y-m-d H:i:s', strtotime($cadastro['maioridade_declarada_em'])) : null,
        !empty($cadastro['aceita_promocoes_em']) ? date('Y-m-d H:i:s', strtotime($cadastro['aceita_promocoes_em'])) : null,
    ]);
    return (int) alexandria_pdo()->lastInsertId();
}

function conta_trocar_senha(int $id, string $senha): void {
    db('UPDATE conta SET senha = ?, reset_token = NULL, reset_expira = NULL WHERE id_conta = ?', [password_hash($senha, PASSWORD_BCRYPT), $id]);
}

/** Atualiza os dados pessoais editáveis pela "Minha conta" (o e-mail não muda por aqui). */
function conta_atualizar_dados(int $id, string $nome, ?string $telefone, ?string $data_nasc): void {
    db('UPDATE conta SET nome = ?, telefone = ?, data_nasc = ? WHERE id_conta = ?', [$nome, $telefone, $data_nasc, $id]);
}

function conta_excluir(int $id): void {
    db('DELETE FROM conta WHERE id_conta = ?', [$id]);
}

// ---------------------------------------------------------------------
// Ofertas (consentimento da LGPD) e descadastro
// ---------------------------------------------------------------------

/** Liga (grava a data/hora do consentimento) ou desliga o envio de ofertas para a conta. */
function conta_definir_ofertas(int $id, bool $aceita): void {
    db('UPDATE conta SET aceita_promocoes_em = ' . ($aceita ? 'COALESCE(aceita_promocoes_em, NOW())' : 'NULL') . ' WHERE id_conta = ?', [$id]);
}

/** Assinatura do link de descadastro: só quem recebeu o e-mail consegue montar o link daquela conta. */
function token_descadastro(int $id_conta): string {
    $chave = (string) (alexandria_config()['jwt_chave'] ?? '');
    return substr(hash_hmac('sha256', 'descadastro-ofertas|' . $id_conta, $chave), 0, 32);
}

/**
 * Link de descadastro para colocar em toda mensagem de oferta (e-mail, SMS, WhatsApp).
 * Ex.: http://localhost/Alexandria-main/web/descadastro.php?c=4&t=9f2c...
 */
function link_descadastro(int $id_conta): string {
    $base = rtrim((string) (alexandria_config()['url_site'] ?? ''), '/');
    if ($base === '' && !empty($_SERVER['HTTP_HOST'])) {
        $base = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/Alexandria-main';
    }
    return $base . '/web/descadastro.php?' . http_build_query(['c' => $id_conta, 't' => token_descadastro($id_conta)]);
}

/** Confere o link e devolve a conta, ou null se o link não vale. */
function conta_do_link_descadastro($id, $token): ?array {
    $id = (int) $id;
    if ($id <= 0 || !is_string($token) || !hash_equals(token_descadastro($id), $token)) {
        return null;
    }
    return db('SELECT id_conta, nome, email, aceita_promocoes_em FROM conta WHERE id_conta = ?', [$id])->fetch() ?: null;
}

/** Contas que aceitaram receber ofertas (para montar a lista de envio). */
function contas_que_aceitam_ofertas(): array {
    return db("SELECT id_conta, nome, email, telefone, aceita_promocoes_em FROM conta
               WHERE aceita_promocoes_em IS NOT NULL AND tipo_conta = 'USER' ORDER BY id_conta")->fetchAll();
}

/** Alunos com o plano em vigor (painel do administrador). */
function contas_alunos(): array {
    $alunos = [];
    foreach (db("SELECT * FROM conta WHERE tipo_conta = 'USER' ORDER BY id_conta")->fetchAll() as $linha) {
        $alunos[] = conta_formatar($linha);
    }
    return $alunos;
}

function cursos_iniciados_da_conta(int $id_conta): array {
    global $cursos;
    $cursos_por_slug = array_column($cursos, null, 'slug');
    $resultado = [];
    $sql = 'SELECT c.slug_curso, m.progresso FROM matricula m JOIN curso c ON c.id_curso = m.fk_curso_id_curso
            WHERE m.fk_conta_id_conta = ? ORDER BY m.iniciado_em';
    foreach (db($sql, [$id_conta])->fetchAll() as $m) {
        if (isset($cursos_por_slug[$m['slug_curso']])) {
            $resultado[] = $cursos_por_slug[$m['slug_curso']] + ['progresso' => max(0, min(100, (int) $m['progresso']))];
        }
    }
    return $resultado;
}

// ---------------------------------------------------------------------
// Assinatura (pagamento_plano)
// ---------------------------------------------------------------------

/** Grava um pedido aprovado do Mercado Pago. Ignora se o pedido já foi gravado. */
function pagamento_registrar_aprovado(int $id_conta, array $pedido): void {
    global $planos_alexandria;
    $plano = $planos_alexandria[$pedido['slug_plano']] ?? null;
    if (!$plano) {
        return;
    }
    if (!empty($pedido['numero']) && db('SELECT 1 FROM pagamento_plano WHERE numero_pedido = ?', [$pedido['numero']])->fetchColumn()) {
        return; // pedido já gravado (a consulta de status pode chegar mais de uma vez)
    }
    $inicio = ($pedido['tipo'] ?? '') === 'agendado' && !empty($pedido['inicio_acesso']) ? $pedido['inicio_acesso'] : date('Y-m-d');

    $pdo = alexandria_pdo();
    $pdo->beginTransaction();
    try {
        // Troca imediata de plano: o plano anterior termina ontem e deixa de renovar.
        if ($inicio <= date('Y-m-d')) {
            db("UPDATE pagamento_plano SET renovacao_automatica = 0, data_fim = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                WHERE fk_conta_id_conta = ? AND status_pagamento = 'aprovado' AND data_inicio <= CURDATE()", [$id_conta]);
        }
        db("INSERT IGNORE INTO pagamento_plano
                (metodo_pagamento, valor, data_inicio, data_fim, status_pagamento, plano_pago, fk_conta_id_conta,
                 id_plano, slug, preco, nome_plano, descricao_plano, nivel, numero_pedido, mp_order_id, renovacao_automatica)
            VALUES (?, ?, ?, DATE_ADD(?, INTERVAL 30 DAY), 'aprovado', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)", [
            $pedido['metodo_slug'] ?? 'cartao',
            (float) ($pedido['valor_pago'] ?? $plano['preco']),
            $inicio, $inicio,
            $plano['nome'], $id_conta, $plano['id'], $plano['slug'], $plano['preco'], $plano['nome'],
            json_encode($plano['itens'], JSON_UNESCAPED_UNICODE), $plano['nivel'],
            $pedido['numero'] ?? null, $pedido['mp_id'] ?? null,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Devolução dentro dos 7 dias: o pagamento em vigor vira "reembolsado". */
function pagamento_reembolsar_atual(int $id_conta): void {
    $ativo = conta_planos($id_conta)['ativo'];
    if ($ativo) {
        db("UPDATE pagamento_plano SET status_pagamento = 'reembolsado', renovacao_automatica = 0, data_fim = CURDATE()
            WHERE id_pagamento = ?", [$ativo['id_pagamento']]);
    }
}

function pagamento_definir_renovacao(int $id_conta, bool $renovar): void {
    $ativo = conta_planos($id_conta)['ativo'];
    if ($ativo) {
        // Sem renovação, o plano vale até o fim do ciclo de 30 dias em andamento.
        $fim = $renovar ? $ativo['data_fim'] : (fim_do_ciclo_atual($ativo['data_inicio']) ?? $ativo['data_fim']);
        db('UPDATE pagamento_plano SET renovacao_automatica = ?, data_fim = ? WHERE id_pagamento = ?',
            [$renovar ? 1 : 0, $fim, $ativo['id_pagamento']]);
    }
}
