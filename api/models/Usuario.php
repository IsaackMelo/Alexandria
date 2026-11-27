<?php

// Tabela conta. As consultas devolvem também "id" e "tipo" (apelidos de id_conta e tipo_conta).
class Usuario {

    private $pdo;

    private const CAMPOS = 'c.*, c.id_conta AS id, c.tipo_conta AS tipo';

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Cadastrar novo usuário (sempre como USER)
    public function cadastrar($nome, $email, $dt_nasc, $senha, $telefone = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO conta (nome, email, tipo_conta, membro_desde, senha, data_nasc, telefone)
            VALUES (?, ?, 'USER', CURDATE(), ?, ?, ?)
        ");
        $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_BCRYPT), $dt_nasc ?: null, $telefone ?: null]);
        return (int) $this->pdo->lastInsertId();
    }

    // Buscar usuário por email para login
    public function buscarPorEmail($email) {
        $stmt = $this->pdo->prepare("SELECT " . self::CAMPOS . " FROM conta c WHERE c.email = ?");
        $stmt->execute([trim((string) $email)]);
        return $stmt->fetch();
    }

    // Buscar usuário por ID
    public function buscarPorId($id) {
        $stmt = $this->pdo->prepare("SELECT " . self::CAMPOS . " FROM conta c WHERE c.id_conta = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Atualizar perfil
    public function atualizar($id, $nome, $email, $dt_nasc, $telefone = null) {
        $stmt = $this->pdo->prepare("
            UPDATE conta SET nome = ?, email = ?, data_nasc = ?, telefone = COALESCE(?, telefone)
            WHERE id_conta = ?
        ");
        return $stmt->execute([$nome, $email, $dt_nasc ?: null, $telefone, $id]);
    }

    // Trocar senha
    public function trocarSenha($id, $nova_senha) {
        $stmt = $this->pdo->prepare("UPDATE conta SET senha = ? WHERE id_conta = ?");
        return $stmt->execute([password_hash($nova_senha, PASSWORD_BCRYPT), $id]);
    }

    // Salvar token de reset de senha
    public function salvarResetToken($id, $token, $expira) {
        $stmt = $this->pdo->prepare("UPDATE conta SET reset_token = ?, reset_expira = ? WHERE id_conta = ?");
        return $stmt->execute([$token, $expira, $id]);
    }

    // Buscar usuário pelo token de reset
    public function buscarPorResetToken($token) {
        $stmt = $this->pdo->prepare("SELECT " . self::CAMPOS . " FROM conta c WHERE c.reset_token = ?");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }

    // Soma questões respondidas e simulados feitos
    public function somarAtividade($id, $questoes, $simulados = 0) {
        $stmt = $this->pdo->prepare("
            UPDATE conta SET questoes_respondidas = questoes_respondidas + ?,
                             simulados_realizados = simulados_realizados + ?
            WHERE id_conta = ?
        ");
        return $stmt->execute([(int) $questoes, (int) $simulados, $id]);
    }

    // Deletar conta (pagamentos, matrículas e resultados saem junto: ON DELETE CASCADE)
    public function deletar($id) {
        $stmt = $this->pdo->prepare("DELETE FROM conta WHERE id_conta = ?");
        return $stmt->execute([$id]);
    }
}
