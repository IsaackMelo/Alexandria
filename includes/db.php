<?php
/**
 * Conexão única com o MySQL, usada pelo site (includes/dados.php) e pela API (api/bootstrap.php).
 * A configuração fica em config/database.php (modelo: config/database.example.php).
 */

function alexandria_config(): array {
    static $config = null;
    if ($config === null) {
        $arquivo = __DIR__ . '/../config/database.php';
        if (!is_file($arquivo)) {
            $arquivo = __DIR__ . '/../config/database.example.php';
        }
        $config = (array) require $arquivo;
    }
    return $config;
}

/** @throws PDOException quando o banco não responde. */
function alexandria_pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = alexandria_config();
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int) ($c['porta'] ?? 3306), $c['banco']),
            $c['usuario'],
            $c['senha'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

/** Atalho: executa uma consulta preparada e devolve o PDOStatement. */
function db(string $sql, array $parametros = []): PDOStatement {
    $stmt = alexandria_pdo()->prepare($sql);
    $stmt->execute($parametros);
    return $stmt;
}
