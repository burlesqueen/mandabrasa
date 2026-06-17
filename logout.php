<?php
// ============================================================
// MandaBrasa — logout.php
// Encerra a sessão com segurança e redireciona
// ============================================================
session_start();

// 1. Limpa todas as variáveis da sessão
$_SESSION = [];

// 2. Destrói o cookie de sessão no navegador
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Destrói a sessão no servidor
session_destroy();

// 4. Redireciona para o index com mensagem de feedback
header('Location: index.php?saiu=1');
exit;
