// js/cardapio.js - Lógica da Página de Montagem de Cardápios

$(document).ready(function() {
    // Ações de inicialização e manipuladores de eventos
    $('#add-refeicao-btn').on('click', function(e) { e.preventDefault(); if ($(this).prop('disabled') || typeof dadosBaseOk === 'undefined' || !dadosBaseOk) { console.warn("Adicionar refeição bloqueado:", { btnDisabled: $(this).prop('disabled'), dadosBaseOk }); return; } addNewRefeicaoRow(); });
    const currentProjectId = $('#current-project-id').val(); const statusMessage = $('#status-message'); const faixaEtariaSelect = $('#faixa-etaria-select');
    const $tableBody = $('#cardapio-grid tbody'); const $tableHead = $('#cardapio-grid thead'); let saveTimeout; let isSaving = false;
    const saveStatusSpan = $('#save-status');
    const referenciaValoresPnae = { 'bercario': { faixa: 'Creche (7-11 meses)', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', label: '65%' },{ key: 'ca_mg', label: 'Ca(mg)' },{ key: 'fe_mg', label: 'Fe(mg)' },{ key: 'vita_ug', label: 'Vit.A(µg)' },{ key: 'vitc_mg', label: 'Vit.C(mg)' } ], refs: [ { nivel: '30% VET', n_ref: '2', valores: { energia: 203, proteina_g_10: 5, proteina_g_15: 8, lipidio_g_15: 3, lipidio_g_30: 7, carboidrato_g_55: 28, carboidrato_g_65: 33, ca_mg: 78, fe_mg: 2.1, vita_ug: 150, vitc_mg: 15 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 475, proteina_g_10: 12, proteina_g_15: 18, lipidio_g_15: 8, lipidio_g_30: 16, carboidrato_g_55: 65, carboidrato_g_65: 77, ca_mg: 182, fe_mg: 4.8, vita_ug: 350, vitc_mg: 35 } } ] }, 'creche': { faixa: 'Creche (1-3 anos)', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', label: '65%' },{ key: 'ca_mg', label: 'Ca(mg)' },{ key: 'fe_mg', label: 'Fe(mg)' },{ key: 'vita_ug', label: 'Vit.A(µg)' },{ key: 'vitc_mg', label: 'Vit.C(mg)' } ], refs: [ { nivel: '30% VET', n_ref: '2', valores: { energia: 304, proteina_g_10: 8, proteina_g_15: 11, lipidio_g_15: 5, lipidio_g_30: 10, carboidrato_g_55: 42, carboidrato_g_65: 49, ca_mg: 150, fe_mg: 0.9, vita_ug: 63, vitc_mg: 3.9 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 708, proteina_g_10: 18, proteina_g_15: 27, lipidio_g_15: 12, lipidio_g_30: 24, carboidrato_g_55: 97, carboidrato_g_65: 115, ca_mg: 350, fe_mg: 2.1, vita_ug: 147, vitc_mg: 9.1 } } ] }, 'pre_escola': { faixa: 'Pré-escola', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', label: '65%' },{ key: 'na_mg', label: 'Na(mg)' } ], refs: [ { nivel: '20% VET', n_ref: '1', valores: { energia: 270, proteina_g_10: 7, proteina_g_15: 10, lipidio_g_15: 5, lipidio_g_30: 9, carboidrato_g_55: 37, carboidrato_g_65: 44, na_mg: 600 } }, { nivel: '30% VET', n_ref: '2', valores: { energia: 405, proteina_g_10: 10, proteina_g_15: 15, lipidio_g_15: 7, lipidio_g_30: 14, carboidrato_g_55: 56, carboidrato_g_65: 66, na_mg: 800 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 945, proteina_g_10: 24, proteina_g_15: 35, lipidio_g_15: 16, lipidio_g_30: 32, carboidrato_g_55: 130, carboidrato_g_65: 154, na_mg: 1400 } } ] }, 'fund_6_10': { faixa: 'Ens. Fund. (6-10 anos)', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', label: '65%' },{ key: 'na_mg', label: 'Na(mg)' } ], refs: [ { nivel: '20% VET', n_ref: '1', valores: { energia: 329, proteina_g_10: 8, proteina_g_15: 12, lipidio_g_15: 5, lipidio_g_30: 11, carboidrato_g_55: 45, carboidrato_g_65: 53, na_mg: 600 } }, { nivel: '30% VET', n_ref: '2', valores: { energia: 493, proteina_g_10: 12, proteina_g_15: 18, lipidio_g_15: 8, lipidio_g_30: 16, carboidrato_g_55: 68, carboidrato_g_65: 80, na_mg: 800 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 1150, proteina_g_10: 29, proteina_g_15: 43, lipidio_g_15: 19, lipidio_g_30: 38, carboidrato_g_55: 158, carboidrato_g_65: 187, na_mg: 1400 } } ] }, 'fund_11_15': { faixa: 'Ens. Fund. (11-15 anos)', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', label: '65%' },{ key: 'na_mg', label: 'Na(mg)' } ], refs: [ { nivel: '20% VET', n_ref: '1', valores: { energia: 473, proteina_g_10: 12, proteina_g_15: 18, lipidio_g_15: 8, lipidio_g_30: 16, carboidrato_g_55: 65, carboidrato_g_65: 77, na_mg: 600 } }, { nivel: '30% VET', n_ref: '2', valores: { energia: 710, proteina_g_10: 18, proteina_g_15: 27, lipidio_g_15: 12, lipidio_g_30: 24, carboidrato_g_55: 98, carboidrato_g_65: 115, na_mg: 800 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 1656, proteina_g_10: 41, proteina_g_15: 62, lipidio_g_15: 28, lipidio_g_30: 55, carboidrato_g_55: 228, carboidrato_g_65: 269, na_mg: 1400 } } ] }, 'medio': { faixa: 'Ensino Médio', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', 'label': '65%' },{ key: 'na_mg', label: 'Na(mg)' } ], refs: [ { nivel: '20% VET', n_ref: '1', valores: { energia: 543, proteina_g_10: 14, proteina_g_15: 20, lipidio_g_15: 9, lipidio_g_30: 18, carboidrato_g_55: 75, carboidrato_g_65: 88, na_mg: 600 } }, { nivel: '30% VET', n_ref: '2', valores: { energia: 815, proteina_g_10: 20, proteina_g_15: 31, lipidio_g_15: 14, lipidio_g_30: 27, carboidrato_g_55: 112, carboidrato_g_65: 132, na_mg: 800 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 1902, proteina_g_10: 48, proteina_g_15: 71, lipidio_g_15: 32, lipidio_g_30: 63, carboidrato_g_55: 262, carboidrato_g_65: 309, na_mg: 1400 } } ] }, 'eja_19_30': { faixa: 'EJA (19-30 anos)', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', 'label': '65%' },{ key: 'na_mg', label: 'Na(mg)' } ], refs: [ { nivel: '20% VET', n_ref: '1', valores: { energia: 477, proteina_g_10: 12, proteina_g_15: 18, lipidio_g_15: 8, lipidio_g_30: 16, carboidrato_g_55: 66, carboidrato_g_65: 77, na_mg: 600 } }, { nivel: '30% VET', n_ref: '2', valores: { energia: 715, proteina_g_10: 18, proteina_g_15: 27, lipidio_g_15: 12, lipidio_g_30: 24, carboidrato_g_55: 98, carboidrato_g_65: 116, na_mg: 800 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 1668, proteina_g_10: 42, proteina_g_15: 63, lipidio_g_15: 28, lipidio_g_30: 56, carboidrato_g_55: 229, carboidrato_g_65: 271, na_mg: 1400 } } ] }, 'eja_31_60': { faixa: 'EJA (31-60 anos)', colunas: [ { key: 'nivel', label: 'Ref. PNAE' }, { key: 'n_ref', label: 'Nº ref.' }, { key: 'energia', label: 'Kcal' }, { key: 'proteina_g_10', label: 'PTN (g) 10%' },{ key: 'proteina_g_15', label: '15%' },{ key: 'lipidio_g_15', label: 'LIP (g) 15%' },{ key: 'lipidio_g_30', label: '30%' },{ key: 'carboidrato_g_55', label: 'CHO (g) 55%' },{ key: 'carboidrato_g_65', 'label': '65%' },{ key: 'na_mg', label: 'Na(mg)' } ], refs: [ { nivel: '20% VET', n_ref: '1', valores: { energia: 459, proteina_g_10: 11, proteina_g_15: 17, lipidio_g_15: 8, lipidio_g_30: 15, carboidrato_g_55: 63, carboidrato_g_65: 75, na_mg: 600 } }, { nivel: '30% VET', n_ref: '2', valores: { energia: 689, proteina_g_10: 17, proteina_g_15: 26, lipidio_g_15: 11, lipidio_g_30: 23, carboidrato_g_55: 95, carboidrato_g_65: 112, na_mg: 800 } }, { nivel: '70% VET', n_ref: '3', valores: { energia: 1607, proteina_g_10: 40, proteina_g_15: 60, lipidio_g_15: 27, lipidio_g_30: 54, carboidrato_g_55: 221, carboidrato_g_65: 261, na_mg: 1400 } } ] } };
    if (loadError || !dadosBaseOk || !currentProjectId) { console.error("ERRO FATAL: Carregamento inicial falhou ou ID do projeto ausente. Script JS interrompido.");
        if (!loadError && !dadosBaseOk) { showStatus('error', 'Erro: Dados base de alimentos não carregados.', 'fa-database');
        } else if (!currentProjectId && !loadError) { showStatus('error', 'Erro: ID do projeto não especificado.', 'fa-link-slash');
        } $('.action-button, #faixa-etaria-select, input, select').prop('disabled', true).css('cursor', 'not-allowed'); return; }
    
    let alimentosParaModalListaJS = JSON.parse(JSON.stringify(alimentosCompletos));
    let requestActive = false; let calculationTimeout; let currentEditingLi = null;
    const mainSelectionModal = $('#selection-modal');
    const groupChoiceModal = $('#instance-group-choice-modal'); const novaPreparacaoModal = $('#nova-preparacao-modal');
    let modalCurrentSelections = new Set(); let foodInstanceGroupCounters = {};
    let groupChoiceQueue = []; let selectedItemLi = null; let gridHasChanged = false;
    let selectedItemsCollection = $(); let lastClickedLi = null;
    let targetCellForPaste = null; let internalClipboard = { type: null, itemsData: [] };
    
    // --- NOVA LÓGICA PARA O MODAL DE PREPARAÇÃO ---
    let prepCalculationTimeout;
    let prepRequestActive = false;

    function displayMessageBox(message, isConfirm = false, callback = null) {
        const $overlay = $('#custom-message-box-overlay');
        const $messageText = $('#message-box-text');
        const $closeBtn = $overlay.find('.message-box-close-btn');

        $messageText.html(message);
        $closeBtn.off('click');
        $overlay.find('.modal-button.cancel').remove();
        if (isConfirm) {
            const $cancelBtn = $('<button class="modal-button cancel" style="margin-right: 10px;">Cancelar</button>');
            $closeBtn.text('Confirmar').css('background-color', 'var(--color-primary)').on('click', () => {
                $overlay.fadeOut(150, () => { if (callback) callback(true); });
            });
            $cancelBtn.on('click', () => {
                $overlay.fadeOut(150, () => { if (callback) callback(false); });
            });
            $closeBtn.before($cancelBtn);
        } else {
            $closeBtn.text('OK').css('background-color', 'var(--color-primary)').on('click', () => {
                $overlay.fadeOut(150, () => { if (callback) callback(); });
            });
        }
        $overlay.css('display', 'flex').hide().fadeIn(200);
    }

    function showStatus(type, message, iconClass = 'fa-info-circle') { statusMessage.removeClass('loading error success warning info').addClass(`status ${type}`).html(`<i class="fas ${iconClass}"></i> ${message}`); }
    function sanitizeString(str) { if (typeof str !== 'string') return ''; return str.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/[^a-z0-9\s]/g, ''); }
    function generatePlacementId() { return `place_${Date.now()}_${Math.random().toString(36).substring(2, 9)}`; }
    function generateRefKey() { return `ref_dyn_${Date.now()}_${Math.random().toString(36).substring(2, 5)}`; }
    function generatePreparacaoId() { return `prep_${Date.now()}_${Math.random().toString(36).substring(2, 7)}`; }
    function getNextInstanceGroupNumber(foodId) { return (foodInstanceGroupCounters[foodId] || 0) + 1; }
    function findExistingInstanceGroups(foodId) { const groups = {}; diasKeys.forEach(dia => { if (!diasDesativados[dia] && cardapioAtual[dia]) { Object.keys(refeicoesLayout).forEach(refKey => { if (cardapioAtual[dia][refKey]) { cardapioAtual[dia][refKey].forEach(item => { if (item && item.foodId === foodId && item.instanceGroup && item.qty) { if (!(item.instanceGroup in groups)) { groups[item.instanceGroup] = item.qty; } } }); } }); } }); return Object.entries(groups).map(([group, qty]) => ({ group: parseInt(group, 10), qty: parseInt(qty, 10) })).sort((a, b) => a.group - b.group); }
    function initializeInstanceGroupCounters() { foodInstanceGroupCounters = {}; diasKeys.forEach(dia => { if (cardapioAtual[dia]) { Object.keys(refeicoesLayout).forEach(refKey => { if (cardapioAtual[dia][refKey] && Array.isArray(cardapioAtual[dia][refKey])) { cardapioAtual[dia][refKey].forEach(item => { if (item && item.foodId && item.instanceGroup) { const currentMax = foodInstanceGroupCounters[item.foodId] || 0; if (item.instanceGroup > currentMax) { foodInstanceGroupCounters[item.foodId] = item.instanceGroup; } } }); } }); } }); if (typeof initialInstanceGroups === 'object' && initialInstanceGroups !== null) { for (const foodId in initialInstanceGroups) { const initialMax = initialInstanceGroups[foodId]; const currentMax = foodInstanceGroupCounters[foodId] || 0; if (initialMax > currentMax) { foodInstanceGroupCounters[foodId] = initialMax; } } } }
    function htmlspecialchars(str) { if (typeof str !== 'string') return ''; const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }; return str.replace(/[&<>"']/g, m => map[m]); }
    function updateRemoveButtonsVisibility() { const totalRefeicoes = Object.keys(refeicoesLayout).length; $tableBody.find('tr').each(function(){ $(this).find('td.action-cell').css('visibility', totalRefeicoes > 1 ? 'visible' : 'hidden'); }); }
    function markGridChanged() { if (!currentProjectId) return; gridHasChanged = true; saveStatusSpan.text('Alterado').css('color', 'orange'); $('#save-project-btn').removeClass('saved').addClass('unsaved'); clearTimeout(saveTimeout); saveTimeout = setTimeout(saveProjectData, 5000); }
    function getGridStateForSaving() { return { refeicoes: { ...refeicoesLayout }, dias: { ...cardapioAtual }, datas_dias: { ...datasDias }, dias_desativados: { ...diasDesativados }, faixa_etaria_selecionada: faixaEtariaSelect.val() || null }; }
    function saveProjectData() { if (!gridHasChanged || isSaving || !currentProjectId) return; isSaving = true; gridHasChanged = false; saveStatusSpan.text('Salvando...').css('color', 'var(--color-info)'); $('#save-project-btn').prop('disabled', true); const dataToSave = getGridStateForSaving(); const jsonData = JSON.stringify(dataToSave); $.ajax({ url: 'save_project.php', method: 'POST', data: { projeto_id: currentProjectId, dados_json: jsonData }, dataType: 'json', success: function(response) { if (response.success) { saveStatusSpan.text('Salvo').css('color', 'var(--color-success)'); $('#save-project-btn').removeClass('unsaved').addClass('saved'); setTimeout(() => { if (!gridHasChanged) saveStatusSpan.text(''); }, 3000); } else { saveStatusSpan.text('Erro!').css('color', 'var(--color-error)'); gridHasChanged = true; $('#save-project-btn').removeClass('saved').addClass('unsaved'); displayMessageBox('Erro ao salvar: ' + (response.message || 'Desconhecido.')); } }, error: function() { saveStatusSpan.text('Falha!').css('color', 'var(--color-error)'); gridHasChanged = true; $('#save-project-btn').removeClass('saved').addClass('unsaved'); displayMessageBox('Erro comunicação ao salvar.'); }, complete: function() { isSaving = false; $('#save-project-btn').prop('disabled', false); } }); }
    $('#save-project-btn').on('click', function() { clearTimeout(saveTimeout); saveProjectData(); });
    function renderCardapioGrid() { $tableHead.empty(); $tableBody.empty(); let headerHtml = '<tr><th style="width: 120px;">Refeição</th><th style="width: 70px;">Horário</th>'; diasKeys.forEach(diaKey => { const diaNome = diasNomesMap[diaKey] || diaKey.toUpperCase(); const isDesativado = diasDesativados[diaKey] ?? false; const dataDia = datasDias[diaKey] ?? ''; const thClass = isDesativado ? 'dia-desativado' : ''; const btnClass = isDesativado ? 'active' : ''; const btnIcon = isDesativado ? 'fa-toggle-on' : 'fa-toggle-off'; const btnTitle = isDesativado ? `Ativar ${diaNome}` : `Desativar ${diaNome} (Feriado)`; headerHtml += `<th data-dia-col="${diaKey}" style="width: 250px;" class="${thClass}"><span class="dia-nome">${diaNome}</span><div class="dia-controles"><input type="text" class="dia-data-input" data-dia="${diaKey}" placeholder="dd/mm" title="Data" value="${htmlspecialchars(dataDia)}"><button type="button" class="toggle-feriado-btn ${btnClass}" data-dia="${diaKey}" title="${btnTitle}"><i class="fas ${btnIcon}"></i> Feriado</button></div></th>`; }); headerHtml += '<th style="width: 40px;">Ação</th></tr>'; $tableHead.html(headerHtml); if (typeof refeicoesLayout !== 'object' || refeicoesLayout === null || Object.keys(refeicoesLayout).length === 0) { $tableBody.html(`<tr><td colspan="${diasKeys.length + 3}" style="color:red;text-align:center;padding:20px;">Erro: Layout de refeições não carregado.</td></tr>`); return; } Object.entries(refeicoesLayout).forEach(([refKey, refInfo]) => { if (refInfo && typeof refInfo.label === 'string' && typeof refInfo.horario === 'string') { const rowHtml = createRowHTML(refKey, refInfo.label, refInfo.horario); $tableBody.append(rowHtml); } }); $tableBody.find('tr').each(function() { const row = $(this); const refKey = row.data('refeicao-key'); row.find('td.editable-cell').each(function(){ const cell = $(this); const diaKey = cell.data('dia'); let itemsDaCelula = (cardapioAtual?.[diaKey]?.[refKey]) ? cardapioAtual[diaKey][refKey] : []; if (!Array.isArray(itemsDaCelula)) itemsDaCelula = []; updateCellDisplay(cell, itemsDaCelula); }); }); updateRemoveButtonsVisibility(); }
    function createRowHTML(k, l, h) { let cHtml = ''; diasKeys.forEach(d => { const dN = diasNomesMap[d] || d.toUpperCase(); const isD = diasDesativados[d] ?? false; const dC = isD ? ' dia-desativado':''; const iDC = (cardapioAtual?.[d]?.[k]) ? cardapioAtual[d][k] : []; const iJ = JSON.stringify(iDC); cHtml += `<td class="editable-cell${dC}" data-label="${dN}" data-dia="${d}" title="Add/Colar"><button type="button" class="add-item-cell-btn" title="Add ${dN} - ${htmlspecialchars(l)}"><i class="fas fa-plus"></i></button><ul class="selected-items-list" data-selecionados='${htmlspecialchars(iJ)}'>${iDC.length === 0 ? '<li class="placeholder">- Vazio -</li>' : ''}</ul></td>`; }); return `<tr data-refeicao-key="${k}"><td class="label-cell refeicao-label" data-label="Ref." title="Editar"><span class="editable-label">${htmlspecialchars(l)}</span><input type="text" class="label-input" value="${htmlspecialchars(l)}"></td><td class="label-cell horario-cell" data-label="Hor." title="Editar"><span class="editable-label">${htmlspecialchars(h)}</span><input type="text" class="label-input" value="${htmlspecialchars(h)}"></td>${cHtml}<td class="action-cell" data-label="Rem."><button type="button" class="remove-row-btn" title="Remover"><i class="fas fa-trash-alt"></i></button></td></tr>`;}
    function updateCellDisplay(cellElement, itemsData) { const listElement = cellElement.find('ul.selected-items-list'); listElement.empty(); if (itemsData && Array.isArray(itemsData) && itemsData.length > 0) { const sortedItems = [...itemsData].sort((a, b) => { const nA = alimentosIdNomeMap[a.foodId] || ''; const nB = alimentosIdNomeMap[b.foodId] || ''; const c = nA.localeCompare(nB, 'pt-BR', { sensitivity: 'base' }); if (c === 0) return (a.instanceGroup || 1) - (b.instanceGroup || 1); return c; }); sortedItems.forEach(item => { if (!item || typeof item.foodId==='undefined' || !alimentosIdNomeMap[item.foodId] || typeof item.instanceGroup==='undefined' || typeof item.placementId==='undefined') return; const fId=item.foodId.toString(), iG=item.instanceGroup, pId=item.placementId; const fN=alimentosIdNomeMap[fId]; const vQ=Math.max(1,parseInt(item.qty,10)||100); const isPrep=(alimentosCompletos?.[fId])?(alimentosCompletos[fId].isPreparacao??false):false; const li=$(`<li data-food-id="${fId}" data-instance-group="${iG}" data-placement-id="${pId}" title="Sel./Editar Qtd."></li>`); const nameS=$(`<span class="item-name"></span>`).text(fN).append(`<sup class="item-instance-group-number">${iG}</sup>`); if(isPrep)nameS.prepend('<i class="fas fa-mortar-pestle" style="color:var(--color-warning-dark);margin-right:4px;font-size:0.9em;" title="Prep."></i> '); const qtyWrapper = $(`<span class="qty-input-inline-wrapper"></span>`); const qtyInput = $(`<input type="number" class="item-qty-input-inline" value="${vQ}" min="1" step="1" title="Alterar quantidade (Grupo ${iG})">`); qtyWrapper.append(qtyInput).append('<span>g</span>'); const removeB=$(`<button class="item-remove-btn" title="Rem ${fN} (Grp ${iG})"><i class="fas fa-times"></i></button>`); const detD=$('<div class="item-details"></div>').append(nameS); const actD=$('<div class="item-actions"></div>').append(removeB); li.append(detD).append(qtyWrapper).append(actD); if(selectedItemsCollection.filter(`[data-placement-id="${pId}"]`).length > 0) li.addClass('item-selecionado'); listElement.append(li); }); } else { listElement.append('<li class="placeholder">- Vazio -</li>'); } }
    function addItemToCell(cellElement, foodId, instanceGroup, fixedQuantity) { if (!dadosBaseOk || cellElement.length === 0 || cellElement.hasClass('dia-desativado') || !foodId || !instanceGroup || !alimentosIdNomeMap[foodId]) return; const diaKey = cellElement.data('dia'); const refKey = cellElement.closest('tr').data('refeicao-key'); if (!cardapioAtual[diaKey]) cardapioAtual[diaKey] = {}; if (!cardapioAtual[diaKey][refKey]) cardapioAtual[diaKey][refKey] = []; let itemQty; if (fixedQuantity !== null && !isNaN(fixedQuantity) && fixedQuantity > 0) itemQty = parseInt(fixedQuantity, 10); else { const faixaKey = faixaEtariaSelect.val(); itemQty = (faixaKey && todasPorcoesDb?.[faixaKey]?.[foodId]) ? parseInt(todasPorcoesDb[faixaKey][foodId], 10) : (alimentosCompletos[foodId]?.porcao_padrao || 100); } itemQty = Math.max(1, isNaN(itemQty) ? 100 : itemQty); const newP = { foodId, qty: itemQty, instanceGroup, placementId: generatePlacementId() }; cardapioAtual[diaKey][refKey].push(newP); if (instanceGroup > (foodInstanceGroupCounters[foodId] || 0)) foodInstanceGroupCounters[foodId] = instanceGroup; cardapioAtual[diaKey][refKey].sort((a, b) => { const nA=alimentosIdNomeMap[a.foodId]||'', nB=alimentosIdNomeMap[b.foodId]||'', c=nA.localeCompare(nB,'pt-BR',{sensitivity:'base'}); return c===0?(a.instanceGroup||1)-(b.instanceGroup||1):c; }); cellElement.find('ul.selected-items-list').attr('data-selecionados', JSON.stringify(cardapioAtual[diaKey][refKey])); updateCellDisplay(cellElement, cardapioAtual[diaKey][refKey]); if (fixedQuantity !== null) updateQuantityForInstanceGroup(foodId, instanceGroup, itemQty); markGridChanged(); }
    function removeItemFromCell(liElement) { if (!liElement?.length || liElement.hasClass('placeholder')) return false; const pId = liElement.data('placement-id'); const cell = liElement.closest('td.editable-cell'); if (!pId || !cell.length || cell.hasClass('dia-desativado')) return false; const dK = cell.data('dia'); const rK = cell.closest('tr').data('refeicao-key'); if (!cardapioAtual?.[dK]?.[rK] || !Array.isArray(cardapioAtual[dK][rK])) return false; const initL = cardapioAtual[dK][rK].length; cardapioAtual[dK][rK] = cardapioAtual[dK][rK].filter(i => !(i && i.placementId === pId)); if (cardapioAtual[dK][rK].length < initL) { markGridChanged(); updateCellDisplay(cell, cardapioAtual[dK][rK]); return true; } return false; }
    function updateQuantityForInstanceGroup(foodId, instanceGroup, newQuantity) { let changed = false; newQuantity = Math.max(1, parseInt(newQuantity,10) || 1); diasKeys.forEach(dia => { if (cardapioAtual[dia]) { Object.keys(refeicoesLayout).forEach(refKey => { if (cardapioAtual[dia][refKey]) { let cellChanged = false; cardapioAtual[dia][refKey].forEach(item => { if (item && item.foodId === foodId && item.instanceGroup === instanceGroup && item.qty !== newQuantity) { item.qty = newQuantity; cellChanged = true; changed = true; } }); if (cellChanged) { const cellElement = $tableBody.find(`tr[data-refeicao-key="${refKey}"] td[data-dia="${dia}"]`); if(cellElement.length) { cellElement.find('ul.selected-items-list').attr('data-selecionados', JSON.stringify(cardapioAtual[dia][refKey])); updateCellDisplay(cellElement, cardapioAtual[dia][refKey]); } } } }); } }); if (changed) { markGridChanged(); triggerCalculation(); } }
    $tableBody.on('change blur', '.item-qty-input-inline', function(e) { const $input = $(this); const $li = $input.closest('li'); const foodId = $li.data('food-id').toString(); const instanceGroup = $li.data('instance-group'); let newQuantity = parseInt($input.val(), 10); if (isNaN(newQuantity) || newQuantity < 1) newQuantity = 1; $input.val(newQuantity); updateQuantityForInstanceGroup(foodId, instanceGroup, newQuantity); if(e.type === 'blur') $input.closest('td').find('ul.selected-items-list li.item-selecionado').removeClass('item-selecionado'); });
    $tableBody.on('click', '.item-qty-input-inline', function(e) { e.stopPropagation(); });
    $tableBody.on('keydown', '.item-qty-input-inline', function(e) { if (e.key === 'Enter') { e.preventDefault(); $(this).blur(); } });
    function updateGridQuantitiesForAgeGroup(newFaixaKey) { if (!newFaixaKey || !todasPorcoesDb?.[newFaixaKey]) return; const porcoesDaFaixa = todasPorcoesDb[newFaixaKey]; let globalChange = false; diasKeys.forEach(diaKey => { if (!diasDesativados[diaKey] && cardapioAtual[diaKey]) { Object.keys(refeicoesLayout).forEach(refKey => { if (cardapioAtual[diaKey][refKey]) { let cellDataChanged = false; cardapioAtual[diaKey][refKey].forEach(item => { if (item?.foodId && item.qty && item.instanceGroup && item.placementId) { const foodId = item.foodId.toString(); const newDefaultQty = parseInt(porcoesDaFaixa[foodId] ?? (alimentosCompletos[foodId]?.porcao_padrao || 100) , 10); const safeNewQty = Math.max(1, isNaN(newDefaultQty) ? 100 : newDefaultQty); if (item.qty !== safeNewQty) { item.qty = safeNewQty; cellDataChanged = true; globalChange = true; } } }); if (cellDataChanged) { const cellElement = $tableBody.find(`tr[data-refeicao-key="${refKey}"] td[data-dia="${diaKey}"]`); if (cellElement.length) { cellElement.find('ul.selected-items-list').attr('data-selecionados', JSON.stringify(cardapioAtual[diaKey][refKey])); updateCellDisplay(cellElement, cardapioAtual[diaKey][refKey]); } } } }); } }); if (globalChange) markGridChanged(); }
    function saveLabelEdit(inputElement) { if (!inputElement.hasClass('editing')) return; const newValue = inputElement.val().trim(); const spanElement = inputElement.siblings('span.editable-label'); const cellElement = inputElement.closest('td'); const rowElement = inputElement.closest('tr'); const refKey = rowElement.data('refeicao-key'); spanElement.text(newValue); inputElement.removeClass('editing').hide(); spanElement.removeClass('editing'); if (refKey && refeicoesLayout[refKey]) { if (cellElement.hasClass('refeicao-label')) { refeicoesLayout[refKey].label = newValue; } else if (cellElement.hasClass('horario-cell')) { refeicoesLayout[refKey].horario = newValue; } markGridChanged(); } }
    function addNewRefeicaoRow() {const newKey=generateRefKey(); const nums=Object.keys(refeicoesLayout).map(k=>refeicoesLayout[k].label.match(/REFEIÇÃO (\d+)/)).filter(m=>m).map(m=>parseInt(m[1])); const nextN=nums.length>0?Math.max(...nums)+1:Object.keys(refeicoesLayout).length+1; refeicoesLayout[newKey]={label:`NOVA REFEIÇÃO ${nextN}`,horario:"HH:MM"}; if(typeof cardapioAtual!=='object'||cardapioAtual===null)cardapioAtual={}; diasKeys.forEach(dK=>{if(typeof cardapioAtual[dK]!=='object'||cardapioAtual[dK]===null)cardapioAtual[dK]={};cardapioAtual[dK][newKey]=[];if(typeof datasDias[dK]==='undefined')datasDias[dK]='';if(typeof diasDesativados[dK]==='undefined')diasDesativados[dK]=false;}); renderCardapioGrid(); const newRE=$tableBody.find(`tr[data-refeicao-key="${newKey}"]`); if(newRE.length>0)newRE.find('.refeicao-label span.editable-label').click(); updateRemoveButtonsVisibility(); markGridChanged();}
    function openMainSelectionModal(cellElement) { if (!dadosBaseOk || cellElement.hasClass('dia-desativado')) return; const targetCell = cellElement; modalCurrentSelections.clear(); const diaKey = targetCell.data('dia'); const refeicaoKey = targetCell.closest('tr').data('refeicao-key'); const diaNome = diasNomesMap[diaKey] || diaKey; const refeicaoNome = targetCell.closest('tr').find('.refeicao-label .editable-label').text().trim() || refeicaoKey; mainSelectionModal.find('#modal-title').text(`Adicionar em: ${diaNome} - ${refeicaoNome}`); populateMainModalSearchList(''); mainSelectionModal.data('targetCell', targetCell); mainSelectionModal.css('display', 'flex').hide().fadeIn(200); mainSelectionModal.find('#modal-search').val('').focus(); }
    function populateMainModalSearchList(searchTerm) { const ulSearch = mainSelectionModal.find('.modal-search-list'); ulSearch.empty(); const term = sanitizeString(searchTerm); let count = 0; if (typeof alimentosParaModalListaJS === 'object' && alimentosParaModalListaJS !== null && Object.keys(alimentosParaModalListaJS).length > 0) { const sortedList = Object.values(alimentosParaModalListaJS).sort((a, b) => (a.nome || '').localeCompare(b.nome || '', 'pt-BR', { sensitivity: 'base' })); for (const itemData of sortedList) { const foodId = itemData.id; const nome = itemData.nome || 'Inválido'; const nomeSanitized = sanitizeString(nome); const isPrep = itemData.isPreparacao || false; if (term === '' || nomeSanitized.includes(term)) { const isChecked = modalCurrentSelections.has(foodId); ulSearch.append(createSearchListItem(foodId, nome, isChecked, isPrep)); count++; } } } if (count === 0) ulSearch.append('<li class="no-results">- Nenhum item -</li>'); }
    function createSearchListItem(id, name, isChecked, isPreparacao = false) { const li = $('<li></li>'); const label = $('<label></label>').attr('for', `mchk_${id}`); const checkbox = $('<input type="checkbox" class="modal-add-item-chk">').val(id).attr('id', `mchk_${id}`).prop('checked', isChecked); const span = $('<span></span>').text(` ${name}`); if (isPreparacao) { span.prepend('<i class="fas fa-mortar-pestle" style="color: var(--color-warning-dark); margin-right: 5px;" title="Prep."></i> '); } label.append(checkbox).append(span); li.append(label); return li; }
    mainSelectionModal.on('change', '.modal-add-item-chk', function() { const foodId = $(this).val(); if ($(this).is(':checked')) modalCurrentSelections.add(foodId); else modalCurrentSelections.delete(foodId); });
    mainSelectionModal.on('keyup', '#modal-search', function() { populateMainModalSearchList($(this).val()); });
    mainSelectionModal.on('click', '#modal-confirm', function() { if (!dadosBaseOk) return; const targetCell = mainSelectionModal.data('targetCell'); if (!targetCell?.length || targetCell.hasClass('dia-desativado')) { closeModal(mainSelectionModal); return; } const foodIdsToAdd = Array.from(modalCurrentSelections); if (foodIdsToAdd.length === 0) { closeModal(mainSelectionModal); return; } groupChoiceQueue = foodIdsToAdd.map(foodId => ({ foodId: foodId, targetCell: targetCell })); closeModal(mainSelectionModal); processNextGroupChoice(); });
    function processNextGroupChoice() { if (groupChoiceQueue.length === 0) { triggerCalculation(); return; } const currentChoice = groupChoiceQueue.shift(); const foodId = currentChoice.foodId; const targetCell = currentChoice.targetCell; if (!foodId || !targetCell?.length || targetCell.hasClass('dia-desativado')) { processNextGroupChoice(); return; } const foodName = alimentosIdNomeMap[foodId] || `ID ${foodId}`; const existingGroups = findExistingInstanceGroups(foodId); if (existingGroups.length > 0) { openGroupChoiceModal(foodId, foodName, targetCell, existingGroups); } else { addItemToCell(targetCell, foodId, 1, null); processNextGroupChoice(); } }
    function openGroupChoiceModal(foodId, foodName, targetCell, existingGroups) { groupChoiceModal.data({foodId, targetCellRef: { refKey:targetCell.closest('tr').data('refeicao-key'), diaKey:targetCell.data('dia') }}); groupChoiceModal.find('#group-choice-food-name').text(`Adicionar ${foodName}?`); const optList=groupChoiceModal.find('#group-choice-options').empty(); existingGroups.forEach((gI,idx)=>{ const li=$('<li></li>'), rId=`gc_${gI.group}`,lbl=$(`<label for="${rId}"></label>`),r=$('<input type="radio" name="group_choice" required>').attr('id',rId).val(gI.group).data('qty',gI.qty); if(idx===0)r.prop('checked',true); lbl.append(r).append(`<span class="group-option-label">Add ao Grupo ${gI.group}</span>`).append(`<span class="group-option-qty">(${gI.qty}g)</span>`); li.append(lbl); optList.append(li); }); const nextGN=getNextInstanceGroupNumber(foodId); const nLi=$('<li></li>'),nId='gc_new',nLbl=$(`<label for="${nId}"></label>`),nR=$('<input type="radio" name="group_choice" required>').attr('id',nId).val('new').data('next-group',nextGN); nLbl.append(nR).append(`<span class="option-label new-group-label">Novo Grupo (${nextGN})</span>`).append(`<span class="group-option-qty">(Qtd Padrão)</span>`); nLi.append(nLbl); optList.append(nLi); groupChoiceModal.css('display','flex').hide().fadeIn(150); }
    $('#group-choice-confirm').on('click', function() { if(!dadosBaseOk)return; const selOpt=groupChoiceModal.find('input[name="group_choice"]:checked'); if(!selOpt.length){displayMessageBox("Selecione uma opção para continuar.");return;} const sFoodId=groupChoiceModal.data('foodId'); const tcRef=groupChoiceModal.data('targetCellRef'); let tcFS=null; if(tcRef?.refKey&&tcRef?.diaKey)tcFS=$tableBody.find(`tr[data-refeicao-key="${tcRef.refKey}"] td.editable-cell[data-dia="${tcRef.diaKey}"]`); const cVal=selOpt.val(); let iG,qA=null; if(cVal==='new'){iG=selOpt.data('next-group');qA=null;}else{iG=parseInt(cVal,10);qA=selOpt.data('qty');} if(tcFS?.length&&!tcFS.hasClass('dia-desativado')&&sFoodId&&iG)addItemToCell(tcFS,sFoodId,iG,qA); else displayMessageBox("Erro ao adicionar item."); groupChoiceModal.removeData('foodId').removeData('targetCellRef'); closeModal(groupChoiceModal); processNextGroupChoice(); });
    // --- INÍCIO DA LÓGICA DO NOVO MODAL DE FICHA TÉCNICA ---

    // Abrir o modal
    $('#nova-preparacao-btn').on('click', function() {
        if (!dadosBaseOk) return;
        // Resetar campos
        novaPreparacaoModal.find('#prep-nome').val('');
        novaPreparacaoModal.find('#prep-rendimento').val('12');
        novaPreparacaoModal.find('#prep-porcao-g').val('100');
        novaPreparacaoModal.find('#prep-ingredient-search').val('');
        novaPreparacaoModal.find('#prep-search-results').empty().hide();
        novaPreparacaoModal.find('#prep-ingredients-tbody').html('<tr class="placeholder"><td colspan="5">- Nenhum ingrediente adicionado -</td></tr>');
        novaPreparacaoModal.find('#prep-modo-preparo').val('');
        
        // Resetar tabela nutricional
        clearPreparacaoNutriDisplay();
        $('#prep-nutri-title-portion-size').text('(100 g)');

        novaPreparacaoModal.css('display', 'flex').hide().fadeIn(200).find('#prep-nome').focus();
    });
    // Busca de ingredientes
    $('#prep-ingredient-search').on('keyup', function() { 
        const sT = sanitizeString($(this).val());
        const rUl = $('#prep-search-results').empty();
        if (sT.length < 2) { rUl.hide(); return; }
        let c = 0;
        if (typeof alimentosCompletos === 'object' && alimentosCompletos !== null) {
            const sBF = Object.values(alimentosCompletos).filter(i => i && !i.isPreparacao).sort((a,b) => (a.nome||'').localeCompare(b.nome||'','pt-BR',{sensitivity:'base'}));
            for (const f of sBF) {
                if (f?.id && f.nome && sanitizeString(f.nome).includes(sT)) {
                    rUl.append(`<li data-id="${f.id}" data-nome="${htmlspecialchars(f.nome)}">${htmlspecialchars(f.nome)}</li>`);
                    c++;
                }
            }
        }
        if (c === 0) rUl.append('<li class="no-results">- Nenhum resultado -</li>');
        rUl.show();
    });

    // Adicionar ingrediente da busca para a tabela
    $(document).on('click', '#prep-search-results li:not(.no-results)', function() {
        if (!dadosBaseOk) return;
        const foodId = $(this).data('id').toString();
        const foodName = $(this).data('nome');
        addIngredientToPrepTable(foodId, foodName);
        $('#prep-ingredient-search').val('').focus();
        $('#prep-search-results').empty().hide();
    });
    function addIngredientToPrepTable(foodId, foodName) {
        const tbody = $('#prep-ingredients-tbody');
        if(tbody.find(`tr[data-id="${foodId}"]`).length > 0) {
            displayMessageBox(`O ingrediente "${foodName}" já está na lista.`);
            return;
        }
        tbody.find('.placeholder').remove();
        const defaultQty = alimentosCompletos?.[foodId]?.porcao_padrao ?? 100;
        const newRow = `
            <tr data-id="${foodId}">
                <td>${htmlspecialchars(foodName)}</td>
                <td><input type="number" class="prep-ing-pl" value="${defaultQty}" min="1" step="1"></td>
                <td><input type="number" class="prep-ing-fc" value="1.00" min="0.1" step="0.01"></td>
                <td><span class="prep-ing-pb">${defaultQty.toFixed(2).replace('.',',')}</span></td>
                <td style="text-align:center;"><button type="button" class="prep-ing-remove-btn" title="Remover ${htmlspecialchars(foodName)}"><i class="fas fa-times-circle"></i></button></td>
            </tr>`;
        tbody.append(newRow);
        triggerPreparacaoCalculation();
    }

    // Remover ingrediente da tabela
    novaPreparacaoModal.on('click', '.prep-ing-remove-btn', function() {
        const row = $(this).closest('tr');
        const tbody = row.parent();
        row.remove();
        if (tbody.children().length === 0) {
            tbody.html('<tr class="placeholder"><td colspan="5">- Nenhum ingrediente adicionado -</td></tr>');
        }
        triggerPreparacaoCalculation();
    });
    // Atualizar Peso Bruto (PB) e disparar cálculo ao alterar PL ou FC
    novaPreparacaoModal.on('input', '.prep-ing-pl, .prep-ing-fc', function() {
        const row = $(this).closest('tr');
        const pl = parseFloat(row.find('.prep-ing-pl').val()) || 0;
        const fc = parseFloat(row.find('.prep-ing-fc').val()) || 0;
        const pb = pl * fc;
        row.find('.prep-ing-pb').text(pb.toFixed(2).replace('.',','));
        triggerPreparacaoCalculation();
    });
    // Atualizar o título do valor nutritivo
    novaPreparacaoModal.on('input', '#prep-porcao-g', function() {
        const porcao_g = parseInt($(this).val(), 10) || 100;
        $('#prep-nutri-title-portion-size').text(`(${porcao_g} g)`);
        triggerPreparacaoCalculation(); // Recalcular ao mudar peso da porção
    });
    novaPreparacaoModal.on('input', '#prep-rendimento', triggerPreparacaoCalculation);

    // Disparar o cálculo da preparação com debounce
    function triggerPreparacaoCalculation() {
        clearTimeout(prepCalculationTimeout);
        prepCalculationTimeout = setTimeout(calculatePreparacaoNutrients, 500);
    }

    // Função principal para calcular nutrientes da preparação
    function calculatePreparacaoNutrients() {
        if (prepRequestActive || !dadosBaseOk) return;
        const ingredients = [];
        $('#prep-ingredients-tbody tr:not(.placeholder)').each(function() {
            const row = $(this);
            const pbText = row.find('.prep-ing-pb').text().replace(',', '.');
            const qty = parseFloat(pbText) || 0;
            if (qty > 0) {
                ingredients.push({
                    id: row.data('id').toString(),
                    qty: qty,
                    is_prep: alimentosCompletos[row.data('id').toString()]?.isPreparacao ?? false
                });
            }
        });
        if (ingredients.length === 0) {
            clearPreparacaoNutriDisplay();
            return;
        }
        
        // Reutiliza a API de cálculo, enviando os ingredientes como um cardápio temporário
        const apiData = {
            cardapio: {
                'prep_calc_day': {
                    'prep_calc_meal': ingredients
                }
            },
            dias_ativos: ['prep_calc_day'],
            faixa_etaria: 'fund_6_10', // Faixa de referência, não impacta o cálculo bruto
            meta: { preparacoes_defs: {} }
        };
        prepRequestActive = true;
        $('#prep-calc-status').text('Calculando...').show();
        
        $.ajax({
            url: 'api_calculator.php',
            method: 'POST',
            data: { payload: JSON.stringify(apiData) },
            dataType: 'json',
            success: function(response) {
                if (response && response.daily_totals && response.daily_totals.prep_calc_day) {
                    updatePreparacaoNutriDisplay(response.daily_totals.prep_calc_day);
                    $('#prep-calc-status').text('Cálculo atualizado.').fadeOut(2000);
                } else {
                    $('#prep-calc-status').text('Erro no cálculo.').css('color', 'red');
                    console.error("Erro API Prep Calc:", response);
                }
            },
            error: function(jqXHR) {
                $('#prep-calc-status').text('Falha de comunicação.').css('color', 'red');
                console.error("Erro AJAX Prep Calc:", jqXHR.responseText);
            },
            complete: function() {
                prepRequestActive = false;
            }
        });
    }
    
    function updatePreparacaoNutriDisplay(totalNutrients) {
        const rendimento = parseInt($('#prep-rendimento').val(), 10) || 1;
        const porcao_g = parseInt($('#prep-porcao-g').val(), 10) || 100;
        let totalWeight = 0;
        $('#prep-ingredients-tbody .prep-ing-pb').each(function(){
            totalWeight += parseFloat($(this).text().replace(',', '.')) || 0;
        });
        // Fator de correção para ajustar os nutrientes do total para a porção
        // Se o peso total for 0, o fator é 0 para evitar divisão por zero.
        const factor = totalWeight > 0 ? (porcao_g / totalWeight) : 0;
        
        const nutriTable = $('#prep-nutri-table');
        const formatters = {
            kcal: v => v != null && !isNaN(v) ? Math.round(v).toLocaleString('pt-BR') : '0',
            g: v => v != null && !isNaN(v) ? v.toFixed(2).replace('.', ',') : '0,00',
            mg_int: v => v != null && !isNaN(v) ? Math.round(v).toLocaleString('pt-BR') : '0',
            mg_dec: v => v != null && !isNaN(v) ? v.toFixed(2).replace('.', ',') : '0,00'
        };

        const perPortion = {};
        for (const key in totalNutrients) {
            perPortion[key] = (totalNutrients[key] || 0) * factor;
        }

        nutriTable.find('td[data-nutrient="kcal"]').text(formatters.kcal(perPortion.kcal));
        nutriTable.find('td[data-nutrient="cho"]').text(formatters.g(perPortion.cho));
        nutriTable.find('td[data-nutrient="ptn"]').text(formatters.g(perPortion.ptn));
        nutriTable.find('td[data-nutrient="lpd"]').text(formatters.g(perPortion.lpd));
        nutriTable.find('td[data-nutrient="col"]').text(formatters.mg_dec(perPortion.col));
        nutriTable.find('td[data-nutrient="fib"]').text(formatters.g(perPortion.fib));
        nutriTable.find('td[data-nutrient="vita"]').text(formatters.mg_dec(perPortion.vita));
        nutriTable.find('td[data-nutrient="vitc"]').text(formatters.mg_dec(perPortion.vitc));
        nutriTable.find('td[data-nutrient="ca"]').text(formatters.mg_int(perPortion.ca));
        nutriTable.find('td[data-nutrient="fe"]').text(formatters.mg_dec(perPortion.fe));
        nutriTable.find('td[data-nutrient="na"]').text(formatters.mg_int(perPortion.na));
    }
    
    function clearPreparacaoNutriDisplay() {
        const nutriTable = $('#prep-nutri-table');
        nutriTable.find('td[data-nutrient]').each(function(){
            const nutrient = $(this).data('nutrient');
            if (['cho', 'ptn', 'lpd', 'col', 'fib', 'vita', 'vitc', 'fe'].includes(nutrient)) {
                $(this).text('0,00');
            } else {
                $(this).text('0');
            }
        });
        $('#prep-calc-status').hide();
    }

    // Salvar a preparação
    $('#prep-save').on('click', function() {
        if (!dadosBaseOk) { displayMessageBox("Dados base não carregados."); return; }

        const nomePrep = $('#prep-nome').val().trim();
        if (!nomePrep) { displayMessageBox("Insira um nome para a preparação."); $('#prep-nome').focus(); return; }

        const ingredientesDaNovaPrepa = [];
        $('#prep-ingredients-tbody tr:not(.placeholder)').each(function() {
            const foodId = $(this).data('id').toString();
            const pl = parseFloat($(this).find('.prep-ing-pl').val()) || 0;
            const fc = parseFloat($(this).find('.prep-ing-fc').val()) || 0;
            const pb = parseFloat($(this).find('.prep-ing-pb').text().replace(',', '.')) || 0;
            if (foodId && pl > 0 && fc > 0) {
                ingredientesDaNovaPrepa.push({ foodId, nomeOriginal: alimentosIdNomeMap[foodId], pl, fc, pb });
            }
        });
        if (ingredientesDaNovaPrepa.length === 0) { displayMessageBox("Adicione ingredientes à preparação."); $('#prep-ingredient-search').focus(); return; }
        
        const valoresNutricionais = {};
        $('#prep-nutri-table td[data-nutrient]').each(function() {
            valoresNutricionais[$(this).data('nutrient')] = $(this).text();
        });
        const newPrepId = generatePreparacaoId();
        const dadosNovaPreparacaoParaBackend = {
            id: newPrepId,
            nome: nomePrep,
            rendimento_porcoes: parseInt($('#prep-rendimento').val(), 10) || 1,
            porcao_padrao_g: parseInt($('#prep-porcao-g').val(), 10) || 100,
            modo_preparo: $('#prep-modo-preparo').val().trim(),
            ingredientes: ingredientesDaNovaPrepa,
            valores_nutricionais_porcao: valoresNutricionais,
            isPreparacao: true
        };
        $.ajax({
            url: 'preparacao_actions.php',
            method: 'POST',
            data: { action: 'create_preparacao', preparacao_data: JSON.stringify(dadosNovaPreparacaoParaBackend) },
            dataType: 'json',
            beforeSend: function() { $('#prep-save').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...'); },
            success: function(response) {
                if (response.success && response.todas_preparacoes_atualizadas && response.todas_preparacoes_atualizadas[newPrepId]) {
                    const prepSalva = response.todas_preparacoes_atualizadas[newPrepId];
                    alimentosCompletos[newPrepId] = { ...prepSalva, porcao_padrao: prepSalva.porcao_padrao_g };
                    alimentosIdNomeMap[newPrepId] = prepSalva.nome;
                    alimentosParaModalListaJS[newPrepId] = { ...alimentosCompletos[newPrepId] };
                    displayMessageBox(`Preparação "${htmlspecialchars(prepSalva.nome)}" criada com sucesso!`, false);
                    closeModal(novaPreparacaoModal);
                    if ($('#selection-modal').is(':visible')) {
                        populateMainModalSearchList($('#modal-search').val());
                    }
                } else {
                    displayMessageBox('Erro ao salvar preparação: ' + (response.message || 'Erro desconhecido.'), false);
                }
            },
            error: function(jqXHR) { displayMessageBox('Erro de comunicação ao salvar preparação.', false); console.error("Erro AJAX #prep-save:", jqXHR.responseText); },
            complete: function() { $('#prep-save').prop('disabled', false).html('<i class="fas fa-save"></i> Salvar Preparação'); }
        });
    });
    // --- FIM DA LÓGICA DO NOVO MODAL DE FICHA TÉCNICA ---

    function closeModal(modalElement) { modalElement.fadeOut(150, function() { $(this).css('display', 'none'); if (modalElement.is(mainSelectionModal)) { modalCurrentSelections.clear(); $(this).find('#modal-search').val(''); $(this).find('.modal-search-list').empty(); $(this).removeData('targetCell'); } if (modalElement.is(groupChoiceModal)) { $(this).find('#group-choice-options').empty(); $(this).removeData('foodId').removeData('targetCellRef'); } if (modalElement.is(novaPreparacaoModal)) { /* Reset já é feito na abertura */ } }); }
    $(document).on('click', '.modal-close-btn, #modal-cancel, #group-choice-cancel, #prep-cancel', function() { closeModal($(this).closest('.modal-overlay')); });
    $('.modal-overlay').on('click', function(e) { if ($(e.target).is($(this))) closeModal($(this)); });
    $(document).on('keydown', function(e) { if (e.key === "Escape") $('.modal-overlay:visible').each(function(){ closeModal($(this)); }); });
    function lerCardapioParaApi() { const cS = getGridStateForSaving(); let hI = false; const dAS = new Set(); diasKeys.forEach(dK => { if (!cS.dias_desativados[dK] && cS.dias[dK]) Object.values(cS.dias[dK]).forEach(rI => { if (Array.isArray(rI) && rI.length > 0) { hI = true; dAS.add(dK); } }); }); const fK = cS.faixa_etaria_selecionada; const dA = Array.from(dAS); if (!fK) return { error: 'faixa_etaria' }; if (!hI || dA.length === 0) return { error: 'sem_itens_ativos' }; const cA = {}; dA.forEach(dK => { cA[dK] = {}; if(cS.dias[dK]) Object.entries(cS.dias[dK]).forEach(([rK, i]) => { cA[dK][rK] = i.map(it => ({ id:it.foodId,qty:it.qty,is_prep:(alimentosCompletos?.[it.foodId]?.isPreparacao)??false })); }); }); const fD = { cardapio:cA, dias_ativos:dA, faixa_etaria:fK, refeicoes_info:cS.refeicoes, meta:{faixa_etaria_texto:$("#faixa-etaria-select option:selected").text().trim(), datas:cS.datas_dias, preparacoes_defs:{}, dias_keys:diasKeys }}; if(typeof alimentosCompletos==='object'){dA.forEach(d=>{if(cA[d])Object.values(cA[d]).forEach(rI=>{rI.forEach(it=>{if(it.is_prep&&alimentosCompletos[it.id]&&!fD.meta.preparacoes_defs[it.id])fD.meta.preparacoes_defs[it.id]={nome:alimentosCompletos[it.id].nome,ingredientes:alimentosCompletos[it.id].ingredientes};});});});} return fD; }
    function lerResultadosParaExport() { const r = { analise_diaria: {}, media_semanal: {} }; $('#resultados-diarios-table tbody tr').each(function() { const dK = $(this).attr('id').replace('daily-', ''); r.analise_diaria[dK] = {}; $(this).find('td[data-nutrient]').each(function() { r.analise_diaria[dK][$(this).data('nutrient')] = $(this).text(); }); }); $('#weekly-avg td[data-nutrient]').each(function() { r.media_semanal[$(this).data('nutrient')] = $(this).text(); }); return r; }
    function triggerCalculation() { if (!dadosBaseOk) return; clearTimeout(calculationTimeout); calculationTimeout = setTimeout(() => { initializeInstanceGroupCounters(); const dTS = lerCardapioParaApi(); if (dTS && !dTS.error) calcularNutrientes(dTS); else { limparResultados(); if (dTS?.error==='faixa_etaria') showStatus('warning', 'Selecione a faixa etária para calcular os nutrientes.', 'fa-users'); else if (dTS?.error==='sem_itens_ativos') showStatus('info', 'Adicione itens ao cardápio para calcular os nutrientes.', 'fa-info-circle'); else showStatus('info', 'Nenhum dado para calcular. Adicione itens ou selecione a faixa etária.', 'fa-info-circle'); } }, 600); }
    function calcularNutrientes(apiData) { if (requestActive || !dadosBaseOk) return; requestActive = true; showStatus('loading', 'Calculando...', 'fa-spinner fa-spin'); $('#calcular-nutrientes-btn').prop('disabled', true); $.ajax({ url: 'api_calculator.php', method: 'POST', data: { payload: JSON.stringify(apiData) }, dataType: 'json', success: function(response) { if (response && !response.error && response.daily_totals && response.weekly_average) { updateResultsDisplay(response.daily_totals, response.weekly_average); if (response.debug_errors?.length > 0) { showStatus('warning', 'Avisos. Ver console.', 'fa-exclamation-triangle'); console.warn("Avisos API:", response.debug_errors); } else showStatus('success', 'Cálculo OK!', 'fa-check-circle'); } else { const eM = response?.error || 'Inválida.'; limparResultados(); showStatus('error', `Erro ao calcular nutrientes: ${eM}`, 'fa-times-circle'); console.error("Erro API Calc:", response); } }, error: function(j,tS,eT) { console.error("Erro AJAX Calc:",tS,eT,j.responseText); limparResultados(); let d=`Erro ${j.status}: ${eT||tS}`; try{const err=JSON.parse(j.responseText);if(err?.error)d+=` - ${err.error}`; }catch(e){} showStatus('error', `Falha no cálculo: ${d}`, 'fa-server'); }, complete: function() { requestActive=false; $('#calcular-nutrientes-btn').prop('disabled', false); setTimeout(() => { if(!requestActive&&statusMessage.hasClass('loading'))showStatus('info','Pronto.','fa-info-circle');},800);}}); }
    function updateResultsDisplay(dailyTotals, weeklyAverage) { const ATWATER={ptn:4,lpd:9,cho:4}; const formatters={kcal:v=>v!=null&&!isNaN(v)?Math.round(v).toLocaleString('pt-BR'):'0',ptn:v=>v!=null&&!isNaN(v)?v.toFixed(1).replace('.',','):'0,0',lpd:v=>v!=null&&!isNaN(v)?v.toFixed(1).replace('.',','):'0,0',cho:v=>v!=null&&!isNaN(v)?v.toFixed(1).replace('.',','):'0,0',ca:v=>v!=null&&!isNaN(v)?Math.round(v).toLocaleString('pt-BR'):'0',fe:v=>v!=null&&!isNaN(v)?v.toFixed(1).replace('.',','):'0,0',vita:v=>v!=null&&!isNaN(v)?Math.round(v).toLocaleString('pt-BR'):'0',vitc:v=>v!=null&&!isNaN(v)?v.toFixed(1).replace('.',','):'0,0',na:v=>v!=null&&!isNaN(v)?Math.round(v).toLocaleString('pt-BR'):'0', ptn_kcal:v=>v!=null&&!isNaN(v)?v.toFixed(2).replace('.',','):'0,00',lpd_kcal:v=>v!=null&&!isNaN(v)?v.toFixed(2).replace('.',','):'0,00',cho_kcal:v=>v!=null&&!isNaN(v)?v.toFixed(2).replace('.',','):'0,00',ptn_vet:v=>v!=null&&!isNaN(v)&&v>0?Math.round(v)+'%':'-',lpd_vet:v=>v!=null&&!isNaN(v)&&v>0?Math.round(v)+'%':'-',cho_vet:v=>v!=null&&!isNaN(v)&&v>0?Math.round(v)+'%':'-'}; function calcVET(g,tk,af){if(tk>0&&g!=null&&!isNaN(g))return((g*af)/tk)*100;return null;} diasKeys.forEach(dia=>{const r=$(`#daily-${dia}`),dD=dailyTotals[dia]||{},tKD=dD.kcal; ['kcal','ptn','lpd','cho','ca','fe','vita','vitc','na'].forEach(n=>r.find(`td[data-nutrient="${n}"]`).text(formatters[n](dD[n]))); const pK=(dD.ptn!=null&&!isNaN(dD.ptn))?dD.ptn*ATWATER.ptn:null;const lK=(dD.lpd!=null&&!isNaN(dD.lpd))?dD.lpd*ATWATER.lpd:null;const cK=(dD.cho!=null&&!isNaN(dD.cho))?dD.cho*ATWATER.cho:null; r.find('td[data-nutrient="ptn_kcal"]').text(formatters.ptn_kcal(pK)); r.find('td[data-nutrient="lpd_kcal"]').text(formatters.lpd_kcal(lK)); r.find('td[data-nutrient="cho_kcal"]').text(formatters.cho_kcal(cK)); r.find('td[data-nutrient="ptn_vet"]').text(formatters.ptn_vet(calcVET(dD.ptn,tKD,ATWATER.ptn))); r.find('td[data-nutrient="lpd_vet"]').text(formatters.lpd_vet(calcVET(dD.lpd,tKD,ATWATER.lpd))); r.find('td[data-nutrient="cho_vet"]').text(formatters.cho_vet(calcVET(dD.cho,tKD,ATWATER.cho))); }); const aR=$(`#weekly-avg`),wA=weeklyAverage||{},tKA=wA.kcal; ['kcal','ptn','lpd','cho','ca','fe','vita','vitc','na'].forEach(n=>aR.find(`td[data-nutrient="${n}"]`).text(formatters[n](wA[n]))); const pKA=(wA.ptn!=null&&!isNaN(wA.ptn))?wA.ptn*ATWATER.ptn:null;const lKA=(wA.lpd!=null&&!isNaN(wA.lpd))?wA.lpd*ATWATER.lpd:null;const cKA=(wA.cho!=null&&!isNaN(wA.cho))?wA.cho*ATWATER.cho:null; aR.find('td[data-nutrient="ptn_kcal"]').text(formatters.ptn_kcal(pKA)); aR.find('td[data-nutrient="lpd_kcal"]').text(formatters.lpd_kcal(lKA)); aR.find('td[data-nutrient="cho_kcal"]').text(formatters.cho_kcal(cKA)); aR.find('td[data-nutrient="ptn_vet"]').text(formatters.ptn_vet(calcVET(wA.ptn,tKA,ATWATER.ptn))); aR.find('td[data-nutrient="lpd_vet"]').text(formatters.lpd_vet(calcVET(wA.lpd,tKA,ATWATER.lpd))); aR.find('td[data-nutrient="cho_vet"]').text(formatters.cho_vet(calcVET(wA.cho,tKA,ATWATER.cho))); }
    function limparResultados() { $('#resultados-diarios-table tbody tr, #resultados-diarios-table tfoot tr').each(function(){ $(this).find('td[data-nutrient]').each(function(){ const n=$(this).data('nutrient'); let dV='0'; if(['ptn','lpd','cho','fe','vitc'].includes(n))dV='0,0'; else if(n?.includes('_kcal')&&n!=='kcal')dV='0,00'; else if(n?.includes('_vet'))dV='-'; $(this).text(dV);});});}
    $('#calcular-nutrientes-btn').on('click', function(e) { e.preventDefault(); if (!$(this).prop('disabled') && dadosBaseOk) triggerCalculation(); });
    faixaEtariaSelect.on('change', function() { if(!dadosBaseOk)return;const nFK=$(this).val();faixaEtariaSelecionada=nFK;updateReferenciaTable(nFK);if(nFK){updateGridQuantitiesForAgeGroup(nFK);clearSelectionAndClipboard();clearPasteTarget();markGridChanged();triggerCalculation();}else{limparResultados();showStatus('warning','Selecione faixa etária para visualizar referências e calcular nutrientes.','fa-users');}});
    $('#limpar-cardapio-btn').on('click', function(e) { e.preventDefault(); if (!dadosBaseOk||$(this).prop('disabled'))return; displayMessageBox("Você tem certeza que deseja limpar TODOS os itens do cardápio? Esta ação não pode ser desfeita.", true, (confirmed) => { if (confirmed) { diasKeys.forEach(dK=>{if(cardapioAtual[dK])Object.keys(cardapioAtual[dK]).forEach(rK=>{cardapioAtual[dK][rK]=[];});});datasDias=Object.fromEntries(diasKeys.map(k=>[k,'']));diasDesativados=Object.fromEntries(diasKeys.map(k=>[k,false])); renderCardapioGrid(); initializeInstanceGroupCounters(); limparResultados(); clearSelectionAndClipboard(); clearPasteTarget(); markGridChanged();showStatus('info','Cardápio limpo com sucesso! Lembre-se de salvar as alterações.','fa-eraser'); } }); });
    $(document).on('click', '.add-item-cell-btn', function(e) { e.stopPropagation(); if(!dadosBaseOk)return; openMainSelectionModal($(this).closest('td.editable-cell')); });
    $('#exportar-xlsx-btn').on('click', function(e){ e.preventDefault(); if(!dadosBaseOk||$(this).prop('disabled'))return;const dC=lerCardapioParaApi(); if(dC&&!dC.error){const dR=lerResultadosParaExport();const dTE={...dC,resultados_display:dR,projeto_nome:$('#export-project-name-input').val()};$('#export-data-input').val(JSON.stringify(dTE));$('#export-xlsx-form').submit();}else displayMessageBox("Não é possível exportar: o cardápio está vazio ou a faixa etária não foi selecionada.");});
    $(document).on('change', '.dia-data-input', function() { const dK=$(this).data('dia'), nD=$(this).val().trim(); if(datasDias[dK]!==nD){datasDias[dK]=nD;markGridChanged();}});
    $(document).on('click', '.toggle-feriado-btn', function() { const b=$(this),dK=b.data('dia'),th=$tableHead.find(`th[data-dia-col="${dK}"]`),c=$tableBody.find(`td.editable-cell[data-dia="${dK}"]`),dN=diasNomesMap[dK]||dK.toUpperCase(),eD=th.hasClass('dia-desativado'); if(eD){diasDesativados[dK]=false;b.removeClass('active').attr('title',`Ativar ${dN}`).find('i').removeClass('fa-toggle-on').addClass('fa-toggle-off');th.removeClass('dia-desativado');c.removeClass('dia-desativado');}else{displayMessageBox(`Marcar ${dN} como inativo (feriado)? Todos os itens e cálculos deste dia serão ignorados.`, true, (confirmed) => { if (confirmed) { diasDesativados[dK]=true;b.addClass('active').attr('title',`Ativar ${dN}`).find('i').removeClass('fa-toggle-off').addClass('fa-toggle-on');th.addClass('dia-desativado');c.addClass('dia-desativado');c.find('.item-selecionado').removeClass('item-selecionado');if(selectedItemsCollection.closest('td').data('dia')===dK)clearSelectionAndClipboard();if(targetCellForPaste?.data('dia')===dK)clearPasteTarget(); markGridChanged();triggerCalculation();}}); return;} markGridChanged();triggerCalculation();});
    $(document).on('click', '.selected-items-list li:not(.placeholder)', function(e) { if (!dadosBaseOk || $(e.target).closest('.item-actions, .item-qty-input-inline').length > 0 || $(this).closest('td.editable-cell').hasClass('dia-desativado')) return; const cL=$(this);lastClickedLi=cL; if (e.ctrlKey || e.metaKey) { cL.toggleClass('item-selecionado'); selectedItemsCollection=$('.selected-items-list li.item-selecionado'); } else { if(selectedItemsCollection.length===1&&selectedItemsCollection.is(cL)){cL.removeClass('item-selecionado');selectedItemsCollection=$();}else{selectedItemsCollection.removeClass('item-selecionado');cL.addClass('item-selecionado');selectedItemsCollection=cL;} } clearPasteTarget(); updateManipulationButtons(); });
    $(document).on('click', 'td.editable-cell', function(e) { const cell=$(this); if(cell.hasClass('dia-desativado'))return; const isCellClick = $(e.target).is(cell); const clickedOnItemOrButton = $(e.target).closest('li:not(.placeholder), .add-item-cell-btn').length > 0; if (internalClipboard.itemsData.length > 0 && (isCellClick || $(e.target).is(cell.find('.placeholder')))) { if (!targetCellForPaste || !targetCellForPaste.is(cell)) { $('.target-cell-for-paste').removeClass('target-cell-for-paste'); cell.addClass('target-cell-for-paste'); targetCellForPaste = cell; updateManipulationButtons();}} else if (!clickedOnItemOrButton) { clearPasteTarget(); updateManipulationButtons();}});
    $(document).on('dblclick', 'td.editable-cell', function(e) { const cell=$(this); if(cell.hasClass('dia-desativado')||!$(e.target).is(cell))return; if(selectedItemsCollection.length>0){selectedItemsCollection.removeClass('item-selecionado');selectedItemsCollection=$();} clearPasteTarget(); const itemsInCell = cell.find('ul.selected-items-list li:not(.placeholder)'); if(itemsInCell.length>0){itemsInCell.addClass('item-selecionado');selectedItemsCollection=itemsInCell;} updateManipulationButtons();});
    function clearSelectionAndClipboard() { if(selectedItemsCollection.length>0){selectedItemsCollection.removeClass('item-selecionado');selectedItemsCollection=$();} internalClipboard={type:null,itemsData:[]}; clearPasteTarget(); updateManipulationButtons();}
    function clearPasteTarget() { if(targetCellForPaste){targetCellForPaste.removeClass('target-cell-for-paste');targetCellForPaste=null;} $('#item-paste-btn').prop('disabled',true);}
    function updateManipulationButtons() { const hasS=selectedItemsCollection.length>0; const canP=internalClipboard.itemsData.length>0&&targetCellForPaste!==null&&!targetCellForPaste.hasClass('dia-desativado'); $('#item-copy-btn').prop('disabled',!hasS); $('#item-cut-btn').prop('disabled',!hasS); $('#item-delete-btn').prop('disabled',!hasS); $('#item-paste-btn').prop('disabled',!canP);}
    $('#item-delete-btn').on('click',function(){if(!dadosBaseOk||selectedItemsCollection.length===0||$(this).prop('disabled'))return;const cnt=selectedItemsCollection.length;const fIN=selectedItemsCollection.first().find('.item-name').contents().filter(function(){return this.nodeType===3;}).text().trim();displayMessageBox(cnt===1?`Remover "${fIN}"?`:`Remover ${cnt} itens?`, true, (confirmed) => { if (confirmed) { let iERC=0;const aC=new Map();const iTR=selectedItemsCollection.toArray().map(el=>$(el));iTR.forEach(($liE)=>{const pId=$liE.data('placement-id'),cell=$liE.closest('td.editable-cell'),dK=cell.data('dia'),rK=cell.closest('tr').data('refeicao-key'),cK=`${dK}-${rK}`;if(removeItemFromCell($liE)){iERC++;if(!aC.has(cK))aC.set(cK,cell);}});if(iERC>0){aC.forEach((cE,key)=>{const dK=key.split('-')[0],rK=key.split('-')[1],cID=cardapioAtual[dK]?.[rK]||[];updateCellDisplay(cE,cID);});initializeInstanceGroupCounters();triggerCalculation();}selectedItemsCollection=$();updateManipulationButtons();} });});
    $tableBody.on('click','.item-remove-btn',function(e){e.stopPropagation();if(!dadosBaseOk)return;const $liR=$(this).closest('li');if(!$liR.length||$liR.hasClass('placeholder'))return;displayMessageBox(`Remover o item "${$liR.find('.item-name').text().trim()}"?`, true, (confirmed) => { if (confirmed) { if(removeItemFromCell($liR)){initializeInstanceGroupCounters();triggerCalculation();}} });});
    $('#item-copy-btn').on('click',function(){if(!dadosBaseOk||selectedItemsCollection.length===0||$(this).prop('disabled'))return;clearPasteTarget();internalClipboard={type:'copy',itemsData:[]};let cN=[];selectedItemsCollection.each(function(){const li=$(this);const iD={foodId:li.data('food-id').toString(),qty:parseInt(li.find('.item-qty-input-inline').val(),10)||100,instanceGroup:li.data('instance-group'),placementId:li.data('placement-id')};internalClipboard.itemsData.push(iD);cN.push(alimentosIdNomeMap[iD.foodId]||`ID ${iD.foodId}`);li.css('transition','none').addClass('item-selecionado').css('background-color','var(--color-info-light)');setTimeout(()=>{li.css('transition','').css('background-color','');},350);});const sM=internalClipboard.itemsData.length===1?`"${cN[0]}" copiado.`:`${internalClipboard.itemsData.length} itens copiados.`;showStatus('info',sM,'fa-copy');updateManipulationButtons();});
    $('#item-cut-btn').on('click',function(){if(!dadosBaseOk||selectedItemsCollection.length===0||$(this).prop('disabled'))return;internalClipboard={type:'cut',itemsData:[]};let cN=[],iSR=0;selectedItemsCollection.each(function(){const li=$(this);const iD={foodId:li.data('food-id').toString(),qty:parseInt(li.find('.item-qty-input-inline').val(),10)||100,instanceGroup:li.data('instance-group'),placementId:li.data('placement-id')};internalClipboard.itemsData.push(iD);cN.push(alimentosIdNomeMap[iD.foodId]||`ID ${iD.foodId}`);});const iTR=selectedItemsCollection.toArray();iTR.forEach(lE=>{if(removeItemFromCell($(lE)))iSR++;});if(iSR>0){const sM=iSR===1?`"${cN[0]}" recortado.`:`${iSR} itens recortados.`;showStatus('info',sM,'fa-cut');initializeInstanceGroupCounters();triggerCalculation();}else{internalClipboard={type:null,itemsData:[]};showStatus('error','Erro ao recortar.','fa-times-circle');}selectedItemsCollection=$();updateManipulationButtons();});
    $('#item-paste-btn').on('click',function(){if(!dadosBaseOk||internalClipboard.itemsData.length===0||!targetCellForPaste||targetCellForPaste.hasClass('dia-desativado')||$(this).prop('disabled'))return;const tC=targetCellForPaste,tDK=tC.data('dia'),tRK=tC.closest('tr').data('refeicao-key');let iPC=0,nP=[];internalClipboard.itemsData.forEach(iTP=>{const fId=iTP.foodId,oIG=iTP.instanceGroup,oQ=iTP.qty;const eIT=checkIfFoodIdExistsInCell(fId,tDK,tRK);let nIG;if(eIT)nIG=getNextInstanceGroupNumber(fId);else nIG=oIG;addItemToCell(tC,fId,nIG,oQ);iPC++;nP.push(alimentosIdNomeMap[fId]||`ID ${fId}`);});if(iPC>0){const fPN=nP[0],sM=iPC===1?`"${fPN}" colado.`:`${iPC} itens colados.`;showStatus('success',sM,'fa-paste');if(internalClipboard.type==='cut')internalClipboard={type:null,itemsData:[]};clearPasteTarget();updateManipulationButtons();triggerCalculation();markGridChanged();}});
    function checkIfFoodIdExistsInCell(foodId, diaKey, refKey) { if (cardapioAtual[diaKey]?.[refKey] && Array.isArray(cardapioAtual[diaKey][refKey])) return cardapioAtual[diaKey][refKey].some(item => item?.foodId === foodId); return false; }
    function getHighestInstanceGroup(foodId) { return foodInstanceGroupCounters[foodId] || 1; }
    $(document).on('keydown',function(e){if($(e.target).is('input,textarea,select')||$('.modal-overlay:visible').length>0)return;const iC=e.ctrlKey||e.metaKey;if(iC&&e.key.toLowerCase()==='c'){if(selectedItemsCollection.length>0&&!$('#item-copy-btn').prop('disabled')){e.preventDefault();$('#item-copy-btn').click();}}else if(iC&&e.key.toLowerCase()==='x'){if(selectedItemsCollection.length>0&&!$('#item-cut-btn').prop('disabled')){e.preventDefault();$('#item-cut-btn').click();}}else if(iC&&e.key.toLowerCase()==='v'){if(internalClipboard.itemsData.length>0&&targetCellForPaste&&!$('#item-paste-btn').prop('disabled')){e.preventDefault();$('#item-paste-btn').click();}}else if(e.key==='Delete'||e.key==='Backspace'){if(selectedItemsCollection.length>0&&!$('#item-delete-btn').prop('disabled')){e.preventDefault();$('#item-delete-btn').click();}}});
    $(document).on('click', '.remove-row-btn', function(){ const row=$(this).closest('tr'),refKey=row.data('refeicao-key'),refLabel=row.find('.refeicao-label .editable-label').text().trim(); if(Object.keys(refeicoesLayout).length<=1){displayMessageBox("Não é possível remover a última refeição do cardápio.");return;} displayMessageBox(`Remover a refeição "${refLabel}" e todos os itens dela?`, true, (confirmed) => { if (confirmed) { if(refeicoesLayout[refKey])delete refeicoesLayout[refKey];diasKeys.forEach(dK=>{if(cardapioAtual?.[dK]?.[refKey])delete cardapioAtual[dK][refKey];});row.fadeOut(300,function(){$(this).remove();updateRemoveButtonsVisibility();initializeInstanceGroupCounters();triggerCalculation();markGridChanged();});} });});
    $(document).on('click', '.label-cell span.editable-label', function(){ const s=$(this),i=s.siblings('.label-input'); if(s.hasClass('editing')||i.is(':visible'))return; s.closest('tr').find('.label-input.editing').each(function(){saveLabelEdit($(this));}); s.addClass('editing'); i.val(s.text().trim()).addClass('editing').show().focus().select(); });
    $(document).on('blur', '.label-input.editing', function(){ saveLabelEdit($(this)); });
    function inicializarInterface() { renderCardapioGrid(); initializeInstanceGroupCounters(); updateManipulationButtons(); limparResultados(); updateReferenciaTable(faixaEtariaSelecionada); if(loadErrorMessage&&(loadErrorMessage.includes('corrompido')||loadErrorMessage.includes('inválida')||loadErrorMessage.includes('inesperado')))showStatus('warning',loadErrorMessage); else if(faixaEtariaSelecionada){let hI=false;if(typeof cardapioAtual==='object'&&cardapioAtual!==null)Object.values(cardapioAtual).forEach(dia=>{if(typeof dia==='object'&&dia!==null)Object.values(dia).forEach(ref=>{if(Array.isArray(ref)&&ref.length>0)hI=true;});}); if(hI){showStatus('info','Cardápio carregado. Calculando...','fa-sync');triggerCalculation();}else showStatus('info','Cardápio pronto. Comece a adicionar itens!','fa-edit');}else if(!faixaEtariaSelecionada)showStatus('warning','Selecione a faixa etária para visualizar referências e calcular nutrientes.','fa-users'); gridHasChanged=false;saveStatusSpan.text('');$('#save-project-btn').removeClass('unsaved saved');}
    function updateReferenciaTable(faixaKey) {const container=$('#referencia-pnae-container'),h3E=$('#referencia-pnae-title');container.empty();const dR=referenciaValoresPnae[faixaKey];function fmtV(v,k=''){if(v==null||typeof v==='undefined'||v==='')return'-';let sV=v.toString();if(sV==='-')return'-';if(sV==='a')return'a';if(typeof v==='number'){if(isNaN(v))return'-';if(k.includes('_g_')||['fe_mg','vitc_mg'].includes(k)){if(v%1!==0)return v.toFixed(1).replace('.',',');}if(k.includes('proteina_g_')||k.includes('lipidio_g_')||k.includes('carboidrato_g_')){if(v%1!==0)return v.toFixed(1).replace('.',',');}return Math.round(v).toLocaleString('pt-BR');}return htmlspecialchars(sV);}const tSB="Val. Ref. PNAE";if(dR&&dR.faixa)h3E.text(`${tSB} - ${dR.faixa}`);else h3E.text(tSB);if(dR&&dR.refs?.length>0){const uCFV=['bercario','creche'].includes(faixaKey);let tH=`<table class="cardapio-montagem-table" id="referencia-pnae-table" style="width:100%;table-layout:fixed;"><thead><tr><th rowspan="2" style="vertical-align:bottom;width:6.82%;">Ref.<br>PNAE</th><th rowspan="2" style="vertical-align:middle;width:5%;">Nº ref.</th><th rowspan="2" style="vertical-align:middle;width:9%;">Kcal</th><th colspan="3" style="text-align:center;width:12.27%;">PTN (G)</th><th colspan="3" style="text-align:center;width:12.27%;">LIP (G)</th><th colspan="3" style="text-align:center;width:12.27%;">CHO (G)</th><th rowspan="2" style="vertical-align:middle;width:8%;">Ca(mg)</th><th rowspan="2" style="vertical-align:middle;width:8%;">Fe(mg)</th><th rowspan="2" style="vertical-align:middle;width:8%;">Vit.A(µg)</th><th rowspan="2" style="vertical-align:middle;width:8%;">Vit.C(mg)</th><th rowspan="2" style="vertical-align:middle;width:8%;">Na(mg)</th></tr><tr><th style="width:5.49%;">10%VET</th><th style="width:1.29%;"></th><th style="width:5.49%;">15%VET</th><th style="width:5.49%;">15%VET</th><th style="width:1.29%;"></th><th style="width:5.49%;">30%VET</th><th style="width:5.49%;">55%VET</th><th style="width:1.29%;"></th><th style="width:5.49%;">65%VET</th></tr></thead><tbody>`;dR.refs.forEach(rR=>{const nT=htmlspecialchars(rR.nivel.replace("das necessidades nutricionais/dia","do GET"));tH+=`<tr><td style="text-align:left;vertical-align:middle;">${nT}</td><td>${htmlspecialchars(rR.n_ref||'-')}</td><td>${fmtV(rR.valores?.energia,'energia')}</td><td>${fmtV(rR.valores?.proteina_g_10,'proteina_g_10')}</td><td>a</td><td>${fmtV(rR.valores?.proteina_g_15,'proteina_g_15')}</td><td>${fmtV(rR.valores?.lipidio_g_15,'lipidio_g_15')}</td><td>a</td><td>${fmtV(rR.valores?.lipidio_g_30,'lipidio_g_30')}</td><td>${fmtV(rR.valores?.carboidrato_g_55,'carboidrato_g_55')}</td><td>a</td><td>${fmtV(rR.valores?.carboidrato_g_65,'carboidrato_g_65')}</td><td>${uCFV?fmtV(rR.valores?.ca_mg,'ca_mg'):'-'}</td><td>${uCFV?fmtV(rR.valores?.fe_mg,'fe_mg'):'-'}</td><td>${uCFV?fmtV(rR.valores?.vita_ug,'vita_ug'):'-'}</td><td>${uCFV?fmtV(rR.valores?.vitc_mg,'vitc_mg'):'-'}</td><td>${!uCFV?fmtV(rR.valores?.na_mg,'na_mg'):'-'}</td></tr>`;});tH+='</tbody></table>';container.html(tH);}else{container.html(`<p style="text-align:center;color:var(--color-text-light);padding:15px;background-color:#f8f9fa;border:1px solid var(--color-light-border);border-radius:var(--border-radius);">Selecione uma Faixa Etária acima para visualizar os valores de referência.</p>`);}}
    
    /* --- Sidebar Toggle Functionality --- */
    const $sidebar = $('#sidebar');
    const $sidebarToggleButton = $('#sidebar-toggle-button');
    const $sidebarToggleContainer = $('.sidebar-toggle-container');

    $sidebarToggleButton.on('click', function() {
        $sidebar.toggleClass('collapsed');
        if ($sidebar.hasClass('collapsed')) {
            $(this).find('span').text('Expandir');
        } else {
            $(this).find('span').text('Minimizar');
        }
    });

    // Function to handle platform link navigation (from navbar and sidebar)
    function handlePlatformLink(e) {
        e.preventDefault(); // Prevent default link behavior
        const platformSectionId = $(this).data('platform-id') || $(this).data('platform-link');
        // If it's a dashboard link, go to home.php with the platform parameter
        if (platformSectionId && platformSectionId.includes('dashboard-section')) {
            window.location.href = 'home.php?platform=' + platformSectionId;
        } else {
            // For other direct page links, navigate normally
            window.location.href = $(this).attr('href');
        }
    }

    // Apply event listener to navbar brands and sidebar links
    $('.navbar-brand').on('click', handlePlatformLink);
    $('.sidebar-nav a, .sidebar-nav details summary').on('click', handlePlatformLink);

    // Initial load: ensure the correct sidebar link for this page is active
    $('a[href="index.php"]').addClass('active');
    $('a[href="index.php"]').parents('details').prop('open', true).find('summary').addClass('active');

    // Hide sidebar toggle button on larger screens and show sidebar
    function checkSidebarToggleVisibility() {
        if (window.innerWidth <= 1024) { // Adjusted breakpoint for mobile behavior
            $sidebarToggleContainer.show(); // Show the button container
            $sidebar.removeClass('collapsed'); // Ensure sidebar is expanded by default on mobile
            $sidebarToggleButton.find('span').text('Minimizar'); // Ensure text is correct for expanded
        } else {
            $sidebarToggleContainer.show(); // Always show button on desktop to allow collapse
            $sidebar.removeClass('collapsed'); // Ensure sidebar is expanded by default on desktop
            $sidebarToggleButton.find('span').text('Minimizar');
        }
    }

    // Initial check and on resize
    checkSidebarToggleVisibility();
    $(window).on('resize', checkSidebarToggleVisibility);

    inicializarInterface();
});