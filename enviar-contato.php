<?php
// ============================================================
// MandaBrasa — enviar-contato.php
// Processa o formulário "Fale Conosco" do index.php
// Salva no banco + envia e-mail (se configurado)
// ============================================================
session_start();
require_once 'config/db.php';

// ── Só aceita POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ── Lê e sanitiza os campos ───────────────────────────────────
$nome     = trim($_POST['nome']     ?? '');
$email    = trim($_POST['email']    ?? '');
$mensagem = trim($_POST['mensagem'] ?? '');

$erros = [];

// ── Validações ────────────────────────────────────────────────
if (mb_strlen($nome) < 2) {
    $erros[] = 'Informe seu nome.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'E-mail inválido.';
}
if (mb_strlen($mensagem) < 10) {
    $erros[] = 'A mensagem precisa ter pelo menos 10 caracteres.';
}

// ── Se houver erros, volta com mensagem na URL ────────────────
if (!empty($erros)) {
    $msg = urlencode(implode(' | ', $erros));
    header("Location: fale-conosco.php?erro_contato={$msg}");
    exit;
}

// ── Tenta salvar no banco ─────────────────────────────────────
// (tabela contatos criada no banco.sql abaixo)
try {
    // Detecta se o remetente é usuário logado
    $usuario_id = $_SESSION['usuario_id'] ?? null;

    $stmt = $pdo->prepare("
        INSERT INTO contatos (nome, email, mensagem, usuario_id, ip, criado_em)
        VALUES (:nome, :email, :mensagem, :usuario_id, :ip, NOW())
    ");
    $stmt->execute([
        ':nome'       => $nome,
        ':email'      => $email,
        ':mensagem'   => $mensagem,
        ':usuario_id' => $usuario_id,
        ':ip'         => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

} catch (PDOException $e) {
    // Banco falhou — ainda tenta enviar o e-mail
    // (não retorna erro pro usuário para não revelar infra)
}

// ── Tenta enviar e-mail de notificação ────────────────────────
// Para funcionar em produção, configure um servidor SMTP
// ou use uma biblioteca como PHPMailer / SwiftMailer.
// Por padrão, usa mail() nativo do PHP (funciona em cPanel/Locaweb).
$email_destino = 'contato@mandabrasa.com.br'; // ← altere para o e-mail real

$assunto = '[MandaBrasa] Nova mensagem de ' . $nome;

$corpo  = "Você recebeu uma nova mensagem pelo Fale Conosco:\n\n";
$corpo .= "Nome:    {$nome}\n";
$corpo .= "E-mail:  {$email}\n";
$corpo .= "Data:    " . date('d/m/Y H:i') . "\n";
$corpo .= str_repeat('-', 40) . "\n";
$corpo .= $mensagem . "\n";
$corpo .= str_repeat('-', 40) . "\n";
$corpo .= "\nMandaBrasa — Recife, PE";

$headers  = "From: noreply@mandabrasa.com.br\r\n";
$headers .= "Reply-To: {$email}\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

// Tenta enviar — ignora falha silenciosamente em dev
@mail($email_destino, $assunto, $corpo, $headers);

// ── Redireciona com mensagem de sucesso ───────────────────────
header('Location: fale-conosco.php?msg=ok');
exit;
