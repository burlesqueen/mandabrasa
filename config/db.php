<?php
// ============================================================
// MandaBrasa — config/db.php
// Conexão PDO com MySQL
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'mandabrasa');
define('DB_USER', 'root');       // ← altere para seu usuário
define('DB_PASS', '');           // ← altere para sua senha
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=" . DB_HOST
     . ";dbname=" . DB_NAME
     . ";charset=" . DB_CHARSET;

$opcoes = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opcoes);
} catch (PDOException $e) {
    // Em produção, nunca exiba detalhes do erro ao usuário
    http_response_code(500);
    die(json_encode(['erro' => 'Falha na conexão com o banco de dados.']));
}
