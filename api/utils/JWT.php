<?php

class JWT {

    // A chave vem de config/database.php (jwt_chave).
    private static function chave(): string {
        return (string) (alexandria_config()['jwt_chave'] ?? 'alexandria_chave_secreta_2024');
    }

    private static function base64url(string $texto): string {
        return rtrim(strtr(base64_encode($texto), '+/', '-_'), '=');
    }

    private static function base64url_decode(string $texto): string {
        return (string) base64_decode(strtr($texto, '-_', '+/'));
    }

    // gera token

    public static function gerar($dados) {

        $header = self::base64url(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]));

        $payload = self::base64url(json_encode([
            'id'    => (int) $dados['id'],
            'email' => $dados['email'],
            'exp'   => time() + (60 * 60 * 24) // expira em 24 horas
        ]));

        $assinatura = self::base64url(hash_hmac('sha256', "$header.$payload", self::chave(), true));

        return "$header.$payload.$assinatura";
    }

    // valida token

    public static function validar($token) {

        $partes = explode('.', (string) $token);

        if (count($partes) !== 3) {
            return null;
        }

        [$header, $payload, $assinatura] = $partes;

        $assinatura_valida = self::base64url(hash_hmac('sha256', "$header.$payload", self::chave(), true));

        if (!hash_equals($assinatura_valida, $assinatura)) {
            return null;
        }

        $dados = json_decode(self::base64url_decode($payload), true);

        if (!is_array($dados) || ($dados['exp'] ?? 0) < time()) {
            return null;
        }

        return $dados;
    }

    // pega o token do header

    public static function pegarToken() {

        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (empty($header)) {
            $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        }

        if (empty($header) && function_exists('getallheaders')) {
            $headers = getallheaders();
            $header  = $headers['Authorization'] ?? ($headers['authorization'] ?? '');
        }

        // Também aceita ?token=... na URL
        if (empty($header) && isset($_GET['token'])) {
            return $_GET['token'];
        }

        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }

        return null;
    }
}
