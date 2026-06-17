<?php
// ============================================================
// MandaBrasa — relatorio.php
// Relatório com classe RelatorioParidade + design MandaBrasa
// ============================================================
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php?next=relatorio');
    exit;
}
require_once 'config/db.php';

$usuario_nome = $_SESSION['usuario_nome'];
$usuario_tipo = $_SESSION['usuario_tipo'];
$usuario_id   = (int)$_SESSION['usuario_id'];
$data_geracao = date('d/m/Y \à\s H:i');
$periodo      = in_array($_GET['periodo'] ?? '', ['7','15','30','90','365'])
                ? $_GET['periodo'] : '30';
$data_inicio  = date('Y-m-d', strtotime("-{$periodo} days"));

// ============================================================
// CLASSE RelatorioParidade
// Renderiza qualquer array de dados com lógica zebra e design
// MandaBrasa, além de suportar diferentes tipos de relatório.
// ============================================================
class RelatorioParidade {

    private array  $dados;
    private string $titulo;
    private string $tipo;   // 'prestadores' | 'servicos' | 'avaliacoes' | 'bairros' | 'compras'

    public function __construct(array $dados, string $titulo = 'Relatório Geral', string $tipo = 'generico') {
        $this->dados  = $dados;
        $this->titulo = $titulo;
        $this->tipo   = $tipo;
    }

    // ── Retorna as colunas de cada tipo de relatório ─────────
    private function colunas(): array {
        return match($this->tipo) {
            'prestadores' => ['#', 'Nome',      'Categoria',  'Bairro',    'Nota',     'Avaliações', 'Serviços'],
            'servicos'    => ['#', 'Serviço',   'Categoria',  'Prestador', 'Preço',    'Status',     'Cadastro'],
            'avaliacoes'  => ['#', 'Contratante','Prestador', 'Bairro',    'Nota',     'Comentário', 'Data'],
            'bairros'     => ['#', 'Bairro',    'Prestadores','Serviços',  'Nota Média','',          ''],
            default       => ['#', 'ID',        'Descrição',  'Valor',     'Paridade', '',           ''],
        };
    }

    // ── Renderiza uma linha conforme o tipo ──────────────────
    private function renderizarLinha(array $item, int $index): string {
        $par   = ($index % 2 === 0);
        $classe = $par ? 'linha-par' : 'linha-impar';
        $badge  = $par
            ? '<span class="badge-par">Par</span>'
            : '<span class="badge-impar">Ímpar</span>';

        $cells = match($this->tipo) {
            'prestadores' => [
                $index + 1,
                '<strong>' . htmlspecialchars($item['nome'] ?? '') . '</strong>',
                '<span class="tag-rel">' . htmlspecialchars($item['categoria'] ?? '—') . '</span>',
                htmlspecialchars($item['bairro'] ?? ''),
                '<span class="col-nota">' . number_format((float)($item['nota_media'] ?? 0), 1) . ' ★</span>',
                $item['total_aval'] ?? 0,
                $item['servicos_ativos'] ?? 0,
            ],
            'servicos' => [
                $index + 1,
                '<strong>' . htmlspecialchars($item['titulo'] ?? '') . '</strong>',
                '<span class="tag-rel">' . htmlspecialchars($item['categoria_nome'] ?? '') . '</span>',
                htmlspecialchars($item['prestador_nome'] ?? ''),
                $item['preco_estimado'] ? 'R$ ' . number_format((float)$item['preco_estimado'], 2, ',', '.') : '—',
                $item['disponivel'] ? '<span class="badge-on">disponível</span>' : '<span class="badge-off">indisponível</span>',
                date('d/m/Y', strtotime($item['criado_em'] ?? 'now')),
            ],
            'avaliacoes' => [
                $index + 1,
                htmlspecialchars($item['contratante_nome'] ?? ''),
                '<strong>' . htmlspecialchars($item['prestador_nome'] ?? '') . '</strong>',
                htmlspecialchars($item['bairro'] ?? ''),
                '<span class="col-nota">' . str_repeat('★', (int)($item['nota'] ?? 0)) . '</span>',
                $item['comentario'] ? '"' . htmlspecialchars(mb_substr($item['comentario'], 0, 60)) . '..."' : '—',
                date('d/m/Y', strtotime($item['criado_em'] ?? 'now')),
            ],
            'bairros' => [
                $index + 1,
                '<strong>' . htmlspecialchars($item['bairro'] ?? '') . '</strong>',
                $item['total_prestadores'] ?? 0,
                $item['total_servicos'] ?? 0,
                '<span class="col-nota">' . number_format((float)($item['nota_media'] ?? 0), 1) . '</span>',
                $badge, '',
            ],
            default => [
                $index + 1,
                $item['id'] ?? '—',
                htmlspecialchars($item['descricao'] ?? ''),
                'R$ ' . number_format((float)($item['valor'] ?? 0), 2, ',', '.'),
                $badge, '', '',
            ],
        };

        $html  = "<tr class=\"{$classe}\">";
        foreach ($cells as $cell) {
            $html .= "<td>{$cell}</td>";
        }
        $html .= '</tr>';
        return $html;
    }

