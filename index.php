<?php
// cardapio_auto/index.php - Página de Edição e Montagem de Cardápios

// 1. Configuração de Sessão (ANTES DE TUDO)
$session_cookie_path = '/';
@session_set_cookie_params([
    'lifetime' => 0, 'path' => $session_cookie_path, 'domain' => $_SERVER['HTTP_HOST'] ?? '',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', 'httponly' => true, 'samesite' => 'Lax'
]);
@session_name("CARDAPIOSESSID");
if (session_status() === PHP_SESSION_NONE) {
     @session_start();
}

// 2. Configuração de Erros
error_reporting(E_ALL);
$is_development = true; // Mude para false em produção final
ini_set('display_errors', $is_development ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_log("--- Iniciando index.php (v2.2 - DB Structure Aligned) --- | SID: " . session_id());

// 3. Verificação de Autenticação
$is_logged_in = isset($_SESSION['user_id']);
$logged_user_id = $_SESSION['user_id'] ?? null;
$logged_username = $_SESSION['username'] ?? 'Usuário';

if (!$is_logged_in || !$logged_user_id) {
    ob_start();
    header('Location: login.php'); ob_end_flush(); exit;
}

// 4. Conexão com Banco de Dados e Carregamento do Projeto
$projeto_id = filter_input(INPUT_GET, 'projeto_id', FILTER_VALIDATE_INT);
$projeto_nome_original = "Cardápio Inválido";
$cardapio_data_db = null;
$db_connection_error = false;
$load_error_message = null;
$pdo = null;
$cardapio_processado = null;
$refeicoes_layout_default = ['ref_1' => ['label' => 'REFEIÇÃO 1', 'horario' => "09:00"], 'ref_2' => ['label' => 'REFEIÇÃO 2', 'horario' => "14:30"]];
$dias_keys = ['seg', 'ter', 'qua', 'qui', 'sex'];
$dias_semana_nomes = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta'];
$faixa_etaria_default_key = ''; // Será definido a partir do BD

if (!$projeto_id) {
    ob_start(); header('Location: home.php?erro=projeto_invalido'); ob_end_flush(); exit;
}

try {
    require_once 'includes/db_connect.php';
    if (!isset($pdo)) { throw new \RuntimeException("PDO não definido por db_connect.php"); }

    $sql = "SELECT nome_projeto, dados_json FROM cardapio_projetos WHERE id = :projeto_id AND usuario_id = :usuario_id LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':projeto_id', $projeto_id, PDO::PARAM_INT);
    $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
    $stmt->execute();
    $projeto = $stmt->fetch();
    if (!$projeto) {
        ob_start(); header('Location: home.php?erro=acesso_negado'); ob_end_flush(); exit;
    }
    $projeto_nome_original = $projeto['nome_projeto'];
    $cardapio_data_db = $projeto['dados_json'];

} catch (\PDOException $e) {
    $db_connection_error = true; $load_error_message = "Erro BD ao buscar dados do projeto.";
    error_log("PDOException index.php (Proj $projeto_id): " . $e->getMessage());
} catch (\Throwable $th) {
     $db_connection_error = true;
     $load_error_message = "Erro inesperado ao carregar projeto.";
     error_log("Throwable index.php (Proj $projeto_id): " . $th->getMessage());
}

// Lógica de carregamento de dados base (alimentos, porções, faixas etárias) do BANCO DE DADOS
$dados_base_ok = false;
$lista_selecionaveis_db = [];
$alimentos_db = [];
$todas_porcoes_db = [];
$todos_pnae_ref = []; // Agora representa as faixas etárias cadastradas pelo usuário

try {
    if (!$db_connection_error && isset($pdo)) {
        // 1. Buscar faixas etárias do usuário para definir um default
        // CORREÇÃO v2: Usa as colunas `id` e `nome` da tabela `faixas_etarias`
        $stmt_faixas = $pdo->prepare("SELECT id, nome FROM faixas_etarias WHERE usuario_id = :uid ORDER BY nome ASC");
        $stmt_faixas->bindParam(':uid', $logged_user_id, PDO::PARAM_INT);
        $stmt_faixas->execute();
        $user_faixas_raw = $stmt_faixas->fetchAll(PDO::FETCH_ASSOC);

        $user_faixa_ids = [];
        foreach ($user_faixas_raw as $row) {
            // A chave do array será o ID da faixa, para consistência
            $todos_pnae_ref[$row['id']] = ['faixa' => $row['nome']];
            $user_faixa_ids[] = $row['id'];
        }
        
        if (!empty($todos_pnae_ref)) {
            $faixa_etaria_default_key = array_key_first($todos_pnae_ref);
        }

        // 2. Buscar todos os alimentos (ingredientes) da tabela global
        // CORREÇÃO v2: usa a tabela `ingredientes` conforme print
        $stmt_alimentos = $pdo->query("SELECT * FROM ingredientes ORDER BY nome ASC");
        $alimentos_raw = $stmt_alimentos->fetchAll(PDO::FETCH_ASSOC);

        foreach ($alimentos_raw as $alimento) {
            $alimento_id = $alimento['id'];
            $alimentos_db[$alimento_id] = $alimento;
            $lista_selecionaveis_db[$alimento_id] = ['nome' => $alimento['nome']];
        }

        // 3. Buscar todas as porções padrão relacionadas às faixas do usuário
        // CORREÇÃO v2: Usa as colunas `faixa_etaria_id`, `ingrediente_id`, `porcao_gramas` da tabela `porcoes_padrao`
        if (!empty($user_faixa_ids)) {
            $placeholders = implode(',', array_fill(0, count($user_faixa_ids), '?'));
            $stmt_porcoes = $pdo->prepare("SELECT faixa_etaria_id, ingrediente_id, porcao_gramas FROM porcoes_padrao WHERE faixa_etaria_id IN ($placeholders)");
            $stmt_porcoes->execute($user_faixa_ids);
            while ($row = $stmt_porcoes->fetch(PDO::FETCH_ASSOC)) {
                $todas_porcoes_db[$row['faixa_etaria_id']][$row['ingrediente_id']] = $row['porcao_gramas'];
            }
        }

        // Validação final
        if (!empty($alimentos_db) && !empty($todos_pnae_ref)) { // Porções pode estar vazio inicialmente
            $dados_base_ok = true;
        } else {
            $load_error_message = ($load_error_message ? " | " : "") . "Dados essenciais (alimentos ou faixas etárias) não encontrados. Por favor, cadastre-os no painel de gerenciamento.";
        }
    }
} catch (\Throwable $e) {
    if (ob_get_level() > 0) ob_end_clean();
    $dados_base_ok = false;
    $load_error_message = ($load_error_message ? " | " : "") . "Erro fatal ao buscar dados do banco: " . $e->getMessage();
    error_log("Erro ao buscar dados do BD em index.php: " . $e->getMessage());
}

// Processamento do cardápio salvo
$faixa_etaria_inicial_key = $faixa_etaria_default_key;
if (!$db_connection_error && $projeto) {
    if ($cardapio_data_db && $cardapio_data_db !== '{}' && $cardapio_data_db !== 'null' && $cardapio_data_db !== '[]') {
        $decoded_data = json_decode($cardapio_data_db, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_data) && isset($decoded_data['dias'], $decoded_data['refeicoes'])) {
            $cardapio_processado = $decoded_data;
            $cardapio_processado['refeicoes'] = (is_array($cardapio_processado['refeicoes']) && !empty($cardapio_processado['refeicoes'])) ? $cardapio_processado['refeicoes'] : $refeicoes_layout_default;
            $cardapio_processado['datas_dias'] = $cardapio_processado['datas_dias'] ?? array_fill_keys($dias_keys, '');
            $cardapio_processado['dias_desativados'] = $cardapio_processado['dias_desativados'] ?? array_fill_keys($dias_keys, false);
            // Garante que a faixa etária salva ainda existe no banco de dados. Se não, usa o padrão.
            $faixa_etaria_salva = $cardapio_processado['faixa_etaria_selecionada'] ?? $faixa_etaria_default_key;
            $faixa_etaria_inicial_key = isset($todos_pnae_ref[$faixa_etaria_salva]) ? $faixa_etaria_salva : $faixa_etaria_default_key;

            $refeicoes_validas_keys = array_keys($cardapio_processado['refeicoes']);
            foreach ($dias_keys as $dia) {
                 if (!isset($cardapio_processado['dias'][$dia]) || !is_array($cardapio_processado['dias'][$dia])) { $cardapio_processado['dias'][$dia] = array_fill_keys($refeicoes_validas_keys, []); }
                foreach ($refeicoes_validas_keys as $ref_key) {
                     if (!isset($cardapio_processado['dias'][$dia][$ref_key]) || !is_array($cardapio_processado['dias'][$dia][$ref_key])) { $cardapio_processado['dias'][$dia][$ref_key] = []; }
                     $cardapio_processado['dias'][$dia][$ref_key] = array_values(array_filter($cardapio_processado['dias'][$dia][$ref_key], fn($item) => is_array($item) && isset($item['foodId'], $item['qty'], $item['instanceGroup'], $item['placementId']) && is_scalar($item['foodId']) && is_numeric($item['qty']) && $item['qty'] > 0 && is_numeric($item['instanceGroup']) && $item['instanceGroup'] > 0 && !empty($item['placementId']) ));
                }
                $cardapio_processado['dias'][$dia] = array_intersect_key($cardapio_processado['dias'][$dia], $cardapio_processado['refeicoes']);
            }
        } else {
            $load_error_message = "Atenção: Dados salvos corrompidos/formato antigo. Iniciando com padrão.";
            $cardapio_processado = null;
        }
    } else { $cardapio_processado = null; }
}

