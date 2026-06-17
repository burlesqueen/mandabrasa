// ============================================================
// MandaBrasa — dashboard.jsx
// Dashboard React com abas: Prestador e Contratante
// Recebe dados via window.MANDABRASA (injetado pelo PHP)
// ============================================================

const { useState, useEffect, useCallback } = React;
const dados = window.MANDABRASA;

// ── Utilitários ──────────────────────────────────────────────
const iniciais = (nome = '') => {
  const p = nome.trim().split(' ');
  return (p[0][0] + (p[1]?.[0] || '')).toUpperCase();
};

const formatarData = (str) => {
  if (!str) return '';
  return new Date(str).toLocaleDateString('pt-BR', { day:'2-digit', month:'short', year:'numeric' });
};

// ── Componentes pequenos ─────────────────────────────────────

function Avatar({ nome, size = 44 }) {
  return (
    <div
      className="avatar"
      style={{ width: size, height: size, fontSize: size * 0.3, borderRadius: size * 0.18 }}
      aria-hidden="true"
    >
      {iniciais(nome)}
    </div>
  );
}

function Nota({ valor, total }) {
  return (
    <div className="nota" aria-label={`Nota ${valor} de 5, ${total} avaliações`}>
      ★ {Number(valor).toFixed(1)}
      {total !== undefined && <span className="nota-count">({total})</span>}
    </div>
  );
}

function Alerta({ tipo = 'ok', children }) {
  return (
    <div className={`alerta alerta-${tipo}`} role="alert" aria-live="polite">
      {children}
    </div>
  );
}

function Tag({ children }) {
  return <span className="tag">{children}</span>;
}

function CardEstat({ icone, valor, label, cor = 'var(--amarelo)' }) {
  return (
    <div className="estat-card">
      <div className="estat-icon" style={{ color: cor }} aria-hidden="true">
        <i className={`ti ti-${icone}`}></i>
      </div>
      <div className="estat-valor" style={{ color: cor }}>{valor}</div>
      <div className="estat-label">{label}</div>
    </div>
  );
}

// ── Modal genérico ───────────────────────────────────────────
function Modal({ aberto, titulo, onFechar, children }) {
  useEffect(() => {
    const esc = (e) => { if (e.key === 'Escape') onFechar(); };
    if (aberto) document.addEventListener('keydown', esc);
    return () => document.removeEventListener('keydown', esc);
  }, [aberto, onFechar]);

  if (!aberto) return null;
  return (
    <div className="modal-overlay" role="dialog" aria-modal="true" aria-label={titulo} onClick={onFechar}>
      <div className="modal-box" onClick={e => e.stopPropagation()}>
        <div className="modal-header">
          <h2 className="modal-titulo">{titulo}</h2>
          <button className="modal-fechar" onClick={onFechar} aria-label="Fechar modal">
            <i className="ti ti-x"></i>
          </button>
        </div>
        <div className="modal-body">{children}</div>
      </div>
    </div>
  );
}