    // ── Método principal ─────────────────────────────────────
    public function renderizar(): string {
        if (empty($this->dados)) {
            return '<div class="rel-vazio">Nenhum dado disponível para este período.</div>';
        }

        $colunas = array_filter($this->colunas());
        $totalLinhas = count($this->dados);
        $pares   = count(array_filter($this->dados, fn($_, $i) => $i % 2 === 0, ARRAY_FILTER_USE_BOTH));
        $impares = $totalLinhas - $pares;

        // Cabeçalho da tabela
        $html  = "<div class=\"rel-tabela-wrap\">";
        $html .= "<div class=\"rel-tabela-meta\">";
        $html .= "<span class=\"rel-tabela-titulo\">{$this->titulo}</span>";
        $html .= "<span class=\"rel-tabela-contagem\">{$totalLinhas} registros";
        $html .= " &nbsp;·&nbsp; <span class=\"col-par\">{$pares} pares</span>";
        $html .= " &nbsp;·&nbsp; <span class=\"col-impar\">{$impares} ímpares</span></span>";
        $html .= "</div>";

        $html .= "<table class=\"rel-table\" aria-label=\"{$this->titulo}\">";
        $html .= "<thead><tr>";
        foreach ($colunas as $col) {
            $html .= "<th>{$col}</th>";
        }
        $html .= "</tr></thead><tbody>";

        foreach ($this->dados as $i => $item) {
            $html .= $this->renderizarLinha($item, $i);
        }

        $html .= "</tbody></table>";

        // Rodapé da tabela com legenda de paridade
        $html .= "<div class=\"rel-tabela-rodape\">";
        $html .= "<span class=\"legenda-par\">■ Linha par</span>";
        $html .= "<span class=\"legenda-impar\">■ Linha ímpar</span>";
        $html .= "<span class=\"legenda-info\">Lógica: <code>\$index % 2 === 0</code> → par</span>";
        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }
}

