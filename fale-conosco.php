<?php
// ============================================================
// MandaBrasa — fale-conosco.php
// Página de contato separada
// ============================================================
session_start();
require_once 'config/db.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="description" content="Entre em contato com o MandaBrasa. Tire dúvidas, envie sugestões ou reporte problemas."/>
  <title>Fale Conosco — MandaBrasa</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
  <style>
    .fc-body {
      max-width: 860px;
      margin: 40px auto 60px;
      padding: 0 var(--padding-page);
    }

    /* Cabeçalho da página */
    .fc-header {
      margin-bottom: 32px;
    }
    .fc-badge {
      display: inline-block;
      background: var(--verde-bg);
      color: var(--verde-claro);
      font-family: var(--mono);
      font-size: 11px;
      font-weight: 600;
      padding: 4px 12px;
      border-radius: 4px;
      border: 1px solid var(--verde-mid);
      margin-bottom: 14px;
      letter-spacing: .04em;
    }
    .fc-badge::before { content: '> '; color: var(--amarelo); }
    .fc-header h1 {
      font-size: clamp(24px, 4vw, 36px);
      font-weight: 700;
      letter-spacing: -1px;
      margin-bottom: 10px;
    }
    .fc-header h1 em { color: var(--amarelo); font-style: normal; }
    .fc-header p {
      font-size: 14px;
      color: var(--cinza-suave);
      max-width: 480px;
      line-height: 1.7;
    }

    /* Grid principal */
    .fc-grid {
      display: grid;
      grid-template-columns: 1fr 1.4fr;
      gap: 24px;
      align-items: start;
    }

    /* Painel de informações */
    .fc-info {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .fc-info-card {
      background: var(--cinza-card);
      border: 1px solid var(--cinza-borda);
      border-radius: var(--radius);
      padding: 18px;
    }
    .fc-info-card-titulo {
      font-family: var(--mono);
      font-size: 10px;
      font-weight: 600;
      color: var(--verde-claro);
      letter-spacing: .06em;
      margin-bottom: 12px;
    }
    .fc-info-card-titulo::before { content: '// '; color: var(--cinza-borda); }
    .fc-contato-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid var(--cinza-borda);
      font-size: 13px;
      color: var(--cinza-suave);
    }
    .fc-contato-item:last-child { border-bottom: none; }
    .fc-contato-item i {
      font-size: 18px;
      color: var(--amarelo);
      flex-shrink: 0;
      width: 20px;
      text-align: center;
    }
    .fc-contato-item a {
      color: var(--cinza-suave);
      transition: color .18s;
    }
    .fc-contato-item a:hover { color: var(--amarelo); }
    .fc-contato-label {
      font-family: var(--mono);
      font-size: 9px;
      color: var(--cinza-suave);
      letter-spacing: .06em;
      display: block;
      margin-bottom: 2px;
    }

    /* Horário */
    .fc-horario {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .fc-dia {
      font-family: var(--mono);
      font-size: 10px;
      padding: 4px 10px;
      border-radius: 4px;
      border: 1px solid var(--cinza-borda);
      color: var(--cinza-suave);
    }
    .fc-dia.ativo {
      border-color: var(--verde-mid);
      background: var(--verde-bg);
      color: var(--verde-claro);
    }

    /* Painel do formulário */
    .fc-form-card {
      background: var(--cinza-card);
      border: 1px solid var(--cinza-borda);
      border-radius: var(--radius);
      border-top: 2px solid var(--amarelo);
      padding: 28px;
    }
    .fc-form-titulo {
      font-family: var(--mono);
      font-size: 11px;
      font-weight: 600;
      color: var(--verde-claro);
      margin-bottom: 20px;
      letter-spacing: .06em;
    }
    .fc-form-titulo::before { content: '// '; color: var(--cinza-borda); }

    /* Responsivo */
    @media (max-width: 680px) {
      .fc-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php" aria-label="MandaBrasa — Página inicial">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
    </a>
    <div class="nav-links">
      <a href="index.php" class="btn btn-ghost">
        <i class="ti ti-arrow-left" aria-hidden="true"></i> Voltar
      </a>
      <?php if (isset($_SESSION['usuario_id'])): ?>
        <a href="dashboard.php" class="btn btn-ghost">Dashboard</a>
        <a href="logout.php"    class="btn btn-logout">
          <i class="ti ti-logout" aria-hidden="true"></i> Sair
        </a>
      <?php else: ?>
        <a href="login.php"    class="btn btn-ghost">Entrar</a>
        <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
      <?php endif; ?>
    </div>
    <button class="nav-toggle" id="navToggle" aria-label="Abrir menu" aria-expanded="false">
      <i class="ti ti-menu-2" aria-hidden="true"></i>
    </button>
  </div>
  <div class="nav-mobile" id="navMobile">
    <a href="index.php"    class="btn btn-ghost">Ver serviços</a>
    <?php if (isset($_SESSION['usuario_id'])): ?>
      <a href="dashboard.php" class="btn btn-ghost">Dashboard</a>
      <a href="logout.php"    class="btn btn-logout">Sair</a>
    <?php else: ?>
      <a href="login.php"    class="btn btn-ghost">Entrar</a>
      <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
    <?php endif; ?>
  </div>
</nav>

<!-- Corpo -->
<main class="fc-body" role="main">

  <!-- Cabeçalho -->
  <div class="fc-header">
    <div class="fc-badge">Fale Conosco</div>
    <h1>Tá com dúvida?<br><em>A gente resolve.</em></h1>
    <p>Problema com cadastro, dúvida sobre como funciona, ou quer sugerir algo — manda mensagem que a gente responde rápido.</p>
  </div>

  <!-- Alertas de retorno -->
  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'ok'): ?>
    <div class="alerta alerta-ok" role="alert" aria-live="polite" style="margin-bottom:20px">
      <i class="ti ti-check" aria-hidden="true"></i>
      Mensagem enviada com sucesso! Te respondemos em breve.
    </div>
  <?php elseif (isset($_GET['erro_contato'])): ?>
    <div class="alerta alerta-erro" role="alert" aria-live="assertive" style="margin-bottom:20px">
      <i class="ti ti-alert-circle" aria-hidden="true"></i>
      <?= htmlspecialchars(urldecode($_GET['erro_contato'])) ?>
    </div>
  <?php endif; ?>

  <div class="fc-grid">

    <!-- ── Informações de contato ────────────────────────── -->
    <div class="fc-info">

      <div class="fc-info-card">
        <div class="fc-info-card-titulo">Contatos</div>

        <div class="fc-contato-item">
          <i class="ti ti-mail" aria-hidden="true"></i>
          <div>
            <span class="fc-contato-label">E-MAIL</span>
            <a href="mailto:contato@mandabrasa.com.br">contato@mandabrasa.com.br</a>
          </div>
        </div>

        <div class="fc-contato-item">
          <i class="ti ti-brand-whatsapp" aria-hidden="true"></i>
          <div>
            <span class="fc-contato-label">WHATSAPP</span>
            <a href="https://wa.me/5581999990000" target="_blank" rel="noopener noreferrer">
              (81) 9 9999-0000
            </a>
          </div>
        </div>

        <div class="fc-contato-item">
          <i class="ti ti-map-pin" aria-hidden="true"></i>
          <div>
            <span class="fc-contato-label">LOCALIZAÇÃO</span>
            Recife, Pernambuco
          </div>
        </div>

        <div class="fc-contato-item">
          <i class="ti ti-clock" aria-hidden="true"></i>
          <div>
            <span class="fc-contato-label">HORÁRIO DE ATENDIMENTO</span>
            Seg–Sex, 8h às 18h
          </div>
        </div>
      </div>

      <!-- Dias da semana com destaque no dia atual -->
      <div class="fc-info-card">
        <div class="fc-info-card-titulo">Disponibilidade</div>
        <div class="fc-horario" aria-label="Dias de atendimento">
          <?php
          $hoje = (int)date('N'); // 1=seg ... 7=dom
          $dias = [
            1 => 'Seg', 2 => 'Ter', 3 => 'Qua',
            4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'
          ];
          foreach ($dias as $n => $label):
            $ativo  = ($n === $hoje) ? 'ativo' : '';
            $util   = $n <= 5; // seg a sex
            $estilo = !$util ? 'opacity:.4' : '';
            $aria   = $n === $hoje ? 'aria-current="date"' : '';
          ?>
            <div
              class="fc-dia <?= $ativo ?>"
              style="<?= $estilo ?>"
              <?= $aria ?>
            >
              <?= $label ?>
            </div>
          <?php endforeach; ?>
        </div>
        <p style="font-size:11px;color:var(--cinza-suave);margin-top:10px;font-family:var(--mono)">
          Respondemos em até 24h nos dias úteis.
        </p>
      </div>

      <!-- Link para a vitrine -->
      <a href="index.php" class="btn btn-ghost" style="justify-content:center;padding:12px">
        <i class="ti ti-arrow-left" aria-hidden="true"></i>
        Voltar pra vitrine
      </a>

    </div><!-- /.fc-info -->

    <!-- ── Formulário ─────────────────────────────────────── -->
    <div class="fc-form-card">
      <div class="fc-form-titulo">Enviar mensagem</div>

      <form
        method="POST"
        action="enviar-contato.php"
        novalidate
        id="formContato"
        aria-label="Formulário de contato"
      >
        <div class="form-group">
          <label class="form-label" for="nome">seu nome</label>
          <div style="position:relative">
            <i class="ti ti-user" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--cinza-suave);font-size:15px;pointer-events:none" aria-hidden="true"></i>
            <input
              type="text"
              id="nome"
              name="nome"
              class="form-input"
              style="padding-left:38px"
              placeholder="Como você se chama?"
              value="<?= isset($_SESSION['usuario_nome']) ? htmlspecialchars($_SESSION['usuario_nome']) : '' ?>"
              required
              autocomplete="name"
            />
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="email">seu e-mail</label>
          <div style="position:relative">
            <i class="ti ti-mail" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--cinza-suave);font-size:15px;pointer-events:none" aria-hidden="true"></i>
            <input
              type="email"
              id="email"
              name="email"
              class="form-input"
              style="padding-left:38px"
              placeholder="seu@email.com"
              required
              autocomplete="email"
            />
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="assunto">assunto</label>
          <select id="assunto" name="assunto" class="form-select">
            <option value="">Selecione o assunto</option>
            <option value="duvida">Dúvida sobre a plataforma</option>
            <option value="cadastro">Problema com cadastro</option>
            <option value="prestador">Dúvida sobre prestadores</option>
            <option value="sugestao">Sugestão de melhoria</option>
            <option value="bug">Reportar um problema</option>
            <option value="outro">Outro</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="mensagem">mensagem</label>
          <textarea
            id="mensagem"
            name="mensagem"
            class="form-textarea"
            placeholder="Escreve aqui sua dúvida ou sugestão..."
            required
            minlength="10"
            rows="5"
          ></textarea>
          <div
            id="contadorMsg"
            style="font-family:var(--mono);font-size:10px;color:var(--cinza-suave);margin-top:4px"
            aria-live="polite"
          ></div>
        </div>

        <button
          type="submit"
          class="btn btn-primary btn-full"
          style="font-size:14px;padding:13px"
          id="btnEnviar"
        >
          <i class="ti ti-send" aria-hidden="true"></i>
          Enviar mensagem
        </button>

      </form>
    </div><!-- /.fc-form-card -->

  </div><!-- /.fc-grid -->
