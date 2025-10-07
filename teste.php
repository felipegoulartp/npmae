<?php
// teste.php - Nova interface que substitui index.php
// -------------------------------------------------
// Tarefa mínima do bloco PHP:
//  - autenticar usuário (meio-minimamente via session)
//  - buscar dados_json do cardapio_projetos (se project_id for informado e pertence ao usuário)
// Todo o restante de dados vem da API api/data_source.php
// -------------------------------------------------

@session_name("CARDAPIOSESSID");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// === AUTENTICAÇÃO (ajuste conforme sua lógica real) ===
// Aqui eu assumo que você já autenticou o usuário em outro ponto e definiu $_SESSION['user_id'].
$logged_user_id = $_SESSION['user_id'] ?? null;
if (!$logged_user_id) {
    // Redirecionar para login ou exibir mensagem mínima (ajuste conforme necessidade)
    header('Location: /login.php');
    exit;
}

// === Conexão DB para buscar o projeto de cardápio (dados_json) ===
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;
$cardapio_json = null;
$project_meta = null;

if ($project_id) {
    try {
        require_once __DIR__ . '/includes/db_connect.php'; // deve definir $pdo
        $stmt = $pdo->prepare("SELECT dados_json, nome_projeto, usuario_id FROM cardapio_projetos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $project_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            // segurança: só carregar se pertence ao usuário (ou se tiver permissão)
            if ((int)$row['usuario_id'] !== (int)$logged_user_id) {
                // não autorizado a ver este projeto
                $cardapio_json = null;
                $project_meta = ['warning' => 'Projeto existe mas não pertence ao usuário.'];
            } else {
                $cardapio_json = $row['dados_json'];
                $project_meta = ['nome_projeto' => $row['nome_projeto']];
            }
        }
    } catch (\Throwable $e) {
        error_log("Erro ao carregar projeto em teste.php: " . $e->getMessage());
        $cardapio_json = null;
    }
}

// Se nenhum projeto informado, $cardapio_json fica null — o front-end trata criar novo state.

?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>NutriPNAE — Montagem de Cardápio</title>