// ── Aba: Dashboard do Prestador ──────────────────────────────
function DashboardPrestador({ prestador, servicos: servicosIniciais, avaliacoes, usuario }) {
  const [aba, setAba]           = useState('visao-geral');
  const [servicos, setServicos] = useState(servicosIniciais || []);
  const [modalAberto, setModal] = useState(false);
  const [editando, setEditando] = useState(null);
  const [feedback, setFeedback] = useState('');

  const totalAval  = avaliacoes?.length || 0;
  const notaMedia  = prestador?.nota_media || 0;
  const disponivel = servicos.filter(s => s.disponivel).length;

  // Simula toggle de disponibilidade (em produção: fetch para api.php)
  const toggleDisponivel = useCallback((id) => {
    setServicos(prev => prev.map(s =>
      s.id === id ? { ...s, disponivel: s.disponivel ? 0 : 1 } : s
    ));
    setFeedback('Disponibilidade atualizada!');
    setTimeout(() => setFeedback(''), 2500);
  }, []);

  const abrirNovoServico = () => { setEditando(null); setModal(true); };
  const abrirEditar = (s)    => { setEditando(s);     setModal(true); };

  return (
    <div className="dash-wrap">

      {/* Boas-vindas */}
      {dados.novo_cadastro && (
        <Alerta tipo="ok">
          🎉 Bem-vindo ao MandaBrasa, {usuario.nome.split(' ')[0]}! Seu perfil já está visível na vitrine.
        </Alerta>
      )}
      {feedback && <Alerta tipo="ok">{feedback}</Alerta>}

      {/* Header do perfil */}
      <div className="perfil-header">
        <Avatar nome={usuario.nome} size={64} />
        <div className="perfil-info">
          <h1 className="perfil-nome">{usuario.nome}</h1>
          <div className="perfil-meta">
            <span className="tag">{prestador?.categoria_nome || 'Prestador'}</span>
            <span className="perfil-bairro">
              <i className="ti ti-map-pin" aria-hidden="true"></i>
              {prestador?.bairro}
            </span>
          </div>
        </div>
        <div className="perfil-acoes">
          <button
            className="btn btn-ghost"
            onClick={() => setAba('perfil')}
            aria-label="Editar perfil"
          >
            <i className="ti ti-pencil" aria-hidden="true"></i> Editar perfil
          </button>
        </div>
      </div>

      {/* Estatísticas */}
      <div className="estat-grid" aria-label="Estatísticas do seu perfil">
        <CardEstat icone="star"        valor={Number(notaMedia).toFixed(1)} label="nota média"     cor="var(--amarelo)" />
        <CardEstat icone="message"     valor={totalAval}                    label="avaliações"     cor="var(--verde-claro)" />
        <CardEstat icone="tools"       valor={servicos.length}              label="serviços"       cor="var(--cinza-suave)" />
        <CardEstat icone="check"       valor={disponivel}                   label="disponíveis"    cor="var(--verde-claro)" />
      </div>

      {/* Abas de navegação */}
      <div className="abas" role="tablist" aria-label="Seções do dashboard">
        {[
          { id: 'visao-geral', label: 'Visão Geral',  icone: 'layout-dashboard' },
          { id: 'servicos',    label: 'Serviços',      icone: 'tools'            },
          { id: 'avaliacoes',  label: 'Avaliações',    icone: 'star'             },
          { id: 'perfil',      label: 'Meu Perfil',    icone: 'user'             },
        ].map(a => (
          <button
            key={a.id}
            className={`aba-btn ${aba === a.id ? 'ativa' : ''}`}
            onClick={() => setAba(a.id)}
            role="tab"
            aria-selected={aba === a.id}
            aria-controls={`painel-${a.id}`}
          >
            <i className={`ti ti-${a.icone}`} aria-hidden="true"></i>
            <span>{a.label}</span>
          </button>
        ))}
      </div>

      {/* ── Visão Geral ─────────────────────────────────────── */}
      {aba === 'visao-geral' && (
        <div id="painel-visao-geral" role="tabpanel">
          <div className="secao-titulo">Seus serviços ativos</div>
          {servicos.length === 0 ? (
            <div className="estado-vazio">
              <div className="vazio-icon" aria-hidden="true">🔧</div>
              <p>Você ainda não cadastrou serviços.</p>
              <button className="btn btn-primary" onClick={abrirNovoServico}>
                Adicionar primeiro serviço
              </button>
            </div>
          ) : (
            <div className="servicos-lista">
              {servicos.slice(0, 3).map(s => (
                <div key={s.id} className="servico-row">
                  <div className="servico-info">
                    <span className="tag">{s.categoria_nome}</span>
                    <span className="servico-titulo">{s.titulo}</span>
                    {s.preco_estimado && (
                      <span className="servico-preco">
                        R$ {Number(s.preco_estimado).toFixed(2)}
                      </span>
                    )}
                  </div>
                  <div className="servico-acoes">
                    <button
                      className={`btn-disponivel ${s.disponivel ? 'on' : 'off'}`}
                      onClick={() => toggleDisponivel(s.id)}
                      aria-label={s.disponivel ? 'Marcar como indisponível' : 'Marcar como disponível'}
                      aria-pressed={!!s.disponivel}
                    >
                      <span className="dot" style={{ background: s.disponivel ? 'var(--verde-claro)' : 'var(--cinza-suave)' }}></span>
                      {s.disponivel ? 'disponível' : 'indisponível'}
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )}

          {avaliacoes.length > 0 && (
            <>
              <div className="secao-titulo" style={{ marginTop: 24 }}>Avaliações recentes</div>
              {avaliacoes.slice(0, 2).map((a, i) => (
                <div key={i} className="aval-card">
                  <div className="aval-header">
                    <Avatar nome={a.contratante_nome} size={34} />
                    <div>
                      <div className="aval-nome">{a.contratante_nome}</div>
                      <div className="aval-data">{formatarData(a.criado_em)}</div>
                    </div>
                    <div className="aval-nota">{'★'.repeat(a.nota)}<span style={{color:'var(--cinza-borda)'}}>{'★'.repeat(5 - a.nota)}</span></div>
                  </div>
                  {a.comentario && <p className="aval-comentario">"{a.comentario}"</p>}
                </div>
              ))}
            </>
          )}
        </div>
      )}

      {/* ── Serviços ─────────────────────────────────────────── */}
      {aba === 'servicos' && (
        <div id="painel-servicos" role="tabpanel">
          <div className="secao-header-acao">
            <div className="secao-titulo">Meus Serviços</div>
            <button className="btn btn-primary" onClick={abrirNovoServico}>
              <i className="ti ti-plus" aria-hidden="true"></i> Novo serviço
            </button>
          </div>

          {servicos.length === 0 ? (
            <div className="estado-vazio">
              <div className="vazio-icon" aria-hidden="true">🔧</div>
              <p>Nenhum serviço cadastrado ainda.</p>
            </div>
          ) : (
            <div className="servicos-lista">
              {servicos.map(s => (
                <div key={s.id} className="servico-row">
                  <div className="servico-info">
                    <Tag>{s.categoria_nome}</Tag>
                    <span className="servico-titulo">{s.titulo}</span>
                    {s.descricao && <span className="servico-desc">{s.descricao}</span>}
                    {s.preco_estimado && (
                      <span className="servico-preco">R$ {Number(s.preco_estimado).toFixed(2)}</span>
                    )}
                  </div>
                  <div className="servico-acoes">
                    <button
                      className={`btn-disponivel ${s.disponivel ? 'on' : 'off'}`}
                      onClick={() => toggleDisponivel(s.id)}
                      aria-pressed={!!s.disponivel}
                    >
                      <span className="dot" style={{ background: s.disponivel ? 'var(--verde-claro)' : 'var(--cinza-suave)' }}></span>
                      {s.disponivel ? 'disponível' : 'indisponível'}
                    </button>
                    <button className="btn btn-ghost btn-sm" onClick={() => abrirEditar(s)} aria-label="Editar serviço">
                      <i className="ti ti-pencil" aria-hidden="true"></i>
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      )}

      {/* ── Avaliações ───────────────────────────────────────── */}
      {aba === 'avaliacoes' && (
        <div id="painel-avaliacoes" role="tabpanel">
          <div className="secao-titulo">
            Avaliações recebidas
            {totalAval > 0 && <span className="badge-amarelo" style={{ marginLeft: 8 }}>{totalAval}</span>}
          </div>
          {avaliacoes.length === 0 ? (
            <div className="estado-vazio">
              <div className="vazio-icon" aria-hidden="true">⭐</div>
              <p>Ainda sem avaliações. Continue atendendo bem!</p>
            </div>
          ) : (
            avaliacoes.map((a, i) => (
              <div key={i} className="aval-card">
                <div className="aval-header">
                  <Avatar nome={a.contratante_nome} size={38} />
                  <div style={{ flex: 1 }}>
                    <div className="aval-nome">{a.contratante_nome}</div>
                    <div className="aval-data">{formatarData(a.criado_em)}</div>
                  </div>
                  <div className="aval-nota">
                    {'★'.repeat(a.nota)}
                    <span style={{ color: 'var(--cinza-borda)' }}>{'★'.repeat(5 - a.nota)}</span>
                  </div>
                </div>
                {a.comentario && <p className="aval-comentario">"{a.comentario}"</p>}
              </div>
            ))
          )}
        </div>
      )}

      {/* ── Meu Perfil ───────────────────────────────────────── */}
      {aba === 'perfil' && (
        <div id="painel-perfil" role="tabpanel">
          <div className="secao-titulo">Editar Perfil</div>
          <form
            className="perfil-form"
            onSubmit={e => { e.preventDefault(); setFeedback('Perfil salvo!'); setTimeout(() => setFeedback(''), 2500); }}
            aria-label="Formulário de edição de perfil"
          >
            <div className="form-group">
              <label className="form-label" htmlFor="pf-nome">nome completo</label>
              <input id="pf-nome" className="form-input" defaultValue={usuario.nome} required />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="pf-tel">telefone</label>
              <input id="pf-tel" className="form-input" defaultValue={usuario.telefone || ''} />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="pf-bairro">bairro de atuação</label>
              <input id="pf-bairro" className="form-input" defaultValue={prestador?.bairro || ''} required />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="pf-bio">sobre você</label>
              <textarea id="pf-bio" className="form-textarea" defaultValue={prestador?.bio || ''} rows={4} />
            </div>
            <button type="submit" className="btn btn-primary">
              <i className="ti ti-check" aria-hidden="true"></i> Salvar alterações
            </button>
          </form>
        </div>
      )}

      {/* Modal de serviço */}
      <Modal
        aberto={modalAberto}
        titulo={editando ? 'Editar serviço' : 'Novo serviço'}
        onFechar={() => setModal(false)}
      >
        <FormServico
          servico={editando}
          onSalvar={(s) => {
            if (editando) {
              setServicos(prev => prev.map(sv => sv.id === s.id ? s : sv));
            } else {
              setServicos(prev => [{ ...s, id: Date.now() }, ...prev]);
            }
            setModal(false);
            setFeedback('Serviço salvo com sucesso!');
            setTimeout(() => setFeedback(''), 2500);
          }}
        />
      </Modal>
    </div>
  );
}

// ── Formulário de serviço (dentro do modal) ──────────────────
function FormServico({ servico, onSalvar }) {
  const [titulo,   setTitulo]  = useState(servico?.titulo         || '');
  const [desc,     setDesc]    = useState(servico?.descricao      || '');
  const [preco,    setPreco]   = useState(servico?.preco_estimado || '');
  const [catNome,  setCatNome] = useState(servico?.categoria_nome || 'Encanador');

  const categorias = ['Encanador','Eletricista','Diarista','Costureira','Pedreiro','Pintor','Jardineiro','Marceneiro'];

  const salvar = (e) => {
    e.preventDefault();
    if (!titulo.trim()) return;
    onSalvar({
      ...servico,
      titulo, descricao: desc,
      preco_estimado: preco || null,
      categoria_nome: catNome,
      disponivel: servico?.disponivel ?? 1,
    });
  };

  return (
    <form onSubmit={salvar} aria-label="Formulário de serviço">
      <div className="form-group">
        <label className="form-label" htmlFor="sv-cat">categoria</label>
        <select id="sv-cat" className="form-select" value={catNome} onChange={e => setCatNome(e.target.value)}>
          {categorias.map(c => <option key={c} value={c}>{c}</option>)}
        </select>
      </div>
      <div className="form-group">
        <label className="form-label" htmlFor="sv-titulo">título do serviço</label>
        <input id="sv-titulo" className="form-input" value={titulo} onChange={e => setTitulo(e.target.value)} placeholder="Ex: Conserto de vazamento" required />
      </div>
      <div className="form-group">
        <label className="form-label" htmlFor="sv-desc">descrição</label>
        <textarea id="sv-desc" className="form-textarea" value={desc} onChange={e => setDesc(e.target.value)} placeholder="Descreva o serviço..." rows={3} />
      </div>
      <div className="form-group">
        <label className="form-label" htmlFor="sv-preco">preço estimado (R$)</label>
        <input id="sv-preco" className="form-input" type="number" min="0" step="0.01" value={preco} onChange={e => setPreco(e.target.value)} placeholder="Ex: 80.00" />
      </div>
      <button type="submit" className="btn btn-primary btn-full">
        <i className="ti ti-check" aria-hidden="true"></i>
        {servico ? 'Salvar alterações' : 'Adicionar serviço'}
      </button>
    </form>
  );
}

// ── Aba: Dashboard do Contratante ────────────────────────────
function DashboardContratante({ contratante, prestadores_feed, usuario }) {
  const [busca,  setBusca]  = useState('');
  const [filtro, setFiltro] = useState('');

  const categorias = [...new Set(prestadores_feed.map(p => p.categoria_nome))];

  const filtrados = prestadores_feed.filter(p => {
    const matchBusca  = !busca  || p.nome.toLowerCase().includes(busca.toLowerCase()) || p.bairro.toLowerCase().includes(busca.toLowerCase());
    const matchFiltro = !filtro || p.categoria_nome === filtro;
    return matchBusca && matchFiltro;
  });

  return (
    <div className="dash-wrap">
      {dados.novo_cadastro && (
        <Alerta tipo="ok">
          🎉 Bem-vindo ao MandaBrasa, {usuario.nome.split(' ')[0]}! Agora você pode encontrar prestadores no seu bairro.
        </Alerta>
      )}

      {/* Header */}
      <div className="perfil-header">
        <Avatar nome={usuario.nome} size={64} />
        <div className="perfil-info">
          <h1 className="perfil-nome">{usuario.nome}</h1>
          <div className="perfil-meta">
            <span className="tag">contratante</span>
            {contratante?.bairro && (
              <span className="perfil-bairro">
                <i className="ti ti-map-pin" aria-hidden="true"></i>
                {contratante.bairro}
              </span>
            )}
          </div>
        </div>
      </div>

      {/* Busca */}
      <div className="busca-dash" role="search" aria-label="Buscar prestadores">
        <div className="busca-row">
          <div className="input-wrap" style={{ flex: 1 }}>
            <i className="ti ti-search" style={{ position:'absolute',left:12,top:'50%',transform:'translateY(-50%)',color:'var(--cinza-suave)' }} aria-hidden="true"></i>
            <input
              className="form-input"
              style={{ paddingLeft: 38 }}
              type="search"
              placeholder="Buscar por nome ou bairro..."
              value={busca}
              onChange={e => setBusca(e.target.value)}
              aria-label="Buscar prestadores"
            />
          </div>
          <select
            className="form-select"
            style={{ maxWidth: 180 }}
            value={filtro}
            onChange={e => setFiltro(e.target.value)}
            aria-label="Filtrar por categoria"
          >
            <option value="">Todas categorias</option>
            {categorias.map(c => <option key={c} value={c}>{c}</option>)}
          </select>
        </div>
      </div>

      {/* Resultados */}
      <div className="secao-titulo">
        {filtrados.length} prestador{filtrados.length !== 1 ? 'es' : ''} encontrado{filtrados.length !== 1 ? 's' : ''}
      </div>

      {filtrados.length === 0 ? (
        <div className="estado-vazio">
          <div className="vazio-icon" aria-hidden="true">🔍</div>
          <p>Nenhum prestador encontrado. Tente outra busca.</p>
          <button className="btn btn-ghost" onClick={() => { setBusca(''); setFiltro(''); }}>
            Limpar filtros
          </button>
        </div>
      ) : (
        <div className="cards-grid" role="list">
          {filtrados.map(p => (
            <article key={p.id} className="card" role="listitem" aria-label={`Prestador ${p.nome}`}>
              <div className="disponivel">
                <span className="dot" aria-hidden="true"></span>disponível
              </div>
              <div className="card-top">
                <Avatar nome={p.nome} size={44} />
                <div>
                  <div className="card-nome">{p.nome}</div>
                  <div className="card-bairro">
                    <i className="ti ti-map-pin" aria-hidden="true"></i> {p.bairro}
                  </div>
                </div>
              </div>
              <div style={{ marginBottom: 8 }}>
                <Tag>{p.categoria_nome}</Tag>
              </div>
              {p.bio && (
                <p className="card-desc">
                  {p.bio.length > 80 ? p.bio.slice(0, 80) + '...' : p.bio}
                </p>
              )}
              <div className="card-footer">
                <Nota valor={p.nota_media} total={p.total_aval} />
                {p.telefone ? (
                  <a
                    href={`https://wa.me/55${p.telefone.replace(/\D/g,'')}`}
                    className="btn btn-verde"
                    target="_blank" rel="noopener noreferrer"
                    aria-label={`Contatar ${p.nome} pelo WhatsApp`}
                  >
                    <i className="ti ti-brand-whatsapp" aria-hidden="true"></i> contatar
                  </a>
                ) : (
                  <a href={`perfil.php?id=${p.id}`} className="btn btn-verde">
                    ver perfil
                  </a>
                )}
              </div>
            </article>
          ))}
        </div>
      )}
    </div>
  );
}

// ── Componente raiz ──────────────────────────────────────────
function App() {
  const { usuario, tipo, prestador, servicos, avaliacoes, contratante, prestadores_feed } = dados;

  return (
    <main className="dash-main">
      {tipo === 'prestador' ? (
        <DashboardPrestador
          prestador={prestador}
          servicos={servicos}
          avaliacoes={avaliacoes}
          usuario={usuario}
        />
      ) : (
        <DashboardContratante
          contratante={contratante}
          prestadores_feed={prestadores_feed}
          usuario={usuario}
        />
      )}
    </main>
  );
}

// ── Estilos do dashboard ─────────────────────────────────────
const estilos = `
.dash-main { padding: 32px 0 48px; }
.dash-wrap  { max-width: 900px; margin: 0 auto; padding: 0 var(--padding-page); display: flex; flex-direction: column; gap: 16px; }

/* Perfil header */
.perfil-header { display: flex; align-items: center; gap: 16px; padding: 20px; background: var(--cinza-card); border: 1px solid var(--cinza-borda); border-radius: var(--radius); flex-wrap: wrap; }
.perfil-info   { flex: 1; }
.perfil-nome   { font-size: 20px; font-weight: 700; letter-spacing: -0.5px; margin-bottom: 6px; }
.perfil-meta   { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.perfil-bairro { font-family: var(--mono); font-size: 11px; color: var(--cinza-suave); display: flex; align-items: center; gap: 4px; }
.perfil-acoes  { display: flex; gap: 8px; }

/* Estatísticas */
.estat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; }
.estat-card { background: var(--cinza-card); border: 1px solid var(--cinza-borda); border-radius: var(--radius); padding: 16px; text-align: center; }
.estat-icon { font-size: 22px; margin-bottom: 6px; }
.estat-valor { font-family: var(--mono); font-size: 22px; font-weight: 700; margin-bottom: 2px; }
.estat-label { font-size: 11px; color: var(--cinza-suave); }

/* Abas */
.abas { display: flex; gap: 4px; border-bottom: 1px solid var(--cinza-borda); overflow-x: auto; }
.aba-btn { display: flex; align-items: center; gap: 6px; padding: 10px 16px; background: transparent; border: none; border-bottom: 2px solid transparent; color: var(--cinza-suave); font-family: var(--sans); font-size: 13px; font-weight: 500; cursor: pointer; transition: all .18s; white-space: nowrap; margin-bottom: -1px; }
.aba-btn:hover { color: var(--branco); }
.aba-btn.ativa { color: var(--amarelo); border-bottom-color: var(--amarelo); }

/* Seções */
.secao-titulo { font-family: var(--mono); font-size: 11px; font-weight: 600; color: var(--verde-claro); letter-spacing: .08em; margin-bottom: 12px; }
.secao-titulo::before { content: '// '; color: var(--cinza-borda); }
.secao-header-acao { display: flex; align-items: center; justify-content: space-between; }

/* Serviços */
.servicos-lista { display: flex; flex-direction: column; gap: 8px; }
.servico-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; background: var(--cinza-card); border: 1px solid var(--cinza-borda); border-radius: var(--radius); flex-wrap: wrap; }
.servico-info { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; flex: 1; }
.servico-titulo { font-size: 13px; font-weight: 600; color: var(--branco); }
.servico-desc   { font-size: 11px; color: var(--cinza-suave); }
.servico-preco  { font-family: var(--mono); font-size: 12px; color: var(--amarelo); font-weight: 600; }
.servico-acoes  { display: flex; align-items: center; gap: 8px; }
.btn-disponivel { display: flex; align-items: center; gap: 5px; font-family: var(--mono); font-size: 10px; font-weight: 600; padding: 4px 10px; border-radius: 999px; border: 1px solid; cursor: pointer; transition: all .18s; background: transparent; }
.btn-disponivel.on  { border-color: var(--verde-mid); color: var(--verde-claro); }
.btn-disponivel.off { border-color: var(--cinza-borda); color: var(--cinza-suave); }
.btn-sm { padding: 5px 10px; font-size: 12px; }

/* Avaliações */
.aval-card { background: var(--cinza-card); border: 1px solid var(--cinza-borda); border-radius: var(--radius); padding: 16px; margin-bottom: 8px; }
.aval-header { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
.aval-nome   { font-size: 13px; font-weight: 600; color: var(--branco); }
.aval-data   { font-family: var(--mono); font-size: 10px; color: var(--cinza-suave); }
.aval-nota   { margin-left: auto; color: var(--amarelo); font-size: 14px; letter-spacing: 1px; }
.aval-comentario { font-size: 13px; color: var(--cinza-suave); line-height: 1.6; font-style: italic; }

/* Perfil form */
.perfil-form { background: var(--cinza-card); border: 1px solid var(--cinza-borda); border-radius: var(--radius); padding: 20px; }

/* Busca no dashboard contratante */
.busca-dash .busca-row { display: flex; gap: 8px; flex-wrap: wrap; }
.busca-dash .input-wrap { position: relative; flex: 1; min-width: 200px; }

/* Card topo */
.card-top  { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
.card-nome { font-weight: 700; font-size: 14px; color: var(--branco); }
.card-bairro { font-family: var(--mono); font-size: 11px; color: var(--cinza-suave); margin-top: 2px; display: flex; align-items: center; gap: 3px; }
.card-desc   { font-size: 12px; color: var(--cinza-suave); line-height: 1.6; margin-bottom: 12px; }
.card-footer { display: flex; align-items: center; justify-content: space-between; }

/* Modal */
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.7); z-index: 200; display: flex; align-items: center; justify-content: center; padding: 16px; }
.modal-box     { background: var(--cinza-card); border: 1px solid var(--cinza-borda); border-top: 2px solid var(--amarelo); border-radius: var(--radius); width: 100%; max-width: 480px; max-height: 90vh; overflow-y: auto; }
.modal-header  { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid var(--cinza-borda); }
.modal-titulo  { font-size: 16px; font-weight: 700; }
.modal-fechar  { background: transparent; border: none; color: var(--cinza-suave); cursor: pointer; font-size: 18px; padding: 4px; }
.modal-fechar:hover { color: var(--branco); }
.modal-body    { padding: 20px; }

/* Estado vazio */
.estado-vazio { text-align: center; padding: 48px 20px; color: var(--cinza-suave); }
.vazio-icon   { font-size: 40px; margin-bottom: 12px; }
.estado-vazio p { margin-bottom: 16px; font-size: 14px; }

/* Responsivo */
@media (max-width: 600px) {
  .dash-wrap { padding: 0 14px; }
  .perfil-header { flex-direction: column; align-items: flex-start; }
  .abas { gap: 0; }
  .aba-btn span { display: none; }
  .aba-btn { padding: 10px 14px; }
  .estat-grid { grid-template-columns: repeat(2, 1fr); }
  .servico-row { flex-direction: column; align-items: flex-start; }
  .cards-grid { grid-template-columns: 1fr; }
}
`;

// Injeta estilos e monta o React
const styleEl = document.createElement('style');
styleEl.textContent = estilos;
document.head.appendChild(styleEl);

const root = ReactDOM.createRoot(document.getElementById('root'));
root.render(<App />);
