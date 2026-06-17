<?php
// ============================================================
// MandaBrasa — login.php
// Autenticação de usuário com sessão PHP + PDO
// ============================================================
session_start();

// Se já está logado, redireciona direto pro dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config/db.php';

$erro  = '';
$email = '';

// ── Processa o formulário (POST) ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    // Validação básica
    if (empty($email) || empty($senha)) {
        $erro = 'Preencha e-mail e senha.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail inválido.';

    } else {
        try {
            // Busca usuário pelo e-mail
            $stmt = $pdo->prepare("
                SELECT id, nome, senha_hash, tipo
                FROM usuarios
                WHERE email = :email
                LIMIT 1
            ");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verifica senha com password_verify (bcrypt)
            if ($usuario && password_verify($senha, $usuario['senha_hash'])) {

                // Regenera o ID de sessão por segurança
                session_regenerate_id(true);

                // Salva dados na sessão
                $_SESSION['usuario_id']   = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_tipo'] = $usuario['tipo'];

                // Redireciona pro dashboard
                header('Location: dashboard.php');
                exit;

            } else {
                // Mensagem genérica — não revela se o e-mail existe
                $erro = 'E-mail ou senha incorretos.';
            }

        } catch (PDOException $e) {
            $erro = 'Erro interno. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Entrar — MandaBrasa</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
  <style>
    /* ── Layout centralizado ─────────────────────────────── */
    .auth-page {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .auth-body {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 16px;
      position: relative;
      overflow: hidden;
    }
    /* Grid de fundo igual ao hero */
    .auth-body::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(var(--cinza-borda) 1px, transparent 1px),
        linear-gradient(90deg, var(--cinza-borda) 1px, transparent 1px);
      background-size: 48px 48px;
      opacity: .12;
      pointer-events: none;
    }

    /* ── Card do formulário ──────────────────────────────── */
    .auth-card {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 420px;
      background: var(--cinza-card);
      border: 1px solid var(--cinza-borda);
      border-radius: var(--radius);
      border-top: 2px solid var(--amarelo);
      padding: 36px 32px 32px;
    }

    /* ── Cabeçalho do card ───────────────────────────────── */
    .auth-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 28px;
      text-decoration: none;
    }
    .auth-logo-mark {
      width: 34px; height: 34px;
      border-radius: var(--radius-sm);
      background: var(--amarelo);
      display: flex; align-items: center; justify-content: center;
      font-size: 18px;
    }
    .auth-logo-text {
      font-size: 18px; font-weight: 700;
      letter-spacing: -0.5px;
      color: var(--branco);
    }
    .auth-logo-text span { color: var(--amarelo); }

    .auth-titulo {
      font-size: 22px;
      font-weight: 700;
      letter-spacing: -0.5px;
      margin-bottom: 4px;
    }
    .auth-subtitulo {
      font-size: 13px;
      color: var(--cinza-suave);
      margin-bottom: 24px;
    }

    /* ── Campo com ícone ─────────────────────────────────── */
    .input-wrap {
      position: relative;
    }
    .input-wrap .ti {
      position: absolute;
      left: 13px; top: 50%;
      transform: translateY(-50%);
      color: var(--cinza-suave);
      font-size: 16px;
      pointer-events: none;
    }
    .input-wrap .form-input {
      padding-left: 40px;
    }
    /* Botão olho para senha */
    .btn-olho {
      position: absolute;
      right: 12px; top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      color: var(--cinza-suave);
      cursor: pointer;
      font-size: 16px;
      padding: 4px;
      line-height: 1;
    }
    .btn-olho:hover { color: var(--amarelo); }

    /* ── Rodapé do card ──────────────────────────────────── */
    .auth-footer {
      margin-top: 20px;
      text-align: center;
      font-size: 13px;
      color: var(--cinza-suave);
    }
    .auth-footer a {
      color: var(--amarelo);
      font-weight: 600;
    }
    .auth-footer a:hover { text-decoration: underline; }

    .auth-divider {
      display: flex;
      align-items: center;
      gap: 12px;
      margin: 20px 0;
      color: var(--cinza-suave);
      font-size: 12px;
    }
    .auth-divider::before,
    .auth-divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--cinza-borda);
    }

    /* ── Responsivo ──────────────────────────────────────── */
    @media (max-width: 480px) {
      .auth-card { padding: 24px 18px 20px; }
    }
  </style>
</head>
<body class="auth-page">

<!-- ── Navbar mínima ────────────────────────────────────────── -->
<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php" aria-label="MandaBrasa — Página inicial">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
    </a>
    <div class="nav-links">
      <a href="index.php"    class="btn btn-ghost">Ver serviços</a>
      <a href="cadastro.php" class="btn btn-primary">Criar conta</a>
    </div>
  </div>
</nav>