if ($cardapio_processado === null) {
    $cardapio_processado = ['refeicoes' => $refeicoes_layout_default, 'dias' => [], 'datas_dias' => array_fill_keys($dias_keys, ''), 'dias_desativados' => array_fill_keys($dias_keys, false), 'faixa_etaria_selecionada' => $faixa_etaria_inicial_key ];
    foreach ($dias_keys as $dia) { $cardapio_processado['dias'][$dia] = array_fill_keys(array_keys($refeicoes_layout_default), []); }
    if (!$load_error_message && !$db_connection_error && $cardapio_data_db !== null && $cardapio_data_db !== '{}' && $cardapio_data_db !== 'null') { $load_error_message = $load_error_message ?: "Dados em formato inesperado. Iniciado com padrão."; }
}

$preparacoes_usuario = [];
if (!$db_connection_error && $logged_user_id && isset($pdo)) { try { $sql_prep = "SELECT preparacoes_personalizadas_json FROM cardapio_usuarios WHERE id = :user_id LIMIT 1";
$stmt_prep = $pdo->prepare($sql_prep); $stmt_prep->bindParam(':user_id', $logged_user_id, PDO::PARAM_INT); $stmt_prep->execute(); $json_preps = $stmt_prep->fetchColumn();
if ($json_preps && $json_preps !== 'null' && $json_preps !== '{}' && $json_preps !== '[]') { $decoded_preps = json_decode($json_preps, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_preps) && (empty($decoded_preps) || array_keys($decoded_preps) !== range(0, count($decoded_preps)-1))) { $preparacoes_usuario = $decoded_preps;
} } } catch (PDOException $e) { $load_error_message = ($load_error_message?" | ":"")."Erro ao carregar preparações salvas.";}}

