<?php
// ============================================================
// MandaBrasa — nota-compras.php
// Gerador de Nota de Compras com impressão em PDF
// ============================================================
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php?next=nota-compras');
    exit;
}
require_once 'config/db.php';

$usuario_nome = $_SESSION['usuario_nome'];
$usuario_id   = (int)$_SESSION['usuario_id'];

// ============================================================
// CLASSE NotaCompras
// Gera uma nota de compra estruturada com lógica de paridade
// nas linhas de itens e cálculos automáticos.
// ============================================================
class NotaCompras {

    private string $numero;
    private string $data;
    private array  $emitente;
    private array  $destinatario;
    private array  $itens;
    private string $observacao;
    private float  $desconto;

    public function __construct(
        array  $emitente,
        array  $destinatario,
        array  $itens,
        float  $desconto    = 0.0,
        string $observacao  = '',
        string $numero      = ''
    ) {
        $this->emitente     = $emitente;
        $this->destinatario = $destinatario;
        $this->itens        = $itens;
        $this->desconto     = $desconto;
        $this->observacao   = $observacao;
        $this->numero       = $numero ?: strtoupper(substr(uniqid('NF-'), 0, 10));
        $this->data         = date('d/m/Y H:i');
    }

    // ── Subtotal bruto ────────────────────────────────────────
    public function subtotal(): float {
        return array_reduce($this->itens, fn($c, $i) => $c + ($i['qtd'] * $i['preco_unit']), 0.0);
    }

    // ── Valor do desconto ─────────────────────────────────────
    public function valorDesconto(): float {
        return $this->subtotal() * ($this->desconto / 100);
    }

    // ── Total líquido ─────────────────────────────────────────
    public function total(): float {
        return $this->subtotal() - $this->valorDesconto();
    }

    // ── Formata valor em reais ────────────────────────────────
    private function brl(float $v): string {
        return 'R$ ' . number_format($v, 2, ',', '.');
    }

