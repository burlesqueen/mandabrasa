<?php
// ============================================================
// MandaBrasa — index.php (Vitrine Pública)
// ============================================================
session_start();
require_once 'config/db.php'; // Conexão PDO

// ── Lê filtros da URL ────────────────────────────────────────
$categoria_id = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
$bairro       = isset($_GET['bairro'])    ? trim($_GET['bairro'])   : '';
$busca        = isset($_GET['busca'])     ? trim($_GET['busca'])     : '';

// ── Busca categorias para o menu ────────────────────────────
try {
    $stmt = $pdo->query("SELECT * FROM categorias ORDER BY nome ASC");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categorias = [];
}

// ── Busca prestadores com filtros ───────────────────────────
try {
    $sql = "
        SELECT
            p.id,
            p.bairro,
            p.bio,
            p.nota_media,
            p.foto_url,
            u.nome,
            c.nome AS categoria_nome,
            c.icone AS categoria_icone,
            (SELECT COUNT(*) FROM avaliacoes a WHERE a.prestador_id = p.id) AS total_aval,
            (SELECT COUNT(*) FROM servicos s WHERE s.prestador_id = p.id AND s.disponivel = 1) AS servicos_ativos
        FROM prestadores p
        INNER JOIN usuarios u     ON u.id = p.usuario_id
        INNER JOIN servicos sv    ON sv.prestador_id = p.id
        INNER JOIN categorias c   ON c.id = sv.categoria_id
        WHERE p.ativo = 1
          AND sv.disponivel = 1
    ";

    $params = [];

    if ($categoria_id > 0) {
        $sql .= " AND c.id = :categoria_id";
        $params[':categoria_id'] = $categoria_id;
    }
    if ($bairro !== '') {
        $sql .= " AND p.bairro LIKE :bairro";
        $params[':bairro'] = "%$bairro%";
    }
    if ($busca !== '') {
        $sql .= " AND (u.nome LIKE :busca OR c.nome LIKE :busca2 OR p.bio LIKE :busca3)";
        $params[':busca']  = "%$busca%";
        $params[':busca2'] = "%$busca%";
        $params[':busca3'] = "%$busca%";
    }

    $sql .= " GROUP BY p.id ORDER BY p.nota_media DESC, total_aval DESC LIMIT 12";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $prestadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $prestadores = [];
}

// ── Stats para o hero ────────────────────────────────────────
try {
    $stats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM prestadores WHERE ativo = 1) AS total_prestadores,
            (SELECT COUNT(DISTINCT bairro) FROM prestadores WHERE ativo = 1) AS total_bairros,
            (SELECT ROUND(AVG(nota_media),1) FROM prestadores WHERE ativo = 1) AS nota_media
    ")->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['total_prestadores' => 0, 'total_bairros' => 0, 'nota_media' => 0];
}

// ── Iniciais do avatar ───────────────────────────────────────
function iniciais(string $nome): string {
    $partes = explode(' ', trim($nome));
    $ini = strtoupper(substr($partes[0], 0, 1));
    if (isset($partes[1])) $ini .= strtoupper(substr($partes[1], 0, 1));
    return $ini;
}