$alimentos_id_nome_map=[]; $alimentos_para_js=[]; $faixa_pnae_opcoes=[]; $faixa_pnae_titulo_inicial='Selecione Faixa';$todas_porcoes_db_json='{}'; $cardapio_inicial_formatado_para_js=[];
$initial_instance_groups=[];
$refeicoes_layout_atual=$cardapio_processado['refeicoes']; $refeicoes_keys_atuais=array_keys($refeicoes_layout_atual);
if($dados_base_ok && !$db_connection_error){foreach($lista_selecionaveis_db as $id=>$data){if(isset($data['nome'])&&isset($alimentos_db[$id])){$id_str=(string)$id;$alimentos_id_nome_map[$id_str]=$data['nome'];$alimentos_para_js[$id_str]=['id'=>$id_str,'nome'=>$data['nome'],'porcao_padrao'=>(int)($todas_porcoes_db[$faixa_etaria_default_key][$id_str]??100),'isPreparacao'=>false,'ingredientes'=>[]];}}if(!empty($preparacoes_usuario)){foreach($preparacoes_usuario as $prep_id=>$prep_data){if(isset($prep_data['nome'],$prep_data['ingredientes'],$prep_data['porcao_padrao_g'])){$id_str=(string)$prep_id;$alimentos_id_nome_map[$id_str]=$prep_data['nome'];$ings_corr=[];if(is_array($prep_data['ingredientes'])){$ings_corr=$prep_data['ingredientes'];}elseif(isset($prep_data['ingredientes_json'])){$dec_ings=json_decode($prep_data['ingredientes_json'],true);if(json_last_error()===JSON_ERROR_NONE&&is_array($dec_ings)){$ings_corr=$dec_ings;}}$alimentos_para_js[$id_str]=['id'=>$id_str,'nome'=>$prep_data['nome'],'porcao_padrao'=>max(1,(int)($prep_data['porcao_padrao_g']??100)),'isPreparacao'=>true,'ingredientes'=>$ings_corr];}}}uasort($alimentos_para_js,fn($a,$b)=>strcasecmp($a['nome']??'',$b['nome']??''));foreach($todos_pnae_ref as $key=>$ref){$faixa_pnae_opcoes[$key]=htmlspecialchars($ref['faixa']??$key);}if(!isset($faixa_pnae_opcoes[$faixa_etaria_inicial_key])){$faixa_etaria_inicial_key=key($faixa_pnae_opcoes)?:$faixa_etaria_default_key;$cardapio_processado['faixa_etaria_selecionada']=$faixa_etaria_inicial_key;} $faixa_pnae_titulo_inicial=$faixa_pnae_opcoes[$faixa_etaria_inicial_key]??'Faixa Inválida';
$todas_porcoes_db_json=json_encode($todas_porcoes_db);foreach($dias_keys as $dia){$cardapio_inicial_formatado_para_js[$dia]=[];foreach($refeicoes_keys_atuais as $ref_key){$its_valid=$cardapio_processado['dias'][$dia][$ref_key]??[];foreach($its_valid as $it_v){$fId=$it_v['foodId'];$iG=$it_v['instanceGroup'];if(!isset($initial_instance_groups[$fId])||$iG>$initial_instance_groups[$fId]){$initial_instance_groups[$fId]=$iG;}}usort($its_valid,function($a,$b)use($alimentos_id_nome_map){$nA=$alimentos_id_nome_map[$a['foodId']]??'';$nB=$alimentos_id_nome_map[$b['foodId']]??'';$c=strcasecmp($nA,$nB);if($c===0)return($a['instanceGroup']??1)<=>($b['instanceGroup']??1);return $c;});$cardapio_inicial_formatado_para_js[$dia][$ref_key]=$its_valid;}}}
else{if($dados_base_ok){foreach($todos_pnae_ref as $key => $ref){$faixa_pnae_opcoes[$key]=htmlspecialchars($ref['faixa']??$key);}if(!isset($faixa_pnae_opcoes[$faixa_etaria_inicial_key])){$faixa_etaria_inicial_key=key($faixa_pnae_opcoes)?:'';}$faixa_pnae_titulo_inicial=$faixa_pnae_opcoes[$faixa_etaria_inicial_key]??'Erro Carga';}else{$faixa_pnae_opcoes['']='Erro Carga Dados';$faixa_etaria_inicial_key='';$faixa_pnae_titulo_inicial='Erro Carga Dados';}foreach($dias_keys as $dia){$cardapio_inicial_formatado_para_js[$dia]=array_fill_keys($refeicoes_keys_atuais,[]);}}

