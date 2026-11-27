<?php
// Modelo das credenciais. Copie para config/credenciais.php e preencha.
// config/credenciais.php fica fora do Git e é bloqueado para o navegador (config/.htaccess).
// Sem ele o site funciona, mas o checkout (Mercado Pago) e os e-mails (Brevo) ficam indisponíveis.
return [
    // Mercado Pago: painel de desenvolvedor → Suas integrações → Credenciais (use as de teste).
    'public_key'   => 'COLE_AQUI_A_PUBLIC_KEY',
    'access_token' => 'COLE_AQUI_O_ACCESS_TOKEN',
    'ambiente'     => 'teste',                         // 'teste' não cobra de verdade
    'api_base'     => 'https://api.mercadopago.com',

    // Caminho do cacert.pem, se o PHP do XAMPP reclamar do certificado SSL (deixe vazio se não precisar).
    'ca_bundle'    => '',

    // Brevo (e-mails de código e de ofertas): Configurações → SMTP e API → Chaves de API.
    'brevo_api_key'         => 'COLE_AQUI_A_CHAVE_DA_BREVO',
    'brevo_remetente_email' => 'remetente-verificado@exemplo.com', // precisa estar verificado na Brevo
    'brevo_remetente_nome'  => 'Alexandria',
    'brevo_api_base'        => 'https://api.brevo.com',
];