// ============================================================
// BUSCA OS DADOS DO BANCO
// ============================================================
try {

    // KPIs
    $totais = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM usuarios)                          AS total_usuarios,
            (SELECT COUNT(*) FROM usuarios WHERE tipo='prestador')   AS total_prestadores,
            (SELECT COUNT(*) FROM usuarios WHERE tipo='contratante') AS total_contratantes,
            (SELECT COUNT(*) FROM prestadores WHERE ativo=1)         AS prestadores_ativos,
            (SELECT COUNT(*) FROM servicos WHERE disponivel=1)       AS servicos_ativos,
            (SELECT COUNT(*) FROM avaliacoes)                        AS total_avaliacoes,
            (SELECT ROUND(AVG(nota),1) FROM avaliacoes)              AS nota_media_geral,
            (SELECT COUNT(DISTINCT bairro) FROM prestadores)         AS total_bairros
    ")->fetch(PDO::FETCH_ASSOC);

    // Dados para RelatorioParidade: Prestadores
    $stmt = $pdo->prepare("
        SELECT u.nome, p.bairro, p.nota_media,
               c.nome AS categoria,
               (SELECT COUNT(*) FROM avaliacoes a WHERE a.prestador_id = p.id) AS total_aval,
               (SELECT COUNT(*) FROM servicos sv WHERE sv.prestador_id = p.id AND sv.disponivel=1) AS servicos_ativos
        FROM prestadores p
        INNER JOIN usuarios u ON u.id = p.usuario_id
        LEFT JOIN servicos sv2 ON sv2.prestador_id = p.id
        LEFT JOIN categorias c ON c.id = sv2.categoria_id
        WHERE p.ativo = 1
        GROUP BY p.id ORDER BY p.nota_media DESC LIMIT 20
    ");
    $stmt->execute();
    $dados_prestadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Dados para RelatorioParidade: Serviços
    $stmt = $pdo->prepare("
        SELECT sv.titulo, sv.preco_estimado, sv.disponivel, sv.criado_em,
               c.nome AS categoria_nome, u.nome AS prestador_nome
        FROM servicos sv
        INNER JOIN categorias c ON c.id = sv.categoria_id
        INNER JOIN prestadores p ON p.id = sv.prestador_id
        INNER JOIN usuarios u ON u.id = p.usuario_id
        ORDER BY sv.criado_em DESC LIMIT 20
    ");
    $stmt->execute();
    $dados_servicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Dados para RelatorioParidade: Avaliações
    $stmt = $pdo->prepare("
        SELECT a.nota, a.comentario, a.criado_em,
               u_p.nome AS prestador_nome,
               u_c.nome AS contratante_nome,
               p.bairro
        FROM avaliacoes a
        INNER JOIN prestadores p   ON p.id  = a.prestador_id
        INNER JOIN contratantes ct ON ct.id = a.contratante_id
        INNER JOIN usuarios u_p    ON u_p.id = p.usuario_id
        INNER JOIN usuarios u_c    ON u_c.id = ct.usuario_id
        WHERE DATE(a.criado_em) >= :data_inicio
        ORDER BY a.criado_em DESC LIMIT 20
    ");
    $stmt->execute([':data_inicio' => $data_inicio]);
    $dados_avaliacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Dados para RelatorioParidade: Bairros
    $dados_bairros = $pdo->query("
        SELECT p.bairro,
               COUNT(DISTINCT p.id)  AS total_prestadores,
               COUNT(sv.id)          AS total_servicos,
               ROUND(AVG(p.nota_media),1) AS nota_media
        FROM prestadores p
        LEFT JOIN servicos sv ON sv.prestador_id = p.id
        GROUP BY p.bairro
        ORDER BY total_prestadores DESC LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $totais = [];
    $dados_prestadores = $dados_servicos = $dados_avaliacoes = $dados_bairros = [];
}

// ── Instancia os relatórios ───────────────────────────────────
$relPrestadores = new RelatorioParidade($dados_prestadores, 'Prestadores Cadastrados',    'prestadores');
$relServicos    = new RelatorioParidade($dados_servicos,    'Serviços Cadastrados',        'servicos');
$relAvaliacoes  = new RelatorioParidade($dados_avaliacoes,  "Avaliações — últimos {$periodo} dias", 'avaliacoes');
$relBairros     = new RelatorioParidade($dados_bairros,     'Distribuição por Bairro',     'bairros');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Relatório — MandaBrasa</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
  <style>
    /* ── Toolbar (some no print) ──────────────────────────── */
    .rel-toolbar{
      background:var(--cinza-escuro);border-bottom:1px solid var(--cinza-borda);
      padding:12px var(--padding-page);display:flex;align-items:center;
      justify-content:space-between;flex-wrap:wrap;gap:10px;
      position:sticky;top:60px;z-index:50;
    }
    .rel-toolbar-esq{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
    .rel-titulo-barra{font-family:var(--mono);font-size:12px;color:var(--verde-claro)}
    .rel-titulo-barra::before{content:'// ';color:var(--cinza-borda)}
    .periodo-select{
      font-family:var(--mono);font-size:12px;padding:6px 12px;
      border-radius:var(--radius-sm);border:1px solid var(--cinza-borda);
      background:var(--cinza-card);color:var(--branco);cursor:pointer;
    }
    .btn-imprimir{
      display:inline-flex;align-items:center;gap:8px;
      padding:8px 20px;border-radius:var(--radius-pill);border:none;
      background:var(--amarelo);color:var(--preto);
      font-family:var(--sans);font-size:13px;font-weight:700;cursor:pointer;transition:all .18s;
    }
    .btn-imprimir:hover{background:var(--amarelo-claro)}

    /* ── Área do documento ────────────────────────────────── */
    .rel-area{max-width:960px;margin:32px auto 48px;padding:0 var(--padding-page)}

    /* Cabeçalho */
    .rel-cabecalho{
      display:flex;align-items:flex-start;justify-content:space-between;
      padding-bottom:20px;border-bottom:2px solid var(--amarelo);
      margin-bottom:32px;flex-wrap:wrap;gap:12px;
    }
    .rel-logo{display:flex;align-items:center;gap:10px}
    .rel-logo-mark{width:38px;height:38px;border-radius:7px;background:var(--amarelo);display:flex;align-items:center;justify-content:center;font-size:22px}
    .rel-logo-texto{font-size:22px;font-weight:700;letter-spacing:-0.5px}
    .rel-logo-texto span{color:var(--amarelo)}
    .rel-sub-logo{font-family:var(--mono);font-size:10px;color:var(--cinza-suave);margin-top:3px}
    .rel-meta{text-align:right}
    .rel-meta-titulo{font-family:var(--mono);font-size:13px;font-weight:600;color:var(--verde-claro);margin-bottom:5px}
    .rel-meta-info{font-family:var(--mono);font-size:11px;color:var(--cinza-suave);line-height:1.8}

    /* KPI grid */
    .kpi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-bottom:36px}
    .kpi-card{background:var(--cinza-card);border:1px solid var(--cinza-borda);border-radius:var(--radius);padding:16px;border-top:2px solid var(--cinza-borda)}
    .kpi-card.am{border-top-color:var(--amarelo)}
    .kpi-card.vd{border-top-color:var(--verde-claro)}
    .kpi-lbl{font-family:var(--mono);font-size:10px;color:var(--cinza-suave);margin-bottom:6px}
    .kpi-val{font-family:var(--mono);font-size:26px;font-weight:700;color:var(--branco);line-height:1}
    .kpi-val.am{color:var(--amarelo)}
    .kpi-val.vd{color:var(--verde-claro)}
    .kpi-sub{font-size:11px;color:var(--cinza-suave);margin-top:4px}

    /* Seções */
    .rel-secao{margin-bottom:40px}
    .rel-secao-titulo{
      font-family:var(--mono);font-size:11px;font-weight:600;
      color:var(--verde-claro);letter-spacing:.1em;text-transform:uppercase;
      margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--cinza-borda);
    }
    .rel-secao-titulo::before{content:'// ';color:var(--cinza-borda)}

    /* ── Tabela com paridade ──────────────────────────────── */
    .rel-tabela-wrap{border-radius:var(--radius);overflow:hidden;border:1px solid var(--cinza-borda)}
    .rel-tabela-meta{
      display:flex;align-items:center;justify-content:space-between;
      padding:10px 14px;background:var(--cinza-escuro);flex-wrap:wrap;gap:6px;
    }
    .rel-tabela-titulo{font-family:var(--mono);font-size:11px;font-weight:600;color:var(--branco)}
    .rel-tabela-contagem{font-family:var(--mono);font-size:10px;color:var(--cinza-suave)}
    .col-par{color:var(--amarelo)}
    .col-impar{color:var(--verde-claro)}

    .rel-table{width:100%;border-collapse:collapse;font-size:12px}
    .rel-table th{
      font-family:var(--mono);font-size:10px;font-weight:600;color:var(--verde-claro);
      text-align:left;padding:9px 12px;background:var(--cinza-card);
      border-bottom:1px solid var(--cinza-borda);letter-spacing:.05em;white-space:nowrap;
    }
    /* ── LÓGICA DE PARIDADE (zebra) ── */
    .rel-table .linha-par  { background: #141414; }   /* índice par  → fundo escuro  */
    .rel-table .linha-impar{ background: #1E1E1E; }   /* índice ímpar → fundo levemente mais claro */
    .rel-table td{padding:9px 12px;border-bottom:1px solid var(--cinza-borda);color:var(--branco);vertical-align:middle}
    .rel-table tr:last-child td{border-bottom:none}

    /* Badges e tags inline */
    .tag-rel{font-family:var(--mono);font-size:10px;background:var(--verde-bg);color:var(--verde-claro);padding:2px 7px;border-radius:4px;border:1px solid var(--verde-mid)}
    .col-nota{color:var(--amarelo);font-family:var(--mono);font-weight:600}
    .badge-on {font-family:var(--mono);font-size:9px;background:var(--verde-bg);color:var(--verde-claro);padding:2px 7px;border-radius:4px;border:1px solid var(--verde-mid)}
    .badge-off{font-family:var(--mono);font-size:9px;background:#1A1010;color:#888;padding:2px 7px;border-radius:4px;border:1px solid #333}
    .badge-par  {font-family:var(--mono);font-size:9px;background:var(--amarelo-pale);color:var(--amarelo);padding:2px 7px;border-radius:4px;border:1px solid var(--amarelo)}
    .badge-impar{font-family:var(--mono);font-size:9px;background:var(--verde-bg);color:var(--verde-claro);padding:2px 7px;border-radius:4px;border:1px solid var(--verde-mid)}

    /* Rodapé da tabela */
    .rel-tabela-rodape{
      display:flex;align-items:center;gap:16px;padding:8px 14px;
      background:var(--cinza-escuro);border-top:1px solid var(--cinza-borda);flex-wrap:wrap;
    }
    .legenda-par  {font-family:var(--mono);font-size:10px;color:var(--amarelo)}
    .legenda-impar{font-family:var(--mono);font-size:10px;color:var(--verde-claro)}
    .legenda-info {font-family:var(--mono);font-size:10px;color:var(--cinza-suave);margin-left:auto}
    .legenda-info code{color:var(--verde-claro)}

    /* Estado vazio */
    .rel-vazio{padding:32px;text-align:center;color:var(--cinza-suave);font-size:13px;background:var(--cinza-card);border-radius:var(--radius);border:1px solid var(--cinza-borda)}

    /* Rodapé do documento */
    .rel-rodape{
      margin-top:40px;padding-top:16px;border-top:1px solid var(--cinza-borda);
      display:flex;justify-content:space-between;align-items:center;
      font-family:var(--mono);font-size:10px;color:var(--cinza-suave);flex-wrap:wrap;gap:8px;
    }

    /* ── @media print ─────────────────────────────────────── */
    @media print {
      .navbar,.rel-toolbar,.nav-mobile{display:none !important}
      body,html{background:#fff !important;color:#111 !important;font-size:11px}
      .rel-area{margin:0;padding:16px;max-width:100%}
      :root{
        --cinza-card:#f7f7f7;--cinza-escuro:#eee;--cinza-borda:#ccc;
        --cinza-suave:#555;--branco:#111;--amarelo:#997700;
        --verde-claro:#1A5C32;--verde-mid:#2A7A44;--verde-bg:#e8f5ee;
        --verde:#1A4A2E;--preto:#fff;--amarelo-pale:#fffbe6;
      }
      .rel-table .linha-par  {background:#f7f7f7}
      .rel-table .linha-impar{background:#ffffff}
      .rel-secao{page-break-inside:avoid}
      .rel-tabela-wrap{page-break-inside:avoid}
      .nova-pagina{page-break-before:always}
      .rel-table tr{page-break-inside:avoid}
      a::after{content:none !important}
      .rel-cabecalho{border-bottom:2px solid #111}
      .kpi-card{border:1px solid #ccc}
      .tag-rel{border:1px solid #aaa;color:#1A5C32;background:#e8f5ee}
      .badge-par{color:#997700;background:#fffbe6;border:1px solid #ccc}
      .badge-impar{color:#1A5C32;background:#e8f5ee;border:1px solid #aaa}
      .rel-tabela-meta,.rel-tabela-rodape{background:#eee;border-color:#ccc}
    }
  </style>
</head>
<body>

<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
      <span class="logo-tag" aria-hidden="true">relatório</span>
    </a>
    <div class="nav-links">
      <a href="dashboard.php" class="btn btn-ghost">Dashboard</a>
      <a href="nota-compras.php" class="btn btn-ghost">
        <i class="ti ti-receipt" aria-hidden="true"></i> Nota de Compras
      </a>
      <a href="logout.php" class="btn btn-logout">
        <i class="ti ti-logout" aria-hidden="true"></i> Sair
      </a>
    </div>
  </div>
</nav>

<!-- Toolbar -->
<div class="rel-toolbar">
  <div class="rel-toolbar-esq">
    <span class="rel-titulo-barra">Relatório da plataforma</span>
    <form method="GET" action="relatorio.php" style="display:inline">
      <label for="periodo" style="position:absolute;width:1px;height:1px;overflow:hidden">Período</label>
      <select name="periodo" id="periodo" class="periodo-select" onchange="this.form.submit()">
        <option value="7"   <?= $periodo==='7'   ?'selected':'' ?>>Últimos 7 dias</option>
        <option value="15"  <?= $periodo==='15'  ?'selected':'' ?>>Últimos 15 dias</option>
        <option value="30"  <?= $periodo==='30'  ?'selected':'' ?>>Últimos 30 dias</option>
        <option value="90"  <?= $periodo==='90'  ?'selected':'' ?>>Últimos 3 meses</option>
        <option value="365" <?= $periodo==='365' ?'selected':'' ?>>Último ano</option>
      </select>
    </form>
  </div>
  <button class="btn-imprimir" onclick="window.print()" aria-label="Imprimir ou salvar como PDF">
    <i class="ti ti-printer" aria-hidden="true"></i> Imprimir / Salvar PDF
  </button>
</div>

<!-- Documento -->
<div class="rel-area" id="relatorio" role="main">

  <!-- Cabeçalho -->
  <div class="rel-cabecalho">
    <div class="rel-logo">
      <div class="rel-logo-mark" aria-hidden="true">🔥</div>
      <div>
        <div class="rel-logo-texto">Manda<span>Brasa</span></div>
        <div class="rel-sub-logo">Plataforma de serviços autônomos — Recife, PE</div>
      </div>
    </div>
    <div class="rel-meta">
      <div class="rel-meta-titulo">Relatório Geral da Plataforma</div>
      <div class="rel-meta-info">
        Período: últimos <?= $periodo ?> dias<br/>
        Gerado em: <?= $data_geracao ?><br/>
        Por: <?= htmlspecialchars($usuario_nome) ?><br/>
        <span style="color:var(--verde-claro)">Lógica de paridade ativa</span>
      </div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="kpi-grid" aria-label="Indicadores gerais">
    <div class="kpi-card am"><div class="kpi-lbl">Usuários</div><div class="kpi-val am"><?= $totais['total_usuarios'] ?? 0 ?></div></div>
    <div class="kpi-card vd"><div class="kpi-lbl">Prestadores ativos</div><div class="kpi-val vd"><?= $totais['prestadores_ativos'] ?? 0 ?></div></div>
    <div class="kpi-card"><div class="kpi-lbl">Contratantes</div><div class="kpi-val"><?= $totais['total_contratantes'] ?? 0 ?></div></div>
    <div class="kpi-card"><div class="kpi-lbl">Serviços ativos</div><div class="kpi-val"><?= $totais['servicos_ativos'] ?? 0 ?></div></div>
    <div class="kpi-card am"><div class="kpi-lbl">Nota média geral</div><div class="kpi-val am"><?= number_format($totais['nota_media_geral'] ?? 0,1) ?></div></div>
    <div class="kpi-card vd"><div class="kpi-lbl">Avaliações</div><div class="kpi-val vd"><?= $totais['total_avaliacoes'] ?? 0 ?></div></div>
  </div>

  <!-- Tabela 1: Prestadores -->
  <div class="rel-secao" aria-labelledby="sec-prest">
    <div class="rel-secao-titulo" id="sec-prest">Prestadores — lógica de paridade por índice</div>
    <?= $relPrestadores->renderizar() ?>
  </div>

  <!-- Tabela 2: Serviços -->
  <div class="rel-secao nova-pagina" aria-labelledby="sec-serv">
    <div class="rel-secao-titulo" id="sec-serv">Serviços Cadastrados</div>
    <?= $relServicos->renderizar() ?>
  </div>

  <!-- Tabela 3: Avaliações -->
  <div class="rel-secao nova-pagina" aria-labelledby="sec-aval">
    <div class="rel-secao-titulo" id="sec-aval">Avaliações — últimos <?= $periodo ?> dias</div>
    <?= $relAvaliacoes->renderizar() ?>
  </div>

  <!-- Tabela 4: Bairros -->
  <div class="rel-secao" aria-labelledby="sec-bairro">
    <div class="rel-secao-titulo" id="sec-bairro">Distribuição por Bairro</div>
    <?= $relBairros->renderizar() ?>
  </div>

  <!-- Rodapé -->
  <div class="rel-rodape" role="contentinfo">
    <span>MandaBrasa — Recife, PE</span>
    <span>Gerado em <?= $data_geracao ?> · Período: <?= $periodo ?> dias</span>
    <span>Por: <?= htmlspecialchars($usuario_nome) ?></span>
  </div>

</div>

</body>
</html>