    // ── Renderiza a nota completa ─────────────────────────────
    public function renderizar(): string {
        $html  = '<div class="nota-documento" id="nota-documento">';

        // Cabeçalho
        $html .= '<div class="nota-cabecalho">';
        $html .= '  <div class="nota-logo">';
        $html .= '    <div class="nota-logo-mark" aria-hidden="true">🔥</div>';
        $html .= '    <div>';
        $html .= '      <div class="nota-logo-texto">Manda<span>Brasa</span></div>';
        $html .= '      <div class="nota-logo-sub">Plataforma de serviços autônomos — Recife, PE</div>';
        $html .= '    </div>';
        $html .= '  </div>';
        $html .= '  <div class="nota-numero-wrap">';
        $html .= '    <div class="nota-tipo">NOTA DE COMPRA</div>';
        $html .= '    <div class="nota-numero">' . htmlspecialchars($this->numero) . '</div>';
        $html .= '    <div class="nota-data">' . $this->data . '</div>';
        $html .= '  </div>';
        $html .= '</div>';

        // Emitente e Destinatário
        $html .= '<div class="nota-partes">';
        $html .= $this->renderizarParte('Prestador (Emitente)',    $this->emitente,     'emitente');
        $html .= $this->renderizarParte('Contratante (Destinatário)', $this->destinatario, 'destinatario');
        $html .= '</div>';

        // Tabela de itens com paridade
        $html .= '<div class="nota-secao-titulo">Itens do Serviço / Produto</div>';
        $html .= '<div class="nota-tabela-wrap">';
        $html .= '<table class="nota-table" aria-label="Itens da nota de compra">';
        $html .= '<thead><tr>';
        $html .= '<th>#</th><th>Descrição</th><th>Qtd</th><th>Unidade</th>';
        $html .= '<th>Preço Unit.</th><th>Total</th><th>Paridade</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($this->itens as $idx => $item) {
            // Lógica de paridade: índice par ou ímpar?
            $ehPar  = ($idx % 2 === 0);
            $classe = $ehPar ? 'linha-par' : 'linha-impar';
            $label  = $ehPar
                ? '<span class="badge-par">Par</span>'
                : '<span class="badge-impar">Ímpar</span>';

            $total_item = $item['qtd'] * $item['preco_unit'];

            $html .= "<tr class=\"{$classe}\">";
            $html .= '<td class="col-mono">' . ($idx + 1) . '</td>';
            $html .= '<td><strong>' . htmlspecialchars($item['descricao']) . '</strong>';
            if (!empty($item['obs'])) {
                $html .= '<br/><span class="item-obs">' . htmlspecialchars($item['obs']) . '</span>';
            }
            $html .= '</td>';
            $html .= '<td class="col-mono col-center">' . number_format($item['qtd'], 2, ',', '.') . '</td>';
            $html .= '<td class="col-center">' . htmlspecialchars($item['unidade'] ?? 'un') . '</td>';
            $html .= '<td class="col-mono col-right">' . $this->brl($item['preco_unit']) . '</td>';
            $html .= '<td class="col-mono col-right col-nota">' . $this->brl($total_item) . '</td>';
            $html .= "<td class=\"col-center\">{$label}</td>";
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';

        // Totais
        $html .= '<div class="nota-totais">';
        $html .= '  <div class="nota-totais-inner">';
        $html .= '    <div class="nota-total-linha">';
        $html .= '      <span>Subtotal</span>';
        $html .= '      <span class="col-mono">' . $this->brl($this->subtotal()) . '</span>';
        $html .= '    </div>';

        if ($this->desconto > 0) {
            $html .= '    <div class="nota-total-linha desconto">';
            $html .= '      <span>Desconto (' . number_format($this->desconto, 1) . '%)</span>';
            $html .= '      <span class="col-mono">- ' . $this->brl($this->valorDesconto()) . '</span>';
            $html .= '    </div>';
        }

        $html .= '    <div class="nota-total-linha total-final">';
        $html .= '      <span>TOTAL</span>';
        $html .= '      <span class="col-mono total-valor">' . $this->brl($this->total()) . '</span>';
        $html .= '    </div>';
        $html .= '  </div>';
        $html .= '</div>';

        // Observação
        if ($this->observacao) {
            $html .= '<div class="nota-obs">';
            $html .= '  <div class="nota-obs-label">// Observações</div>';
            $html .= '  <p>' . htmlspecialchars($this->observacao) . '</p>';
            $html .= '</div>';
        }

        // Legenda de paridade
        $html .= '<div class="nota-legenda-par">';
        $html .= '  <span class="legenda-par">■ Linha par (índice % 2 === 0)</span>';
        $html .= '  <span class="legenda-impar">■ Linha ímpar (índice % 2 !== 0)</span>';
        $html .= '  <span class="legenda-info">Total de itens: <strong>' . count($this->itens) . '</strong></span>';
        $html .= '</div>';

        // Assinaturas
        $html .= '<div class="nota-assinaturas">';
        $html .= '  <div class="nota-assinatura">';
        $html .= '    <div class="assinatura-linha"></div>';
        $html .= '    <div class="assinatura-nome">' . htmlspecialchars($this->emitente['nome']) . '</div>';
        $html .= '    <div class="assinatura-cargo">Prestador / Emitente</div>';
        $html .= '  </div>';
        $html .= '  <div class="nota-assinatura">';
        $html .= '    <div class="assinatura-linha"></div>';
        $html .= '    <div class="assinatura-nome">' . htmlspecialchars($this->destinatario['nome']) . '</div>';
        $html .= '    <div class="assinatura-cargo">Contratante / Destinatário</div>';
        $html .= '  </div>';
        $html .= '</div>';

        // Rodapé
        $html .= '<div class="nota-rodape">';
        $html .= '  <span>MandaBrasa — Recife, PE</span>';
        $html .= '  <span>Nota: ' . htmlspecialchars($this->numero) . ' · ' . $this->data . '</span>';
        $html .= '  <span>Documento sem valor fiscal</span>';
        $html .= '</div>';

        $html .= '</div>'; // .nota-documento
        return $html;
    }

