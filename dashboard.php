<?php
// ============================================================
// MandaBrasa — dashboard.php
// Painel do usuário (prestador ou contratante) — carrega React
// ============================================================
session_start();

// Protege a rota — redireciona se não estiver logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php?next=dashboard');
    exit;
}

require_once 'config/db.php';

$usuario_id   = (int)$_SESSION['usuario_id'];
$usuario_nome = htmlspecialchars($_SESSION['usuario_nome']);
$usuario_tipo = $_SESSION['usuario_tipo']; // 'prestador' ou 'contratante'

// ── Busca dados completos do usuário ────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT u.id, u.nome, u.email, u.telefone, u.tipo, u.criado_em
        FROM usuarios u
        WHERE u.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $usuario = [];
}

// ── Dados extras do prestador ────────────────────────────────
$prestador = null;
$servicos  = [];
$avaliacoes = [];

if ($usuario_tipo === 'prestador') {
    try {
        // Perfil do prestador
        $stmt = $pdo->prepare("
            SELECT p.*, c.nome AS categoria_nome
            FROM prestadores p
            LEFT JOIN servicos sv ON sv.prestador_id = p.id
            LEFT JOIN categorias c ON c.id = sv.categoria_id
            WHERE p.usuario_id = :uid
            LIMIT 1
        ");
        $stmt->execute([':uid' => $usuario_id]);
        $prestador = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($prestador) {
            // Serviços do prestador
            $stmt = $pdo->prepare("
                SELECT sv.*, c.nome AS categoria_nome, c.icone
                FROM servicos sv
                INNER JOIN categorias c ON c.id = sv.categoria_id
                WHERE sv.prestador_id = :pid
                ORDER BY sv.criado_em DESC
            ");
            $stmt->execute([':pid' => $prestador['id']]);
            $servicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Avaliações recebidas
            $stmt = $pdo->prepare("
                SELECT a.nota, a.comentario, a.criado_em, u.nome AS contratante_nome
                FROM avaliacoes a
                INNER JOIN contratantes ct ON ct.id = a.contratante_id
                INNER JOIN usuarios u ON u.id = ct.usuario_id
                WHERE a.prestador_id = :pid
                ORDER BY a.criado_em DESC
                LIMIT 10
            ");
            $stmt->execute([':pid' => $prestador['id']]);
            $avaliacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

    } catch (PDOException $e) {
        $prestador = null;
    }
}

// ── Dados extras do contratante ──────────────────────────────
$contratante      = null;
$prestadores_feed = [];

if ($usuario_tipo === 'contratante') {
    try {
        $stmt = $pdo->prepare("SELECT * FROM contratantes WHERE usuario_id = :uid LIMIT 1");
        $stmt->execute([':uid' => $usuario_id]);
        $contratante = $stmt->fetch(PDO::FETCH_ASSOC);

        // Feed de prestadores disponíveis no mesmo bairro
        $stmt = $pdo->prepare("
            SELECT p.id, p.bairro, p.bio, p.nota_media,
                   u.nome, u.telefone,
                   c.nome AS categoria_nome,
                   (SELECT COUNT(*) FROM avaliacoes a WHERE a.prestador_id = p.id) AS total_aval
            FROM prestadores p
            INNER JOIN usuarios u ON u.id = p.usuario_id
            INNER JOIN servicos sv ON sv.prestador_id = p.id
            INNER JOIN categorias c ON c.id = sv.categoria_id
            WHERE p.ativo = 1 AND sv.disponivel = 1
            GROUP BY p.id
            ORDER BY p.nota_media DESC
            LIMIT 8
        ");
        $stmt->execute();
        $prestadores_feed = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $contratante = null;
    }
}

// ── Mensagem de boas-vindas (após cadastro) ──────────────────
$novo_cadastro = isset($_GET['novo']) && $_GET['novo'] === '1';

// ── Serializa dados para o React via JSON ────────────────────
$dados_react = json_encode([
    'usuario'          => $usuario,
    'tipo'             => $usuario_tipo,
    'prestador'        => $prestador,
    'servicos'         => $servicos,
    'avaliacoes'       => $avaliacoes,
    'contratante'      => $contratante,
    'prestadores_feed' => $prestadores_feed,
    'novo_cadastro'    => $novo_cadastro,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard — MandaBrasa</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
  <style>
    /* ── Loading state antes do React montar ──────────────── */
    #root:empty::after {
      content: 'Carregando...';
      display: flex;
      align-items: center;
      justify-content: center;
      height: 60vh;
      color: var(--cinza-suave);
      font-family: var(--mono);
      font-size: 13px;
      letter-spacing: .05em;
    }
  </style>
</head>
<body>

<!-- ── Navbar (PHP, fora do React) ──────────────────────────── -->
<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php" aria-label="MandaBrasa — Página inicial">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
      <span class="logo-tag" aria-hidden="true">dashboard</span>
    </a>
    <div class="nav-links">
      <span style="font-family:var(--mono);font-size:12px;color:var(--cinza-suave)">
        Olá, <strong style="color:var(--branco)"><?= $usuario_nome ?></strong>
      </span>
      <a href="index.php"        class="btn btn-ghost">Ver vitrine</a>
      <a href="relatorio.php"    class="btn btn-ghost">
        <i class="ti ti-chart-bar" aria-hidden="true"></i> Relatório
      </a>
      <a href="nota-compras.php" class="btn btn-ghost">
        <i class="ti ti-receipt" aria-hidden="true"></i> Nota de Compras
      </a>
      <a href="logout.php" class="btn btn-logout">
        <i class="ti ti-logout" aria-hidden="true"></i> Sair
      </a>
    </div>
    <button class="nav-toggle" id="navToggle" aria-label="Abrir menu" aria-expanded="false">
      <i class="ti ti-menu-2" aria-hidden="true"></i>
    </button>
  </div>
  <div class="nav-mobile" id="navMobile">
    <a href="index.php"        class="btn btn-ghost">Ver vitrine</a>
    <a href="relatorio.php"    class="btn btn-ghost">Relatório</a>
    <a href="nota-compras.php" class="btn btn-ghost">Nota de Compras</a>
    <a href="logout.php"       class="btn btn-logout">Sair</a>
  </div>
</nav>

<!-- ── Mount point do React ─────────────────────────────────── -->
<div id="root"></div>

<!-- ── Dados do PHP → React ─────────────────────────────────── -->
<script>
  window.MANDABRASA = <?= $dados_react ?>;
</script>

<!-- ── React via CDN (Babel para JSX no browser) ────────────── -->
<script src="https://unpkg.com/react@18/umd/react.development.js" crossorigin></script>
<script src="https://unpkg.com/react-dom@18/umd/react-dom.development.js" crossorigin></script>
<script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
<script src="dashboard.jsx" type="text/babel"></script>

<script>
// Menu mobile
const toggle = document.getElementById('navToggle');
const navMob = document.getElementById('navMobile');
toggle.addEventListener('click', () => {
  const ab = navMob.classList.toggle('aberto');
  toggle.setAttribute('aria-expanded', ab);
});
</script>

</body>
</html>