$page_title_for_html = "Cardápio: " . htmlspecialchars($projeto_nome_original);
$alimentos_disponiveis_json = json_encode($alimentos_id_nome_map); $alimentos_completos_json = json_encode($alimentos_para_js);
$cardapio_inicial_json = json_encode($cardapio_inicial_formatado_para_js); $initial_instance_groups_json = json_encode($initial_instance_groups);
$datas_dias_json = json_encode($cardapio_processado['datas_dias'] ?? array_fill_keys($dias_keys, ''));
$dias_desativados_json = json_encode($cardapio_processado['dias_desativados'] ?? array_fill_keys($dias_keys, false));
$refeicoes_layout_json = json_encode($refeicoes_layout_atual); $dias_keys_json = json_encode($dias_keys); $dias_nomes_json = json_encode(array_combine($dias_keys, $dias_semana_nomes));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title_for_html; ?> - NutriPNAE & NutriGestor</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="assets/css/cardapio.css">
</head>
<body class="page-index">
    <div id="custom-message-box-overlay" class="custom-message-box-overlay">
        <div class="custom-message-box-content">
            <p id="message-box-text"></p>
            <button class="message-box-close-btn">OK</button>
        </div>
    </div>

    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand-group">
                <a href="#" class="navbar-brand pnae" data-platform-id="nutripnae-dashboard-section">
                    <i class="fas fa-utensils"></i>NutriPNAE
                </a>
                <a href="#" class="navbar-brand nutrigestor" data-platform-id="nutrigestor-dashboard-section">
                    <i class="fas fa-concierge-bell"></i>NutriGestor
                </a>
                <a href="#" class="navbar-brand nutridev" data-platform-id="nutridev-dashboard-section">
                    <i class="fas fa-laptop-code"></i>NutriDEV
                </a>
            </div>
            <div class="navbar-actions">
                <?php if ($is_logged_in): ?>
                    <span class="user-greeting">Olá, <span style="font-size: 1.2em; font-weight: 700; color: var(--color-primary-dark);">
                        <?php echo htmlspecialchars($logged_username); ?></span>!</span>
                    <a href="ajuda.php" class="btn-header-action"><i class="fas fa-question-circle"></i> Ajuda</a>
                    <a href="logout.php" class="btn-header-action logout"><i class="fas fa-sign-out-alt"></i> Sair</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="main-wrapper">
        <aside class="sidebar" id="sidebar">
            <nav class="sidebar-nav" id="sidebar-nav">
                <a href="https://nutripnae.com" class="sidebar-top-link"><i class="fas fa-home"></i> <span>Página Principal</span></a>
                <a href="home.php" class="sidebar-top-link" data-platform-link="nutripnae-dashboard-section"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>

                <details class="nutripnae-tools" open>
                    <summary><i class="fas fa-school"></i> <span>NutriPNAE</span></summary>
                    <ul>
                        <details class="nutripnae-tools" style="margin-left: -30px;" open>
                            <summary style="border-left: none; padding-left: 30px;"><i class="fas fa-clipboard-list" style="color: var(--color-primary);"></i> <span>Gerenciar Cardápios</span></summary>
                            <ul>
                                <li><a href="index.php" class="active"><i class="fas fa-plus" style="color: var(--color-primary);"></i> <span>Novo Cardápio Semanal</span></a></li>
                                <li><a href="cardapios.php"><i class="fas fa-folder-open" style="color: var(--color-primary);"></i> <span>Meus Cardápios</span></a></li>
                            </ul>
                        </details>
                        <li><a href="fichastecnicas.php"><i class="fas fa-file-invoice" style="color: var(--color-primary);"></i> <span>Fichas Técnicas</span></a></li>
                        <li><a href="custos.php"><i class="fas fa-dollar-sign" style="color: var(--color-primary);"></i> <span>Análise de Custos</span></a></li>
                        <li><a href="checklists.php"><i class="fas fa-check-square" style="color: var(--color-primary);"></i> <span>Checklists</span></a></li>
                        <li><a href="remanejamentos.php"><i class="fas fa-random" style="color: var(--color-primary);"></i> <span>Remanejamentos</span></a></li>
                        <li><a href="nutriespecial.php"><i class="fas fa-child" style="color: var(--color-primary);"></i> <span>Nutrição Especial</span></a></li>
                        <li><a href="controles.php"><i class="fas fa-cogs" style="color: var(--color-primary);"></i> <span>Outros Controles</span></a></li>
                    </ul>
                </details>

                <details open class="nutrigestor-tools">
                    <summary><i class="fas fa-concierge-bell"></i> <span>NutriGestor</span></summary>
                    <ul>
                        <li><a href="home.php?platform=nutrigestor-dashboard-section" data-platform-link="nutrigestor-dashboard-section"><i class="fas fa-chart-line"></i> <span>Dashboard Gestor</span></a></li>
                        <li><a href="nutrigestor-cardapios.php"><i class="fas fa-clipboard-list"></i> <span>Gerenciar Cardápios</span></a></li>
                        <li><a href="nutrigestor-fichastecnicas.php"><i class="fas fa-file-invoice"></i> <span>Fichas Técnicas</span></a></li>
                        <li><a href="nutrigestor-custos.php"><i class="fas fa-dollar-sign"></i> <span>Cálculo de Custos</span></a></li>
                        <li><a href="nutrigestor-pedidos.php"><i class="fas fa-shopping-basket"></i> <span>Controle de Pedidos</span></a></li>
                        <li><a href="nutrigestor-cmv.php"><i class="fas fa-calculator"></i> <span>CMV e Margem</span></a></li>
                    </ul>
                </details>

                <details open class="nutridev-tools">
                    <summary><i class="fas fa-laptop-code"></i> <span>NutriDEV (em breve)</span></summary>
                    <ul>
                        <li><a href="home.php?platform=nutridev-dashboard-section" data-platform-link="nutridev-dashboard-section"><i class="fas fa-terminal"></i> <span>Autonomia Digital</span></a></li>
                        <li><a href="nutridev-templates.php"><i class="fas fa-layer-group"></i> <span>Modelos Personalizáveis</span></a></li>
                    </ul>
                </details>

                <a href="ajuda.php" class="sidebar-top-link"><i class="fas fa-question-circle"></i> <span>Ajuda e Suporte</span></a>
            </nav>
        </aside>

        <div class="sidebar-toggle-container">
            <button class="sidebar-toggle-button" id="sidebar-toggle-button" title="Minimizar/Maximizar Menu">
                <i class="fas fa-chevron-left"></i> <span>Minimizar</span>
            </button>
        </div>

        <main class="content-area">
            <div class="container">
                <h1 class="page-title"><i class="fas fa-clipboard-list"></i> Montar Cardápio Semanal</h1>

                <?php if ($db_connection_error || !$dados_base_ok): ?>
                    <div class="error-container" style="margin-top: 30px;">
                        <h1><i class="fas fa-exclamation-triangle"></i> Erro ao Carregar Cardápio</h1>
                        <p>Não foi possível carregar os dados necessários para o montador.</p>
                        <?php if ($db_connection_error): ?> <p><?php echo htmlspecialchars($load_error_message ?: 'Problema ao acessar dados do projeto.'); ?></p>
                        <?php elseif (!$dados_base_ok): ?> <p><?php echo htmlspecialchars($load_error_message ?: 'Problema ao carregar dados base de alimentos.'); ?></p>
                        <?php endif; ?>
                        <p>Por favor, <a href="home.php">volte para seus projetos</a> ou contate o suporte.</p>
                        <p><small>(Detalhes técnicos registrados nos logs.)</small></p>
                    </div>
                <?php else: ?>
                    <input type="hidden" id="current-project-id" value="<?php echo $projeto_id; ?>">
                    <div class="main-cardapio-area">
                        <?php if ($load_error_message && !$db_connection_error && $dados_base_ok): ?>
                            <div id="status-message-load" class="status <?php echo (strpos(strtolower($load_error_message), 'corrompido') !== false || strpos(strtolower($load_error_message), 'inválida') !== false || strpos(strtolower($load_error_message), 'inesperado') !== false) ? 'warning' : 'info'; ?>" style="margin-bottom: 20px; padding: 10px 15px; border-radius: var(--border-radius); text-align: center; font-size: 0.95em; border: 1px solid transparent; display: flex; align-items: center; justify-content: center; gap: 10px;">
                                <i class="fas <?php echo (strpos(strtolower($load_error_message), 'corrompido') !== false || strpos(strtolower($load_error_message), 'inválida') !== false || strpos(strtolower($load_error_message), 'inesperado') !== false) ? 'fa-exclamation-triangle' : 'fa-info-circle'; ?>"></i> <?php echo htmlspecialchars($load_error_message); ?>
                            </div>
                        <?php endif; ?>
                        
                        <section class="config-actions-area">
                            <div class="faixa-etaria-selector">
                                <label for="faixa-etaria-select">Cardápio: <strong><?php echo htmlspecialchars($projeto_nome_original); ?></strong> <span style="margin: 0 5px; font-size: 0.9em; color: var(--color-secondary);">|</span> Faixa Etária:</label>
                                <select id="faixa-etaria-select" title="Selecione a faixa etária para aplicar as porções padrão e referências PNAE">
                                    <option value="">-- Selecione --</option>
                                    <?php foreach ($faixa_pnae_opcoes as $key => $label): ?>
                                        <option value="<?php echo htmlspecialchars($key); ?>" <?php echo ($key === $faixa_etaria_inicial_key) ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="action-buttons">
                                <button type="button" id="save-project-btn" class="action-button" title="Salvar alterações neste cardápio"> <i class="fas fa-save"></i> Salvar Cardápio </button>
                                <span id="save-status"></span>
                                <button type="button" id="nova-preparacao-btn" class="action-button" title="Criar uma nova preparação personalizada (ficha técnica)"><i class="fas fa-mortar-pestle"></i> Nova Preparação</button>
                                <button type="button" id="add-refeicao-btn" class="action-button" title="Adicionar uma nova linha de refeição à tabela"><i class="fas fa-plus-circle"></i> Add Refeição</button>
                                <button type="button" id="calcular-nutrientes-btn" class="action-button" title="Recalcular os totais nutricionais do cardápio"><i class="fas fa-calculator"></i> Calcular Nutrientes</button>
                                <div class="item-manipulation-buttons">
                                    <button type="button" id="item-copy-btn" class="action-button" title="Copiar itens selecionados (Ctrl+C)" disabled><i class="fas fa-copy"></i> Copiar</button>
                                    <button type="button" id="item-cut-btn" class="action-button" title="Recortar itens selecionados (Ctrl+X)" disabled><i class="fas fa-cut"></i> Recortar</button>
                                    <button type="button" id="item-paste-btn" class="action-button" title="Colar itens (Ctrl+V)" disabled><i class="fas fa-paste"></i> Colar</button>
                                    <button type="button" id="item-delete-btn" class="action-button cancel" title="Excluir itens selecionados (Del/Backspace)" disabled><i class="fas fa-trash-alt"></i> Excluir</button>
                                </div>
                                <button type="button" id="exportar-xlsx-btn" class="action-button export-excel" title="Exportar cardápio para Excel (XLSX)"><i class="fas fa-file-excel"></i> Exportar XLSX</button>
                                <button type="button" id="limpar-cardapio-btn" class="action-button cancel" title="Limpar todos os itens do cardápio atual"><i class="fas fa-eraser"></i> Limpar Tudo</button>
                            </div>
                        </section>
                        <div style="overflow-x: auto;"> <table class="cardapio-montagem-table" id="cardapio-grid"> <thead></thead> <tbody></tbody> </table> </div>
                        <form id="export-xlsx-form" action="export_xlsx.php" method="post" target="_blank" style="display: none;"> <input type="hidden" name="export_data" id="export-data-input"> <input type="hidden" name="project_name" id="export-project-name-input" value="<?php echo htmlspecialchars($projeto_nome_original); ?>"> </form>
                        <section class="resultados-simplificados-section">
                            <h3><i class="fas fa-chart-bar" style="color: var(--color-success-dark);"></i> Análise Diária e Média Semanal <span style="font-size: 0.8em; color: var(--color-text-light);">(Cardápio: <?php echo htmlspecialchars($projeto_nome_original); ?>)</span></h3>
                            <div style="overflow-x: auto; margin-bottom: 20px;">
                                <table class="cardapio-montagem-table" id="resultados-diarios-table">
                                <thead><tr> <th rowspan="2">DIAS</th> <th rowspan="2">Energia (Kcal)</th> <th colspan="3">Proteína</th> <th colspan="3">Lipídeos</th> <th colspan="3">Carboidratos</th> <th rowspan="2">Cálcio (mg)</th> <th rowspan="2">Ferro (mg)</th> <th rowspan="2">Vit. A (mcg RAE)</th> <th rowspan="2">Vit. C (mg)</th> <th rowspan="2">Sódio (mg)</th> </tr> <tr> <th>(g)</th><th>Kcal</th><th>% VET</th> <th>(g)</th><th>Kcal</th><th>% VET</th> <th>(g)</th><th>Kcal</th><th>% VET</th> </tr></thead>
                                <tbody> <?php foreach ($dias_keys as $dk): $dia_nome_tbl = $dias_semana_nomes[array_search($dk, $dias_keys)] ?? 'Dia'; ?> <tr id="daily-<?php echo $dk; ?>"><td><?php echo $dia_nome_tbl; ?></td> <td data-nutrient="kcal">0</td> <td data-nutrient="ptn">0,0</td><td data-nutrient="ptn_kcal">0,00</td><td data-nutrient="ptn_vet">-</td> <td data-nutrient="lpd">0,0</td><td data-nutrient="lpd_kcal">0,00</td><td data-nutrient="lpd_vet">-</td> <td data-nutrient="cho">0,0</td><td data-nutrient="cho_kcal">0,00</td><td data-nutrient="cho_vet">-</td> <td data-nutrient="ca">0</td><td data-nutrient="fe">0,0</td><td data-nutrient="vita">0</td><td data-nutrient="vitc">0,0</td><td data-nutrient="na">0</td> </tr> <?php endforeach; ?> </tbody>
                                <tfoot> <tr id="weekly-avg"><td>Média</td> <td data-nutrient="kcal">0</td> <td data-nutrient="ptn">0,0</td><td data-nutrient="ptn_kcal">0,00</td><td data-nutrient="ptn_vet">-</td> <td data-nutrient="lpd">0,0</td><td data-nutrient="lpd_kcal">0,00</td><td data-nutrient="lpd_vet">-</td> <td data-nutrient="cho">0,0</td><td data-nutrient="cho_kcal">0,00</td><td data-nutrient="cho_vet">-</td> <td data-nutrient="ca">0</td><td data-nutrient="fe">0,0</td><td data-nutrient="vita">0</td><td data-nutrient="vitc">0,0</td><td data-nutrient="na">0</td> </tr></tfoot>
                                </table>
                            </div>
                        </section>
                        <section id="referencia-pnae-section" style="margin-top: 30px;"> <h3 id="referencia-pnae-title"><i class="fas fa-book-open" style="color: var(--color-info-dark);"></i> Referências PNAE</h3> <div style="overflow-x: auto; margin-bottom: 20px;"> <div id="referencia-pnae-container"> <p style="text-align: center; color: var(--color-text-light); padding: 15px; background-color: #f8f9fa; border: 1px solid var(--color-light-border); border-radius: var(--border-radius);"> Selecione uma Faixa Etária acima para visualizar os valores de referência. </p> </div> </div> </section>
                        <div id="status-message" class="status info"><i class="fas fa-info-circle"></i> Carregando cardápio...</div>
                    </div>
                    <div id="selection-modal" class="modal-overlay"> <div class="modal-content"> <div class="modal-header"> <h2 id="modal-title">Adicionar Alimentos</h2> <button type="button" class="modal-close-btn" title="Fechar">×</button> </div> <div class="modal-body"> <div id="modal-search-container"> <input type="text" id="modal-search" placeholder="Digite para buscar..." autocomplete="off"> </div> <div id="modal-search-items"> <h5>Selecione os itens:</h5> <ul class="modal-search-list"></ul> </div> </div> <div class="modal-footer"> <button type="button" id="modal-cancel" class="action-button cancel modal-button"><i class="fas fa-times"></i> Cancelar</button> <button type="button" id="modal-confirm" class="action-button confirm modal-button"><i class="fas fa-check"></i> Processar</button> </div> </div> </div>
                    <div id="instance-group-choice-modal" class="modal-overlay"> <div class="modal-content"> <div class="modal-header"> <h2 id="group-choice-modal-title">Escolher Grupo</h2> <button type="button" class="modal-close-btn" title="Fechar">×</button> </div> <div class="modal-body"> <h3 id="group-choice-food-name">Adicionar [Nome]?</h3> <p>Este item já existe. Escolha como adicioná-lo:</p> <ul id="group-choice-options"></ul> </div> <div class="modal-footer"> <button type="button" id="group-choice-cancel" class="action-button cancel modal-button"><i class="fas fa-times"></i> Cancelar</button> <button type="button" id="group-choice-confirm" class="action-button confirm modal-button"><i class="fas fa-check"></i> Confirmar</button> </div> </div> </div>
                    
                    <div id="nova-preparacao-modal" class="modal-overlay">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2><i class="fas fa-file-invoice" style="color:var(--color-primary-dark);"></i> Ficha Técnica de Preparo</h2>
                                <button type="button" class="modal-close-btn" title="Fechar">×</button>
                            </div>
                            <div class="modal-body">
                                <div class="modal-main-col">
                                    <div class="prep-section">
                                        <div class="prep-details-grid">
                                            <div>
                                                <label for="prep-nome">Nome da Preparação:</label>
                                                <input type="text" id="prep-nome" placeholder="Ex: Baião de Dois Magrinho" required>
                                            </div>
                                            <div>
                                                <label for="prep-rendimento">Rendimento (porções):</label>
                                                <input type="number" id="prep-rendimento" value="12" min="1" step="1">
                                            </div>
                                            <div>
                                                <label for="prep-porcao-g">Peso da Porção (g):</label>
                                                <input type="number" id="prep-porcao-g" value="100" min="1" step="1">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="prep-section">
                                        <h3>Ingredientes</h3>
                                        <div id="prep-ingredient-search-wrapper">
                                            <label for="prep-ingredient-search">Buscar Ingrediente Base:</label>
                                            <input type="text" id="prep-ingredient-search" placeholder="Buscar para adicionar à tabela...">
                                            <ul id="prep-search-results"></ul>
                                        </div>
                                        <div style="overflow-x: auto;">
                                            <table id="prep-ingredients-table">
                                                <thead>
                                                    <tr>
                                                        <th>Ingrediente</th>
                                                        <th>PL (g/mL)</th>
                                                        <th>FC</th>
                                                        <th>PB (g/mL)</th>
                                                        <th>Ação</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="prep-ingredients-tbody">
                                                    <tr class="placeholder">
                                                        <td colspan="5">- Nenhum ingrediente adicionado -</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="prep-section">
                                        <h3>Modo de Preparo</h3>
                                        <textarea id="prep-modo-preparo" placeholder="Descreva os passos para preparar esta receita..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-side-col">
                                    <div class="prep-section">
                                        <h3>Valor Nutritivo por porção <span id="prep-nutri-title-portion-size" class="prep-nutri-title">(100 g)</span></h3>
                                        <table id="prep-nutri-table">
                                            <tbody>
                                                <tr><td>Energia (Kcal)</td><td data-nutrient="kcal">0</td></tr>
                                                <tr><td>Carboidrato (g)</td><td data-nutrient="cho">0,00</td></tr>
                                                <tr><td>Proteínas (g)</td><td data-nutrient="ptn">0,00</td></tr>
                                                <tr><td>Lipídios (g)</td><td data-nutrient="lpd">0,00</td></tr>
                                                <tr><td>Colesterol (mg)</td><td data-nutrient="col">0,00</td></tr>
                                                <tr><td>Fibras (g)</td><td data-nutrient="fib">0,00</td></tr>
                                                <tr><td>Vitamina A (mcg)</td><td data-nutrient="vita">0,00</td></tr>
                                                <tr><td>Vitamina C (mg)</td><td data-nutrient="vitc">0,00</td></tr>
                                                <tr><td>Cálcio (mg)</td><td data-nutrient="ca">0</td></tr>
                                                <tr><td>Ferro (mg)</td><td data-nutrient="fe">0,00</td></tr>
                                                <tr><td>Sódio (mg)</td><td data-nutrient="na">0</td></tr>
                                            </tbody>
                                        </table>
                                        <small id="prep-calc-status" style="text-align:center; color: var(--color-text-light); margin-top: 5px;"></small>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" id="prep-cancel" class="action-button cancel modal-button"><i class="fas fa-times"></i> Cancelar</button>
                                <button type="button" id="prep-save" class="action-button confirm modal-button"><i class="fas fa-save"></i> Salvar Preparação</button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <footer class="main-footer-bottom">
        <p>© <?php echo date("Y"); ?> NutriPNAE. Todos os direitos reservados.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script>
    // Bloco de dados do PHP para o JavaScript
    const dadosBaseOk = <?php echo $dados_base_ok ? 'true' : 'false'; ?>;
    const loadError = <?php echo $db_connection_error ? 'true' : 'false'; ?>;
    const loadErrorMessage = <?php echo json_encode($load_error_message); ?>;
    let alimentosCompletos = <?php echo $alimentos_completos_json; ?>;
    let alimentosIdNomeMap = <?php echo $alimentos_disponiveis_json; ?>;
    const todasPorcoesDb = <?php echo $todas_porcoes_db_json; ?>;
    let cardapioAtual = <?php echo $cardapio_inicial_json; ?>;
    let refeicoesLayout = <?php echo $refeicoes_layout_json; ?>;
    let datasDias = <?php echo $datas_dias_json; ?>;
    let diasDesativados = <?php echo $dias_desativados_json; ?>;
    let faixaEtariaSelecionada = <?php echo json_encode($faixa_etaria_inicial_key); ?>;
    const initialInstanceGroups = <?php echo $initial_instance_groups_json; ?>;
    const diasKeys = <?php echo $dias_keys_json; ?>;
    const diasNomesMap = <?php echo $dias_nomes_json; ?>;
</script>
    <script src="assets/js/cardapio.js" defer></script>
</body>
</html>