    // ── Renderiza bloco de emitente/destinatário ─────────────
    private function renderizarParte(string $label, array $parte, string $tipo): string {
        $cor = $tipo === 'emitente' ? 'var(--amarelo)' : 'var(--verde-claro)';
        $html  = "<div class=\"nota-parte\">";
        $html .= "  <div class=\"nota-parte-label\" style=\"color:{$cor}\">{$label}</div>";
        $html .= "  <div class=\"nota-parte-nome\">" . htmlspecialchars($parte['nome']) . "</div>";
        if (!empty($parte['email']))    $html .= "<div class=\"nota-parte-info\">" . htmlspecialchars($parte['email']) . "</div>";
        if (!empty($parte['telefone'])) $html .= "<div class=\"nota-parte-info\">" . htmlspecialchars($parte['telefone']) . "</div>";
        if (!empty($parte['bairro']))   $html .= "<div class=\"nota-parte-info\">" . htmlspecialchars($parte['bairro']) . ", Recife/PE</div>";
        $html .= "</div>";
        return $html;
    }
}

// ============================================================
// PROCESSA O FORMULÁRIO E GERA A NOTA
// ============================================================
$nota_html   = '';
$nota_gerada = false;
$erros       = [];

// Dados do usuário logado como emitente padrão
try {
    $stmt = $pdo->prepare("SELECT u.nome, u.email, u.telefone, p.bairro FROM usuarios u LEFT JOIN prestadores p ON p.usuario_id = u.id WHERE u.id = :id");
    $stmt->execute([':id' => $usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $usuario = ['nome' => $usuario_nome, 'email' => '', 'telefone' => '', 'bairro' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Emitente
    $emit_nome  = trim($_POST['emit_nome']  ?? '');
    $emit_email = trim($_POST['emit_email'] ?? '');
    $emit_tel   = trim($_POST['emit_tel']   ?? '');
    $emit_bairro= trim($_POST['emit_bairro']?? '');

    // Destinatário
    $dest_nome  = trim($_POST['dest_nome']  ?? '');
    $dest_email = trim($_POST['dest_email'] ?? '');
    $dest_tel   = trim($_POST['dest_tel']   ?? '');
    $dest_bairro= trim($_POST['dest_bairro']?? '');

    // Desconto e observação
    $desconto   = (float)($_POST['desconto']   ?? 0);
    $observacao = trim($_POST['observacao']     ?? '');

    // Itens
    $descricoes  = $_POST['item_desc']    ?? [];
    $qtds        = $_POST['item_qtd']     ?? [];
    $unidades    = $_POST['item_unidade'] ?? [];
    $precos      = $_POST['item_preco']   ?? [];
    $obs_itens   = $_POST['item_obs']     ?? [];

    $itens = [];
    foreach ($descricoes as $i => $desc) {
        $desc  = trim($desc);
        $qtd   = (float)str_replace(',', '.', $qtds[$i]   ?? 1);
        $preco = (float)str_replace(',', '.', $precos[$i] ?? 0);
        if ($desc && $qtd > 0 && $preco >= 0) {
            $itens[] = [
                'descricao'  => $desc,
                'qtd'        => $qtd,
                'unidade'    => trim($unidades[$i] ?? 'un'),
                'preco_unit' => $preco,
                'obs'        => trim($obs_itens[$i] ?? ''),
            ];
        }
    }

    if (empty($emit_nome)) $erros[] = 'Informe o nome do emitente.';
    if (empty($dest_nome)) $erros[] = 'Informe o nome do destinatário.';
    if (empty($itens))     $erros[] = 'Adicione pelo menos 1 item.';

    if (empty($erros)) {
        $nota = new NotaCompras(
            ['nome' => $emit_nome, 'email' => $emit_email, 'telefone' => $emit_tel, 'bairro' => $emit_bairro],
            ['nome' => $dest_nome, 'email' => $dest_email, 'telefone' => $dest_tel, 'bairro' => $dest_bairro],
            $itens,
            $desconto,
            $observacao
        );
        $nota_html   = $nota->renderizar();
        $nota_gerada = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Nota de Compras — MandaBrasa</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css"/>
  <style>
    /* ── Layout da página ─────────────────────────────────── */
    .nc-page{ max-width:960px; margin:32px auto 48px; padding:0 var(--padding-page); }
    .nc-grid{ display:grid; grid-template-columns:1fr 1fr; gap:32px; align-items:start; }

    /* ── Painel do formulário ────────────────────────────── */
    .nc-form-panel{
      background:var(--cinza-card);border:1px solid var(--cinza-borda);
      border-radius:var(--radius);border-top:2px solid var(--amarelo);padding:24px;
    }
    .nc-form-titulo{
      font-family:var(--mono);font-size:12px;font-weight:600;
      color:var(--verde-claro);margin-bottom:20px;letter-spacing:.06em;
    }
    .nc-form-titulo::before{content:'// ';color:var(--cinza-borda)}

    /* Seção de campos */
    .nc-fieldset{border:none;padding:0;margin:0 0 20px}
    .nc-legend{
      font-family:var(--mono);font-size:10px;font-weight:600;
      color:var(--cinza-suave);letter-spacing:.08em;text-transform:uppercase;
      margin-bottom:10px;display:block;
    }
    .nc-row{display:grid;grid-template-columns:1fr 1fr;gap:8px}

    /* Itens dinâmicos */
    .itens-lista{ display:flex; flex-direction:column; gap:10px; margin-bottom:10px; }
    .item-card{
      background:var(--preto);border:1px solid var(--cinza-borda);
      border-radius:var(--radius);padding:14px;position:relative;
    }
    .item-numero{
      font-family:var(--mono);font-size:10px;color:var(--cinza-suave);
      margin-bottom:8px;
    }
    .item-numero .par-badge  {color:var(--amarelo)}
    .item-numero .impar-badge{color:var(--verde-claro)}
    .item-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:6px}
    .btn-remover{
      position:absolute;top:10px;right:10px;
      background:transparent;border:none;color:var(--cinza-suave);
      cursor:pointer;font-size:16px;padding:2px;
    }
    .btn-remover:hover{color:var(--erro)}

    .btn-add-item{
      display:flex;align-items:center;gap:6px;
      font-family:var(--sans);font-size:12px;font-weight:600;
      padding:8px 14px;border-radius:var(--radius-pill);
      border:1px dashed var(--cinza-borda);background:transparent;
      color:var(--cinza-suave);cursor:pointer;width:100%;justify-content:center;
      transition:all .18s;
    }
    .btn-add-item:hover{border-color:var(--amarelo);color:var(--amarelo)}

    /* ── Prévia / Documento gerado ───────────────────────── */
    .nc-previa{
      background:var(--cinza-card);border:1px solid var(--cinza-borda);
      border-radius:var(--radius);padding:24px;
    }
    .nc-previa-titulo{
      font-family:var(--mono);font-size:12px;font-weight:600;
      color:var(--verde-claro);margin-bottom:16px;
    }
    .nc-previa-titulo::before{content:'// ';color:var(--cinza-borda)}
    .nc-previa-vazio{
      padding:40px;text-align:center;color:var(--cinza-suave);font-size:13px;
      border:1px dashed var(--cinza-borda);border-radius:var(--radius);
    }
    .nc-previa-vazio-icon{font-size:36px;margin-bottom:12px}

    /* ── Documento da nota ───────────────────────────────── */
    .nota-documento{font-size:13px;line-height:1.6}
    .nota-cabecalho{
      display:flex;align-items:center;justify-content:space-between;
      padding-bottom:16px;border-bottom:2px solid var(--amarelo);margin-bottom:20px;flex-wrap:wrap;gap:10px;
    }
    .nota-logo{display:flex;align-items:center;gap:10px}
    .nota-logo-mark{width:34px;height:34px;border-radius:6px;background:var(--amarelo);display:flex;align-items:center;justify-content:center;font-size:18px}
    .nota-logo-texto{font-size:17px;font-weight:700;letter-spacing:-0.5px}
    .nota-logo-texto span{color:var(--amarelo)}
    .nota-logo-sub{font-family:var(--mono);font-size:9px;color:var(--cinza-suave);margin-top:2px}
    .nota-numero-wrap{text-align:right}
    .nota-tipo{font-family:var(--mono);font-size:10px;font-weight:600;color:var(--cinza-suave);letter-spacing:.1em}
    .nota-numero{font-family:var(--mono);font-size:16px;font-weight:700;color:var(--amarelo)}
    .nota-data{font-family:var(--mono);font-size:10px;color:var(--cinza-suave)}

    .nota-partes{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px}
    .nota-parte{background:var(--preto);border:1px solid var(--cinza-borda);border-radius:var(--radius);padding:12px}
    .nota-parte-label{font-family:var(--mono);font-size:9px;font-weight:600;letter-spacing:.08em;margin-bottom:5px}
    .nota-parte-nome{font-weight:700;font-size:14px;margin-bottom:3px}
    .nota-parte-info{font-size:11px;color:var(--cinza-suave)}

    .nota-secao-titulo{font-family:var(--mono);font-size:10px;font-weight:600;color:var(--verde-claro);margin-bottom:8px;letter-spacing:.06em}
    .nota-secao-titulo::before{content:'// ';color:var(--cinza-borda)}
    .nota-tabela-wrap{border-radius:var(--radius);overflow:hidden;border:1px solid var(--cinza-borda);margin-bottom:16px}
    .nota-table{width:100%;border-collapse:collapse;font-size:11px}
    .nota-table th{font-family:var(--mono);font-size:9px;font-weight:600;color:var(--verde-claro);padding:7px 10px;background:var(--cinza-escuro);border-bottom:1px solid var(--cinza-borda);text-align:left;white-space:nowrap}
    .nota-table .linha-par  {background:#141414}
    .nota-table .linha-impar{background:#1C1C1C}
    .nota-table td{padding:8px 10px;border-bottom:1px solid var(--cinza-borda);vertical-align:middle}
    .nota-table tr:last-child td{border-bottom:none}
    .col-mono{font-family:var(--mono);font-size:11px}
    .col-center{text-align:center}
    .col-right{text-align:right}
    .col-nota{color:var(--amarelo);font-weight:600}
    .item-obs{font-size:10px;color:var(--cinza-suave)}
    .badge-par  {font-family:var(--mono);font-size:9px;background:var(--amarelo-pale);color:var(--amarelo);padding:2px 6px;border-radius:3px;border:1px solid var(--amarelo)}
    .badge-impar{font-family:var(--mono);font-size:9px;background:var(--verde-bg);color:var(--verde-claro);padding:2px 6px;border-radius:3px;border:1px solid var(--verde-mid)}

    .nota-totais{display:flex;justify-content:flex-end;margin-bottom:16px}
    .nota-totais-inner{width:260px;background:var(--preto);border:1px solid var(--cinza-borda);border-radius:var(--radius);overflow:hidden}
    .nota-total-linha{display:flex;justify-content:space-between;padding:8px 14px;border-bottom:1px solid var(--cinza-borda);font-size:12px}
    .nota-total-linha:last-child{border-bottom:none}
    .nota-total-linha.desconto{color:var(--cinza-suave)}
    .nota-total-linha.total-final{background:var(--amarelo-pale);font-weight:700;border-top:2px solid var(--amarelo)}
    .total-valor{color:var(--amarelo);font-size:15px}

    .nota-obs{background:var(--preto);border:1px solid var(--cinza-borda);border-radius:var(--radius);padding:12px;margin-bottom:16px}
    .nota-obs-label{font-family:var(--mono);font-size:9px;color:var(--verde-claro);margin-bottom:5px;letter-spacing:.06em}
    .nota-obs p{font-size:12px;color:var(--cinza-suave)}

    .nota-legenda-par{display:flex;gap:16px;padding:8px 0;margin-bottom:20px;flex-wrap:wrap}
    .legenda-par  {font-family:var(--mono);font-size:10px;color:var(--amarelo)}
    .legenda-impar{font-family:var(--mono);font-size:10px;color:var(--verde-claro)}
    .legenda-info {font-family:var(--mono);font-size:10px;color:var(--cinza-suave);margin-left:auto}

    .nota-assinaturas{display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-bottom:20px}
    .nota-assinatura{text-align:center}
    .assinatura-linha{height:1px;background:var(--cinza-borda);margin-bottom:8px}
    .assinatura-nome{font-size:12px;font-weight:600}
    .assinatura-cargo{font-family:var(--mono);font-size:10px;color:var(--cinza-suave)}

    .nota-rodape{display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;font-family:var(--mono);font-size:9px;color:var(--cinza-suave);padding-top:12px;border-top:1px solid var(--cinza-borda)}

    /* Barra de ações da nota */
    .nota-acoes{
      display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;
    }

    /* ── @media print ─────────────────────────────────────── */
    @media print {
      .navbar,.nc-form-panel,.nota-acoes{display:none !important}
      body,html{background:#fff !important;color:#111 !important}
      .nc-page{margin:0;padding:16px;max-width:100%}
      .nc-grid{grid-template-columns:1fr;gap:0}
      .nc-previa{background:#fff;border:none;padding:0}
      .nc-previa-titulo{display:none}
      :root{
        --cinza-card:#f7f7f7;--cinza-escuro:#eee;--cinza-borda:#ccc;
        --cinza-suave:#555;--branco:#111;--amarelo:#997700;
        --verde-claro:#1A5C32;--verde-mid:#2A7A44;--verde-bg:#e8f5ee;
        --preto:#fff;--amarelo-pale:#fffbe6;
      }
      .nota-table .linha-par  {background:#f5f5f5}
      .nota-table .linha-impar{background:#ffffff}
      .nota-documento{font-size:12px}
      .nota-tabela-wrap{border-color:#ccc}
      .nota-table th{background:#eee;color:#1A5C32}
      .nota-parte{background:#f5f5f5;border-color:#ccc}
      .nota-totais-inner{background:#f5f5f5;border-color:#ccc}
      .nota-obs{background:#f5f5f5;border-color:#ccc}
      .badge-par{color:#997700;background:#fffbe6;border-color:#ccc}
      .badge-impar{color:#1A5C32;background:#e8f5ee;border-color:#aaa}
    }
  </style>
</head>
<body>

<nav class="navbar" role="navigation" aria-label="Menu principal">
  <div class="navbar-inner">
    <a class="logo" href="index.php">
      <div class="logo-mark" aria-hidden="true">🔥</div>
      <span class="logo-text">Manda<span>Brasa</span></span>
      <span class="logo-tag" aria-hidden="true">nota de compras</span>
    </a>
    <div class="nav-links">
      <a href="relatorio.php"  class="btn btn-ghost">Relatório</a>
      <a href="dashboard.php"  class="btn btn-ghost">Dashboard</a>
      <a href="logout.php"     class="btn btn-logout">
        <i class="ti ti-logout" aria-hidden="true"></i> Sair
      </a>
    </div>
  </div>
</nav>

<div class="nc-page">

  <!-- Erros -->
  <?php if (!empty($erros)): ?>
    <div class="alerta alerta-erro" role="alert" style="margin-bottom:16px">
      <?php foreach ($erros as $e): ?>
        <div><i class="ti ti-alert-circle"></i> <?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="nc-grid">

    <!-- ── FORMULÁRIO ──────────────────────────────────────── -->
    <div class="nc-form-panel">
      <div class="nc-form-titulo">Preencher Nota de Compras</div>

      <form method="POST" action="nota-compras.php" id="formNota" aria-label="Formulário de nota de compras">

        <!-- Emitente -->
        <fieldset class="nc-fieldset">
          <legend class="nc-legend">🔥 Emitente (Prestador)</legend>
          <div class="form-group">
            <label class="form-label" for="emit_nome">nome</label>
            <input id="emit_nome" name="emit_nome" class="form-input" required
              value="<?= htmlspecialchars($_POST['emit_nome'] ?? $usuario['nome'] ?? '') ?>"/>
          </div>
          <div class="nc-row">
            <div class="form-group">
              <label class="form-label" for="emit_email">e-mail</label>
              <input id="emit_email" name="emit_email" type="email" class="form-input"
                value="<?= htmlspecialchars($_POST['emit_email'] ?? $usuario['email'] ?? '') ?>"/>
            </div>
            <div class="form-group">
              <label class="form-label" for="emit_tel">telefone</label>
              <input id="emit_tel" name="emit_tel" class="form-input"
                value="<?= htmlspecialchars($_POST['emit_tel'] ?? $usuario['telefone'] ?? '') ?>"/>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="emit_bairro">bairro</label>
            <input id="emit_bairro" name="emit_bairro" class="form-input"
              value="<?= htmlspecialchars($_POST['emit_bairro'] ?? $usuario['bairro'] ?? '') ?>"/>
          </div>
        </fieldset>

        <!-- Destinatário -->
        <fieldset class="nc-fieldset">
          <legend class="nc-legend">🙋 Destinatário (Contratante)</legend>
          <div class="form-group">
            <label class="form-label" for="dest_nome">nome</label>
            <input id="dest_nome" name="dest_nome" class="form-input" required
              value="<?= htmlspecialchars($_POST['dest_nome'] ?? '') ?>"/>
          </div>
          <div class="nc-row">
            <div class="form-group">
              <label class="form-label" for="dest_email">e-mail</label>
              <input id="dest_email" name="dest_email" type="email" class="form-input"
                value="<?= htmlspecialchars($_POST['dest_email'] ?? '') ?>"/>
            </div>
            <div class="form-group">
              <label class="form-label" for="dest_tel">telefone</label>
              <input id="dest_tel" name="dest_tel" class="form-input"
                value="<?= htmlspecialchars($_POST['dest_tel'] ?? '') ?>"/>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="dest_bairro">bairro</label>
            <input id="dest_bairro" name="dest_bairro" class="form-input"
              value="<?= htmlspecialchars($_POST['dest_bairro'] ?? '') ?>"/>
          </div>
        </fieldset>

        <!-- Itens -->
        <fieldset class="nc-fieldset">
          <legend class="nc-legend">📋 Itens do Serviço</legend>
          <div class="itens-lista" id="itensLista"></div>
          <button type="button" class="btn-add-item" id="btnAddItem" aria-label="Adicionar item">
            <i class="ti ti-plus" aria-hidden="true"></i> Adicionar item
          </button>
        </fieldset>

        <!-- Desconto e observação -->
        <fieldset class="nc-fieldset">
          <legend class="nc-legend">⚙️ Extras</legend>
          <div class="nc-row">
            <div class="form-group">
              <label class="form-label" for="desconto">desconto (%)</label>
              <input id="desconto" name="desconto" type="number" min="0" max="100" step="0.1"
                class="form-input" placeholder="0.0"
                value="<?= htmlspecialchars($_POST['desconto'] ?? '0') ?>"/>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="observacao">observações</label>
            <textarea id="observacao" name="observacao" class="form-textarea" rows="2"
              placeholder="Condições de pagamento, prazo, etc."><?= htmlspecialchars($_POST['observacao'] ?? '') ?></textarea>
          </div>
        </fieldset>

        <button type="submit" class="btn btn-primary btn-full" style="font-size:14px;padding:13px">
          <i class="ti ti-receipt" aria-hidden="true"></i>
          Gerar Nota de Compras
        </button>
      </form>
    </div><!-- /.nc-form-panel -->

    <!-- ── PRÉVIA / NOTA GERADA ─────────────────────────────── -->
    <div class="nc-previa" id="ncPrevia">
      <div class="nc-previa-titulo">Prévia da Nota</div>

      <?php if ($nota_gerada): ?>
        <?= $nota_html ?>
        <div class="nota-acoes">
          <button class="btn btn-primary" onclick="window.print()" aria-label="Imprimir nota ou salvar como PDF">
            <i class="ti ti-printer" aria-hidden="true"></i> Imprimir / Salvar PDF
          </button>
          <a href="nota-compras.php" class="btn btn-ghost">
            <i class="ti ti-plus" aria-hidden="true"></i> Nova nota
          </a>
        </div>
      <?php else: ?>
        <div class="nc-previa-vazio" aria-label="Nenhuma nota gerada ainda">
          <div class="nc-previa-vazio-icon" aria-hidden="true">🧾</div>
          <p>Preencha o formulário ao lado e clique em<br/>
             <strong>Gerar Nota de Compras</strong> para visualizar aqui.</p>
        </div>
      <?php endif; ?>
    </div>

  </div><!-- /.nc-grid -->
</div>

<script>
// ── Gerenciador de itens dinâmicos ───────────────────────────
let contadorItens = 0;

function paridade(idx) {
  return idx % 2 === 0
    ? '<span class="par-badge">Par (índice ' + idx + ')</span>'
    : '<span class="impar-badge">Ímpar (índice ' + idx + ')</span>';
}

function adicionarItem(desc = '', qtd = '1', unidade = 'un', preco = '', obs = '') {
  const lista = document.getElementById('itensLista');
  const idx   = contadorItens;
  const id    = 'item_' + idx;

  const card = document.createElement('div');
  card.className = 'item-card';
  card.id = id;
  card.innerHTML = `
    <div class="item-numero">
      Item ${idx + 1} — ${paridade(idx)}
    </div>
    <button type="button" class="btn-remover" onclick="removerItem('${id}')" aria-label="Remover item">
      <i class="ti ti-trash" aria-hidden="true"></i>
    </button>
    <div class="item-grid">
      <div class="form-group" style="margin:0">
        <label class="form-label" for="${id}_desc">descrição</label>
        <input id="${id}_desc" name="item_desc[]" class="form-input" required
               placeholder="Ex: Conserto de vazamento"
               value="${escHtml(desc)}"/>
      </div>
      <div class="form-group" style="margin:0">
        <label class="form-label" for="${id}_qtd">qtd</label>
        <input id="${id}_qtd" name="item_qtd[]" type="number" min="0.01" step="0.01"
               class="form-input" value="${escHtml(qtd)}" required/>
      </div>
      <div class="form-group" style="margin:0">
        <label class="form-label" for="${id}_un">unidade</label>
        <select id="${id}_un" name="item_unidade[]" class="form-select">
          <option value="un"  ${unidade==='un'  ?'selected':''}>un</option>
          <option value="hr"  ${unidade==='hr'  ?'selected':''}>hr</option>
          <option value="dia" ${unidade==='dia' ?'selected':''}>dia</option>
          <option value="m²"  ${unidade==='m²'  ?'selected':''}>m²</option>
          <option value="kg"  ${unidade==='kg'  ?'selected':''}>kg</option>
          <option value="m"   ${unidade==='m'   ?'selected':''}>m</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label class="form-label" for="${id}_preco">preço unit.</label>
        <input id="${id}_preco" name="item_preco[]" type="number" min="0" step="0.01"
               class="form-input" placeholder="0.00"
               value="${escHtml(preco)}" required/>
      </div>
    </div>
    <div class="form-group" style="margin-top:6px;margin-bottom:0">
      <label class="form-label" for="${id}_obs">obs. do item <span style="color:var(--cinza-suave);font-size:9px">(opcional)</span></label>
      <input id="${id}_obs" name="item_obs[]" class="form-input"
             placeholder="Detalhe adicional..."
             value="${escHtml(obs)}"/>
    </div>
  `;
  lista.appendChild(card);
  contadorItens++;
}

function removerItem(id) {
  const el = document.getElementById(id);
  if (el) el.remove();
  renumerarItens();
}

function renumerarItens() {
  document.querySelectorAll('.item-card').forEach((card, i) => {
    const num = card.querySelector('.item-numero');
    if (num) num.innerHTML = `Item ${i + 1} — ${paridade(i)}`;
  });
}

function escHtml(str) {
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Botão adicionar item
document.getElementById('btnAddItem').addEventListener('click', () => adicionarItem());

// Pré-carrega itens que vieram do POST (em caso de erro de validação)
<?php if (!empty($_POST['item_desc'])): ?>
  <?php foreach ($_POST['item_desc'] as $i => $desc): ?>
    adicionarItem(
      <?= json_encode($desc) ?>,
      <?= json_encode($_POST['item_qtd'][$i]     ?? '1') ?>,
      <?= json_encode($_POST['item_unidade'][$i] ?? 'un') ?>,
      <?= json_encode($_POST['item_preco'][$i]   ?? '') ?>,
      <?= json_encode($_POST['item_obs'][$i]     ?? '') ?>
    );
  <?php endforeach; ?>
<?php else: ?>
  // Item inicial padrão
  adicionarItem('', '1', 'un', '', '');
<?php endif; ?>
</script>

</body>
</html>
