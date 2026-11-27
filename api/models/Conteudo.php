<?php

// Tabelas conteudo, contam (curso N:N conteudo) e secao_conteudo.
class Conteudo {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function listar() {
        $stmt = $this->pdo->query("SELECT * FROM conteudo ORDER BY id_conteudo");
        return $stmt->fetchAll();
    }

    public function buscarPorId($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM conteudo WHERE id_conteudo = ?");
        $stmt->execute([$id]);
        $conteudo = $stmt->fetch();
        if ($conteudo) {
            $conteudo['secoes'] = $this->secoes($id);
        }
        return $conteudo;
    }

    public function secoes($id) {
        $stmt = $this->pdo->prepare("
            SELECT titulo_secao, texto_secao, ordem_secao FROM secao_conteudo
            WHERE fk_conteudo_id_conteudo = ? ORDER BY ordem_secao
        ");
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public function pesquisar($titulo) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM conteudo
            WHERE titulo_conteudo LIKE ? OR assunto_conteudo LIKE ? OR resumo_conteudo LIKE ?
        ");
        $termo = "%$titulo%";
        $stmt->execute([$termo, $termo, $termo]);
        return $stmt->fetchAll();
    }

    // Conteúdos de um curso, na ordem das aulas
    public function buscarPorCurso($id_curso) {
        $stmt = $this->pdo->prepare("
            SELECT ct.* FROM conteudo ct
            JOIN contam x ON x.fk_conteudo_id_conteudo = ct.id_conteudo
            WHERE x.fk_curso_id_curso = ?
            ORDER BY ct.ordem_conteudo
        ");
        $stmt->execute([$id_curso]);
        return $stmt->fetchAll();
    }

    // Texto completo de todos os conteúdos (usado pela IA para montar o índice de busca)
    public function listarParaIndice() {
        $conteudos = $this->pdo->query("
            SELECT ct.id_conteudo, ct.titulo_conteudo, ct.assunto_conteudo, ct.resumo_conteudo, ct.tipo_conteudo,
                   GROUP_CONCAT(DISTINCT c.slug_curso) AS cursos
            FROM conteudo ct
            LEFT JOIN contam x ON x.fk_conteudo_id_conteudo = ct.id_conteudo
            LEFT JOIN curso c  ON c.id_curso = x.fk_curso_id_curso
            GROUP BY ct.id_conteudo
            ORDER BY ct.id_conteudo
        ")->fetchAll();
        foreach ($conteudos as &$conteudo) {
            $texto = [];
            foreach ($this->secoes($conteudo['id_conteudo']) as $secao) {
                $texto[] = $secao['titulo_secao'] . "\n" . $secao['texto_secao'];
            }
            $conteudo['texto'] = implode("\n\n", $texto);
        }
        return $conteudos;
    }

    public function criar($dados) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO conteudo (titulo_conteudo, subtitulo_conteudo, tipo_conteudo, resumo_conteudo,
                                      assunto_conteudo, duracao_conteudo, imagem_conteudo, alt_imagem, video_url, ordem_conteudo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $dados['titulo'], $dados['subtitulo'] ?? null, $dados['tipo'] ?? 'texto', $dados['resumo'] ?? null,
                $dados['assunto'] ?? null, $dados['duracao'] ?? null, $dados['imagem'] ?? null, $dados['alt_imagem'] ?? null,
                $dados['video_url'] ?? null, (int) ($dados['ordem'] ?? 1),
            ]);
            $id = (int) $this->pdo->lastInsertId();

            if (!empty($dados['id_curso'])) {
                $this->pdo->prepare("INSERT INTO contam (fk_conteudo_id_conteudo, fk_curso_id_curso) VALUES (?, ?)")
                    ->execute([$id, $dados['id_curso']]);
            }
            $this->salvarSecoes($id, $dados['secoes'] ?? []);

            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function atualizar($id, $dados) {
        $atual = $this->buscarPorId($id);
        $stmt = $this->pdo->prepare("
            UPDATE conteudo SET titulo_conteudo = ?, subtitulo_conteudo = ?, tipo_conteudo = ?, resumo_conteudo = ?,
                                assunto_conteudo = ?, duracao_conteudo = ?, imagem_conteudo = ?, alt_imagem = ?,
                                video_url = ?, ordem_conteudo = ?
            WHERE id_conteudo = ?
        ");
        $stmt->execute([
            $dados['titulo']     ?? $atual['titulo_conteudo'],
            $dados['subtitulo']  ?? $atual['subtitulo_conteudo'],
            $dados['tipo']       ?? $atual['tipo_conteudo'],
            $dados['resumo']     ?? $atual['resumo_conteudo'],
            $dados['assunto']    ?? $atual['assunto_conteudo'],
            $dados['duracao']    ?? $atual['duracao_conteudo'],
            $dados['imagem']     ?? $atual['imagem_conteudo'],
            $dados['alt_imagem'] ?? $atual['alt_imagem'],
            $dados['video_url']  ?? $atual['video_url'],
            (int) ($dados['ordem'] ?? $atual['ordem_conteudo']),
            $id,
        ]);
        if (isset($dados['secoes'])) {
            $this->pdo->prepare("DELETE FROM secao_conteudo WHERE fk_conteudo_id_conteudo = ?")->execute([$id]);
            $this->salvarSecoes($id, $dados['secoes']);
        }
        return true;
    }

    // $secoes: [{titulo, texto}] — o texto pode ter vários parágrafos separados por linha em branco
    private function salvarSecoes($id, $secoes) {
        $stmt = $this->pdo->prepare("
            INSERT INTO secao_conteudo (fk_conteudo_id_conteudo, titulo_secao, texto_secao, ordem_secao) VALUES (?, ?, ?, ?)
        ");
        foreach (array_values((array) $secoes) as $i => $secao) {
            $texto = is_array($secao['paragrafos'] ?? null) ? implode("\n\n", $secao['paragrafos']) : (string) ($secao['texto'] ?? '');
            $stmt->execute([$id, (string) ($secao['titulo'] ?? ''), $texto, $i + 1]);
        }
    }

    public function deletar($id) {
        $stmt = $this->pdo->prepare("DELETE FROM conteudo WHERE id_conteudo = ?");
        return $stmt->execute([$id]);
    }
}