<!-- jQuery (a versão que seu projeto usa) -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<!-- Estilos mínimos para overlay e tabela (ajuste para sua aparência original) -->
<style>
  body { font-family: Arial, sans-serif; margin:0; padding:0; background:#fafafa; color:#222; }
  .topbar { background:#2f7a3f; color:#fff; padding:12px 18px; }
  .container { padding:18px; max-width:1200px; margin:0 auto; }
  .overlay-loading {
      position:fixed; left:0; top:0; right:0; bottom:0;
      background:rgba(0,0,0,0.45); color:#fff; display:flex;
      align-items:center; justify-content:center; z-index:9999;
      font-size:18px;
  }
  .cardapio-table { width:100%; border-collapse:collapse; margin-top:16px; }
  .cardapio-table th, .cardapio-table td { border:1px solid #ddd; padding:8px; text-align:left; }
  .cardapio-controls { margin-top:12px; display:flex; gap:8px; }
  .btn { background:#2f7a3f; color:#fff; border:none; padding:8px 12px; cursor:pointer; border-radius:4px; }
  .btn.secondary { background:#777; }
  .search-input { padding:6px 8px; width:100%; box-sizing:border-box; }
  .small-muted { color:#666; font-size:13px; }
</style>
</head>
<body>
  <div class="topbar">
    <strong>NutriPNAE</strong> — Montagem de Cardápio
    <?php if ($project_meta['nome_projeto'] ?? false): ?>
      &nbsp; &mdash; <?=htmlspecialchars($project_meta['nome_projeto'])?>
    <?php endif; ?>
  </div>

  <div class="container">
    <div class="cardapio-controls">
      <input id="searchFood" class="search-input" placeholder="Pesquisar alimento ou ficha técnica..." />
      <button id="btnNewRow" class="btn">Adicionar linha</button>
      <button id="btnSave" class="btn secondary">Salvar projeto (local)</button>
    </div>

    <!-- Área onde a tabela do cardápio será renderizada -->
    <div id="cardapioWrapper">
      <table id="cardapioTable" class="cardapio-table" aria-label="Tabela de cardápio">
        <thead>
          <tr>
            <th>#</th>
            <th>Alimento / Preparação</th>
            <th>Porção (g)</th>
            <th>Qtd</th>
            <th>Kcal</th>
            <th>Proteína (g)</th>
            <th>Carboidratos (g)</th>
            <th>Lipídios (g)</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <!-- preenchido por JS -->
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px;">
      <span class="small-muted">Dados carregados do servidor. Utilize a busca para localizar alimentos ou receitas (fichas).</span>
    </div>
  </div>

  <!-- Overlay de carregando -->
  <div id="overlayLoading" class="overlay-loading" style="display:none;">
    Carregando dados... aguarde.
  </div>

<script>
/*
  Front-end logic:
   - Exibe overlay "Carregando..." ao iniciar
   - Faz AJAX GET para api/data_source.php?action=get_initial_data
   - Recebe JSON com alimentosCompletos, alimentosIdNomeMap, todasPorcoesDb, todosPnaeRef
   - Popula variáveis JS e renderiza tabela usando o cardapio_json carregado pelo PHP (se existir)
   - Código modular: adapte funções render/addRow/updateTotals para sua versão completa do index.php
*/

// Variáveis globais preenchidas pela API
let alimentosCompletos = {};       // mapa id => objeto
let alimentosIdNomeMap = {};       // id => nome
let todasPorcoesDb = {};           // faixa => {alimentoId: porcao_g}
let todosPnaeRef = {};             // id => {faixa: nome}
let appState = {
    rows: [] // estrutura: [{id: uuid, alimentoId: "...", porcao_g: 100, qty:1, computed:{kcal:0, proteina:0,...}}]
};

// Cardápio salvo vindo do PHP (dados_json). Pode ser null.
const serverCardapioJson = <?= json_encode($cardapio_json, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;

// Exibir overlay
function showLoading() { $('#overlayLoading').show(); }
function hideLoading() { $('#overlayLoading').hide(); }

// Util: gerar ID simples
function uid(prefix = '') {
    return prefix + Math.random().toString(36).substr(2,9);
}

// Chamada inicial
$(function() {
    showLoading();

    $.ajax({
        url: '/api/data_source.php',
        method: 'GET',
        data: { action: 'get_initial_data' },
        dataType: 'json',
        success: function(resp) {
            if (!resp || resp.success !== true) {
                alert('Falha ao carregar dados iniciais: ' + (resp && resp.data && resp.data.message ? resp.data.message : 'Resposta inválida'));
                hideLoading();
                return;
            }

            const d = resp.data;
            alimentosCompletos = d.alimentosCompletos || {};
            alimentosIdNomeMap = d.alimentosIdNomeMap || {};
            todasPorcoesDb = d.todasPorcoesDb || {};
            todosPnaeRef = d.todosPnaeRef || {};

            // Se o servidor trouxe um cardápio salvo (dados_json), parse e usar como estado inicial
            if (serverCardapioJson) {
                try {
                    const parsed = JSON.parse(serverCardapioJson);
                    // Tentar mapear a estrutura mais comum: { rows: [...] } ou array de items
                    if (parsed && Array.isArray(parsed.rows)) {
                        appState.rows = parsed.rows;
                    } else if (parsed && parsed.rows) {
                        appState.rows = parsed.rows;
                    } else if (Array.isArray(parsed)) {
                        // talvez seja um array direto
                        appState.rows = parsed;
                    } else {
                        // se o formato for outro, tentar approximate (mantemos vazio)
                        console.warn('Formato de dados_json não reconhecido — carregando estado vazio.');
                    }
                } catch (err) {
                    console.warn('Não foi possível parsear dados_json do servidor.', err);
                }
            }

            // Se não houver rows, inicializar com 1 linha vazia
            if (!appState.rows || appState.rows.length === 0) {
                appState.rows = [createEmptyRow()];
            }

            renderTable();
            hideLoading();
        },
        error: function(xhr, status, err) {
            hideLoading();
            alert('Erro ao chamar API de dados iniciais: ' + err);
        }
    });

    // eventos UI
    $('#btnNewRow').on('click', function() {
        appState.rows.push(createEmptyRow());
        renderTable();
    });

    $('#btnSave').on('click', function() {
        // Salvar apenas localmente: abrir console com JSON. Substitua por chamada AJAX para salvar no servidor.
        const payload = JSON.stringify({ rows: appState.rows });
        console.log('Salvar payload ->', payload);
        alert('JSON do projeto pronto no console. Implemente endpoint de salvamento conforme necessário.');
    });

    $('#searchFood').on('input', function() {
        const q = $(this).val().trim().toLowerCase();
        // pode melhorar com debounce; aqui busca simples e filtra lista de sugestões (não implementado visualmente)
        // Exemplo: console mostrar resultados
        if (q.length >= 2) {
            const results = [];
            for (const id in alimentosCompletos) {
                const nome = (alimentosCompletos[id].nome || '').toLowerCase();
                if (nome.indexOf(q) !== -1) results.push({ id, nome: alimentosCompletos[id].nome });
                if (results.length >= 20) break;
            }
            console.log('Busca: ', q, results.slice(0,20));
        }
    });
});

// Cria uma linha vazia padronizada
function createEmptyRow() {
    return {
        id: uid('row_'),
        alimentoId: null, // id do alimento/ficha
        porcao_g: 100,
        qty: 1,
        computed: { kcal:0, proteina:0, carboidratos:0, lipideos:0 }
    };
}

// Função que consulta nutrientes do alimento (localmente, pois API já forneceu 'nutrientes' para ingredientes base e fichas têm ingredientes)
// Se alimento é preparo (isPreparacao = true), não calcula agregados aqui (poderia expandir somando ingredientes)
function computeNutrientsForRow(row) {
    const alimento = alimentosCompletos[row.alimentoId];
    if (!alimento) {
        row.computed = { kcal:0, proteina:0, carboidratos:0, lipideos:0 };
        return;
    }

    // Caso tenhamos 'nutrientes' embutidos (ingredientes básicos), usar cálculo simples proporcional
    if (!alimento.isPreparacao && alimento.nutrientes) {
        const factor = (row.porcao_g / (alimento.porcao_padrao || 100)) * row.qty;
        row.computed.kcal = (alimento.nutrientes.kcal || 0) * factor;
        row.computed.proteina = (alimento.nutrientes.proteina || 0) * factor;
        row.computed.carboidratos = (alimento.nutrientes.carboidratos || 0) * factor;
        row.computed.lipideos = (alimento.nutrientes.lipideos || 0) * factor;
        return;
    }

    // Caso seja uma preparação (ficha técnica) com ingredientes listados, somar os ingredientes
    if (alimento.isPreparacao && Array.isArray(alimento.ingredientes) && alimento.ingredientes.length > 0) {
        // Soma simples: para cada ingrediente, buscar dados em alimentosCompletos e agregar
        let totals = { kcal:0, proteina:0, carboidratos:0, lipideos:0 };
        for (const ing of alimento.ingredientes) {
            const ingFoodId = String(ing.foodId);
            const ingQty = parseFloat(ing.qty) || 0; // peso bruto g
            const ingFc = parseFloat(ing.fc) || 1.0;
            const ingBase = alimentosCompletos[ingFoodId];
            if (!ingBase || !ingBase.nutrientes) continue;
            // assumimos nutrientes por 100g (ou conforme porcao_padrao)
            const basePorcao = ingBase.porcao_padrao || 100;
            const factor = (ingQty * ingFc) / basePorcao;
            totals.kcal += (ingBase.nutrientes.kcal || 0) * factor;
            totals.proteina += (ingBase.nutrientes.proteina || 0) * factor;
            totals.carboidratos += (ingBase.nutrientes.carboidratos || 0) * factor;
            totals.lipideos += (ingBase.nutrientes.lipideos || 0) * factor;
        }
        // ajustar proporcionalmente por porcao selecionada
        const fichePorcao = alimento.porcao_padrao || 100;
        const globalFactor = (row.porcao_g / fichePorcao) * row.qty;
        row.computed.kcal = totals.kcal * globalFactor;
        row.computed.proteina = totals.proteina * globalFactor;
        row.computed.carboidratos = totals.carboidratos * globalFactor;
        row.computed.lipideos = totals.lipideos * globalFactor;
        return;
    }

    // Fallback: zero
    row.computed = { kcal:0, proteina:0, carboidratos:0, lipideos:0 };
}

// Renderiza toda a tabela
function renderTable() {
    const $tbody = $('#cardapioTable tbody').empty();
    appState.rows.forEach((row, idx) => {
        computeNutrientsForRow(row);

        const alimentoNome = alimentosIdNomeMap[row.alimentoId] || '<selecionar alimento>';
        const $tr = $('<tr>').attr('data-row-id', row.id);
        $tr.append($('<td>').text(idx + 1));
        $tr.append($('<td>').append(
            $('<select>').addClass('select-food').attr('data-row-id', row.id).append(
                // popular options
                (function(){
                    const frag = document.createDocumentFragment();
                    // opção vazia
                    const opt0 = document.createElement('option');
                    opt0.value = '';
                    opt0.textContent = '-- selecionar --';
                    frag.appendChild(opt0);
                    for (const id in alimentosCompletos) {
                        const opt = document.createElement('option');
                        opt.value = id;
                        opt.textContent = alimentosCompletos[id].nome || ('#' + id);
                        if (row.alimentoId == id) opt.selected = true;
                        frag.appendChild(opt);
                    }
                    return frag;
                })()
            )
        ));
        $tr.append($('<td>').append($('<input type="number" min="1" class="input-porcao" />').val(row.porcao_g).attr('data-row-id', row.id)));
        $tr.append($('<td>').append($('<input type="number" min="0.1" step="0.1" class="input-qty" />').val(row.qty).attr('data-row-id', row.id)));
        $tr.append($('<td>').addClass('cell-kcal').text(round(row.computed.kcal)));
        $tr.append($('<td>').addClass('cell-prot').text(round(row.computed.proteina)));
        $tr.append($('<td>').addClass('cell-carb').text(round(row.computed.carboidratos)));
        $tr.append($('<td>').addClass('cell-lip').text(round(row.computed.lipideos)));
        $tr.append($('<td>').append(
            $('<button class="btn btn-remove">Remover</button>').attr('data-row-id', row.id)
        ));
        $tbody.append($tr);
    });

    // eventos dinâmicos (delegação)
    $('#cardapioTable').off('change', '.select-food').on('change', '.select-food', function() {
        const rowId = $(this).attr('data-row-id');
        const val = $(this).val();
        const row = appState.rows.find(r => r.id === rowId);
        if (!row) return;
        row.alimentoId = val || null;
        // ajustar porcao padrão do alimento selecionado (se disponível)
        if (val && alimentosCompletos[val]) {
            row.porcao_g = alimentosCompletos[val].porcao_padrao || row.porcao_g;
        }
        renderTable();
    });

    $('#cardapioTable').off('input', '.input-porcao').on('input', '.input-porcao', function() {
        const rowId = $(this).attr('data-row-id');
        const val = parseFloat($(this).val()) || 0;
        const row = appState.rows.find(r => r.id === rowId);
        if (!row) return;
        row.porcao_g = val;
        renderTable();
    });

    $('#cardapioTable').off('input', '.input-qty').on('input', '.input-qty', function() {
        const rowId = $(this).attr('data-row-id');
        const val = parseFloat($(this).val()) || 0;
        const row = appState.rows.find(r => r.id === rowId);
        if (!row) return;
        row.qty = val;
        renderTable();
    });

    $('#cardapioTable').off('click', '.btn-remove').on('click', '.btn-remove', function() {
        const rowId = $(this).attr('data-row-id');
        appState.rows = appState.rows.filter(r => r.id !== rowId);
        renderTable();
    });

    // atualizar totals ao fim
    updateTotalsFooter();
}

function updateTotalsFooter() {
    // Pode adicionar uma linha de totals; por enquanto apenas log
    let totals = { kcal:0, proteina:0, carboidratos:0, lipideos:0 };
    appState.rows.forEach(r => {
        totals.kcal += (r.computed.kcal || 0);
        totals.proteina += (r.computed.proteina || 0);
        totals.carboidratos += (r.computed.carboidratos || 0);
        totals.lipideos += (r.computed.lipideos || 0);
    });
    // Mostrar totals em console e atualizar um rodapé se desejar
    console.log('Totals:', totals);
}

// arredonda com 2 casas
function round(v) { return (Math.round((v||0)*100)/100).toFixed(2); }

</script>
</body>
</html>
