<?php
// cardapio_auto/homenutrigestor.php

// 1. Configuração de Sessão (ANTES DE TUDO)
$session_cookie_path = '/';
$session_name = "CARDAPIOSESSID";
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => $session_cookie_path, 'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', 'httponly' => true, 'samesite' => 'Lax'
    ]);
}
session_name($session_name);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Configuração de Erros
error_reporting(E_ALL);
ini_set('display_errors', 0); // Para DEV (mude para 0 em produção)
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_log("--- Início homenutrigestor.php --- SESSION_ID: " . session_id());

// 3. Verificação de Autenticação
$is_logged_in = isset($_SESSION['user_id']);
$logged_user_id = $_SESSION['user_id'] ?? null;
$logged_username = $_SESSION['username'] ?? 'Visitante'; // Fallback

if (!$is_logged_in || !$logged_user_id) { // Checagem mais robusta
    error_log("homenutrigestor.php: Acesso não autenticado ou user_id ausente. Redirecionando para login. Session ID: " . session_id());
    header('Location: login.php');
    exit;
}
error_log("homenutrigestor.php: Usuário autenticado. UserID: $logged_user_id, Username: $logged_username.");


// 4. Variáveis Iniciais e Conexão com BD
$page_title = "Dashboard - NutriGestor"; // Título atualizado para dashboard
$pdo = null;
$projetos = []; // Cardápios
$erro_busca_projetos = null;
$preparacoes_usuario = [];
$erro_busca_preparacoes = null;
$alimentos_custos = []; // Dados para o bloco de custos

try {
    require_once 'includes/db_connect.php';
    if (!isset($pdo)) {
        throw new \RuntimeException("Objeto PDO não foi definido por db_connect.php");
    }
    error_log("homenutrigestor.php: Conexão com BD estabelecida.");

    // TODO: No NutriGestor, você buscaria dados de vendas, estoque, fornecedores, etc.
    // Exemplo: Buscar últimos pedidos do usuário
    // $sql_pedidos = "SELECT id, data_pedido, valor_total FROM pedidos_nutrigestor WHERE usuario_id = :usuario_id ORDER BY data_pedido DESC LIMIT 10";
    // $stmt_pedidos = $pdo->prepare($sql_pedidos);
    // $stmt_pedidos->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
    // $stmt_pedidos->execute();
    // $pedidos_nutrigestor = $stmt_pedidos->fetchAll();
    // error_log("homenutrigestor.php: " . count($pedidos_nutrigestor) . " pedidos carregados para UserID $logged_user_id.");

    // Para manter a estrutura, vamos usar os dados mock ou existentes do NutriPNAE por enquanto
    // Isso deve ser substituído por dados reais do NutriGestor
    $sql_projetos = "SELECT id, nome_projeto, updated_at FROM cardapio_projetos WHERE usuario_id = :usuario_id ORDER BY updated_at DESC";
    $stmt_projetos = $pdo->prepare($sql_projetos);
    $stmt_projetos->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
    $stmt_projetos->execute();
    $projetos = $stmt_projetos->fetchAll();

    $sql_prep_home = "SELECT preparacoes_personalizadas_json FROM cardapio_usuarios WHERE id = :user_id LIMIT 1";
    $stmt_prep_home = $pdo->prepare($sql_prep_home);
    $stmt_prep_home->bindParam(':user_id', $logged_user_id, PDO::PARAM_INT);
    $stmt_prep_home->execute();
    $json_preps_home = $stmt_prep_home->fetchColumn();

    if ($json_preps_home && $json_preps_home !== 'null' && $json_preps_home !== '{}' && $json_preps_home !== '[]') {
        $decoded_preps_home = json_decode($json_preps_home, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_preps_home)) {
            $preparacoes_usuario = $decoded_preps_home;
        } else {
            $erro_busca_preparacoes = "Falha ao ler dados de fichas técnicas salvas (formato inválido).";
            error_log("homenutrigestor.php: Falha ao decodificar preparacoes_personalizadas_json do BD para UserID $logged_user_id. Erro JSON: " . json_last_error_msg());
        }
    }

    $food_prices_file = __DIR__ . '/food_prices.json';
    $food_prices_from_file = [];
    if (file_exists($food_prices_file) && is_readable($food_prices_file)) {
        $prices_json_content = file_get_contents($food_prices_file);
        $decoded_file_prices = json_decode($prices_json_content, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_file_prices)) {
            $food_prices_from_file = $decoded_file_prices;
        } else {
            error_log("homenutrigestor.php: Erro ao decodificar food_prices.json. Conteúdo inválido. Tratando como vazio.");
        }
    }

    $alimentos_db_base_for_costs = [];
    $sql_all_foods = "SELECT id, nome FROM alimentos_base_tabela_mock ORDER BY nome ASC";
    $stmt_all_foods = $pdo->prepare($sql_all_foods);
    $stmt_all_foods->execute();
    $alimentos_db_base_for_costs = $stmt_all_foods->fetchAll(PDO::FETCH_ASSOC);

    foreach ($alimentos_db_base_for_costs as $food) {
        $cost = 0;
        if (isset($food_prices_from_file[$food['id']]['default']['price'])) {
            $cost = (float)$food_prices_from_file[$food['id']]['default']['price'];
        }
        $alimentos_custos[] = [
            'id' => $food['id'],
            'nome' => $food['nome'],
            'custo_unitario_mock' => $cost
        ];
    }

} catch (\PDOException $e) {
    $erro_busca_projetos = "Erro crítico: Não foi possível conectar ao banco de dados ou carregar dados. " . $e->getMessage();
    $erro_busca_preparacoes = "Erro crítico: Não foi possível conectar ao banco de dados ou carregar dados. " . $e->getMessage();
    error_log("Erro PDO em homenutrigestor.php (UserID $logged_user_id): " . $e->getMessage());
} catch (\Throwable $th) {
    $erro_busca_projetos = "Erro inesperado ao carregar dados: " . $th->getMessage();
    $erro_busca_preparacoes = "Erro inesperado ao carregar dados: " . $th->getMessage();
    error_log("Erro Throwable em homenutrigestor.php: " . $th->getMessage());
}

// 5. Carregamento de Dados Base (dados.php) - Necessário para fichas técnicas, mesmo que não seja o foco principal
$dados_base_ok_home = false;
$alimentos_db_home = [];
$lista_selecionaveis_db_home = [];
try {
    ob_start();
    require_once __DIR__ . '/dados.php';
    $dados_php_output = ob_get_clean();
    if (!empty($dados_php_output)) {
        error_log("homenutrigestor.php: Saída inesperada de dados.php: " . substr($dados_php_output, 0, 200));
    }
    if (isset($dados_ok) && $dados_ok === true && isset($alimentos_db) && !empty($alimentos_db) && isset($lista_selecionaveis_db) && !empty($lista_selecionaveis_db)) {
        $dados_base_ok_home = true;
        $alimentos_db_home = $alimentos_db;
        $lista_selecionaveis_db_home = $lista_selecionaveis_db;
        error_log("homenutrigestor.php: dados.php carregado com sucesso.");
    } else {
        error_log("homenutrigestor.php: Falha ao carregar dados.php ou variáveis essenciais ausentes/inválidas. \$dados_ok: " . (isset($dados_ok) ? var_export($dados_ok, true) : 'N/D'));
        $dados_base_ok_home = false;
        $erro_busca_projetos = $erro_busca_projetos ?: "Erro ao carregar dados base de alimentos.";
        $erro_busca_preparacoes = $erro_busca_preparacoes ?: "Erro ao carregar dados base de alimentos.";
    }
} catch (Throwable $e) {
    if (ob_get_level() > 0) ob_end_clean();
    error_log("homenutrigestor.php: Erro fatal ao tentar incluir dados.php: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
    $dados_base_ok_home = false;
    $erro_busca_projetos = $erro_busca_projetos ?: "Erro crítico ao carregar dados base da aplicação: " . $e->getMessage();
    $erro_busca_preparacoes = $erro_busca_preparacoes ?: "Erro crítico ao carregar dados base da aplicação: " . $e->getMessage();
}


// 6. Prepara JSONs para o JavaScript
if (!is_array($preparacoes_usuario)) {
    $preparacoes_usuario = [];
}
$temp_preparacoes_json = json_encode($preparacoes_usuario);
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("homenutrigestor.php: Erro ao encodar \$preparacoes_usuario para JSON: " . json_last_error_msg());
    $preparacoes_usuario_json_para_js = '{}';
} else {
    $preparacoes_usuario_json_para_js = ($temp_preparacoes_json === '[]') ? '{}' : $temp_preparacoes_json;
}