</main>

<!-- Footer -->
<footer class="footer" role="contentinfo">
  <div class="footer-text">MandaBrasa &mdash; <span>Recife, PE</span></div>
  <div class="footer-text">feito com <span>// orgulho</span> nordestino</div>
</footer>

<script>
// Menu mobile
const toggle = document.getElementById('navToggle');
const navMob = document.getElementById('navMobile');
toggle.addEventListener('click', () => {
  const ab = navMob.classList.toggle('aberto');
  toggle.setAttribute('aria-expanded', ab);
});

// Contador de caracteres da mensagem
const textarea    = document.getElementById('mensagem');
const contador    = document.getElementById('contadorMsg');
const minCaracteres = 10;

textarea.addEventListener('input', () => {
  const len = textarea.value.trim().length;
  if (len < minCaracteres) {
    contador.textContent = `Mínimo ${minCaracteres} caracteres — faltam ${minCaracteres - len}`;
    contador.style.color = 'var(--cinza-suave)';
  } else {
    contador.textContent = `${len} caracteres ✓`;
    contador.style.color = 'var(--verde-claro)';
  }
});

// Validação client-side
document.getElementById('formContato').addEventListener('submit', function(e) {
  const nome  = this.nome.value.trim();
  const email = this.email.value.trim();
  const msg   = this.mensagem.value.trim();
  const erros = [];

  if (nome.length < 2)
    erros.push('Informe seu nome.');
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
    erros.push('E-mail inválido.');
  if (msg.length < 10)
    erros.push('A mensagem precisa ter pelo menos 10 caracteres.');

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
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }

  // Feedback visual
  const btn = document.getElementById('btnEnviar');
  btn.innerHTML = '<i class="ti ti-loader-2"></i> Enviando...';
  btn.disabled = true;
});
</script>

</body>
</html>
