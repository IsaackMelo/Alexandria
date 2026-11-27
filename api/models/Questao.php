<?php

// Tabelas questao e alternativa.
class Questao {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function comAlternativas(array $questoes) {
        if (!$questoes) {
            return [];
        }
        $ids = array_column($questoes, 'id_questao');
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("
            SELECT fk_questao_id_questao, letra, texto_alternativa, correta
            FROM alternativa WHERE fk_questao_id_questao IN ($marcas) ORDER BY letra
        ");
        $stmt->execute($ids);
        $por_questao = [];
        foreach ($stmt->fetchAll() as $alt) {
            $por_questao[$alt['fk_questao_id_questao']][] = [
                'letra'   => $alt['letra'],
                'texto'   => $alt['texto_alternativa'],
                'correta' => (bool) $alt['correta'],
            ];
        }
        foreach ($questoes as &$questao) {
            $questao['alternativas'] = $por_questao[$questao['id_questao']] ?? [];
        }
        return $questoes;
    }

    // Listar todas as questões
    public function listarTodos() {
        $stmt = $this->pdo->query("
            SELECT q.*, b.sigla_banca FROM questao q
            LEFT JOIN banca b ON b.id_banca = q.fk_banca_id_banca
            ORDER BY q.id_questao
        ");
        return $this->comAlternativas($stmt->fetchAll());
    }

    // Buscar questão por ID
    public function buscarPorId($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM questao WHERE id_questao = ?");
        $stmt->execute([$id]);
        $questao = $stmt->fetch();
        return $questao ? $this->comAlternativas([$questao])[0] : null;
    }

    /**
     * $dados: enunciado, tipo (alternativa|dissertativo), dificuldade (facil|medio|dificil), assunto, ano,
     * fonte, inedita, explicacao, referencia, resposta_esperada, imagem, id_banca, id_curso,
     * alternativas (lista de textos) e correta (letra "B" ou índice 1).
     */
    public function criar($dados) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO questao (tipo_questao, dificuldade_questao, referencia, enunciado_questao, explicacao,
                                     assunto_questao, ano_questao, fk_banca_id_banca, fonte_questao, inedita,
                                     resposta_esperada, imagem_questao, no_banco, fk_curso_id_curso)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute($this->colunas($dados));
            $id = (int) $this->pdo->lastInsertId();
            $this->salvarAlternativas($id, $dados);
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Atualizar questão (campos não enviados ficam como estão)
    public function atualizar($id, $dados) {
        $atual = $this->buscarPorId($id);
        $mesclado = [
            'tipo'              => $dados['tipo']              ?? $atual['tipo_questao'],
            'dificuldade'       => $dados['dificuldade']       ?? $atual['dificuldade_questao'],
            'referencia'        => $dados['referencia']        ?? $atual['referencia'],
            'enunciado'         => $dados['enunciado']         ?? $atual['enunciado_questao'],
            'explicacao'        => $dados['explicacao']        ?? $atual['explicacao'],
            'assunto'           => $dados['assunto']           ?? $atual['assunto_questao'],
            'ano'               => $dados['ano']               ?? $atual['ano_questao'],
            'id_banca'          => $dados['id_banca']          ?? $atual['fk_banca_id_banca'],
            'fonte'             => $dados['fonte']             ?? $atual['fonte_questao'],
            'inedita'           => $dados['inedita']           ?? $atual['inedita'],
            'resposta_esperada' => $dados['resposta_esperada'] ?? $atual['resposta_esperada'],
            'imagem'            => $dados['imagem']            ?? $atual['imagem_questao'],
            'no_banco'          => $dados['no_banco']          ?? $atual['no_banco'],
            'id_curso'          => $dados['id_curso']          ?? $atual['fk_curso_id_curso'],
        ];
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                UPDATE questao SET tipo_questao = ?, dificuldade_questao = ?, referencia = ?, enunciado_questao = ?,
                                   explicacao = ?, assunto_questao = ?, ano_questao = ?, fk_banca_id_banca = ?,
                                   fonte_questao = ?, inedita = ?, resposta_esperada = ?, imagem_questao = ?,
                                   no_banco = ?, fk_curso_id_curso = ?
                WHERE id_questao = ?
            ");
            $stmt->execute([...$this->colunas($mesclado), $id]);
            if (isset($dados['alternativas'])) {
                $this->pdo->prepare("DELETE FROM alternativa WHERE fk_questao_id_questao = ?")->execute([$id]);
                $this->salvarAlternativas($id, $dados);
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function colunas($d) {
        return [
            $d['tipo'] ?? 'alternativa', $d['dificuldade'] ?? 'medio', $d['referencia'] ?? null, $d['enunciado'],
            $d['explicacao'] ?? null, $d['assunto'] ?? null, $d['ano'] ?? null, $d['id_banca'] ?? null,
            $d['fonte'] ?? null, (int) ($d['inedita'] ?? 1), $d['resposta_esperada'] ?? null, $d['imagem'] ?? null,
            (int) ($d['no_banco'] ?? 1), $d['id_curso'] ?? null,
        ];
    }

    private function salvarAlternativas($id, $dados) {
        $correta = $dados['correta'] ?? null;
        if (is_string($correta) && preg_match('/^[A-Za-z]$/', $correta)) {
            $correta = ord(strtoupper($correta)) - 65;
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO alternativa (fk_questao_id_questao, letra, texto_alternativa, correta) VALUES (?, ?, ?, ?)
        ");
        foreach (array_values((array) ($dados['alternativas'] ?? [])) as $i => $texto) {
            $texto = is_array($texto) ? ($texto['texto'] ?? '') : $texto;
            $stmt->execute([$id, chr(65 + $i), (string) $texto, ($correta !== null && (int) $correta === $i) ? 1 : 0]);
        }
    }

    // Deletar questão (alternativas e vínculos saem junto)
    public function deletar($id) {
        $stmt = $this->pdo->prepare("DELETE FROM questao WHERE id_questao = ?");
        return $stmt->execute([$id]);
    }
}