$alimentos_base_para_js = [];
if ($dados_base_ok_home && is_array($lista_selecionaveis_db_home)) {
    foreach ($lista_selecionaveis_db_home as $id => $data) {
        if (is_numeric($id) && isset($data['nome']) && isset($alimentos_db_home[$id])) {
            $alimentos_base_para_js[(string)$id] = ['id' => (string)$id, 'nome' => $data['nome'], 'isPreparacao' => false];
        }
    }
}
$temp_alimentos_base_json = json_encode($alimentos_base_para_js);
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("homenutrigestor.php: Erro ao encodar \$alimentos_base_para_js para JSON: " . json_last_error_msg());
    $alimentos_base_json_para_js = '{}';
} else {
    $alimentos_base_json_para_js = ($temp_alimentos_base_json === '[]') ? '{}' : $temp_alimentos_base_json;
}

$alimentos_custos_json_para_js = json_encode($alimentos_custos);
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("homenutrigestor.php: Erro ao encodar \$alimentos_custos para JSON: " . json_last_error_msg());
    $alimentos_custos_json_para_js = '[]';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - NutriGestor</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Permanent+Marker&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        :root {
            --font-primary: 'Poppins', sans-serif;
            --font-secondary: 'Roboto', sans-serif;
            --font-handwriting: 'Permanent Marker', cursive;
            --font-size-base: 14px;

            --color-primary: #2196F3; /* Azul vibrante (NutriPNAE) */
            --color-primary-dark: #1976D2; /* Azul mais escuro */
            --color-primary-light: #BBDEFB; /* Azul mais claro */
            --color-primary-xtralight: #EBF4FF;

            --color-accent: #FFC107; /* Amarelo dourado */
            --color-accent-dark: #FFA000; /* Amarelo mais escuro */

            --color-secondary: #6c757d;
            --color-secondary-light: #adb5bd;

            --color-bg-light: #f2f2f2; /* Fundo claro (cinza claro) */
            --color-bg-white: #FFFFFF; /* Fundo branco para cards e elementos */

            --color-text-dark: #343a40;
            --color-text-light: #6c757d;
            --color-text-on-dark: #FFFFFF;

            --color-border: #DEE2E6;
            --color-light-border: #E9ECEF;

            --color-success: #28a745;
            --color-success-light: #e2f4e6;
            --color-success-dark: #1e7e34;

            --color-warning: #ffc107;
            --color-warning-light: #fff8e1;
            --color-warning-dark: #d39e00;

            --color-error: #dc3545;
            --color-error-light: #f8d7da;
            --color-error-dark: #a71d2a;

            --color-info: #17a2b8;
            --color-info-light: #d1ecf1;
            --color-info-dark: #117a8b;

            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --box-shadow-hover: 0 6px 16px rgba(0, 0, 0, 0.12);
            --transition-speed: 0.25s;

            /* Cores específicas das plataformas para o menu e logos */
            --nutrigestor-red: #EA1D2C; /* iFood Red */
            --nutrigestor-dark: #B51522; /* Darker iFood Red */
            --nutrigestor-light: #FFCDD2; /* Light Red */
            --nutrigestor-xtralight: #FFEBEE; /* Very Light Red */


            --nutridev-purple: #8A2BE2; /* Roxo forte para NutriDEV */
            --nutridev-dark: #6A1B9A; /* Roxo mais escuro para NutriDEV */
        }

        /* Reset e Base */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--font-secondary);
            line-height: 1.6;
            color: var(--color-text-dark);
            /* Gradient background: cinza claro com branco */
            background: linear-gradient(180deg, #FFFFFF 0%, #F5F5F5 100%); /* White to very light gray */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden; /* Prevent horizontal scroll on small screens */
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-primary);
            margin-top: 0;
            margin-bottom: 0.5em;
            color: var(--color-text-dark);
        }

        p { margin-bottom: 1em; font-size: 1.05em; }
        a { color: var(--color-primary); text-decoration: none; transition: color var(--transition-speed); }
        a:hover { color: var(--color-primary-dark); }

        /* Navbar Superior (do login.php) */
        .navbar {
            background-color: var(--color-bg-white);
            padding: 15px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }
        .navbar .container {
            max-width: 1600px; /* Aumentado para melhor aproveitamento do espaço */
            margin: 0 auto;
            padding: 0 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar-brand-group {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-left: 0;
            padding-left: 0;
        }
        .navbar-brand {
            display: flex;
            align-items: center;
            font-family: var(--font-primary);
            font-size: 1.7em;
            font-weight: 700;
            white-space: nowrap;
        }
        .navbar-brand i {
            margin-right: 8px;
            font-size: 1.2em;
        }
        .navbar-brand.pnae { color: var(--color-primary-dark); }
        .navbar-brand.nutrigestor { color: var(--nutrigestor-red); }
        .navbar-brand.nutridev { color: var(--nutridev-purple); }

        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .user-greeting {
            font-size: 1.1em; /* Larger user greeting */
            color: var(--color-text-dark);
            font-weight: 500;
            font-family: var(--font-primary);
        }
        .btn-header-action {
            padding: 8px 18px;
            border: 1px solid var(--color-primary-light);
            color: var(--color-primary);
            background-color: transparent;
            border-radius: var(--border-radius);
            font-family: var(--font-primary);
            font-weight: 500;
            font-size: 0.9em;
            transition: background-color var(--transition-speed), color var(--transition-speed), border-color var(--transition-speed), transform 0.1s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }
        .btn-header-action:hover {
            background-color: var(--color-accent); /* Dourado no hover */
            color: var(--color-text-dark); /* Texto escuro para contraste */
            border-color: var(--color-accent-dark);
            transform: translateY(-1px);
        }
        .btn-header-action.logout {
            background-color: var(--color-error);
            color: var(--color-text-on-dark);
            border-color: var(--color-error);
        }
        .btn-header-action.logout:hover {
            background-color: var(--color-error-dark);
            border-color: var(--color-error-dark);
            color: var(--color-text-on-dark);
        }


        /* Main Content Wrapper (Sidebar + Content) */
        .main-wrapper {
            display: flex;
            flex-grow: 1;
            width: 100%;
            padding-top: 0; /* No top padding, navbar handles it */
        }

        /* Sidebar styles */
        .sidebar {
            width: 320px; /* Increased width for sidebar */
            background-color: var(--color-bg-white);
            box-shadow: 2px 0 8px rgba(0,0,0,0.1);
            padding: 20px 0;
            display: flex;
            flex-direction: column;
            z-index: 990;
            transition: width 0.3s ease, transform 0.3s ease;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            flex-shrink: 0; /* Prevent sidebar from shrinking */
        }

        .sidebar-toggle-button {
            display: none; /* Hidden by default, shown on mobile */
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            flex-grow: 1;
        }

        /* Standardize sidebar buttons */
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 12px 20px; /* Standardized padding */
            color: var(--color-text-dark);
            text-decoration: none;
            font-size: 1.1em;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease, border-left-color 0.2s ease;
            border-left: 4px solid transparent;
            margin-bottom: 5px; /* Spacing between top-level items */
        }
        .sidebar-nav a .fas {
            margin-right: 15px;
            font-size: 1.2em;
        }
        .sidebar-nav a:hover {
            background-color: var(--color-primary-xtralight);
            color: var(--color-primary-dark);
            border-left-color: var(--color-primary);
        }
        /* Specific hover/active for NutriGestor links */
        .sidebar-nav .nutrigestor-tools a:hover,
        .sidebar-nav .nutrigestor-tools summary:hover {
            background-color: var(--nutrigestor-xtralight);
            color: var(--nutrigestor-dark);
            border-left-color: var(--nutrigestor-red);
        }
        .sidebar-nav .nutrigestor-tools a.active,
        .sidebar-nav .nutrigestor-tools summary.active {
            background-color: var(--nutrigestor-xtralight);
            color: var(--nutrigestor-dark);
            border-left-color: var(--nutrigestor-dark);
            font-weight: 600;
        }


        .sidebar-nav a.active {
            background-color: var(--color-primary-xtralight);
            color: var(--color-primary-dark);
            border-left-color: var(--color-primary-dark);
            font-weight: 600;
        }

        .sidebar-nav .menu-section-title {
            padding: 10px 20px;
            font-weight: bold;
            color: var(--color-text-light);
            font-size: 0.9em;
            text-transform: uppercase;
            border-bottom: 1px solid var(--color-light-border);
            margin-top: 15px;
            margin-bottom: 5px;
        }

        .sidebar-nav details {
            margin-bottom: 5px;
        }
        .sidebar-nav details summary {
            display: flex;
            align-items: center;
            padding: 12px 20px; /* Standardized padding */
            color: var(--color-text-dark);
            text-decoration: none;
            font-size: 1.1em;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease, border-left-color 0.2s ease;
            border-left: 4px solid transparent;
            list-style: none; /* Remove default marker */
        }
        .sidebar-nav details summary::-webkit-details-marker {
            display: none; /* Remove default marker in WebKit */
        }

        .sidebar-nav details summary .fas {
            margin-right: 15px;
            font-size: 1.2em;
        }
        .sidebar-nav details summary:hover {
            background-color: var(--color-primary-xtralight);
            color: var(--color-primary-dark);
            border-left-color: var(--color-primary);
        }
        .sidebar-nav details summary.active {
            background-color: var(--color-primary-xtralight);
            color: var(--color-primary-dark);
            border-left-color: var(--color-primary-dark);
            font-weight: 600;
        }

        /* Specific colors for summary icons */
        details.nutripnae-tools summary .fas { color: var(--color-primary-dark); }
        details.nutrigestor-tools summary .fas { color: var(--nutrigestor-red); }
        details.nutridev-tools summary .fas { color: var(--nutridev-purple); }

        .sidebar-nav ul {
            list-style: none;
            padding-left: 30px; /* Indent sub-menu items */
            padding-top: 5px;
            padding-bottom: 5px;
            background-color: #f8f8f8; /* Slightly different background for open sub-menus */
            border-left: 4px solid var(--color-light-border);
        }
        /* Specific border for NutriGestor submenus */
        .sidebar-nav .nutrigestor-tools ul {
             border-left: 4px solid var(--nutrigestor-light);
        }

        .sidebar-nav ul li a {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            color: var(--color-text-light);
            font-size: 1em;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .sidebar-nav ul li a .fas {
            margin-right: 10px;
            font-size: 0.9em;
        }
        .sidebar-nav ul li a:hover {
            background-color: var(--color-light-border);
            color: var(--color-text-dark);
        }
        /* Specific hover/active for NutriGestor submenu links */
        .sidebar-nav .nutrigestor-tools ul li a:hover {
            background-color: var(--nutrigestor-light);
            color: var(--nutrigestor-dark);
        }
        .sidebar-nav .nutrigestor-tools ul li a.active {
            font-weight: 600;
            color: var(--nutrigestor-dark);
            background-color: var(--nutrigestor-light);
        }

        .sidebar-nav ul li a.active {
            font-weight: 600;
            color: var(--color-primary-dark);
            background-color: var(--color-primary-light);
        }
        /* Specific colors for submenu icons */
        details.nutripnae-tools ul li a .fas { color: var(--color-primary); }
        details.nutrigestor-tools ul li a .fas { color: var(--nutrigestor-red); }
        details.nutridev-tools ul li a .fas { color: var(--nutridev-purple); }


        /* Content area */
        .content-area {
            flex-grow: 1;
            padding: 20px;
            background-color: transparent;
        }
        .content-area .container {
            max-width: 1600px; /* Aumentado para melhor aproveitamento do espaço */
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Dashboard sections */
        .dashboard-main-title {
            font-size: 2.2em; /* Título ligeiramente menor */
            color: var(--color-text-dark);
            margin-bottom: 8px; /* Espaçamento ajustado */
        }
        .dashboard-main-subtitle {
            font-size: 1.1em; /* Subtítulo ligeiramente menor */
            color: var(--color-text-light);
            margin-bottom: 25px; /* Espaçamento ajustado */
        }

        .platform-section-wrapper {
            background-color: var(--color-bg-white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--color-light-border);
            padding: 25px; /* Padding ligeiramente menor */
            margin-bottom: 30px; /* Espaçamento entre seções */
            display: none; /* Hidden by default, shown by JS */
        }
        .platform-section-wrapper.active-platform {
            display: block; /* Show active platform */
        }

        .platform-section-wrapper.nutripnae-dashboard {
             border-left: 8px solid var(--color-primary);
        }
        .platform-section-wrapper.nutrigestor-dashboard {
            border-left: 8px solid var(--nutrigestor-red);
        }
        .platform-section-wrapper h2 {
            font-size: 2em; /* Título de seção menor */
            margin-bottom: 20px; /* Espaçamento ajustado */
            padding-bottom: 12px; /* Espaçamento ajustado */
            border-bottom: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            gap: 12px; /* Espaçamento entre ícone e texto */
            color: var(--color-primary-dark);
        }
        .platform-section-wrapper.nutrigestor-dashboard h2 {
            color: var(--nutrigestor-red);
        }
        .platform-section-wrapper h2 .fas {
            font-size: 1.1em; /* Tamanho do ícone ajustado */
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); /* Min-width ajustado */
            gap: 25px; /* Espaçamento entre cards */
            margin-top: 15px; /* Espaçamento ajustado */
        }

        .dashboard-card {
            background-color: var(--color-bg-white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--color-light-border);
            padding: 20px; /* Padding ligeiramente menor */
            display: flex;
            flex-direction: column;
            min-height: 760px; /* Altura mínima aumentada (dobro de 380px) */
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow-hover);
        }
        .dashboard-card.disabled-card {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
            box-shadow: none;
        }
        .dashboard-card.disabled-card:hover {
            transform: none;
            box-shadow: none;
        }
        .dashboard-card.disabled-card h3 {
            color: var(--color-secondary-light);
        }
        .dashboard-card.disabled-card .action-button,
        .dashboard-card.disabled-card .action-button-icon {
            background-color: var(--color-secondary-light) !important;
            cursor: not-allowed !important;
        }
        .dashboard-card.disabled-card .action-button:hover,
        .dashboard-card.disabled-card .action-button-icon:hover {
            background-color: var(--color-secondary-light) !important;
        }


        .dashboard-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px; /* Espaçamento ajustado */
            border-bottom: 1px solid var(--color-border);
            padding-bottom: 10px; /* Espaçamento ajustado */
            flex-shrink: 0;
        }
        .dashboard-card-header h3 {
            margin: 0;
            font-size: 1.2em; /* Título de card diminuído de 1.4em */
            color: var(--color-primary-dark);
            text-align: left;
            display: flex;
            align-items: center;
            gap: 8px; /* Espaçamento entre ícone e título do card */
        }
        .dashboard-card.nutrigestor-card .dashboard-card-header h3 {
            color: var(--nutrigestor-red);
        }
        .dashboard-card-header h3 .fas {
            font-size: 0.9em;
        }

        .action-button {
            background-color: var(--color-success);
            color: var(--color-text-on-dark);
            border: none;
            padding: 9px 18px; /* Padding ajustado */
            font-size: 0.9em; /* Tamanho de fonte ajustado */
            font-weight: 600;
            font-family: var(--font-primary);
            border-radius: 20px; /* Raio da borda ligeiramente menor */
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.15s ease-out, box-shadow 0.15s ease-out;
            display: inline-flex;
            align-items: center;
            gap: 6px; /* Espaçamento ajustado */
            text-decoration: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); /* Sombra mais suave */
        }
        .action-button:hover {
            background-color: var(--color-success-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.2); /* Sombra de hover ajustada */
        }
        .action-button.disabled {
            background-color: var(--color-secondary-light) !important;
            cursor: not-allowed !important;
            opacity: 0.7;
        }


        /* Fixed height for content lists with scrollbars */
        .content-list-container {
            max-height: 500px; /* Altura máxima ajustada para lista de conteúdo (dobro de 250px) */
            overflow-y: auto;
            padding-right: 8px; /* For scrollbar */
        }
        .content-list-container::-webkit-scrollbar { width: 10px; } /* Largura da scrollbar menor */
        .content-list-container::-webkit-scrollbar-track { background: var(--color-primary-xtralight); border-radius: 5px; } /* Raio da borda da track */
        .content-list-container::-webkit-scrollbar-thumb {
            background-color: var(--color-secondary-light); border-radius: 5px;
            border: 2px solid var(--color-primary-xtralight);
        }
        .content-list-container::-webkit-scrollbar-thumb:hover { background-color: var(--color-secondary); }

        .project-list, .cost-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .project-item, .ficha-tecnica-item, .cost-item {
            background-color: var(--color-bg-white);
            border: 1px solid var(--color-light-border);
            border-left: 4px solid var(--color-primary-light);
            border-radius: var(--border-radius);
            margin-bottom: 10px; /* Espaçamento entre itens da lista */
            padding: 12px 15px; /* Padding ajustado */
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: box-shadow var(--transition-speed), border-left-color var(--transition-speed);
        }
        .ficha-tecnica-item { border-left-color: var(--color-warning); }
        .cost-item { border-left-color: var(--color-info); }
        .project-item:hover { box-shadow: var(--box-shadow-hover); border-left-color: var(--color-primary-dark); }
        .ficha-tecnica-item:hover { box-shadow: var(--box-shadow-hover); border-left-color: var(--color-warning-dark); }
        .cost-item:hover { box-shadow: var(--box-shadow-hover); border-left-color: var(--color-info-dark); }

        .project-info { flex-grow: 1; margin-right: 10px; }
        .project-info h3 { margin: 0 0 4px 0; font-size: 1.05em; font-weight: 600; font-family: var(--font-primary); color: var(--color-text-dark); }
        .project-info h3 a { color: var(--color-primary-dark); text-decoration: none; }
        .project-info h3 a:hover { color: var(--color-primary); text-decoration: underline;}
        .project-meta { font-size: 0.8em; color: var(--color-text-light); display: block; }

        .item-actions { display: flex; gap: 4px; align-items: center; }
        .action-button-icon {
            background: none; border: none; cursor: pointer;
            padding: 5px; font-size: 1em; /* Tamanho de ícone ajustado */
            color: var(--color-secondary);
            transition: color var(--transition-speed), transform 0.1s ease, background-color var(--transition-speed);
            line-height: 1; border-radius: 50%;
            width: 30px; height: 30px; /* Tamanho do botão de ícone ajustado */
            display: inline-flex; justify-content: center; align-items: center;
        }
        .action-button-icon:hover { transform: scale(1.1); }
        .action-button-icon.rename-btn:hover,
        .action-button-icon.edit-btn:hover { color: var(--color-primary-dark); background-color: var(--color-primary-xtralight); }
        .action-button-icon.duplicate-btn:hover { color: var(--color-info-dark); background-color: var(--color-info-light); }
        .action-button-icon.delete-btn:hover { color: var(--color-error-dark); background-color: var(--color-error-light); }

        /* Styles for cost items */
        .cost-item .cost-info { flex-grow: 1; margin-right: 10px; }
        .cost-item .cost-name {
            font-size: 1.05em; font-weight: 600; font-family: var(--font-primary); color: var(--color-text-dark);
        }
        .cost-item .cost-input-group {
            display: flex; align-items: center; gap: 4px; /* Espaçamento ajustado */
        }
        .cost-item .cost-input {
            width: 90px; /* Largura ajustada */
            padding: 5px 7px; /* Padding ajustado */
            border: 1px solid var(--color-border);
            border-radius: var(--border-radius);
            font-size: 0.9em; /* Tamanho de fonte ajustado */
            transition: border-color var(--transition-speed), box-shadow var(--transition-speed);
            text-align: right;
        }
        .cost-item .cost-input:focus { border-color: var(--color-info); box-shadow: 0 0 0 3px var(--color-info-light); outline: none; }
        .cost-item .currency-prefix {
            font-size: 0.9em; /* Tamanho de fonte ajustado */
            color: var(--color-text-light);
        }
        .cost-item .save-cost-btn {
            background-color: var(--color-info);
            color: var(--color-text-on-dark);
            border: none;
            padding: 5px 10px; /* Padding ajustado */
            font-size: 0.8em; /* Tamanho de fonte ajustado */
            font-weight: 500;
            border-radius: 4px; /* Raio da borda ajustado */
            cursor: pointer;
            transition: background-color 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px; /* Espaçamento ajustado */
        }
        .cost-item .save-cost-btn:hover {
            background-color: var(--color-info-dark);
        }
        .cost-item .save-cost-btn.disabled {
            background-color: var(--color-secondary-light);
            cursor: not-allowed;
            opacity: 0.7;
        }

        /* Search input for costs */
        .cost-search-container {
            margin-bottom: 12px; /* Espaçamento ajustado */
        }
        .cost-search-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--color-border);
            border-radius: var(--border-radius);
            font-size: 0.95em; /* Tamanho de fonte ajustado */
        }
        .cost-search-input:focus {
            border-color: var(--color-info);
            box-shadow: 0 0 0 3px var(--color-info-light);
            outline: none;
        }


        .no-content-message {
            flex-grow: 1; overflow-y: hidden; margin-top: 0;
            text-align: center; color: var(--color-text-light);
            padding: 20px 0; display:flex; align-items:center; justify-content:center; height:100%;
        }

        /* Custom Message Box (replacing alert()) */
        .custom-message-box-overlay {
            display: none; /* Hidden by default */
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            justify-content: center;
            align-items: center;
            z-index: 2000; /* Higher z-index than modals */
            backdrop-filter: blur(3px);
            animation: fadeInModal 0.2s ease-out;
        }

        .custom-message-box-content {
            background-color: var(--color-bg-white);
            padding: 25px 30px;
            border-radius: var(--border-radius);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 90%;
            text-align: center;
            animation: slideInModal 0.2s ease-out;
            border: 1px solid var(--color-light-border);
            position: relative;
        }

        .custom-message-box-content p {
            font-size: 1.1em;
            color: var(--color-text-dark);
            margin-bottom: 20px;
        }

        .message-box-close-btn {
            background-color: var(--color-primary);
            color: var(--color-text-on-dark);
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.2s ease, transform 0.1s ease;
            font-family: var(--font-primary);
        }

        .message-box-close-btn:hover {
            background-color: var(--color-primary-dark);
            transform: translateY(-1px);
        }
        @keyframes slideInModal {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }


        /* MODALS (copied from register.php for consistency) */
        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(52, 58, 64, 0.7); justify-content: center; align-items: center;
            z-index: 1050; padding: 15px; box-sizing: border-box; backdrop-filter: blur(4px);
            animation: fadeInModal 0.25s ease-out;
        }
        @keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }
        .modal-content {
            background-color: var(--color-bg-white); padding: 25px 30px; border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15); max-width: 450px; width: 95%; max-height: 90vh;
            display: flex; flex-direction: column; animation: scaleUpModal 0.25s ease-out forwards;
            border: 1px solid var(--color-light-border);
        }
        @keyframes scaleUpModal { from { transform: scale(0.97); opacity: 0.8; } to { transform: scale(1); opacity: 1; } }
        .modal-header {
            border-bottom: 1px solid var(--color-light-border); padding-bottom: 12px; margin-bottom: 20px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .modal-header h2 { font-size: 1.3em; margin: 0; color: var(--color-primary-dark); font-weight: 600; font-family: var(--font-primary); }
        .modal-close-btn {
            background:none; border:none; font-size: 1.6rem; cursor:pointer;
            color: var(--color-secondary-light); padding: 0 5px; line-height: 1;
            transition: color var(--transition-speed);
        }
        .modal-close-btn:hover { color: var(--color-error); }
        .modal-body { margin-bottom: 20px; flex-grow: 1; }
        .modal-body label { display: block; margin-bottom: 8px; font-weight: 500; color: var(--color-primary-dark); font-size: 0.9em; }
        .modal-body .auth-input {
            width: 100%; padding: 10px 12px; border: 1px solid var(--color-border);
            border-radius: var(--border-radius); font-size: 1em; box-sizing: border-box;
            transition: border-color var(--transition-speed), box-shadow var(--transition-speed);
        }
        .modal-body .auth-input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px var(--color-primary-xtralight); outline: none; }
        .modal-footer {
            border-top: 1px solid var(--color-light-border); padding-top: 15px; text-align: right;
            display: flex; justify-content: flex-end; gap: 10px;
        }
        .modal-button { padding: 9px 20px; font-size: 0.85em; margin-left: 0; }
        .modal-button.cancel { background-color: var(--color-secondary); color:var(--color-text-on-dark); }
        .modal-button.cancel:hover:not(:disabled) { background-color: #5a6268; }
        .modal-button.confirm { background-color: var(--color-success); color:var(--color-text-on-dark); }
        .modal-button.confirm:hover:not(:disabled) { background-color: var(--color-success-dark); }

        .error-container {
            background-color: var(--color-bg-white); padding: 30px; border-radius: var(--border-radius);
            box-shadow: var(--box-shadow); text-align: center; border: 1px solid var(--color-error);
            max-width: 600px; margin: 50px auto;
        }
        .error-container h1 { color: var(--color-error); margin-bottom: 15px; font-family: var(--font-primary); font-size: 1.6em; }

        /* MODAL FICHA TÉCNICA */
        #ficha-tecnica-modal .modal-content { max-width: 850px; }
        #ficha-tecnica-modal .form-group { margin-bottom: 15px; }
        #ficha-tecnica-modal label { font-size: 0.85em; font-weight: 500; color: var(--color-text-dark); margin-bottom: 5px; }
        #ficha-tecnica-modal textarea.auth-input { resize: vertical; min-height: 80px;}
        #ficha-ingredients-list {
            padding-left: 0; list-style-type: none; margin-top: 10px; max-height:200px;
            overflow-y:auto; border:1px solid var(--color-light-border); padding:10px;
            border-radius:var(--border-radius); background-color: #fdfdfd;
        }
        #ficha-ingredients-list li:not(.placeholder-ingredient) {
            display: flex; justify-content: space-between; align-items: center;
            padding: 8px 12px; background-color: #f8f9fa; border: 1px solid var(--color-light-border);
            border-radius: var(--border-radius); margin-bottom: 8px; font-size: 0.9em;
        }
        #ficha-ingredients-list .ingredient-name { flex-basis: 40%; margin-right: 10px; }
        #ficha-search-results {
            list-style: none;padding: 0;margin: 0;border-top: none;max-height: 200px;overflow-y: auto;
            position: absolute; background: white; z-index: 1051; width:100%;
            border: 1px solid var(--color-border); border-top:none; display:none; box-shadow: var(--box-shadow);
        }
        #ficha-search-results li {padding: 8px 12px;cursor: pointer;font-size: 0.9em;border-bottom: 1px solid var(--color-light-border);}
        #ficha-search-results li:last-child {border-bottom: none;}
        #ficha-search-results li:hover {background-color: var(--color-primary-xtralight);color: var(--color-primary-dark);}

        .main-footer-bottom {
            text-align: center; padding: 20px; margin-top: auto;
            background-color: var(--color-primary-dark);
            color: var(--color-primary-xtralight);
            font-size: 0.9em; border-top: 1px solid var(--color-primary);
        }

        /* Responsive Adjustments */
        @media (max-width: 1024px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            .navbar-brand-group {
                order: 1;
            }
            .navbar-actions {
                order: 2;
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            .user-greeting {
                display: none; /* Hide on smaller screens to save space */
            }
        }

        @media (max-width: 768px) {
            .main-wrapper {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                box-shadow: none; /* Remove shadow on mobile for flatter look */
                padding: 10px 0;
            }
            .sidebar-toggle-button {
                display: block;
                background-color: var(--color-primary-dark);
                color: var(--color-text-on-dark);
                border: none;
                padding: 10px 15px;
                border-radius: var(--border-radius);
                cursor: pointer;
                font-size: 1em;
                margin: 10px auto; /* Center button */
                width: fit-content;
                align-self: center; /* Center horizontally in flex column */
            }
            .sidebar-nav {
                display: none; /* Hidden by default */
                padding-top: 10px;
                padding-bottom: 10px;
            }
            .sidebar-nav.active {
                display: flex;
                flex-direction: column;
            }
            .sidebar-nav details summary {
                border-left: none; /* Remove left border on mobile */
                justify-content: center; /* Center text and icon */
            }
            .sidebar-nav details ul {
                padding-left: 15px; /* Less indent for sub-menus on mobile */
            }
            .sidebar-footer {
                display: flex;
                justify-content: center;
                padding: 15px;
            }

            .content-area {
                padding: 15px;
            }
            .dashboard-grid {
                grid-template-columns: 1fr; /* Stack cards vertically */
                gap: 20px;
            }
            .platform-section-wrapper {
                padding: 20px;
            }
            .platform-section-wrapper h2 {
                font-size: 1.8em;
                flex-direction: column; /* Stack icon and text */
                text-align: center;
                gap: 8px;
            }
            .dashboard-card-header h3 {
                font-size: 1.3em;
            }
        }
    </style>
</head>
<body>
    <!-- Custom Message Box HTML -->
    <div id="custom-message-box-overlay" class="custom-message-box-overlay">
        <div class="custom-message-box-content">
            <p id="message-box-text"></p>
            <button class="message-box-close-btn">OK</button>
        </div>
    </div>

    <!-- Navbar Superior (do login.php) -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand-group">
                <a href="home.php" class="navbar-brand pnae" data-platform-id="nutripnae-dashboard-section">
                    <i class="fas fa-utensils"></i>NutriPNAE
                </a>
                <a href="homenutrigestor.php" class="navbar-brand nutrigestor" data-platform-id="nutrigestor-dashboard-section">
                    <i class="fas fa-concierge-bell"></i>NutriGestor
                </a>
                <a href="homenutridev.php" class="navbar-brand nutridev" data-platform-id="nutridev-dashboard-section">
                    <i class="fas fa-laptop-code"></i>NutriDEV
                </a>
            </div>
            <div class="navbar-actions">
                <?php if ($is_logged_in): ?>
                    <span class="user-greeting">Olá, <span style="font-size: 1.2em; font-weight: 700; color: var(--nutrigestor-red);"><?php echo htmlspecialchars($logged_username); ?></span>!</span>
                    <a href="ajuda.php" class="btn-header-action"><i class="fas fa-question-circle"></i> Ajuda</a>
                    <a href="logout.php" class="btn-header-action logout"><i class="fas fa-sign-out-alt"></i> Sair</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="main-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <button class="sidebar-toggle-button" id="sidebar-toggle-button">
                <i class="fas fa-bars"></i> Menu
            </button>
            <nav class="sidebar-nav" id="sidebar-nav">
                <!-- Página Principal Link -->
                <a href="https://nutripnae.com" class="sidebar-top-link"><i class="fas fa-home"></i> Página Principal</a>
                <!-- Dashboard Link -->
                <a href="#" class="active sidebar-top-link" data-platform-link="nutrigestor-dashboard-section"><i class="fas fa-tachometer-alt"></i> Dashboard</a>

                <!-- NutriPNAE Tools Section -->
                <details class="nutripnae-tools">
                    <summary><i class="fas fa-school"></i> NutriPNAE Ferramentas</summary>
                    <ul>
                        <li><a href="index.php"><i class="fas fa-clipboard-list"></i> Gerenciar Cardápios</a></li>
                        <li><a href="fichastecnicas.php"><i class="fas fa-file-invoice"></i> Fichas Técnicas</a></li>
                        <li><a href="custos.php"><i class="fas fa-dollar-sign"></i> Análise de Custos</a></li>
                        <li><a href="checklistanvisa.php"><i class="fas fa-check-square"></i> Checklist ANVISA</a></li>
                        <li><a href="controles.php"><i class="fas fa-cogs"></i> Outros Controles</a></li>
                    </ul>
                </details>

                <!-- NutriGestor Tools Section -->
                <details open class="nutrigestor-tools">
                    <summary class="active"><i class="fas fa-concierge-bell"></i> NutriGestor Ferramentas</summary>
                    <ul>
                        <li><a href="#" class="active" data-platform-link="nutrigestor-dashboard-section"><i class="fas fa-chart-line"></i> Dashboard Gestor</a></li>
                        <li><a href="nutrigestor-cardapios.php"><i class="fas fa-clipboard-list"></i> Gerenciar Cardápios</a></li>
                        <li><a href="nutrigestor-fichastecnicas.php"><i class="fas fa-file-invoice"></i> Fichas Técnicas</a></li>
                        <li><a href="nutrigestor-custos.php"><i class="fas fa-dollar-sign"></i> Cálculo de Custos</a></li>
                        <li><a href="nutrigestor-pedidos.php"><i class="fas fa-shopping-basket"></i> Controle de Pedidos</a></li>
                        <li><a href="nutrigestor-cmv.php"><i class="fas fa-calculator"></i> CMV e Margem</a></li>
                        <li><a href="nutrigestor-estoque.php"><i class="fas fa-boxes"></i> Gestão de Estoque</a></li>
                        <li><a href="nutrigestor-fornecedores.php"><i class="fas fa-truck-moving"></i> Fornecedores</a></li>
                        <li><a href="nutrigestor-relatorios.php"><i class="fas fa-chart-pie"></i> Relatórios Financeiros</a></li>
                    </ul>
                </details>

                <!-- NutriDEV Tools Section -->
                <details class="nutridev-tools">
                    <summary><i class="fas fa-laptop-code"></i> NutriDEV (em breve)</summary>
                    <ul>
                        <li><a href="#" data-platform-link="nutridev-dashboard-section"><i class="fas fa-terminal"></i> Autonomia Digital</a></li>
                        <li><a href="nutridev-templates.php"><i class="fas fa-layer-group"></i> Modelos Personalizáveis</a></li>
                    </ul>
                </details>

                <!-- General Help/Support -->
                <a href="ajuda.php" class="sidebar-top-link"><i class="fas fa-question-circle"></i> Ajuda e Suporte</a>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="content-area">
            <div class="container">
                <h1 class="dashboard-main-title">Bem-vindo ao seu Dashboard NutriGestor!</h1>
                <p class="dashboard-main-subtitle">Gerencie suas finanças, estoque e operações do seu negócio de alimentação.</p>

                <!-- NutriGestor Dashboard Section -->
                <section class="platform-section-wrapper nutrigestor-dashboard active-platform" id="nutrigestor-dashboard-section">
                    <h2><i class="fas fa-concierge-bell"></i> NutriGestor Dashboard</h2>
                    <div class="dashboard-grid">
                        <section class="dashboard-card nutrigestor-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-chart-line" style="color: var(--nutrigestor-red);"></i> Visão Geral Financeira</h3>
                                <a href="nutrigestor-relatorios.php" class="action-button" style="background-color: var(--nutrigestor-red);"><i class="fas fa-chart-pie"></i> Ver Relatórios</a>
                            </div>
                            <p style="color: var(--color-text-light);">Acompanhe seus indicadores financeiros chave em tempo real.</p>
                            <div class="content-list-container" style="min-height: 400px;">
                                <!-- Conteúdo real do dashboard NutriGestor, e.g., gráficos de vendas, despesas, CMV -->
                                <p class="no-content-message">Dados financeiros em desenvolvimento.<br>Gráficos e KPIs aparecerão aqui!</p>
                            </div>
                        </section>

                        <section class="dashboard-card nutrigestor-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-shopping-basket" style="color: var(--nutrigestor-red);"></i> Últimos Pedidos</h3>
                                <a href="nutrigestor-pedidos.php" class="action-button" style="background-color: var(--nutrigestor-red);"><i class="fas fa-plus"></i> Novo Pedido</a>
                            </div>
                            <p style="color: var(--color-text-light);">Gerencie seus pedidos, vendas e controle de caixa.</p>
                            <div class="content-list-container">
                                <ul class="project-list">
                                    <?php if (empty($projetos)): /* Usando $projetos apenas como mock, substitua por $pedidos_nutrigestor */ ?>
                                        <p class="no-content-message">Nenhum pedido recente. Clique em "Novo Pedido" para começar!</p>
                                    <?php else: ?>
                                        <?php foreach (array_slice($projetos, 0, 5) as $projeto): /* Mostrar apenas 5 itens de mock */ ?>
                                            <li class="project-item" style="border-left-color: var(--nutrigestor-light);">
                                                <div class="project-info">
                                                    <h3>
                                                        <a href="nutrigestor-pedidos.php?id=<?php echo $projeto['id']; ?>" title="Ver Pedido: <?php echo htmlspecialchars($projeto['nome_projeto']); ?>">
                                                            Pedido #<?php echo $projeto['id']; ?> - <?php echo htmlspecialchars($projeto['nome_projeto']); ?>
                                                        </a>
                                                    </h3>
                                                    <span class="project-meta">
                                                        Data: <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($projeto['updated_at']))); ?> | Valor: R$ <?php echo number_format(rand(50, 500) + rand(0,99)/100, 2, ',', '.'); /* Mock de valor */ ?>
                                                    </span>
                                                </div>
                                                <div class="item-actions">
                                                    <button class="action-button-icon edit-btn" style="color: var(--nutrigestor-red); background-color: var(--nutrigestor-xtralight);" title="Editar Pedido"><i class="fas fa-pencil-alt"></i></button>
                                                    <button class="action-button-icon delete-btn" title="Excluir Pedido"><i class="fas fa-trash"></i></button>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </section>

                        <section class="dashboard-card nutrigestor-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-boxes" style="color: var(--nutrigestor-red);"></i> Controle de Estoque</h3>
                                <a href="nutrigestor-estoque.php" class="action-button" style="background-color: var(--nutrigestor-red);"><i class="fas fa-warehouse"></i> Ver Estoque</a>
                            </div>
                            <p style="color: var(--color-text-light);">Monitore seus produtos, matérias-primas e inventário.</p>
                             <div class="content-list-container" style="min-height: 400px;">
                                <p class="no-content-message">Seu estoque em breve será visualizado aqui!</p>
                            </div>
                        </section>

                        <section class="dashboard-card nutrigestor-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-users-cog" style="color: var(--nutrigestor-red);"></i> Gestão de Pessoas</h3>
                                <a href="nutrigestor-colaboradores.php" class="action-button" style="background-color: var(--nutrigestor-red);"><i class="fas fa-user-plus"></i> Novo Colaborador</a>
                            </div>
                            <p style="color: var(--color-text-light);">Gerencie sua equipe, acessos e permissões no sistema.</p>
                            <div class="content-list-container" style="min-height: 400px;">
                                <p class="no-content-message">Funcionalidade de gestão de pessoas em breve!</p>
                            </div>
                        </section>

                        <section class="dashboard-card nutrigestor-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-truck-moving" style="color: var(--nutrigestor-red);"></i> Fornecedores</h3>
                                <a href="nutrigestor-fornecedores.php" class="action-button" style="background-color: var(--nutrigestor-red);"><i class="fas fa-handshake"></i> Ver Fornecedores</a>
                            </div>
                            <p style="color: var(--color-text-light);">Mantenha um cadastro completo dos seus fornecedores e contatos.</p>
                            <div class="content-list-container" style="min-height: 400px;">
                                <p class="no-content-message">Cadastro de fornecedores em breve!</p>
                            </div>
                        </section>

                        <section class="dashboard-card nutrigestor-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-piggy-bank" style="color: var(--nutrigestor-red);"></i> Contas a Pagar/Receber</h3>
                                <a href="nutrigestor-contas.php" class="action-button" style="background-color: var(--nutrigestor-red);"><i class="fas fa-plus-minus"></i> Lançar Conta</a>
                            </div>
                            <p style="color: var(--color-text-light);">Controle seu fluxo de caixa com contas a pagar e a receber.</p>
                            <div class="content-list-container" style="min-height: 400px;">
                                <p class="no-content-message">Gestão de contas em breve!</p>
                            </div>
                        </section>

                    </div>
                </section>

                <!-- NutriPNAE Dashboard Section (Desabilitada) -->
                <section class="platform-section-wrapper nutripnae-dashboard disabled-platform" id="nutripnae-dashboard-section">
                    <h2><i class="fas fa-school"></i> NutriPNAE Dashboard (Desabilitada)</h2>
                    <div class="dashboard-grid">
                        <section class="dashboard-card disabled-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-clipboard-list" style="color: var(--color-primary);"></i> Meus Cardápios</h3>
                                <button class="action-button disabled"><i class="fas fa-plus"></i> Novo Cardápio</button>
                            </div>
                            <div class="content-list-container">
                                <p class="no-content-message">Funcionalidade do NutriPNAE desabilitada nesta página.</p>
                            </div>
                        </section>

                        <section class="dashboard-card disabled-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-file-invoice" style="color: var(--color-warning);"></i> Minhas Fichas Técnicas</h3>
                                <button class="action-button disabled"><i class="fas fa-plus"></i> Nova Ficha</button>
                            </div>
                            <div class="content-list-container">
                                <p class="no-content-message">Funcionalidade do NutriPNAE desabilitada nesta página.</p>
                            </div>
                        </section>

                        <section class="dashboard-card disabled-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-dollar-sign" style="color: var(--color-info);"></i> Gerenciar Custos de Alimentos</h3>
                                <button class="action-button disabled" style="background-color: var(--color-info);"><i class="fas fa-save"></i> Salvar Tudo</button>
                            </div>
                            <div class="cost-search-container">
                                <input type="text" class="cost-search-input" placeholder="Pesquisar alimento por nome..." disabled>
                            </div>
                            <div class="content-list-container">
                                <p class="no-content-message">Funcionalidade do NutriPNAE desabilitada nesta página.</p>
                            </div>
                        </section>
                    </div>
                </section>

                <!-- NutriDEV Section (Placeholder) -->
                 <section class="platform-section-wrapper" id="nutridev-dashboard-section" style="border-left: 8px solid var(--nutridev-purple);">
                    <h2><i class="fas fa-laptop-code"></i> NutriDEV (Futuras Ferramentas)</h2>
                    <div class="dashboard-grid">
                        <section class="dashboard-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-globe" style="color: var(--nutridev-purple);"></i> Criar Meu Site Profissional</h3>
                            </div>
                            <p style="color: var(--color-text-light);">Utilize modelos e IA para criar um site incrível sem programar.</p>
                            <div class="item-actions" style="margin-top: auto; justify-content: flex-end; padding-top: 15px; border-top: 1px solid var(--color-light-border);">
                                <button class="action-button" style="background-color: var(--nutridev-purple);"><i class="fas fa-paint-brush"></i> Iniciar Criação</button>
                            </div>
                        </section>
                        <section class="dashboard-card">
                            <div class="dashboard-card-header">
                                <h3><i class="fas fa-robot" style="color: var(--nutridev-purple);"></i> Ferramentas de IA</h3>
                            </div>
                            <p style="color: var(--color-text-light);">Acesse ferramentas de inteligência artificial para otimizar seu trabalho.</p>
                            <div class="item-actions" style="margin-top: auto; justify-content: flex-end; padding-top: 15px; border-top: 1px solid var(--color-light-border);">
                                <button class="action-button" style="background-color: var(--nutridev-purple);"><i class="fas fa-brain"></i> Gerar Conteúdo</button>
                            </div>
                        </section>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- Modals (kept for functionality, but will not be active on this page for NutriPNAE related actions) -->
    <div id="new-project-modal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Criar Novo Cardápio</h2>
          <button type="button" class="modal-close-btn" title="Fechar">×</button>
        </div>
        <div class="modal-body">
          <form id="new-project-form" onsubmit="return false;">
              <label for="new-project-name">Nome do Cardápio:</label>
              <input type="text" id="new-project-name" name="nome_projeto" class="auth-input" required maxlength="100">
          </form>
        </div>
        <div class="modal-footer">
           <button type="button" class="modal-button cancel modal-close-btn">Cancelar</button>
           <button type="button" id="confirm-new-project-btn" class="modal-button confirm">Criar</button>
        </div>
      </div>
    </div>

    <div id="rename-project-modal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Renomear Cardápio</h2>
          <button type="button" class="modal-close-btn" title="Fechar">×</button>
        </div>
        <div class="modal-body">
           <form id="rename-project-form" onsubmit="return false;">
                <input type="hidden" id="rename-project-id" name="projeto_id">
                <label for="rename-project-name">Novo nome:</label>
                <input type="text" id="rename-project-name" name="novo_nome" class="auth-input" required maxlength="100">
           </form>
        </div>
        <div class="modal-footer">
           <button type="button" class="modal-button cancel modal-close-btn">Cancelar</button>
           <button type="button" id="confirm-rename-project-btn" class="modal-button confirm">Salvar</button>
        </div>
      </div>
    </div>

    <div id="ficha-tecnica-modal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h2 id="ficha-tecnica-modal-title">Nova Ficha Técnica</h2>
          <button type="button" class="modal-close-btn modal-close-btn-ficha" title="Fechar">×</button>
        </div>
        <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding-right:15px;">
            <form id="ficha-tecnica-form" onsubmit="return false;">
                <input type="hidden" id="ficha-tecnica-id" name="ficha_tecnica_id">
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label for="ficha-nome">Nome da Preparação:</label>
                        <input type="text" id="ficha-nome" name="nome" class="auth-input" required>
                    </div>
                    <div class="form-group">
                        <label for="ficha-porcao-padrao">Porção Padrão (g):</label>
                        <input type="number" id="ficha-porcao-padrao" name="porcao_padrao_g" class="auth-input" min="1" value="100">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label for="ficha-rendimento-porcoes">Rendimento (Nº Porções):</label>
                        <input type="number" id="ficha-rendimento-porcoes" name="rendimento_porcoes" class="auth-input" min="0" placeholder="Opcional">
                    </div>
                    <div class="form-group">
                        <label for="ficha-rendimento-peso-total">Peso Preparo Final (g):</label>
                        <input type="number" id="ficha-rendimento-peso-total" name="rendimento_peso_total_g" class="auth-input" min="0" title="Peso total após o preparo. Se vazio, usará o calculado.">
                        <small style="font-size:0.8em; color:var(--color-text-light)">Deixe em branco para usar o valor calculado.</small>
                    </div>
                     <div class="form-group">
                        <label for="ficha-custo-total">Custo Total Estimado (R$):</label>
                        <input type="number" id="ficha-custo-total" name="custo_total_reais" class="auth-input" min="0" step="0.01" placeholder="Ex: 12.50">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; margin-top: 15px;">
                     <div class="form-group">
                        <label for="ficha-fator-coccao">Fator de Cocção Geral (FCoc):</label>
                        <input type="number" id="ficha-fator-coccao" name="fator_coccao" class="auth-input" step="0.01" value="1.00">
                        <small style="font-size:0.8em; color:var(--color-text-light)">Ex: 1.1 (aumenta 10%), 0.9 (reduz 10%). Padrão: 1.0.</small>
                    </div>
                    <div class="form-group">
                        <label>Rendimento Total (g) Auto-Calculado:</label>
                        <input type="text" id="ficha-rendimento-calculado-display" class="auth-input" readonly style="background-color: #e9ecef; font-weight: bold;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="ficha-modo-preparo">Modo de Preparo:</label>
                    <textarea id="ficha-modo-preparo" name="modo_preparo" class="auth-input" rows="5"></textarea>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="ficha-observacoes">Observações/Dicas:</label>
                    <textarea id="ficha-observacoes" name="observacoes" class="auth-input" rows="3"></textarea>
                </div>
                <hr style="margin: 25px 0;">
                <h4 style="margin-bottom: 15px;">Ingredientes da Preparação</h4>
                <div class="form-group" style="position: relative; margin-bottom: 10px;">
                    <label for="ficha-ingredient-search">Buscar Ingrediente Base para Adicionar:</label>
                    <input type="text" id="ficha-ingredient-search" class="auth-input" placeholder="Digite para buscar alimento base...">
                    <ul id="ficha-search-results"></ul>
                </div>
                <ul id="ficha-ingredients-list">
                    <li class="placeholder-ingredient" style="text-align:center; color: var(--color-text-light); padding:10px; list-style-type:none;">- Nenhum ingrediente adicionado -</li>
                </ul>
            </form>
        </div>
        <div class="modal-footer">
           <button type="button" class="modal-button cancel modal-close-btn-ficha">Cancelar</button>
           <button type="button" id="confirm-save-ficha-tecnica-btn" class="modal-button confirm">Salvar Ficha Técnica</button>
        </div>
      </div>
    </div>


    <footer class="main-footer-bottom">
        <p>© <?php echo date("Y"); ?> NutriPNAE. Todos os direitos reservados.</p>
    </footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script>