<!-- ── Corpo centralizado ────────────────────────────────────── -->
<main class="auth-body">
  <div class="auth-card" role="main">

    <!-- Logo dentro do card -->
    <a class="auth-logo" href="index.php" aria-label="Voltar ao início">
      <div class="auth-logo-mark" aria-hidden="true">🔥</div>
      <span class="auth-logo-text">Manda<span>Brasa</span></span>
    </a>

    <h1 class="auth-titulo">Bem-vindo de volta</h1>
    <p class="auth-subtitulo">Entre na sua conta para continuar.</p>

    <!-- Alerta de erro -->
    <?php if ($erro): ?>
      <div class="alerta alerta-erro" role="alert" aria-live="assertive">
        <i class="ti ti-alert-circle" aria-hidden="true"></i>
        <?= htmlspecialchars($erro) ?>
      </div>
    <?php endif; ?>

    <!-- Formulário -->
    <form
      method="POST"
      action="login.php"
      novalidate
      aria-label="Formulário de login"
      id="formLogin"
    >
      <!-- E-mail -->
      <div class="form-group">
        <label class="form-label" for="email">e-mail</label>
        <div class="input-wrap">
          <i class="ti ti-mail" aria-hidden="true"></i>
          <input
            type="email"
            id="email"
            name="email"
            class="form-input"
            placeholder="seu@email.com"
            value="<?= htmlspecialchars($email) ?>"
            required
            autocomplete="email"
            autofocus
          />
        </div>
      </div>

      <!-- Senha -->
      <div class="form-group">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <label class="form-label" for="senha">senha</label>
          <a
            href="esqueci-senha.php"
            style="font-size:12px;color:var(--cinza-suave);"
            aria-label="Esqueci minha senha"
          >Esqueceu?</a>
        </div>
        <div class="input-wrap">
          <i class="ti ti-lock" aria-hidden="true"></i>
          <input
            type="password"
            id="senha"
            name="senha"
            class="form-input"
            placeholder="Sua senha"
            required
            autocomplete="current-password"
          />
          <button
            type="button"
            class="btn-olho"
            id="btnOlho"
            aria-label="Mostrar senha"
            aria-pressed="false"
          >
            <i class="ti ti-eye" id="iconeOlho" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <!-- Submit -->
      <button
        type="submit"
        class="btn btn-primary btn-full"
        style="margin-top:8px; font-size:15px; padding:13px;"
        id="btnEntrar"
      >
        Entrar
      </button>
    </form>

    <div class="auth-divider" aria-hidden="true">ou</div>

    <div class="auth-footer">
      Não tem conta?
      <a href="cadastro.php">Cadastre-se grátis</a>
    </div>

  </div><!-- /.auth-card -->
</main>

<!-- ── Footer mínimo ─────────────────────────────────────────── -->
<footer class="footer" role="contentinfo" style="justify-content:center;">
  <div class="footer-text">
    MandaBrasa &mdash; <span>Recife, PE</span>
  </div>
</footer>

<!-- ── JavaScript ───────────────────────────────────────────── -->
<script>
// ── Mostrar/esconder senha ───────────────────────────────────
const btnOlho   = document.getElementById('btnOlho');
const inputSenha = document.getElementById('senha');
const iconeOlho  = document.getElementById('iconeOlho');

btnOlho.addEventListener('click', () => {
  const visivel = inputSenha.type === 'text';
  inputSenha.type = visivel ? 'password' : 'text';
  iconeOlho.className = visivel ? 'ti ti-eye' : 'ti ti-eye-off';
  btnOlho.setAttribute('aria-pressed', !visivel);
  btnOlho.setAttribute('aria-label', visivel ? 'Mostrar senha' : 'Esconder senha');
});

// ── Validação client-side antes do POST ──────────────────────
document.getElementById('formLogin').addEventListener('submit', function(e) {
  const email = this.email.value.trim();
  const senha = this.senha.value;
  const erros = [];

  if (!email) {
    erros.push('Informe seu e-mail.');
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    erros.push('E-mail inválido.');
  }

  if (!senha) erros.push('Informe sua senha.');

  if (erros.length > 0) {
    e.preventDefault();
    let caixa = document.querySelector('.alerta-js');
    if (!caixa) {
      caixa = document.createElement('div');
      caixa.className = 'alerta alerta-erro alerta-js';
      caixa.setAttribute('role', 'alert');
      caixa.setAttribute('aria-live', 'assertive');
      this.prepend(caixa);
    }
    caixa.innerHTML = erros.map(er =>
      `<div><i class="ti ti-alert-circle"></i> ${er}</div>`
    ).join('');
    return;
  }

  // Feedback visual no botão
  const btn = document.getElementById('btnEntrar');
  btn.textContent = 'Entrando...';
  btn.disabled = true;
});
</script>

</body>
</html>
