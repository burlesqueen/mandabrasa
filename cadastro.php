<?php
// ============================================================
// MandaBrasa — cadastro.php
// Cadastro de prestador ou contratante com PDO
// ============================================================
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config/db.php';

$erros  = [];
$sucesso = false;

// Pré-seleciona tipo pela URL (?tipo=prestador)
$tipo_pre = in_array($_GET['tipo'] ?? '', ['prestador','contratante'])
    ? $_GET['tipo']
    : 'contratante';

// ── Busca categorias para o select do prestador ──────────────
try {
    $categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();
} catch (PDOException $e) {
    $categorias = [];
}

// ── Processa POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Sanitiza entradas
    $tipo     = in_array($_POST['tipo'] ?? '', ['prestador','contratante'])
                  ? $_POST['tipo'] : '';
    $nome     = trim($_POST['nome']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha    = $_POST['senha']         ?? '';
    $confirma = $_POST['confirma']      ?? '';
    $bairro   = trim($_POST['bairro']   ?? '');

    // Campos extras do prestador
    $bio          = trim($_POST['bio']          ?? '');
    $categoria_id = (int)($_POST['categoria_id'] ?? 0);

    // ── Validações ───────────────────────────────────────────
    if (empty($tipo))                $erros[] = 'Selecione o tipo de conta.';
    if (mb_strlen($nome) < 3)        $erros[] = 'Nome precisa ter pelo menos 3 caracteres.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail inválido.';
    if (mb_strlen($senha) < 6)       $erros[] = 'Senha precisa ter pelo menos 6 caracteres.';
    if ($senha !== $confirma)        $erros[] = 'As senhas não coincidem.';
    if (empty($bairro))              $erros[] = 'Informe seu bairro.';

    if ($tipo === 'prestador') {
        if ($categoria_id === 0)     $erros[] = 'Selecione sua categoria de serviço.';
        if (mb_strlen($bio) < 20)    $erros[] = 'A descrição precisa ter pelo menos 20 caracteres.';
    }

    // ── Verifica e-mail duplicado ────────────────────────────
    if (empty($erros)) {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $erros[] = 'Este e-mail já está cadastrado.';
        }
    }

    // ── Insere no banco ──────────────────────────────────────
    if (empty($erros)) {
        try {
            $pdo->beginTransaction();

            // 1. Insere na tabela usuarios
            $senha_hash = password_hash($senha, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("
                INSERT INTO usuarios (nome, email, senha_hash, tipo, telefone)
                VALUES (:nome, :email, :senha_hash, :tipo, :telefone)
            ");
            $stmt->execute([
                ':nome'       => $nome,
                ':email'      => $email,
                ':senha_hash' => $senha_hash,
                ':tipo'       => $tipo,
                ':telefone'   => $telefone ?: null,
            ]);
            $usuario_id = (int)$pdo->lastInsertId();

            // 2. Insere no perfil específico
            if ($tipo === 'prestador') {
                $stmt = $pdo->prepare("
                    INSERT INTO prestadores (usuario_id, bairro, bio)
                    VALUES (:usuario_id, :bairro, :bio)
                ");
                $stmt->execute([
                    ':usuario_id' => $usuario_id,
                    ':bairro'     => $bairro,
                    ':bio'        => $bio,
                ]);
                $prestador_id = (int)$pdo->lastInsertId();

                // 3. Cria serviço inicial com a categoria escolhida
                $stmt = $pdo->prepare("
                    INSERT INTO servicos (prestador_id, categoria_id, titulo, disponivel)
                    VALUES (:prestador_id, :categoria_id, :titulo, 1)
                ");
                $stmt->execute([
                    ':prestador_id' => $prestador_id,
                    ':categoria_id' => $categoria_id,
                    ':titulo'       => 'Serviço de ' . $nome,
                ]);

            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO contratantes (usuario_id, bairro)
                    VALUES (:usuario_id, :bairro)
                ");
                $stmt->execute([
                    ':usuario_id' => $usuario_id,
                    ':bairro'     => $bairro,
                ]);
            }

            $pdo->commit();

            // Loga automaticamente após cadastro
            session_regenerate_id(true);
            $_SESSION['usuario_id']   = $usuario_id;
            $_SESSION['usuario_nome'] = $nome;
            $_SESSION['usuario_tipo'] = $tipo;

            header('Location: dashboard.php?novo=1');
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $erros[] = 'Erro ao criar conta. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Criar conta — MandaBrasa</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
  <style>
    .auth-page  { min-height: 100vh; display: flex; flex-direction: column; }
    .auth-body  {
      flex: 1;
      display: flex;
      align-items: flex-start;
      justify-content: center;
      padding: 40px 16px;
      position: relative;
      overflow: hidden;
    }
    .auth-body::before {
      content: '';
      position: absolute; inset: 0;
      background-image:
        linear-gradient(var(--cinza-borda) 1px, transparent 1px),
        linear-gradient(90deg, var(--cinza-borda) 1px, transparent 1px);
      background-size: 48px 48px;
      opacity: .12;
      pointer-events: none;
    }
    .auth-card {
      position: relative; z-index: 1;
      width: 100%; max-width: 480px;
      background: var(--cinza-card);
      border: 1px solid var(--cinza-borda);
      border-radius: var(--radius);
      border-top: 2px solid var(--amarelo);
      padding: 36px 32px 32px;
      margin: 0 auto;
    }
    .auth-logo {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 28px; text-decoration: none;
    }
    .auth-logo-mark {
      width: 34px; height: 34px;
      border-radius: var(--radius-sm);
      background: var(--amarelo);
      display: flex; align-items: center; justify-content: center;
      font-size: 18px;
    }
    .auth-logo-text { font-size: 18px; font-weight: 700; letter-spacing: -0.5px; color: var(--branco); }
    .auth-logo-text span { color: var(--amarelo); }
    .auth-titulo    { font-size: 22px; font-weight: 700; letter-spacing: -0.5px; margin-bottom: 4px; }
    .auth-subtitulo { font-size: 13px; color: var(--cinza-suave); margin-bottom: 24px; }

    /* ── Seletor de tipo ─────────────────────────────── */
    .tipo-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 24px;
    }
    .tipo-opcao { display: none; }
    .tipo-label {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      padding: 16px 12px;
      border-radius: var(--radius);
      border: 1px solid var(--cinza-borda);
      background: var(--preto);
      cursor: pointer;
      transition: all .18s;
      text-align: center;
    }
    .tipo-label:hover { border-color: var(--cinza-suave); }
    .tipo-label .tipo-icon { font-size: 24px; }
    .tipo-label .tipo-nome { font-size: 13px; font-weight: 600; color: var(--branco); }
    .tipo-label .tipo-desc { font-size: 11px; color: var(--cinza-suave); line-height: 1.4; }
    .tipo-opcao:checked + .tipo-label {
      border-color: var(--amarelo);
      background: var(--amarelo-pale);
    }
    .tipo-opcao:checked + .tipo-label .tipo-nome { color: var(--amarelo); }

    /* ── Campos extras do prestador ──────────────────── */
    .campos-prestador { display: none; }
    .campos-prestador.visivel { display: block; }

    /* ── Campo com ícone ─────────────────────────────── */
    .input-wrap { position: relative; }
    .input-wrap .ti {
      position: absolute; left: 13px; top: 50%;
      transform: translateY(-50%);
      color: var(--cinza-suave); font-size: 16px; pointer-events: none;
    }
    .input-wrap .form-input { padding-left: 40px; }
    .btn-olho {
      position: absolute; right: 12px; top: 50%;
      transform: translateY(-50%);
      background: transparent; border: none;
      color: var(--cinza-suave); cursor: pointer; font-size: 16px; padding: 4px;
    }
    .btn-olho:hover { color: var(--amarelo); }

    /* ── Força da senha ──────────────────────────────── */
    .senha-forca { margin-top: 6px; display: flex; gap: 4px; }
    .forca-barra {
      flex: 1; height: 3px; border-radius: 2px;
      background: var(--cinza-borda); transition: background .3s;
    }
    .forca-texto { font-family: var(--mono); font-size: 10px; color: var(--cinza-suave); margin-top: 4px; }

    /* ── Rodapé ──────────────────────────────────────── */
    .auth-footer { margin-top: 20px; text-align: center; font-size: 13px; color: var(--cinza-suave); }
    .auth-footer a { color: var(--amarelo); font-weight: 600; }
    .auth-footer a:hover { text-decoration: underline; }

    @media (max-width: 480px) {
      .auth-card { padding: 24px 16px 20px; }
    }
  </style>
</head>
<body class="auth-page">

<!-- ── Navbar mínima ─────────────────────────────────────────── -->
<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php" aria-label="MandaBrasa — Página inicial">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
    </a>
    <div class="nav-links">
      <a href="index.php"  class="btn btn-ghost">Ver serviços</a>
      <a href="login.php"  class="btn btn-ghost">Já tenho conta</a>
    </div>
  </div>
</nav>

<!-- ── Corpo ──────────────────────────────────────────────────── -->
<main class="auth-body">
  <div class="auth-card" role="main">

    <a class="auth-logo" href="index.php">
      <div class="auth-logo-mark" aria-hidden="true">🔥</div>
      <span class="auth-logo-text">Manda<span>Brasa</span></span>
    </a>

    <h1 class="auth-titulo">Criar conta grátis</h1>
    <p class="auth-subtitulo">Escolha como você quer usar a plataforma.</p>

    <!-- Erros -->
    <?php if (!empty($erros)): ?>
      <div class="alerta alerta-erro" role="alert" aria-live="assertive">
        <?php foreach ($erros as $e): ?>
          <div><i class="ti ti-alert-circle" aria-hidden="true"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Formulário -->
    <form
      method="POST"
      action="cadastro.php"
      novalidate
      id="formCadastro"
      aria-label="Formulário de cadastro"
    >

      <!-- ── Tipo de conta ────────────────────────────────── -->
      <fieldset style="border:none;padding:0;margin:0 0 4px">
        <legend class="form-label" style="margin-bottom:10px">tipo de conta</legend>
        <div class="tipo-grid">
          <div>
            <input
              type="radio" name="tipo" id="tipo-contratante"
              value="contratante" class="tipo-opcao"
              <?= ($tipo_pre === 'contratante' || (isset($_POST['tipo']) && $_POST['tipo'] === 'contratante')) ? 'checked' : '' ?>
            />
            <label class="tipo-label" for="tipo-contratante">
              <span class="tipo-icon" aria-hidden="true">🙋</span>
              <span class="tipo-nome">Quero contratar</span>
              <span class="tipo-desc">Busco serviços no meu bairro</span>
            </label>
          </div>
          <div>
            <input
              type="radio" name="tipo" id="tipo-prestador"
              value="prestador" class="tipo-opcao"
              <?= ($tipo_pre === 'prestador' || (isset($_POST['tipo']) && $_POST['tipo'] === 'prestador')) ? 'checked' : '' ?>
            />
            <label class="tipo-label" for="tipo-prestador">
              <span class="tipo-icon" aria-hidden="true">🔧</span>
              <span class="tipo-nome">Sou prestador</span>
              <span class="tipo-desc">Ofereço serviços no bairro</span>
            </label>
          </div>
        </div>
      </fieldset>

      <!-- ── Dados comuns ─────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label" for="nome">nome completo</label>
        <div class="input-wrap">
          <i class="ti ti-user" aria-hidden="true"></i>
          <input
            type="text" id="nome" name="nome" class="form-input"
            placeholder="Seu nome completo"
            value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>"
            required autocomplete="name"
          />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="email">e-mail</label>
        <div class="input-wrap">
          <i class="ti ti-mail" aria-hidden="true"></i>
          <input
            type="email" id="email" name="email" class="form-input"
            placeholder="seu@email.com"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            required autocomplete="email"
          />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="telefone">telefone <span style="color:var(--cinza-suave);font-size:10px">(opcional)</span></label>
        <div class="input-wrap">
          <i class="ti ti-phone" aria-hidden="true"></i>
          <input
            type="tel" id="telefone" name="telefone" class="form-input"
            placeholder="(81) 9 9999-9999"
            value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>"
            autocomplete="tel"
          />
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="bairro">bairro</label>
        <div class="input-wrap">
          <i class="ti ti-map-pin" aria-hidden="true"></i>
          <input
            type="text" id="bairro" name="bairro" class="form-input"
            placeholder="Ex: Boa Viagem, Olinda, Caruaru..."
            value="<?= htmlspecialchars($_POST['bairro'] ?? '') ?>"
            required autocomplete="address-level2"
          />
        </div>
      </div>

      <!-- ── Campos exclusivos do prestador ──────────────── -->
      <div class="campos-prestador" id="camposPrestador" aria-live="polite">
        <div class="form-group">
          <label class="form-label" for="categoria_id">sua categoria</label>
          <select id="categoria_id" name="categoria_id" class="form-select">
            <option value="">Selecione o serviço que você oferece</option>
            <?php foreach ($categorias as $cat): ?>
              <option
                value="<?= $cat['id'] ?>"
                <?= (isset($_POST['categoria_id']) && $_POST['categoria_id'] == $cat['id']) ? 'selected' : '' ?>
              >
                <?= htmlspecialchars($cat['nome']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="bio">sobre você</label>
          <textarea
            id="bio" name="bio" class="form-textarea"
            placeholder="Descreva sua experiência, o que você faz e onde atende. Mínimo 20 caracteres."
            rows="3"
          ><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
          <div class="form-erro" id="bioContador" aria-live="polite"></div>
        </div>
      </div>

      <!-- ── Senha ─────────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label" for="senha">senha</label>
        <div class="input-wrap">
          <i class="ti ti-lock" aria-hidden="true"></i>
          <input
            type="password" id="senha" name="senha" class="form-input"
            placeholder="Mínimo 6 caracteres"
            required autocomplete="new-password"
          />
          <button type="button" class="btn-olho" id="btnOlho1"
            aria-label="Mostrar senha" aria-pressed="false">
            <i class="ti ti-eye" id="icone1" aria-hidden="true"></i>
          </button>
        </div>
        <!-- Indicador força de senha -->
        <div class="senha-forca" aria-hidden="true" id="forca">
          <div class="forca-barra" id="b1"></div>
          <div class="forca-barra" id="b2"></div>
          <div class="forca-barra" id="b3"></div>
          <div class="forca-barra" id="b4"></div>
        </div>
        <div class="forca-texto" id="forcaTxt" aria-live="polite"></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="confirma">confirme a senha</label>
        <div class="input-wrap">
          <i class="ti ti-lock-check" aria-hidden="true"></i>
          <input
            type="password" id="confirma" name="confirma" class="form-input"
            placeholder="Repita a senha"
            required autocomplete="new-password"
          />
          <button type="button" class="btn-olho" id="btnOlho2"
            aria-label="Mostrar confirmação" aria-pressed="false">
            <i class="ti ti-eye" id="icone2" aria-hidden="true"></i>
          </button>
        </div>
        <div class="form-erro" id="erroConfirma" aria-live="polite"></div>
      </div>

      <button
        type="submit"
        class="btn btn-primary btn-full"
        style="margin-top:8px; font-size:15px; padding:13px;"
        id="btnCadastrar"
      >
        Criar minha conta
      </button>
    </form>

    <div class="auth-footer">
      Já tem conta? <a href="login.php">Entrar</a>
    </div>

  </div><!-- /.auth-card -->
</main>

<footer class="footer" role="contentinfo" style="justify-content:center;">
  <div class="footer-text">MandaBrasa &mdash; <span>Recife, PE</span></div>
</footer>

<!-- ── JavaScript ─────────────────────────────────────────────── -->
<script>
// ── Mostrar/esconder campos do prestador ─────────────────────
const radios         = document.querySelectorAll('input[name="tipo"]');
const camposPrestador = document.getElementById('camposPrestador');

function togglePrestador() {
  const isPrestador = document.getElementById('tipo-prestador').checked;
  camposPrestador.classList.toggle('visivel', isPrestador);

  // Campos obrigatórios condicionais
  document.getElementById('categoria_id').required = isPrestador;
  document.getElementById('bio').required          = isPrestador;
}
radios.forEach(r => r.addEventListener('change', togglePrestador));
togglePrestador(); // Estado inicial

// ── Mostrar/esconder senha ───────────────────────────────────
function toggleSenha(btnId, inputId, iconeId) {
  const btn    = document.getElementById(btnId);
  const input  = document.getElementById(inputId);
  const icone  = document.getElementById(iconeId);
  btn.addEventListener('click', () => {
    const vis = input.type === 'text';
    input.type = vis ? 'password' : 'text';
    icone.className = vis ? 'ti ti-eye' : 'ti ti-eye-off';
    btn.setAttribute('aria-pressed', !vis);
  });
}
toggleSenha('btnOlho1', 'senha',   'icone1');
toggleSenha('btnOlho2', 'confirma','icone2');

// ── Força da senha ───────────────────────────────────────────
const inputSenha = document.getElementById('senha');
const barras     = [document.getElementById('b1'), document.getElementById('b2'),
                    document.getElementById('b3'), document.getElementById('b4')];
const forcaTxt   = document.getElementById('forcaTxt');
const niveis     = ['#C05050','#E08030','#D4B800','#3A8A54'];
const textos     = ['Fraca','Razoável','Boa','Forte'];

inputSenha.addEventListener('input', () => {
  const v = inputSenha.value;
  let pts = 0;
  if (v.length >= 6)          pts++;
  if (v.length >= 10)         pts++;
  if (/[A-Z]/.test(v) && /[a-z]/.test(v)) pts++;
  if (/[0-9!@#$%&*]/.test(v)) pts++;

  barras.forEach((b, i) => {
    b.style.background = i < pts ? niveis[pts - 1] : 'var(--cinza-borda)';
  });
  forcaTxt.textContent = v.length > 0 ? `Senha ${textos[pts - 1] || 'Fraca'}` : '';
  forcaTxt.style.color = pts > 0 ? niveis[pts - 1] : 'var(--cinza-suave)';
});

// ── Verificação em tempo real das senhas ─────────────────────
document.getElementById('confirma').addEventListener('input', function() {
  const erro = document.getElementById('erroConfirma');
  if (this.value && this.value !== inputSenha.value) {
    erro.textContent = '✕ As senhas não coincidem.';
  } else {
    erro.textContent = '';
  }
});

// ── Contador da bio ──────────────────────────────────────────
const bio = document.getElementById('bio');
const bioContador = document.getElementById('bioContador');
if (bio) {
  bio.addEventListener('input', () => {
    const len = bio.value.trim().length;
    bioContador.textContent = len < 20 ? `${20 - len} caracteres restantes` : '';
    bioContador.style.color = len < 20 ? 'var(--cinza-suave)' : 'var(--verde-claro)';
  });
}

// ── Validação antes do POST ──────────────────────────────────
document.getElementById('formCadastro').addEventListener('submit', function(e) {
  const erros = [];
  const tipo  = document.querySelector('input[name="tipo"]:checked')?.value;

  if (!tipo) erros.push('Selecione o tipo de conta.');

  const nome  = this.nome.value.trim();
  const email = this.email.value.trim();
  const senha = this.senha.value;
  const conf  = this.confirma.value;
  const bairro = this.bairro.value.trim();

  if (nome.length < 3)  erros.push('Nome precisa ter pelo menos 3 caracteres.');
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) erros.push('E-mail inválido.');
  if (senha.length < 6) erros.push('Senha precisa ter pelo menos 6 caracteres.');
  if (senha !== conf)   erros.push('As senhas não coincidem.');
  if (!bairro)          erros.push('Informe seu bairro.');

  if (tipo === 'prestador') {
    const cat = document.getElementById('categoria_id').value;
    const b   = document.getElementById('bio').value.trim();
    if (!cat)         erros.push('Selecione sua categoria.');
    if (b.length < 20) erros.push('A descrição precisa ter pelo menos 20 caracteres.');
  }

  if (erros.length > 0) {
    e.preventDefault();
    let caixa = document.querySelector('.alerta-js');
    if (!caixa) {
      caixa = document.createElement('div');
      caixa.className = 'alerta alerta-erro alerta-js';
      caixa.setAttribute('role', 'alert');
      this.prepend(caixa);
    }
    caixa.innerHTML = erros.map(er =>
      `<div><i class="ti ti-alert-circle"></i> ${er}</div>`
    ).join('');
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }

  // Feedback visual
  const btn = document.getElementById('btnCadastrar');
  btn.textContent = 'Criando conta...';
  btn.disabled = true;
});
</script>

</body>
</html>