$(document).ready(function() {
console.log("Dashboard (homenutrigestor.php) JS v1.0 carregado.");

// Função de Caixa de Mensagem Personalizada (substitui alert() e confirm())
function displayMessageBox(message, isConfirm = false, callback = null) {
    const $overlay = $('#custom-message-box-overlay');
    const $messageText = $('#message-box-text');
    const $closeBtn = $overlay.find('.message-box-close-btn');

    $messageText.html(message); // Allow HTML for bold/styling

    if (isConfirm) {
        // For confirmation, add a cancel button and adjust text
        const $cancelBtn = $('<button class="modal-button cancel" style="margin-right: 10px;">Cancelar</button>');
        $closeBtn.text('Confirmar').css('background-color', 'var(--nutrigestor-red)').off('click').on('click', () => {
            $overlay.fadeOut(150, () => {
                $cancelBtn.remove(); // Remove cancel button when confirmed
                if (callback) callback(true);
            });
        });
        $cancelBtn.off('click').on('click', () => {
            $overlay.fadeOut(150, () => {
                $cancelBtn.remove();
                if (callback) callback(false);
            });
        });
        $closeBtn.before($cancelBtn); // Add cancel button before confirm
    } else {
        // For simple alerts, just an OK button
        $closeBtn.text('OK').css('background-color', 'var(--nutrigestor-red)').off('click').on('click', () => {
            $overlay.fadeOut(150, () => { if (callback) callback(); });
        });
    }

    $overlay.css('display', 'flex').hide().fadeIn(200);
}


// Helper para verificar listas vazias
function checkEmptyList(listUlSelector, emptyMsgSelector, defaultEmptyText) {
    const $listUl = $(listUlSelector);
    const $emptyMsg = $(emptyMsgSelector);

    if ($listUl.length && $listUl.children('li:visible').length === 0) { // Check for visible children
        if (defaultEmptyText && !$emptyMsg.is(':visible')) {
             $emptyMsg.text(defaultEmptyText);
        }
        $emptyMsg.show();
    } else if ($listUl.children('li:visible').length > 0) {
        $emptyMsg.hide();
    }
}

// Referências aos modais
const $newProjectModal = $('#new-project-modal');
const $renameProjectModal = $('#rename-project-modal');
const $fichaTecnicaModal = $('#ficha-tecnica-modal');

// Funções para abrir/fechar modais
function openModal(modaljQueryObject) {
    modaljQueryObject.css('display', 'flex').hide().fadeIn(200);
    modaljQueryObject.find('input:visible:not([type="hidden"]), textarea:visible').first().focus();
}

function closeModal(modaljQueryObject) {
    modaljQueryObject.fadeOut(150, function() { $(this).css('display', 'none'); });
}

// Fechar modais com ESC ou clicando fora
$(document).on('keydown', function(e) { if (e.key === "Escape") { $('.modal-overlay:visible').last().each(function() { closeModal($(this)); }); } });
$('.modal-overlay').on('click', function(e) { if ($(e.target).is(this)) { closeModal($(this)); } });
$('.modal-close-btn').on('click', function() { closeModal($(this).closest('.modal-overlay')); });

// Helper function for HTML escaping
function htmlspecialchars(str) {
    if (typeof str !== 'string') return '';
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return str.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Helper function to sanitize string for search (removes accents, converts to lower case)
function sanitizeString(str) {
    if (typeof str !== 'string') return '';
    return str.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/[^a-z0-9\s]/g, '');
}


/* --- Funcionalidade de Cardápios (Projetos) - DESABILITADA NESTA PÁGINA --- */
// Estes eventos são mantidos apenas para evitar erros de JS caso o código seja copiado integralmente,
// mas as funcionalidades estarão desabilitadas via CSS e classes .disabled-card
const $cardapiosListUl = $('#cardapios-list-ul');

$('#new-project-btn').on('click', function() { displayMessageBox('Funcionalidade de Cardápios do NutriPNAE desabilitada nesta página.'); });
$cardapiosListUl.on('click', '.rename-project-btn', function() { displayMessageBox('Funcionalidade de Cardápios do NutriPNAE desabilitada nesta página.'); });
$cardapiosListUl.on('click', '.duplicate-project-btn', function() { displayMessageBox('Funcionalidade de Cardápios do NutriPNAE desabilitada nesta página.'); });
$cardapiosListUl.on('click', '.delete-project-btn', function() { displayMessageBox('Funcionalidade de Cardápios do NutriPNAE desabilitada nesta página.'); });


/* --- Funcionalidade de Fichas Técnicas - DESABILITADA NESTA PÁGINA --- */
const $fichasTecnicasListContainer = $('#lista-fichas-tecnicas');
const $fichaIngredientSearch = $('#ficha-ingredient-search');
const $fichaSearchResults = $('#ficha-search-results');
const $fichaIngredientsList = $('#ficha-ingredients-list');

let todasPreparacoesUsuario = {};
let alimentosBaseParaFicha = {};

function carregarDadosIniciaisFichas() {
    try {
        todasPreparacoesUsuario = <?php echo $preparacoes_usuario_json_para_js ?: '{}'; ?>;
        alimentosBaseParaFicha = <?php echo $alimentos_base_json_para_js ?: '{}'; ?>;

        if (typeof todasPreparacoesUsuario !== 'object' || Array.isArray(todasPreparacoesUsuario)) { todasPreparacoesUsuario = {}; }
        if (typeof alimentosBaseParaFicha !== 'object' || Array.isArray(alimentosBaseParaFicha)) { alimentosBaseParaFicha = {}; }

        console.log("Fichas Iniciais - Preparacoes (mock):", Object.keys(todasPreparacoesUsuario).length, "Alimentos Base (mock):", Object.keys(alimentosBaseParaFicha).length);

    } catch (e) {
        console.error("Erro GERAL ao inicializar dados JS das Fichas a partir do PHP (mock):", e);
        todasPreparacoesUsuario = {};
        alimentosBaseParaFicha = {};
    }
    // Não renderiza fichas aqui, pois o card estará desabilitado
}

$('#new-ficha-tecnica-btn').on('click', function() { displayMessageBox('Funcionalidade de Fichas Técnicas do NutriPNAE desabilitada nesta página.'); });
$fichasTecnicasListContainer.on('click', '.edit-ficha-tecnica-btn', function(e) { e.preventDefault(); displayMessageBox('Funcionalidade de Fichas Técnicas do NutriPNAE desabilitada nesta página.'); });
$fichasTecnicasListContainer.on('click', '.delete-ficha-tecnica-btn', function() { displayMessageBox('Funcionalidade de Fichas Técnicas do NutriPNAE desabilitada nesta página.'); });


/* --- Funcionalidade de Gerenciar Custos - DESABILITADA NESTA PÁGINA --- */
let alimentosCustosData = [];
let filteredAlimentosCustos = [];

function carregarDadosIniciaisCustos() {
    try {
        alimentosCustosData = <?php echo $alimentos_custos_json_para_js ?: '[]'; ?>;
        if (!Array.isArray(alimentosCustosData)) { alimentosCustosData = []; }
        console.log("Custos Iniciais - Alimentos (mock):", alimentosCustosData.length);
    } catch (e) {
        console.error("Erro GERAL ao inicializar dados JS dos Custos a partir do PHP (mock):", e);
        alimentosCustosData = [];
    }
    filteredAlimentosCustos = [...alimentosCustosData];
    // Não renderiza custos aqui, pois o card estará desabilitado
}

$('#save-all-costs-btn').on('click', function() { displayMessageBox('Funcionalidade de Custos de Alimentos do NutriPNAE desabilitada nesta página.'); });
$('#cost-food-search-input').on('input', function() { displayMessageBox('Funcionalidade de busca de Custos de Alimentos do NutriPNAE desabilitada nesta página.'); $(this).val(''); });


// Inicializar dados (mesmo desabilitados, para evitar erros de variáveis undefined)
carregarDadosIniciaisFichas();
carregarDadosIniciaisCustos();

/* --- Sidebar Toggle Functionality (for mobile) --- */
const $sidebarToggleButton = $('#sidebar-toggle-button');
const $sidebarNav = $('#sidebar-nav');
const $platformSections = $('.platform-section-wrapper');

$sidebarToggleButton.on('click', function() {
    $sidebarNav.toggleClass('active');
    // Change button icon based on state
    if ($sidebarNav.hasClass('active')) {
        $(this).html('<i class="fas fa-times"></i> Fechar');
    } else {
        $(this).html('<i class="fas fa-bars"></i> Menu');
    }
});

// Function to display the correct dashboard section
function showPlatformDashboard(platformSectionId) {
    // Hide all dashboard sections
    $platformSections.removeClass('active-platform');
    // Show the selected dashboard section
    $('#' + platformSectionId).addClass('active-platform');

    // Update active state in sidebar
    $('.sidebar-nav a').removeClass('active'); // Remove active from all links
    $('.sidebar-nav details summary').removeClass('active'); // Remove active from all summaries

    // Activate the main dashboard link
    $('a[data-platform-link="' + platformSectionId + '"]').addClass('active');

    // Ensure the parent <details> is open for any active sub-link
    $('a[data-platform-link="' + platformSectionId + '"]').parents('details').prop('open', true).find('summary').addClass('active');

    // Special handling for the main "Dashboard" link if it's the one clicked
    if (platformSectionId === 'nutrigestor-dashboard-section') {
        $('a[data-platform-link="nutrigestor-dashboard-section"]').addClass('active');
        // Ensure NutriGestor details are open by default when its dashboard is shown
        $('details.nutrigestor-tools').prop('open', true).find('summary').addClass('active');
    }
}

// Event listeners for platform selection in sidebar
$(document).on('click', '[data-platform-link]', function(e) {
    e.preventDefault(); // Prevent default link behavior
    const platformSectionId = $(this).data('platform-link');
    showPlatformDashboard(platformSectionId);
});

// Event listeners for platform selection in navbar
$(document).on('click', '.navbar-brand', function(e) {
    e.preventDefault(); // Prevent default link behavior
    const platformSectionId = $(this).data('platform-id'); // Use data-platform-id
    showPlatformDashboard(platformSectionId);
});


// Initial load: show NutriGestor dashboard and set its sidebar link as active
showPlatformDashboard('nutrigestor-dashboard-section');
$('a[data-platform-link="nutrigestor-dashboard-section"]').addClass('active');


// Hide sidebar on larger screens if it was opened on mobile
function checkSidebarToggleVisibility() {
    if (window.innerWidth <= 768) {
        $sidebarToggleButton.show();
    } else {
        $sidebarToggleButton.hide();
        $sidebarNav.removeClass('active'); // Ensure menu is open on larger screens
        $sidebarToggleButton.html('<i class="fas fa-bars"></i> Menu'); // Reset button text
    }
}

// Initial check and on resize
checkSidebarToggleVisibility();
$(window).on('resize', checkSidebarToggleVisibility);

});
</script>
</body>
</html>