// ── Ícones de categoria (emoji fallback) ─────────────────────
$icones = [
    'encanador'  => '🔧',
    'eletricista'=> '⚡',
    'diarista'   => '🏠',
    'costureira' => '✂️',
    'pedreiro'   => '🧱',
    'pintor'     => '🖌️',
    'jardineiro' => '🌿',
    'marceneiro' => '🪚',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="description" content="MandaBrasa — Encontre trabalhadores autônomos de confiança no seu bairro em Recife e Pernambuco."/>
  <title>MandaBrasa — Serviços no seu bairro</title>
  <link rel="stylesheet" href="style.css"/>
  <!-- Tabler Icons CDN -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
</head>
<body>

<!-- ══════════════════════════════════════════════════════════
     NAVBAR
══════════════════════════════════════════════════════════════ -->
<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php" aria-label="MandaBrasa — Página inicial">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
      <span class="logo-tag" aria-hidden="true">v1.0</span>
    </a>

    <!-- Desktop -->
    <div class="nav-links" aria-label="Ações de navegação">
      <a href="fale-conosco.php" class="btn btn-ghost">Fale Conosco</a>
      <?php if (isset($_SESSION['usuario_id'])): ?>
        <a href="dashboard.php" class="btn btn-ghost">
          <i class="ti ti-layout-dashboard" aria-hidden="true"></i> Dashboard
        </a>
        <a href="logout.php" class="btn btn-logout">
          <i class="ti ti-logout" aria-hidden="true"></i> Sair
        </a>
      <?php else: ?>
        <a href="login.php"    class="btn btn-ghost">Entrar</a>
        <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
      <?php endif; ?>
    </div>

    <!-- Mobile toggle -->
    <button class="nav-toggle" id="navToggle" aria-label="Abrir menu" aria-expanded="false" aria-controls="navMobile">
      <i class="ti ti-menu-2" aria-hidden="true"></i>
    </button>
  </div>

  <!-- Menu mobile -->
  <div class="nav-mobile" id="navMobile" role="menu">
    <a href="fale-conosco.php" class="btn btn-ghost" role="menuitem">Fale Conosco</a>
    <?php if (isset($_SESSION['usuario_id'])): ?>
      <a href="dashboard.php" class="btn btn-ghost" role="menuitem">Dashboard</a>
      <a href="logout.php"    class="btn btn-logout" role="menuitem">Sair</a>
    <?php else: ?>
      <a href="login.php"    class="btn btn-ghost"    role="menuitem">Entrar</a>
      <a href="cadastro.php" class="btn btn-primary"  role="menuitem">Cadastrar</a>
    <?php endif; ?>
  </div>
</nav>

<!-- ══════════════════════════════════════════════════════════
     ALERTAS GLOBAIS (logout, contato)
══════════════════════════════════════════════════════════════ -->
<?php if (isset($_GET['saiu']) && $_GET['saiu'] === '1'): ?>
  <div style="background:var(--verde-bg);border-bottom:1px solid var(--verde-mid);padding:10px var(--padding-page);text-align:center;font-family:var(--mono);font-size:12px;color:var(--verde-claro)" role="alert" aria-live="polite">
    <i class="ti ti-check" aria-hidden="true"></i>
    Você saiu com sucesso. Até a próxima!
  </div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     HERO
══════════════════════════════════════════════════════════════ -->
<section class="hero" aria-labelledby="hero-titulo">
  <div class="hero-grid" aria-hidden="true"></div>
  <div class="container">
    <div class="hero-inner">
      <div class="hero-left">
        <div class="hero-badge" aria-label="Localização: Recife, PE">
          &gt; Recife, PE — serviço de verdade
        </div>
        <h1 id="hero-titulo">
          Quem <em>manda brasa</em><br>tá aqui.
        </h1>
        <p class="hero-desc">
          Encanador, eletricista, diarista, costureira — autônomo do bairro
          com avaliação real de vizinho.
        </p>

        <!-- Formulário de busca -->
        <form class="busca-wrap" method="GET" action="index.php" role="search" aria-label="Buscar prestadores">
          <div class="busca-row">
            <label for="select-categoria" class="visually-hidden">Categoria de serviço</label>
            <select name="categoria" id="select-categoria" class="form-select busca-select">
              <option value="">Categoria</option>
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= $cat['id'] ?>"
                  <?= $categoria_id === (int)$cat['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['nome']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <label for="input-bairro" class="visually-hidden">Seu bairro</label>
            <input
              type="text"
              name="bairro"
              id="input-bairro"
              class="form-input busca-input"
              placeholder="Seu bairro..."
              value="<?= htmlspecialchars($bairro) ?>"
              autocomplete="off"
            />

            <button type="submit" class="btn btn-primary busca-btn" aria-label="Buscar prestadores">
              <i class="ti ti-search" aria-hidden="true"></i>
              <span class="busca-btn-texto">Buscar</span>
            </button>
          </div>
        </form>

        <!-- Stats -->
        <div class="stats-row" aria-label="Estatísticas da plataforma">
          <div class="stat">
            <span class="stat-num" aria-label="<?= $stats['total_prestadores'] ?> prestadores">
              <?= $stats['total_prestadores'] ?>
            </span>
            <span class="stat-label">prestadores</span>
          </div>
          <div class="stat-sep" aria-hidden="true"></div>
          <div class="stat">
            <span class="stat-num"><?= $stats['total_bairros'] ?></span>
            <span class="stat-label">bairros</span>
          </div>
          <div class="stat-sep" aria-hidden="true"></div>
          <div class="stat">
            <span class="stat-num"><?= $stats['nota_media'] ?>★</span>
            <span class="stat-label">nota média</span>
          </div>
        </div>
      </div><!-- /.hero-left -->
    </div><!-- /.hero-inner -->
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CATEGORIAS
══════════════════════════════════════════════════════════════ -->
<section class="secao" aria-labelledby="sec-categorias">
  <div class="container">
    <div class="sec-header">
      <h2 class="sec-label" id="sec-categorias">Categorias</h2>
    </div>

    <?php if (!empty($categorias)): ?>
      <div class="cat-grid" role="list">
        <?php foreach ($categorias as $cat):
          $ativo = $categoria_id === (int)$cat['id'];
          $icone = $icones[strtolower($cat['nome'])] ?? '🔨';
        ?>
          <a
            href="index.php?categoria=<?= $cat['id'] ?><?= $bairro ? '&bairro='.urlencode($bairro) : '' ?>"
            class="cat-chip<?= $ativo ? ' ativo' : '' ?>"
            role="listitem"
            aria-label="Filtrar por <?= htmlspecialchars($cat['nome']) ?>"
            aria-pressed="<?= $ativo ? 'true' : 'false' ?>"
          >
            <span class="cat-icon" aria-hidden="true"><?= $icone ?></span>
            <span><?= htmlspecialchars($cat['nome']) ?></span>
          </a>
        <?php endforeach; ?>

        <?php if ($categoria_id > 0): ?>
          <a href="index.php" class="cat-chip cat-limpar" aria-label="Limpar filtro de categoria">
            <span class="cat-icon" aria-hidden="true">✕</span>
            <span>Limpar</span>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     LISTA DE PRESTADORES
══════════════════════════════════════════════════════════════ -->
<section class="secao" aria-labelledby="sec-prestadores">
  <div class="container">
    <div class="sec-header">
      <h2 class="sec-label" id="sec-prestadores">
        <?php if ($bairro || $categoria_id || $busca): ?>
          Resultados da busca
        <?php else: ?>
          Disponíveis agora
        <?php endif; ?>
      </h2>
      <?php if (!empty($prestadores)): ?>
        <span class="resultado-count" aria-live="polite">
          <?= count($prestadores) ?> encontrado<?= count($prestadores) !== 1 ? 's' : '' ?>
        </span>
      <?php endif; ?>
    </div>

    <?php if (empty($prestadores)): ?>
      <!-- Estado vazio -->
      <div class="estado-vazio" role="alert">
        <div class="vazio-icon" aria-hidden="true">🔍</div>
        <h3>Nenhum prestador encontrado</h3>
        <p>Tente outro bairro ou categoria. Recife tem muita gente boa por aí!</p>
        <a href="index.php" class="btn btn-ghost" style="margin-top:12px">Ver todos</a>
      </div>

    <?php else: ?>
      <div class="cards-grid" role="list">
        <?php foreach ($prestadores as $p):
          $ini = iniciais($p['nome']);
        ?>
          <article
            class="card card-prestador"
            role="listitem"
            aria-label="Prestador <?= htmlspecialchars($p['nome']) ?>, <?= htmlspecialchars($p['categoria_nome']) ?>"
          >
            <!-- Indicador disponível -->
            <?php if ($p['servicos_ativos'] > 0): ?>
              <div class="disponivel" aria-label="Disponível para atendimento">
                <span class="dot" aria-hidden="true"></span>disponível
              </div>
            <?php endif; ?>

            <!-- Topo do card -->
            <div class="card-top">
              <?php if ($p['foto_url']): ?>
                <img
                  src="<?= htmlspecialchars($p['foto_url']) ?>"
                  alt="Foto de <?= htmlspecialchars($p['nome']) ?>"
                  class="avatar"
                  loading="lazy"
                />
              <?php else: ?>
                <div class="avatar" aria-hidden="true"><?= $ini ?></div>
              <?php endif; ?>
              <div>
                <div class="card-nome"><?= htmlspecialchars($p['nome']) ?></div>
                <div class="card-bairro">
                  <i class="ti ti-map-pin" aria-hidden="true"></i>
                  <?= htmlspecialchars($p['bairro']) ?>
                </div>
              </div>
            </div>

            <!-- Tags -->
            <div class="card-tags">
              <span class="tag"><?= htmlspecialchars($p['categoria_nome']) ?></span>
            </div>

            <!-- Bio -->
            <?php if ($p['bio']): ?>
              <p class="card-desc">
                <?= htmlspecialchars(mb_substr($p['bio'], 0, 90)) ?>
                <?= mb_strlen($p['bio']) > 90 ? '...' : '' ?>
              </p>
            <?php endif; ?>

            <!-- Footer do card -->
            <div class="card-footer">
              <div class="nota" aria-label="Nota <?= number_format($p['nota_media'],1) ?> de 5, <?= $p['total_aval'] ?> avaliações">
                ★ <?= number_format($p['nota_media'], 1) ?>
                <span class="nota-count">(<?= $p['total_aval'] ?>)</span>
              </div>
              <a
                href="perfil.php?id=<?= $p['id'] ?>"
                class="btn btn-verde"
                aria-label="Ver perfil de <?= htmlspecialchars($p['nome']) ?>"
              >
                ver perfil
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div><!-- /.cards-grid -->
    <?php endif; ?>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     BANNER FALE CONOSCO (link para página separada)
══════════════════════════════════════════════════════════════ -->
<section class="secao" aria-label="Fale conosco">
  <div class="container">
    <div class="cta-banner" style="border-left-color:var(--verde-claro)">
      <div class="cta-texto">
        <h2>Ficou com dúvida?</h2>
        <p>Manda mensagem — a gente responde rápido.</p>
      </div>
      <div class="cta-acoes">
        <a href="fale-conosco.php" class="btn btn-primary">
          <i class="ti ti-message" aria-hidden="true"></i>
          Fale Conosco
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CTA — CADASTRO DE PRESTADOR
══════════════════════════════════════════════════════════════ -->
<?php if (!isset($_SESSION['usuario_id'])): ?>
<section class="cta-section" aria-label="Cadastre-se como prestador">
  <div class="container">
    <div class="cta-banner">
      <div class="cta-texto">
        <h2>Você manda brasa no que faz?</h2>
        <p>Crie seu perfil grátis e apareça pra quem precisa de você no bairro.</p>
      </div>
      <div class="cta-acoes">
        <a href="cadastro.php?tipo=prestador" class="btn btn-primary">Quero me cadastrar</a>
        <a href="fale-conosco.php"            class="btn btn-ghost">Saiba mais</a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     FOOTER
══════════════════════════════════════════════════════════════ -->
<footer class="footer" role="contentinfo">
  <div class="footer-text">
    MandaBrasa &mdash; <span>Recife, PE</span>
  </div>
  <div class="footer-text">
    feito com <span>// orgulho</span> nordestino
  </div>
</footer>

<!-- ══════════════════════════════════════════════════════════
     ESTILOS ESPECÍFICOS DA INDEX
══════════════════════════════════════════════════════════════ -->
<style>
/* Acessibilidade: classe utilitária */
.visually-hidden {
  position: absolute; width: 1px; height: 1px;
  padding: 0; margin: -1px; overflow: hidden;
  clip: rect(0,0,0,0); white-space: nowrap; border: 0;
}

/* ── Hero ─────────────────────────────────────────────────── */
.hero {
  padding: 56px 0 40px;
  position: relative;
  overflow: hidden;
}
.hero-grid {
  position: absolute; inset: 0;
  background-image:
    linear-gradient(var(--cinza-borda) 1px, transparent 1px),
    linear-gradient(90deg, var(--cinza-borda) 1px, transparent 1px);
  background-size: 48px 48px;
  opacity: .18;
  pointer-events: none;
}
.hero-inner { display: flex; gap: 40px; align-items: flex-start; }
.hero-left  { flex: 1; max-width: 600px; }
.hero-badge {
  display: inline-block;
  background: var(--verde-bg);
  color: var(--verde-claro);
  font-family: var(--mono);
  font-size: 11px; font-weight: 600;
  padding: 5px 14px;
  border-radius: 4px;
  margin-bottom: 22px;
  border: 1px solid var(--verde-mid);
  letter-spacing: .04em;
}
.hero h1 {
  font-size: clamp(28px, 5vw, 50px);
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -2px;
  margin-bottom: 16px;
  color: var(--branco);
}
.hero h1 em {
  color: var(--amarelo);
  font-style: normal;
  text-decoration: underline;
  text-decoration-color: var(--verde-claro);
  text-underline-offset: 6px;
}
.hero-desc {
  font-size: 15px;
  color: var(--cinza-suave);
  max-width: 420px;
  margin-bottom: 28px;
  line-height: 1.8;
}
.busca-wrap  { max-width: 520px; }
.busca-row   { display: flex; gap: 8px; flex-wrap: wrap; }
.busca-select{ max-width: 150px; flex-shrink: 0; }
.busca-input { flex: 1; min-width: 140px; }
.busca-btn   { flex-shrink: 0; }
.stats-row {
  display: flex;
  gap: 24px;
  margin-top: 24px;
  flex-wrap: wrap;
}
.stat { display: flex; align-items: center; gap: 8px; }
.stat-num {
  font-family: var(--mono);
  font-size: 16px; font-weight: 600;
  color: var(--amarelo);
}
.stat-label { font-size: 12px; color: var(--cinza-suave); }
.stat-sep {
  width: 1px; height: 22px;
  background: var(--cinza-borda);
  align-self: center;
}

/* ── Seções ───────────────────────────────────────────────── */
.secao { padding: 32px 0 12px; }

/* ── Categorias ───────────────────────────────────────────── */
.cat-chip {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 14px 8px;
  border-radius: var(--radius);
  border: 1px solid var(--cinza-borda);
  background: var(--cinza-card);
  cursor: pointer;
  transition: all .18s;
  text-align: center;
  text-decoration: none;
  color: var(--cinza-suave);
  font-size: 11px;
  font-weight: 500;
}
.cat-chip:hover,
.cat-chip.ativo {
  border-color: var(--amarelo);
  background: var(--amarelo-pale);
  color: var(--amarelo);
}
.cat-icon { font-size: 22px; }
.cat-limpar { border-color: var(--erro); color: var(--erro); }
.cat-limpar:hover { background: var(--erro-bg); border-color: var(--erro); color: var(--erro); }

/* ── Cards de prestador ───────────────────────────────────── */
.card-prestador { cursor: default; }
.card-top {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}
.card-nome {
  font-weight: 700;
  font-size: 14px;
  color: var(--branco);
  line-height: 1.2;
}
.card-bairro {
  font-family: var(--mono);
  font-size: 11px;
  color: var(--cinza-suave);
  margin-top: 3px;
  display: flex;
  align-items: center;
  gap: 3px;
}
.card-tags { display: flex; gap: 5px; flex-wrap: wrap; margin-bottom: 10px; }
.card-desc {
  font-size: 12px;
  color: var(--cinza-suave);
  line-height: 1.6;
  margin-bottom: 14px;
}
.card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.resultado-count {
  font-family: var(--mono);
  font-size: 11px;
  color: var(--cinza-suave);
}

/* ── Estado vazio ─────────────────────────────────────────── */
.estado-vazio {
  text-align: center;
  padding: 60px 20px;
  color: var(--cinza-suave);
}
.vazio-icon { font-size: 48px; margin-bottom: 16px; }
.estado-vazio h3 { font-size: 18px; color: var(--branco); margin-bottom: 8px; }

/* ── Fale Conosco ─────────────────────────────────────────── */
.fale-secao { padding-bottom: 40px; }
.fale-box {
  background: var(--cinza-card);
  border: 1px solid var(--cinza-borda);
  border-radius: var(--radius);
  padding: 36px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 48px;
  align-items: start;
}
.fale-titulo {
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.5px;
  margin-bottom: 10px;
  line-height: 1.25;
}
.fale-desc {
  font-size: 13px;
  color: var(--cinza-suave);
  line-height: 1.7;
  margin-bottom: 24px;
}
.fale-contatos { list-style: none; display: flex; flex-direction: column; gap: 10px; }
.fale-item {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  color: var(--cinza-suave);
}
.fale-item i { color: var(--amarelo); font-size: 16px; flex-shrink: 0; }
.fale-item a { color: var(--cinza-suave); }
.fale-item a:hover { color: var(--amarelo); }

/* ── CTA Banner ───────────────────────────────────────────── */
.cta-section { padding: 12px 0 32px; }
.cta-banner {
  background: var(--cinza-card);
  border: 1px solid var(--cinza-borda);
  border-radius: var(--radius);
  border-left: 3px solid var(--amarelo);
  padding: 28px 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
}
.cta-texto h2 {
  font-size: 18px;
  font-weight: 700;
  letter-spacing: -0.3px;
  margin-bottom: 4px;
}
.cta-texto p { font-size: 13px; color: var(--cinza-suave); }
.cta-acoes   { display: flex; gap: 10px; flex-wrap: wrap; }

/* ── Responsivo ───────────────────────────────────────────── */
@media (max-width: 768px) {
  .hero { padding: 36px 0 28px; }
  .hero-inner { flex-direction: column; }
  .busca-row { flex-direction: column; }
  .busca-select { max-width: 100%; }
  .stats-row { gap: 14px; }
  .stat-sep  { display: none; }
  .fale-box  { grid-template-columns: 1fr; gap: 28px; padding: 20px; }
  .cta-banner { flex-direction: column; align-items: flex-start; }
}
</style>

<!-- ══════════════════════════════════════════════════════════
     JAVASCRIPT
══════════════════════════════════════════════════════════════ -->
<script>
// ── Menu mobile ─────────────────────────────────────────────
const toggle  = document.getElementById('navToggle');
const navMob  = document.getElementById('navMobile');

toggle.addEventListener('click', () => {
  const aberto = navMob.classList.toggle('aberto');
  toggle.setAttribute('aria-expanded', aberto);
  toggle.setAttribute('aria-label', aberto ? 'Fechar menu' : 'Abrir menu');
});

// Fechar menu ao clicar fora
document.addEventListener('click', e => {
  if (!toggle.contains(e.target) && !navMob.contains(e.target)) {
    navMob.classList.remove('aberto');
    toggle.setAttribute('aria-expanded', 'false');
  }
});

// ── Validação do formulário de contato ───────────────────────
const faleForm = document.querySelector('.fale-form');
if (faleForm) {
  faleForm.addEventListener('submit', function(e) {
    const nome  = this.nome.value.trim();
    const email = this.email.value.trim();
    const msg   = this.mensagem.value.trim();
    const erros = [];

    if (nome.length < 2)   erros.push('Informe seu nome.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) erros.push('E-mail inválido.');
    if (msg.length < 10)   erros.push('A mensagem precisa ter pelo menos 10 caracteres.');

    if (erros.length > 0) {
      e.preventDefault();
      let caixa = document.querySelector('.alerta-form');
      if (!caixa) {
        caixa = document.createElement('div');
        caixa.className = 'alerta alerta-erro alerta-form';
        caixa.setAttribute('role', 'alert');
        faleForm.prepend(caixa);
      }
      caixa.innerHTML = erros.map(er => `<div>✕ ${er}</div>`).join('');
    }
  });
}

// ── Categoria ativa na URL ───────────────────────────────────
const params = new URLSearchParams(window.location.search);
const catId  = params.get('categoria');
if (catId) {
  document.querySelectorAll('.cat-chip').forEach(chip => {
    const href = chip.getAttribute('href') || '';
    if (href.includes(`categoria=${catId}`)) {
      chip.classList.add('ativo');
      chip.setAttribute('aria-pressed', 'true');
    }
  });
}
</script>

</body>
</html>
