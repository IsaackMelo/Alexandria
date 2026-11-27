<?php
// Modelo da configuração. Copie para config/database.php e ajuste.
// config/database.php fica fora do Git e é bloqueado para o navegador (config/.htaccess).
// Vale para o site (includes/db.php) e para a API (api/bootstrap.php).
return [
    'host'     => 'localhost',
    'porta'    => 3306,
    'banco'    => 'alexandria_db',
    'usuario'  => 'root',
    'senha'    => '',            // no XAMPP a senha do root vem vazia

    // Chave usada para assinar os tokens JWT da API. Troque por um texto longo e aleatório.
    'jwt_chave' => 'troque-esta-chave',

    // Endereço do serviço de IA (pasta ia/, Flask).
    'ia_url'    => 'http://localhost:5000',

    // Endereço público do site, usado nos links enviados por e-mail (ex.: descadastro de ofertas).
    'url_site'  => 'http://localhost/Alexandria-main',
];
