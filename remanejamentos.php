<?php
// cardapio_auto/remanejamentos.php - Página de Gestão e Criação de Remanejamentos

// 1. Configuração de Sessão (ANTES DE TUDO)
// Define o caminho do cookie de sessão para todo o domínio raiz.
$session_cookie_path = '/'; 
// Define o nome da sessão para evitar conflitos e aumentar a segurança.
$session_name = "CARDAPIOSESSID"; 
// Verifica se a sessão já foi iniciada para evitar erros.
if (session_status() === PHP_SESSION_NONE) { 
    // Configura os parâmetros do cookie de sessão.
    session_set_cookie_params([ 
        'lifetime' => 0, // O cookie expira quando o navegador é fechado.
        'path' => $session_cookie_path, // Caminho de disponibilidade do cookie.
        'domain' => $_SERVER['HTTP_HOST'] ?? '', // Domínio do cookie (evita problemas em subdomínios).
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Apenas via HTTPS se disponível.
        'httponly' => true, // O cookie só pode ser acessado via HTTP, não por JavaScript.
        'samesite' => 'Lax' // Proteção contra CSRF.
    ]);
}
// Define o nome da sessão.
session_name($session_name); 
// Inicia a sessão se ainda não estiver iniciada.
if (session_status() === PHP_SESSION_NONE) { 
    session_start();
}

// 2. Configuração de Erros
// Reporta todos os erros do PHP.
error_reporting(E_ALL); 
// Desabilita a exibição de erros no navegador para ambientes de produção (segurança).
ini_set('display_errors', 0); 
// Habilita o log de erros.
ini_set('log_errors', 1); 
// Define o arquivo de log de erros do PHP.
ini_set('error_log', __DIR__ . '/php_error.log'); 
// Registra o início do script no log de erros.
error_log("--- Início remanejamentos.php --- SESSION_ID: " . session_id()); 

// 3. Verificação de Autenticação
// Verifica se o usuário está logado através da variável de sessão 'user_id'.
$is_logged_in = isset($_SESSION['user_id']); 
// Obtém o ID do usuário logado, se houver.
$logged_user_id = $_SESSION['user_id'] ?? null; 
// Obtém o nome de usuário logado, com um fallback para 'Visitante'.
$logged_username = $_SESSION['username'] ?? 'Visitante'; 

// Se o usuário não estiver logado ou o ID do usuário estiver ausente, redireciona para a página de login.
if (!$is_logged_in || !$logged_user_id) { 
    error_log("remanejamentos.php: Acesso não autenticado ou user_id ausente. Redirecionando para login. Session ID: " . session_id());
    // Inicia o buffer de saída.
    ob_start(); 
    header('Location: login.php');
    // Envia o buffer e termina o script.
    ob_end_flush(); 
    exit;
}
// Registra que o usuário está autenticado no log.
error_log("remanejamentos.php: Usuário autenticado. UserID: $logged_user_id, Username: $logged_username."); 

// 4. Variáveis Iniciais e Conexão com BD
// Título da página para exibição no navegador.
$page_title = "Remanejamentos - NutriPNAE"; 
// Variável para a conexão PDO com o banco de dados.
$pdo = null; 
// Array para armazenar todos os projetos de remanejamento do usuário.
$projetos_remanejamento = []; 
// Mensagem de erro caso a busca de projetos falhe.
$erro_busca_projetos = null; 
// Obtém o ID do projeto da URL (se estiver editando um projeto existente).
$current_project_id = filter_input(INPUT_GET, 'projeto_id', FILTER_VALIDATE_INT); 
// Nome padrão para o projeto atual se nenhum for carregado.
$current_project_name = "Novo Remanejamento"; 
// Dados JSON do projeto atual.
$current_project_data_json = null; 

try {
    // Inclui o arquivo de conexão com o banco de dados.
    require_once 'includes/db_connect.php'; 
    // Verifica se a conexão PDO foi estabelecida.
    if (!isset($pdo)) { 
        throw new \RuntimeException("Objeto PDO não foi definido por db_connect.php");
    }
    // Registra o sucesso da conexão no log.
    error_log("remanejamentos.php: Conexão com BD estabelecida."); 

    // Verifica se um ID de projeto foi passado na URL.
    if ($current_project_id) { 
        // Prepara e executa a consulta para buscar um projeto específico.
        $stmt = $pdo->prepare("SELECT nome_projeto, data_json FROM remanejamentos_projetos WHERE id = :id AND usuario_id = :usuario_id LIMIT 1"); 
        $stmt->bindParam(':id', $current_project_id, PDO::PARAM_INT);
        $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
        $stmt->execute();
        // Obtém os dados do projeto.
        $project_data = $stmt->fetch(PDO::FETCH_ASSOC); 

        // Se o projeto for encontrado.
        if ($project_data) { 
            // Define o nome do projeto atual.
            $current_project_name = htmlspecialchars($project_data['nome_projeto']); 
            // Define os dados JSON do projeto atual.
            $current_project_data_json = $project_data['data_json']; 
        } else {
            // Se o projeto não for encontrado ou o usuário não tiver permissão.
            error_log("Remanejamento ID {$current_project_id} não encontrado para UserID {$logged_user_id}.");
            $erro_busca_projetos = "Projeto de remanejamento não encontrado ou acesso negado.";
            // Reseta o ID para que um novo projeto seja iniciado.
            $current_project_id = null; 
        }
    } else {
        // Se nenhum ID de projeto for fornecido, inicializa um novo projeto vazio com colunas padrão.
        $current_project_data_json = json_encode([
            'columns' => [
                ['key' => 'col_data', 'label' => 'Data', 'width' => 120],
                ['key' => 'col_solicitante', 'label' => 'Solicitante', 'width' => 200],
                ['key' => 'col_alimentos', 'label' => 'Alimentos e Quantidade', 'width' => 300],
                ['key' => 'col_justificativa', 'label' => 'Justificativa', 'width' => 250],
                ['key' => 'col_responsavel', 'label' => 'Responsável', 'width' => 150],
            ],
            'rows' => [
                // Adiciona uma linha vazia inicial por padrão.
                ['col_data' => '', 'col_solicitante' => '', 'col_alimentos' => '', 'col_justificativa' => '', 'col_responsavel' => ''] 
            ],
            'dropdown_lists' => [ 
                // Listas suspensas iniciais vazias, específicas para este projeto.
                'solicitantes' => [], 
                'justificativas' => []
            ]
        ]);
    }

    // Busca todos os projetos do usuário para a listagem lateral/modal de gerenciamento.
    $stmt_all_projects = $pdo->prepare("SELECT id, nome_projeto, created_at, updated_at FROM remanejamentos_projetos WHERE usuario_id = :usuario_id ORDER BY updated_at DESC");
    $stmt_all_projects->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
    $stmt_all_projects->execute();
    // Obtém todos os projetos.
    $projetos_remanejamento = $stmt_all_projects->fetchAll(PDO::FETCH_ASSOC); 

} catch (\PDOException $e) {
    // Captura e registra erros específicos do PDO.
    $erro_busca_projetos = "Erro crítico: Não foi possível conectar ao banco de dados ou carregar dados. " . $e->getMessage(); 
    error_log("Erro PDO em remanejamentos.php: " . $e->getMessage());
} catch (\Throwable $th) {
    // Captura e registra outros tipos de erros.
    $erro_busca_projetos = "Erro inesperado ao carregar dados: " . $th->getMessage(); 
    error_log("Erro Throwable em remanejamentos.php: " . $th->getMessage());
}

// Processa os projetos para agrupá-los por Mês/Ano (usado na lista do modal de gerenciamento).
$grouped_projects_for_list = []; 
foreach ($projetos_remanejamento as $projeto) {
    // Cria um objeto DateTime a partir da data de atualização.
    $date_obj = new DateTime($projeto['updated_at']); 
    // Define a chave do grupo como "Ano-Mês".
    $group_key = $date_obj->format('Y-m'); 
    // Define o rótulo do grupo como "Mês Ano" para exibição.
    $group_label = $date_obj->format('F Y'); 

    // Mapeamento de meses em inglês para português para exibição amigável.
    $meses = [
        'January' => 'Janeiro', 'February' => 'Fevereiro', 'March' => 'Março', 'April' => 'Abril',
        'May' => 'Maio', 'June' => 'Junho', 'July' => 'Julho', 'August' => 'Agosto',
        'September' => 'Setembro', 'October' => 'Outubro', 'November' => 'Novembro', 'December' => 'Dezembro'
    ];
    // Traduz o nome do mês no rótulo do grupo.
    $group_label = strtr($group_label, $meses); 

    // Inicializa o grupo se ele ainda não existir.
    if (!isset($grouped_projects_for_list[$group_key])) { 
        $grouped_projects_for_list[$group_key] = [
            'label' => $group_label,
            'projects' => []
        ];
    }
    // Adiciona o projeto ao grupo correspondente.
    $grouped_projects_for_list[$group_key]['projects'][] = $projeto; 
}
// Ordena os grupos por chave (data) em ordem decrescente (do mais recente para o mais antigo).
krsort($grouped_projects_for_list); 

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - NutriPNAE & NutriGestor</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        :root {
            --font-primary: 'Poppins', sans-serif;
            --font-secondary: 'Roboto', sans-serif;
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
            --nutridev-purple: #8A2BE2; /* Roxo forte para NutriDEV */
            --nutridev-dark: #6A1B9A; /* Roxo mais escuro para NutriDEV */

            --sidebar-width: 280px; /* Largura padrão do sidebar */
            --sidebar-collapsed-width: 60px; /* Largura do sidebar quando recolhido */
        }

        /* Keyframes para animações */
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes scaleUp { from { transform: scale(0.97); opacity: 0.8; } to { transform: scale(1); opacity: 1; } }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }
        @keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }
        @keyframes scaleInModal { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }

        /* Reset e Base */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; min-height: 100vh; }
        body {
            font-family: var(--font-secondary);
            line-height: 1.6;
            color: var(--color-text-dark);
            background: linear-gradient(180deg, #FFFFFF 0%, #F5F5F5 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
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

        /* Navbar Superior */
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
            max-width: 1800px;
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
            font-size: 1.1em;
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
            background-color: var(--color-accent);
            color: var(--color-text-dark);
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
            padding-top: 0;
            position: relative;
        }

        /* Sidebar styles */
        .sidebar {
            width: var(--sidebar-width);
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
            flex-shrink: 0;
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
            overflow-x: hidden;
        }

        /* Sidebar Toggle Button */
        .sidebar-toggle-container {
            position: absolute;
            top: 50%;
            left: var(--sidebar-width);
            transform: translateY(-50%);
            z-index: 1001;
            transition: left 0.3s ease;
        }

        .sidebar.collapsed .sidebar-toggle-container {
            left: var(--sidebar-collapsed-width);
        }

        .sidebar-toggle-button {
            background-color: var(--color-primary);
            color: var(--color-text-on-dark);
            border: none;
            padding: 8px 10px;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
            font-size: 1em;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        .sidebar-toggle-button:hover {
            background-color: var(--color-primary-dark);
            transform: translateX(2px);
        }
        .sidebar-toggle-button i {
            margin-right: 5px;
            transition: transform 0.3s ease;
        }
        .sidebar.collapsed .sidebar-toggle-button i {
            transform: rotate(180deg);
        }
        .sidebar.collapsed .sidebar-toggle-button span {
            display: none;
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
            padding: 12px 20px;
            color: var(--color-text-dark);
            text-decoration: none;
            font-size: 1.05em;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease, border-left-color 0.2s ease;
            border-left: 4px solid transparent;
            margin-bottom: 5px;
            white-space: nowrap;
        }
        .sidebar-nav a .fas {
            margin-right: 15px;
            font-size: 1.1em;
            flex-shrink: 0;
        }
        .sidebar-nav a:hover {
            background-color: var(--color-primary-xtralight);
            color: var(--color-primary-dark);
            border-left-color: var(--color-primary);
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
            white-space: nowrap;
        }

        .sidebar-nav details {
            margin-bottom: 5px;
        }
        .sidebar-nav details summary {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--color-text-dark);
            text-decoration: none;
            font-size: 1.05em;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease, border-left-color 0.2s ease;
            border-left: 4px solid transparent;
            list-style: none;
            white-space: nowrap;
        }
        .sidebar-nav details summary::-webkit-details-marker {
            display: none;
        }
        .sidebar-nav details summary::after {
            font-family: "Font Awesome 6 Free";
            content: "\f054"; /* chevron-right */
            font-weight: 900;
            margin-left: auto;
            font-size: 0.8em;
            color: var(--color-secondary-light);
            transition: transform 0.2s ease;
        }
        .sidebar-nav details[open] summary::after {
            transform: rotate(90deg);
        }

        .sidebar-nav details summary .fas {
            margin-right: 15px;
            font-size: 1.1em;
            flex-shrink: 0;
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
            padding-left: 30px;
            padding-top: 5px;
            padding-bottom: 5px;
            background-color: #f8f8f8;
            border-left: 4px solid var(--color-light-border);
        }
        .sidebar-nav ul li a {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            color: var(--color-text-light);
            font-size: 0.95em;
            transition: background-color 0.2s ease, color 0.2s ease;
            white-space: nowrap;
        }
        .sidebar-nav ul li a .fas {
            margin-right: 10px;
            font-size: 0.85em;
            flex-shrink: 0;
        }
        .sidebar-nav ul li a:hover {
            background-color: var(--color-light-border);
            color: var(--color-text-dark);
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
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .content-area .container {
            max-width: 1500px;
            width: 100%;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Page specific styles for remanejamentos.php */
        .page-title {
            font-family: var(--font-primary);
            color: var(--color-text-dark);
            font-size: 2.2em; font-weight: 700; margin-bottom: 25px; text-align: left;
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--color-primary-dark);
            text-shadow: 1px 1px 2px rgba(0,0,0,0.05);
            width: 100%;
            justify-content: center;
        }
        .page-title i {
            font-size: 1.1em;
            color: var(--color-accent);
        }

        .main-remanejamento-area {
            max-width: 100%;
            margin: 0 auto;
            padding: 25px 30px;
            background-color: var(--color-bg-white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            animation: fadeIn var(--transition-speed) ease-out;
            border: 1px solid var(--color-light-border);
            width: 100%;
        }

        .config-actions-area {
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 15px 20px;
            padding: 15px 20px;
            background-color: var(--color-primary-xtralight);
            border-radius: var(--border-radius);
            border: 1px solid var(--color-light-border);
        }

        .project-name-display {
            font-weight: 600;
            color: var(--color-primary-dark);
            font-size: 1.1em;
            margin-right: 15px;
            flex-grow: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .action-button {
            padding: 8px 18px;
            background-color: var(--color-primary);
            color: var(--color-text-on-dark);
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            font-family: var(--font-primary);
            transition: background-color var(--transition-speed), box-shadow var(--transition-speed), transform var(--transition-speed);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            line-height: 1.5;
            height: 38px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .action-button i { font-size: 0.95em; }
        .action-button:hover:not(:disabled) { background-color: var(--color-primary-dark); box-shadow: 0 4px 8px rgba(0, 90, 156, 0.1); transform: translateY(-1px); }
        .action-button:active:not(:disabled) { transform: translateY(0); box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05); }
        .action-button:disabled { background-color: #adb5bd; color: #f8f9fa; cursor: not-allowed; opacity: 0.7; box-shadow: none; transform: none;}

        #save-project-btn { background-color: var(--color-success); }
        #save-project-btn.unsaved { animation: pulse 1.5s infinite ease-in-out; }
        #save-project-btn:hover:not(:disabled) { background-color: var(--color-success-dark); }
        #save-status { font-size: 0.8em; margin-left: 5px; display: inline-flex; align-items:center; min-width: 50px; text-align: right; font-weight: 500;}
        
        .action-button.cancel { background-color: var(--color-error); }
        .action-button.cancel:hover:not(:disabled) { background-color: var(--color-error-dark); }
        .action-button.info { background-color: var(--color-info); }
        .action-button.info:hover:not(:disabled) { background-color: var(--color-info-dark); }
        .action-button.warning { background-color: var(--color-warning); color: var(--color-primary-dark); }
        .action-button.warning:hover:not(:disabled) { background-color: var(--color-warning-dark); color: var(--color-text-on-dark); }


        .remanejamento-table-wrapper {
            overflow-x: auto;
            margin-bottom: 20px;
            border: 1px solid var(--color-border);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            background-color: var(--color-bg-white);
        }

        .remanejamento-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 800px; /* Garante que a tabela tenha uma largura mínima para evitar colunas muito apertadas */
        }

        .remanejamento-table th, .remanejamento-table td {
            border-bottom: 1px solid var(--color-light-border);
            border-right: 1px solid var(--color-light-border);
            padding: 8px 12px;
            text-align: left;
            vertical-align: top;
            font-size: 0.85rem;
            position: relative;
            white-space: normal;
        }

        .remanejamento-table th {
            background-color: #eef2f7;
            color: var(--color-primary-dark);
            font-weight: 600;
            font-family: var(--font-primary);
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--color-border);
            padding-right: 25px; /* Espaço para o botão de ação da coluna */
        }

        .remanejamento-table th:last-child, .remanejamento-table td:last-child { border-right: none; }
        .remanejamento-table tr:last-child td { border-bottom: none; }

        .remanejamento-table .column-header-actions {
            position: absolute;
            top: 5px;
            right: 5px;
            display: flex;
            gap: 2px;
        }

        .remanejamento-table .column-header-actions .btn-col-action {
            background: none;
            border: none;
            color: var(--color-secondary-light);
            cursor: pointer;
            font-size: 0.8em;
            padding: 2px;
            border-radius: 3px;
            transition: color 0.2s, background-color 0.2s;
        }
        .remanejamento-table .column-header-actions .btn-col-action:hover {
            color: var(--color-primary-dark);
            background-color: var(--color-primary-xtralight);
        }
        .remanejamento-table .column-header-actions .btn-col-action.delete:hover {
            color: var(--color-error-dark);
            background-color: var(--color-error-light);
        }

        .remanejamento-table .col-resizer {
            position: absolute;
            right: 0;
            top: 0;
            width: 5px;
            height: 100%;
            background: transparent;
            cursor: col-resize;
            z-index: 1;
        }

        .remanejamento-table td {
            background-color: var(--color-bg-white);
        }

        .remanejamento-table input[type="text"],
        .remanejamento-table select,
        .remanejamento-table textarea {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid var(--color-border);
            border-radius: 4px;
            font-size: 0.9rem;
            font-family: var(--font-secondary);
            resize: vertical; /* Permite redimensionar verticalmente para textareas */
            min-height: 34px;
            box-sizing: border-box; /* Garante que padding e border sejam incluídos na largura/altura */
        }

        .remanejamento-table input[type="text"]:focus,
        .remanejamento-table select:focus,
        .remanejamento-table textarea:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 2px var(--color-primary-xtralight);
            outline: none;
        }

        .remanejamento-table textarea {
            min-height: 60px; /* Altura mínima para textarea */
        }

        .remanejamento-table .btn-add-row,
        .remanejamento-table .btn-remove-row {
            background: none;
            border: none;
            color: var(--color-secondary-light);
            cursor: pointer;
            font-size: 1.1em;
            padding: 4px 8px;
            transition: color 0.2s, transform 0.2s;
        }

        .remanejamento-table .btn-add-row:hover {
            color: var(--color-success);
            transform: scale(1.1);
        }
        .remanejamento-table .btn-remove-row:hover {
            color: var(--color-error);
            transform: scale(1.1);
        }
        
        .remanejamento-table tr:first-child .btn-remove-row {
            visibility: hidden; /* Esconde o botão de remover na primeira linha */
        }


        /* Modals */
        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(52, 58, 64, 0.7); justify-content: center; align-items: center;
            z-index: 1050; padding: 15px; box-sizing: border-box; backdrop-filter: blur(4px);
            animation: fadeInModal 0.25s ease-out;
        }
        .modal-content {
            background-color: var(--color-bg-white); padding: 25px 30px; border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15); max-width: 600px; width: 95%; max-height: 90vh;
            display: flex; flex-direction: column; animation: scaleInModal 0.25s ease-out forwards;
            border: 1px solid var(--color-light-border);
        }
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
        .modal-body { margin-bottom: 20px; flex-grow: 1; overflow-y: auto; padding-right: 10px;}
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

        /* Lista de projetos gerenciados no modal */
        #manage-projects-modal .projects-list-container {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid var(--color-border);
            border-radius: var(--border-radius);
            padding: 10px;
            background-color: var(--color-bg-light);
        }
        #manage-projects-modal .projects-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        #manage-projects-modal .project-item-entry {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 10px;
            border-bottom: 1px solid var(--color-light-border);
            font-size: 0.9em;
        }
        #manage-projects-modal .project-item-entry:last-child {
            border-bottom: none;
        }
        #manage-projects-modal .project-item-entry:hover {
            background-color: var(--color-primary-xtralight);
        }
        #manage-projects-modal .project-name {
            flex-grow: 1;
            margin-right: 10px;
            font-weight: 500;
            color: var(--color-text-dark);
        }
        #manage-projects-modal .project-actions-mini .btn-action-mini {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.8em;
            color: var(--color-secondary);
            margin-left: 5px;
        }
        #manage-projects-modal .project-actions-mini .btn-action-mini:hover {
            color: var(--color-primary-dark);
        }
        #manage-projects-modal .project-actions-mini .btn-action-mini.delete:hover {
            color: var(--color-error-dark);
        }

        /* Edit Dropdown Lists Modal */
        #edit-dropdown-modal .modal-content { max-width: 500px; }
        #edit-dropdown-modal ul { list-style: none; padding: 0; }
        #edit-dropdown-modal li {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 8px; background-color: #f8f9fa; padding: 8px; border-radius: var(--border-radius);
            border: 1px solid var(--color-light-border);
        }
        #edit-dropdown-modal li span { flex-grow: 1; margin-right: 10px; }
        #edit-dropdown-modal input[type="text"] {
            flex-grow: 1; margin-right: 10px; padding: 6px 8px; border: 1px solid var(--color-border); border-radius: 4px;
        }
        #edit-dropdown-modal .add-item-input-group {
            display: flex; gap: 10px; margin-top: 15px;
        }
        #edit-dropdown-modal .add-item-input-group input { flex-grow: 1; }

        .error-container {
            background-color: var(--color-bg-white);
            padding: 30px; border-radius: var(--border-radius);
            box-shadow: var(--box-shadow); text-align: center; border: 1px solid var(--color-error);
            max-width: 600px; margin: 50px auto;
        }
        .error-container h1 { color: var(--color-error); margin-bottom: 15px; font-family: var(--font-primary); font-size: 1.6em; }
        .error-container h1 i { margin-right: 10px; color: var(--color-error-dark); }
        .error-container p { color: var(--color-text-light); margin-bottom: 10px; font-size: 1em; }
        .error-container p small { font-size: 0.9em; color: var(--color-secondary); }

        .main-footer-bottom {
            text-align: center;
            padding: 20px;
            margin-top: auto;
            background-color: var(--color-primary-dark);
            color: var(--color-primary-xtralight);
            font-size: 0.9em;
            border-top: 1px solid var(--color-primary);
        }

        /* Responsive Adjustments */
        @media (max-width: 1024px) {
            .navbar .container { flex-direction: column; gap: 15px; }
            .navbar-brand-group { order: 1; }
            .navbar-actions { order: 2; width: 100%; justify-content: center; flex-wrap: wrap; }
            .user-greeting { display: none; }
            .main-wrapper { flex-direction: column; }
            .sidebar {
                width: 100%; height: auto; position: relative; box-shadow: none; padding: 10px 0;
            }
            .sidebar-toggle-container {
                position: static; transform: none; display: flex; justify-content: center;
                width: 100%; padding: 0; margin-bottom: 10px;
            }
            .sidebar-toggle-button {
                border-radius: var(--border-radius); padding: 10px 15px; width: fit-content;
            }
            .sidebar-toggle-button span { display: inline; }
            .sidebar-toggle-button i { transform: none !important; margin-right: 8px; }
            .sidebar.collapsed { width: 100%; }
            .sidebar-nav { display: none; padding-top: 10px; padding-bottom: 10px; }
            .sidebar-nav.active { display: flex; flex-direction: column; }
            .sidebar-nav details summary { border-left: none; justify-content: center; }
            .sidebar-nav details ul { padding-left: 15px; }

            .content-area { padding: 15px; }
            .page-title { font-size: 1.8em; text-align: center; justify-content: center; }
            .config-actions-area { flex-direction: column; align-items: stretch; gap: 15px; }
            .project-name-display { text-align: center; }
            .action-button { width: 100%; justify-content: center; }
        }

        @media (max-width: 768px) {
            body { font-size: 13px; }
            .main-remanejamento-area { padding: 15px; }
            .remanejamento-table th, .remanejamento-table td { padding: 6px 8px; }
            .remanejamento-table input[type="text"], .remanejamento-table select, .remanejamento-table textarea { font-size: 0.8rem; }
            .modal-content { padding: 15px 20px; max-height: 85vh; }
            .modal-body { padding-right: 5px; }
            .modal-header h2 { font-size: 1.2em; }
            .modal-footer { flex-direction: column; gap: 8px; }
            .modal-button { margin-left: 0; padding: 8px 15px; }
        }
        @media (max-width: 480px) {
            body { font-size: 12px; }
            .navbar .container{max-width: 95%;}
            .navbar-brand-group{gap:1rem;}.navbar-brand{font-size:1.4rem;}
            .btn-header-action{font-size:0.75rem;padding:0.5rem 1rem;}
            .config-actions-area { padding: 10px; }
            .remanejamento-table { min-width: auto; } /* Remove min-width to allow full collapse on tiny screens */
        }
    </style>
</head>
<body class="page-remanejamentos">
    <div id="custom-message-box-overlay" class="custom-message-box-overlay">
        <div class="custom-message-box-content">
            <p id="message-box-text"></p>
            <button class="message-box-close-btn">OK</button>
        </div>
    </div>

    <div id="new-project-modal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Criar Novo Remanejamento</h2>
          <button type="button" class="modal-close-btn" title="Fechar">×</button>
        </div>
        <div class="modal-body">
          <form id="new-project-form" onsubmit="return false;">
              <label for="new-project-name">Nome do Projeto de Remanejamento:</label>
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
          <h2>Renomear Remanejamento</h2>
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

    <div id="manage-projects-modal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h2>Gerenciar Remanejamentos</h2>
          <button type="button" class="modal-close-btn" title="Fechar">×</button>
        </div>
        <div class="modal-body">
            <div id="manage-projects-list-container" class="projects-list-container">
                <ul class="projects-list">
                    <?php if (empty($projetos_remanejamento)): ?>
                        <li class="no-content-message">Nenhum projeto de remanejamento criado.</li>
                    <?php else: ?>
                        <?php foreach ($grouped_projects_for_list as $group_key => $group_data): ?>
                            <details open>
                                <summary style="font-weight: bold; padding: 5px 0; cursor: pointer; color: var(--color-primary-dark);">
                                    <i class="fas fa-folder" style="margin-right: 8px; color: var(--color-accent);"></i> <?php echo htmlspecialchars($group_data['label']); ?>
                                </summary>
                                <ul style="list-style: none; padding-left: 20px; margin-top: 5px;">
                                    <?php foreach ($group_data['projects'] as $proj_item): ?>
                                        <li class="project-item-entry" data-project-id="<?php echo $proj_item['id']; ?>" data-project-name="<?php echo htmlspecialchars($proj_item['nome_projeto']); ?>">
                                            <span class="project-name"><?php echo htmlspecialchars($proj_item['nome_projeto']); ?></span>
                                            <span class="project-meta-info" style="font-size:0.75em;color:var(--color-text-light);">Modif.: <?php echo date("d/m/Y", strtotime($proj_item['updated_at'])); ?></span>
                                            <div class="project-actions-mini">
                                                <button class="btn-action-mini open-project" title="Abrir"><i class="fas fa-folder-open"></i></button>
                                                <button class="btn-action-mini rename-project" title="Renomear"><i class="fas fa-pencil-alt"></i></button>
                                                <button class="btn-action-mini duplicate-project" title="Duplicar"><i class="fas fa-copy"></i></button>
                                                <button class="btn-action-mini delete-project delete" title="Excluir"><i class="fas fa-trash-alt"></i></button>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="modal-footer">
           <button type="button" class="modal-button cancel modal-close-btn">Fechar</button>
        </div>
      </div>
    </div>

    <div id="edit-dropdown-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="edit-dropdown-modal-title">Gerenciar Lista</h2>
                <button type="button" class="modal-close-btn" title="Fechar">×</button>
            </div>
            <div class="modal-body">
                <label for="new-dropdown-item">Adicionar novo item:</label>
                <div class="add-item-input-group">
                    <input type="text" id="new-dropdown-item" class="auth-input" placeholder="Novo item da lista...">
                    <button type="button" id="add-dropdown-item-btn" class="action-button info" style="height: auto; font-size:0.9em; padding: 8px 12px;"><i class="fas fa-plus"></i> Adicionar</button>
                </div>
                <hr style="margin: 15px 0;">
                <label>Itens da lista:</label>
                <ul id="dropdown-items-list" style="max-height: 250px; overflow-y: auto;">
                    </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-button cancel modal-close-btn">Fechar</button>
                <button type="button" id="save-dropdown-list-btn" class="modal-button confirm">Salvar Lista</button>
            </div>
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
                        <details class="nutripnae-tools" style="margin-left: -30px;">
                            <summary style="border-left: none; padding-left: 30px;"><i class="fas fa-clipboard-list" style="color: var(--color-primary);"></i> <span>Gerenciar Cardápios</span></summary>
                            <ul>
                                <li><a href="index.php"><i class="fas fa-plus" style="color: var(--color-primary);"></i> <span>Novo Cardápio Semanal</span></a></li>
                                <li><a href="cardapios.php"><i class="fas fa-folder-open" style="color: var(--color-primary);"></i> <span>Meus Cardápios</span></a></li>
                            </ul>
                        </details>
                        <li><a href="fichastecnicas.php"><i class="fas fa-file-invoice" style="color: var(--color-primary);"></i> <span>Fichas Técnicas</span></a></li>
                        <li><a href="custos.php"><i class="fas fa-dollar-sign" style="color: var(--color-primary);"></i> <span>Análise de Custos</span></a></li>
                        <li><a href="checklists.php"><i class="fas fa-check-square" style="color: var(--color-primary);"></i> <span>Checklists</span></a></li>
                        <li><a href="remanejamentos.php" class="active"><i class="fas fa-random" style="color: var(--color-primary);"></i> <span>Remanejamentos</span></a></li>
                        <li><a href="nutriespecial.php"><i class="fas fa-child" style="color: var(--color-primary);"></i> <span>Nutrição Especial</span></a></li>
                        <li><a href="controles.php"><i class="fas fa-cogs" style="color: var(--color-primary);"></i> <span>Outros Controles</span></a></li>
                    </ul>
                </details>

                <details class="nutrigestor-tools">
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

                <details class="nutridev-tools">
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
                <?php if ($erro_busca_projetos): // Exibe mensagem de erro se a busca inicial de projetos falhar. ?>
                    <div class="error-container" style="margin-top: 30px;">
                        <h1><i class="fas fa-exclamation-triangle"></i> Erro ao Carregar Remanejamento</h1>
                        <p><?php echo htmlspecialchars($erro_busca_projetos); ?></p>
                        <p>Por favor, recarregue a página ou contate o suporte se o problema persistir.</p>
                        <p><small>(Detalhes técnicos registrados nos logs.)</small></p>
                    </div>
                <?php else: ?>
                    <input type="hidden" id="current-project-id" value="<?php echo $current_project_id; ?>">
                    <div class="main-remanejamento-area">
                        <section class="config-actions-area">
                            <span class="project-name-display" id="current-project-name">Projeto: <?php echo $current_project_name; ?></span>
                            <button type="button" id="save-project-btn" class="action-button" title="Salvar alterações neste remanejamento"> <i class="fas fa-save"></i> Salvar Projeto </button>
                            <span id="save-status"></span>
                            <button type="button" id="new-project-main-btn" class="action-button" title="Criar um novo projeto de remanejamento"><i class="fas fa-file-alt"></i> Novo Projeto</button>
                            <button type="button" id="manage-projects-btn" class="action-button info" title="Visualizar e gerenciar todos os seus projetos de remanejamento"><i class="fas fa-folder-open"></i> Meus Projetos</button>
                        </section>

                        <div class="remanejamento-table-wrapper">
                            <table class="remanejamento-table" id="remanejamento-grid">
                                <thead>
                                    <tr></tr> </thead>
                                <tbody>
                                    </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="5" style="text-align: center;">
                                            <button type="button" class="btn-add-row"><i class="fas fa-plus"></i> Adicionar Linha</button>
                                            <button type="button" class="action-button info" id="add-column-btn" style="height: auto; font-size: 0.9em; padding: 8px 12px; margin-left: 10px;"><i class="fas fa-columns"></i> Adicionar Coluna</button>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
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
    $(document).ready(function() {
        console.log("Remanejamentos JS v1.0 carregado.");

        // --- Variáveis Globais ---
        // ID do projeto atual, obtido do campo oculto no HTML.
        const currentProjectId = $('#current-project-id').val(); 
        // Elemento que exibe o nome do projeto atual.
        const currentProjectNameDisplay = $('#current-project-name'); 
        // Elemento que exibe o status de salvamento.
        const saveStatusSpan = $('#save-status'); 
        // Variável para armazenar o timeout do salvamento automático.
        let saveTimeout; 
        // Flag para indicar se o salvamento está em andamento.
        let isSaving = false; 
        // Flag para indicar se a grade da tabela foi alterada.
        let gridHasChanged = false; 

        // Adicione as variáveis da sidebar AQUI, no início do bloco ready
        const $sidebar = $('#sidebar');
        const $sidebarToggleButton = $('#sidebar-toggle-button');
        const $sidebarToggleContainer = $('.sidebar-toggle-container'); // Esta é a variável que estava dando erro de "not defined"

        // Dados do projeto carregados do PHP. Se não houver, inicializa com valores padrão.
        let projectData = <?php echo $current_project_data_json; ?>; 
        // Se 'projectData' for nulo ou não tiver colunas, define uma estrutura padrão inicial.
        if (!projectData || !projectData.columns || projectData.columns.length === 0) { 
            projectData = {
                columns: [
                    { key: 'col_data', label: 'Data', width: 120 },
                    { key: 'col_solicitante', label: 'Solicitante', width: 200 },
                    { key: 'col_alimentos', label: 'Alimentos e Quantidade', width: 300 },
                    { key: 'col_justificativa', label: 'Justificativa', width: 250 },
                    { key: 'col_responsavel', label: 'Responsável', width: 150 },
                ],
                rows: [
                    { col_data: '', col_solicitante: '', col_alimentos: '', col_justificativa: '', col_responsavel: '' }
                ],
                dropdown_lists: { // Listas suspensas iniciais vazias para o projeto
                    solicitantes: [],
                    justificativas: []
                }
            };
        } else {
            // Garante que todas as colunas existentes no projectData tenham uma largura padrão se não definida.
            projectData.columns = projectData.columns.map(col => ({...col, width: col.width || 150})); 
        }

        // --- Funções de Utilitário ---
        /**
         * Exibe uma caixa de mensagem personalizada (substitui alert() e confirm()).
         * @param {string} message A mensagem a ser exibida (pode conter HTML).
         * @param {boolean} isConfirm Se true, a caixa terá botões "Confirmar" e "Cancelar".
         * @param {function} callback A função a ser chamada após a interação do usuário.
         * @param {boolean} isInput Se true, adiciona um campo de input na mensagem.
         */
        function displayMessageBox(message, isConfirm = false, callback = null, isInput = false) {
            const $overlay = $('#custom-message-box-overlay');
            const $messageText = $('#message-box-text');
            const $closeBtn = $overlay.find('.message-box-close-btn');

            // Constrói o HTML do input se for um modal de input.
            let inputHtml = ''; 
            if (isInput) {
                inputHtml = '<input type="text" id="message-box-input" class="auth-input" style="margin-top: 15px;" placeholder="Digite aqui...">';
            }
            // Define a mensagem na caixa, incluindo o input se houver.
            $messageText.html(message + inputHtml); 
            
            // Foca no input se for um modal de input.
            if (isInput) { 
                $overlay.find('#message-box-input').focus();
            }

            // Remove listeners anteriores para evitar múltiplos disparos.
            $closeBtn.off('click'); 
            // Remove o botão de cancelar anterior, se houver.
            $overlay.find('.modal-button.cancel').remove(); 

            // Configura os botões para um modal de confirmação.
            if (isConfirm) { 
                const $cancelBtn = $('<button class="modal-button cancel message-box-close-btn" style="margin-right: 10px;">Cancelar</button>');
                // Botão "Confirmar"
                $closeBtn.text('Confirmar').css('background-color', 'var(--color-primary)').on('click', () => { 
                    $overlay.fadeOut(150, () => {
                        $cancelBtn.remove(); // Remove o botão de cancelar ao confirmar.
                        if (callback) callback(true); // Chama o callback com 'true' para confirmar.
                    });
                });
                // Botão "Cancelar"
                $cancelBtn.on('click', () => { 
                    $overlay.fadeOut(150, () => {
                        $cancelBtn.remove();
                        if (callback) callback(false); // Chama o callback com 'false' para cancelar.
                    });
                });
                // Insere o botão de cancelar antes do botão de fechar.
                $closeBtn.before($cancelBtn); 
            } else {
                // Configura o botão "OK" para um modal de alerta simples.
                $closeBtn.text('OK').css('background-color', 'var(--color-primary)').on('click', () => { 
                    $overlay.fadeOut(150, () => { if (callback) callback(); });
                });
            }
            // Exibe o overlay do modal.
            $overlay.css('display', 'flex').hide().fadeIn(200); 
        }

        /**
         * Converte caracteres especiais para entidades HTML.
         * @param {string} str A string a ser escapada.
         * @returns {string} A string com caracteres escapados.
         */
        function htmlspecialchars(str) {
            if (typeof str !== 'string') return '';
            var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return str.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        /**
         * Sanitiza uma string para busca (remove acentos, minúsculas, caracteres não alfanuméricos).
         * @param {string} str A string a ser sanitizada.
         * @returns {string} A string sanitizada.
         */
        function sanitizeString(str) {
            if (typeof str !== 'string') return '';
            return str.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/[^a-z0-9\s]/g, '');
        }

        // --- Modals ---
        const $newProjectModal = $('#new-project-modal');
        const $renameProjectModal = $('#rename-project-modal');
        const $manageProjectsModal = $('#manage-projects-modal');
        const $editDropdownModal = $('#edit-dropdown-modal');

        /**
         * Abre um modal específico.
         * @param {jQuery} modaljQueryObject O objeto jQuery do modal a ser aberto.
         */
        function openModal(modaljQueryObject) {
            modaljQueryObject.css('display', 'flex').hide().fadeIn(200);
            // Foca no primeiro campo de input visível dentro do modal.
            modaljQueryObject.find('input:visible:not([type="hidden"]), textarea:visible').first().focus(); 
        }

        /**
         * Fecha um modal específico.
         * @param {jQuery} modaljQueryObject O objeto jQuery do modal a ser fechado.
         */
        function closeModal(modaljQueryObject) {
            modaljQueryObject.fadeOut(150, function() { $(this).css('display', 'none'); });
        }

        // Fecha o modal ao pressionar ESC.
        $(document).on('keydown', function(e) { 
            if (e.key === "Escape") { 
                $('.modal-overlay:visible').last().each(function() { closeModal($(this)); }); 
            } 
        });
        // Fecha o modal ao clicar fora dele.
        $('.modal-overlay').on('click', function(e) { 
            if ($(e.target).is(this)) { closeModal($(this)); } 
        });
        // Fecha o modal ao clicar no botão de fechar (X).
        $('.modal-close-btn').on('click', function() { 
            closeModal($(this).closest('.modal-overlay')); 
        });

        // Alterna a classe 'collapsed' na sidebar para expandir/recolher.
        $sidebarToggleButton.on('click', function() { 
            $sidebar.toggleClass('collapsed');
            if ($sidebar.hasClass('collapsed')) {
                $(this).find('span').text('Expandir');
                $(this).find('i').removeClass('fa-chevron-left').addClass('fa-chevron-right');
            } else {
                $(this).find('span').text('Minimizar');
                $(this).find('i').removeClass('fa-chevron-right').addClass('fa-chevron-left');
            }
        });

        /**
         * Lida com a navegação de links da plataforma (navbar e sidebar).
         * @param {Event} e O evento de clique.
         */
        function handlePlatformLink(e) {
            e.preventDefault(); // Previne o comportamento padrão do link.
            // Obtém o ID ou o link da plataforma do atributo data.
            const platformTarget = $(this).data('platform-id') || $(this).data('platform-link'); 
            // Se for um link de dashboard, redireciona para home.php com o parâmetro da plataforma.
            if (platformTarget && platformTarget.includes('dashboard-section')) { 
                window.location.href = 'home.php?platform=' + platformTarget;
            } else if ($(this).attr('href')) {
                // Para outros links diretos, navega normalmente.
                window.location.href = $(this).attr('href'); 
            }
        }
        // Atribui o manipulador de eventos aos links da navbar e sidebar.
        $('.navbar-brand').on('click', handlePlatformLink); 
        $('.sidebar-nav a, .sidebar-nav details summary').on('click', handlePlatformLink); 
        // Define o link "Remanejamentos" como ativo na sidebar.
        $('a[href="remanejamentos.php"]').addClass('active'); 
        // Expande o menu "NutriPNAE" se "Remanejamentos" estiver ativo.
        $('a[href="remanejamentos.php"]').parents('details').prop('open', true).find('summary').addClass('active'); 

        /**
         * Verifica a visibilidade do botão de alternar a sidebar e ajusta o estado da sidebar.
         */
        function checkSidebarToggleVisibility() {
            if (window.innerWidth <= 1024) { 
                // Agora, $sidebarToggleContainer já está definida e acessível
                $sidebarToggleContainer.show(); 
                $sidebar.removeClass('collapsed'); 
                $sidebarToggleButton.find('span').text('Minimizar'); 
                $sidebarToggleButton.find('i').removeClass('fa-chevron-right').addClass('fa-chevron-left'); 
            } else { 
                $sidebarToggleContainer.show(); 
                $sidebar.removeClass('collapsed'); 
                $sidebarToggleButton.find('span').text('Minimizar'); 
                $sidebarToggleButton.find('i').removeClass('fa-chevron-right').addClass('fa-chevron-left'); 
            }
        }
        // Executa a função na carga da página e ao redimensionar a janela.
        checkSidebarToggleVisibility(); 
        $(window).on('resize', checkSidebarToggleVisibility); 


        // --- Funções de Gerenciamento de Projetos (AJAX) ---
        /**
         * Atualiza a lista de todos os projetos no modal de gerenciamento.
         * Recarrega a página para buscar os dados atualizados do PHP.
         * @param {function} callback Função a ser chamada após a atualização.
         */
        function updateAllProjectsList(callback = null) {
            // Em uma aplicação real, você faria uma requisição AJAX para buscar
            // os dados mais recentes aqui. Para simplificar, estamos recarregando
            // a página PHP, que busca os dados atualizados do banco.
            window.location.reload(); 
            if (callback) callback(); // Chama o callback se fornecido.
        }
        
        // --- Eventos de Projeto ---
        // Abre o modal para criar um novo projeto.
        $('#new-project-main-btn').on('click', function() { 
            $('#new-project-name').val(''); // Limpa o campo de nome no modal.
            openModal($newProjectModal); // Abre o modal.
        });

        // Lida com o clique no botão "Criar" dentro do modal de novo projeto.
        $('#confirm-new-project-btn').on('click', function() { 
            const nomeProjeto = $('#new-project-name').val().trim(); // Obtém o nome do projeto.
            if (!nomeProjeto) { // Valida se o nome não está vazio.
                displayMessageBox('Por favor, digite um nome para o projeto.');
                return;
            }

            // Envia requisição AJAX para criar o projeto.
            $.ajax({ 
                url: 'remanejamento_actions.php', // URL do script de ações.
                method: 'POST', // Método HTTP POST.
                data: { action: 'create', nome_projeto: nomeProjeto }, // Dados a serem enviados (ação e nome).
                dataType: 'json', // Espera uma resposta JSON.
                success: function(response) { // Em caso de sucesso.
                    if (response.success && response.projeto_id) { // Se a criação foi bem-sucedida.
                        displayMessageBox('Projeto criado com sucesso! Abrindo...', false, () => {
                            // Redireciona para a página de remanejamentos com o ID do novo projeto.
                            window.location.href = `remanejamentos.php?projeto_id=${response.projeto_id}`; 
                        });
                    } else {
                        // Exibe mensagem de erro se a criação falhou no backend.
                        displayMessageBox('Erro ao criar o projeto: ' + (response.message || 'Erro desconhecido.')); 
                    }
                },
                error: function(jqXHR) { // Em caso de erro na requisição AJAX.
                    displayMessageBox('Erro de comunicação ao criar o projeto.');
                    console.error("Erro AJAX Criar Projeto:", jqXHR.responseText); // Loga o erro no console.
                }
            });
        });

        // Permite enviar o formulário de novo projeto pressionando Enter.
        $('#new-project-form').on('submit', function(e){ 
            e.preventDefault(); // Previne o envio padrão do formulário.
            $('#confirm-new-project-btn').click(); // Simula o clique no botão de confirmação.
        });

        // Lida com o clique no botão "Salvar Projeto".
        $('#save-project-btn').on('click', function() { 
            clearTimeout(saveTimeout); // Limpa qualquer timeout de salvamento automático pendente.
            saveProjectData(); // Chama a função de salvamento.
        });

        // Lida com o clique no botão "Meus Projetos" (abre o modal de gerenciamento).
        $('#manage-projects-btn').on('click', function() { 
            renderManageProjectsList(); // Renderiza a lista de projetos no modal.
            openModal($manageProjectsModal); // Abre o modal de gerenciamento.
        });

        /**
         * Salva os dados do projeto no banco de dados via AJAX.
         */
        function saveProjectData() {
            // Verifica se a grade foi alterada, se já está salvando ou se não há um projeto atual.
            if (!gridHasChanged || isSaving || !currentProjectId) { 
                if (!currentProjectId) {
                    displayMessageBox('Para salvar, crie um novo projeto primeiro utilizando o botão "Novo Projeto".');
                }
                return;
            }
            isSaving = true; // Define a flag de salvamento como true.
            gridHasChanged = false; // Reseta a flag de alteração da grade.
            saveStatusSpan.text('Salvando...').css('color', 'var(--color-info)'); // Atualiza o status visual.
            $('#save-project-btn').prop('disabled', true); // Desabilita o botão de salvar.

            const dataToSave = JSON.stringify(projectData); // Converte os dados do projeto para JSON.

            // Envia requisição AJAX para salvar o projeto.
            $.ajax({ 
                url: 'remanejamento_actions.php', // URL do script de ações.
                method: 'POST', // Método HTTP POST.
                data: { action: 'save', projeto_id: currentProjectId, data_json: dataToSave }, // Dados a serem enviados.
                dataType: 'json', // Espera JSON como resposta.
                success: function(response) { // Em caso de sucesso.
                    if (response.success) { // Se o salvamento foi bem-sucedido.
                        saveStatusSpan.text('Salvo').css('color', 'var(--color-success)'); // Atualiza o status para "Salvo".
                        $('#save-project-btn').removeClass('unsaved').addClass('saved'); // Remove a classe "unsaved".
                        // Atualiza a data de modificação no modal de gerenciamento de projetos.
                        const projectEntry = $(`#manage-projects-modal .project-item-entry[data-project-id="${currentProjectId}"]`);
                        if (projectEntry.length && response.updated_at_server) {
                            projectEntry.find('.project-meta-info').text(`Modif.: ${new Date(response.updated_at_server).toLocaleDateString('pt-BR')}`);
                        }
                        // Limpa o status após um tempo.
                        setTimeout(() => { if (!gridHasChanged) saveStatusSpan.text(''); }, 3000); 
                    } else {
                        // Exibe erro e marca a grade como alterada novamente se o salvamento falhou.
                        saveStatusSpan.text('Erro!').css('color', 'var(--color-error)'); 
                        gridHasChanged = true; 
                        $('#save-project-btn').removeClass('saved').addClass('unsaved'); 
                        displayMessageBox('Erro ao salvar: ' + (response.message || 'Desconhecido.'));
                    }
                },
                error: function() { // Em caso de erro na requisição AJAX.
                    // Exibe erro de comunicação e marca a grade como alterada.
                    saveStatusSpan.text('Falha!').css('color', 'var(--color-error)'); 
                    gridHasChanged = true; 
                    $('#save-project-btn').removeClass('saved').addClass('unsaved'); 
                    displayMessageBox('Erro comunicação ao salvar.');
                },
                complete: function() { // Executado após a requisição, independentemente do sucesso/erro.
                    isSaving = false; // Libera a flag de salvamento.
                    $('#save-project-btn').prop('disabled', false); // Habilita o botão de salvar.
                }
            });
        }

        /**
         * Marca a grade da tabela como alterada, disparando o salvamento automático.
         */
        function markGridChanged() {
            gridHasChanged = true;
            saveStatusSpan.text('Alterado').css('color', 'orange');
            $('#save-project-btn').removeClass('saved').addClass('unsaved');
            clearTimeout(saveTimeout); // Limpa o timeout anterior.
            // Define um novo timeout para salvar os dados após 5 segundos.
            saveTimeout = setTimeout(saveProjectData, 5000); 
        }

        // --- Funções da Tabela (Planilha) ---
        const $tableHead = $('#remanejamento-grid thead');
        const $tableBody = $('#remanejamento-grid tbody');
        const $tableWrapper = $('.remanejamento-table-wrapper'); // Adicionado para redimensionamento

        /**
         * Renderiza (ou re-renderiza) a tabela de remanejamento com base nos dados de 'projectData'.
         */
        function renderGrid() {
            $tableHead.empty(); // Limpa o cabeçalho existente.
            $tableBody.empty(); // Limpa o corpo da tabela existente.

            // Renderiza cabeçalhos das colunas.
            const $headerRow = $('<tr></tr>');
            projectData.columns.forEach((col, index) => {
                // Cria o elemento <th> para cada coluna, definindo largura e incluindo botões de ação e redimensionador.
                const $th = $(`<th style="width: ${col.width}px;">${htmlspecialchars(col.label)} <div class="column-header-actions"></div><div class="col-resizer"></div></th>`); 
                
                // Botões de ação da coluna (Gerenciar Lista e Excluir Coluna).
                const $colActions = $th.find('.column-header-actions');
                
                // Adiciona botão para editar lista suspensa se a coluna for de solicitante ou justificativa.
                if (col.key === 'col_solicitante' || col.key === 'col_justificativa') {
                    const listType = col.key === 'col_solicitante' ? 'solicitantes' : 'justificativas';
                    $colActions.append(`<button type="button" class="btn-col-action edit-dropdown-list" data-list-type="${listType}" title="Gerenciar lista"><i class="fas fa-list"></i></button>`);
                }

                // Adiciona botão para excluir a coluna.
                $colActions.append(`<button type="button" class="btn-col-action delete-column" data-col-index="${index}" title="Excluir Coluna"><i class="fas fa-times"></i></button>`);
                $headerRow.append($th); // Adiciona o cabeçalho à linha do cabeçalho.
            });
            $tableHead.append($headerRow); // Adiciona a linha de cabeçalho à tabela.

            // Renderiza linhas da tabela.
            projectData.rows.forEach((row, rowIndex) => {
                const $tr = $('<tr></tr>'); // Cria um novo elemento <tr> para cada linha.
                projectData.columns.forEach(col => {
                    let cellContent = row[col.key] || ''; // Obtém o conteúdo da célula.
                    let inputHtml; // Variável para armazenar o HTML do input/select/textarea.

                    // Determina o tipo de input com base na chave da coluna.
                    if (col.key === 'col_solicitante' || col.key === 'col_justificativa') {
                        const listType = col.key === 'col_solicitante' ? 'solicitantes' : 'justificativas';
                        const options = projectData.dropdown_lists[listType] || []; // Obtém as opções da lista suspensa.
                        // Cria as opções HTML para o select.
                        let selectOptions = options.map(opt => `<option value="${htmlspecialchars(opt)}">${htmlspecialchars(opt)}</option>`).join(''); 
                        // HTML completo do select.
                        inputHtml = `<select class="cell-input" data-col-key="${col.key}"><option value="">-- Selecione --</option>${selectOptions}</select>`; 
                    } else if (col.key === 'col_data') {
                        // HTML para campo de texto de data.
                        inputHtml = `<input type="text" class="cell-input" data-col-key="${col.key}" value="${htmlspecialchars(cellContent)}" placeholder="dd/mm/aaaa">`; 
                    } else {
                        // HTML para área de texto (textarea) para outras colunas.
                        inputHtml = `<textarea class="cell-input" data-col-key="${col.key}" placeholder="Descrição">${htmlspecialchars(cellContent)}</textarea>`; 
                    }
                    $tr.append(`<td>${inputHtml}</td>`); // Adiciona a célula à linha.
                });
                // Adiciona botões de adicionar/remover linha na última coluna.
                $tr.append(`<td>
                    <button type="button" class="btn-remove-row" data-row-index="${rowIndex}" title="Remover Linha"><i class="fas fa-trash-alt"></i></button>
                </td>`);
                $tableBody.append($tr); // Adiciona a linha ao corpo da tabela.
            });

            // Ajusta os valores dos selects para que reflitam os dados do projectData.
            $tableBody.find('tr').each(function(rowIndex) {
                const $tr = $(this);
                $tr.find('select.cell-input').each(function() {
                    const colKey = $(this).data('col-key');
                    if (projectData.rows[rowIndex] && projectData.rows[rowIndex][colKey]) {
                        $(this).val(projectData.rows[rowIndex][colKey]);
                    }
                });
                // Esconde o botão de remover linha se for a única linha existente.
                if (projectData.rows.length === 1) { 
                    $tr.find('.btn-remove-row').hide();
                }
            });

            // Reconfigura o redimensionamento de colunas após a renderização da grade.
            setupColumnResizing(); 
        }

        /**
         * Configura a funcionalidade de redimensionamento das colunas.
         */
        function setupColumnResizing() {
            const $headers = $('#remanejamento-grid th');
            $headers.each(function() {
                const $th = $(this);
                const $resizer = $th.find('.col-resizer');
                let startX, startWidth;

                $resizer.off('mousedown').on('mousedown', function(e) {
                    startX = e.pageX;
                    startWidth = $th.width();
                    $(document).on('mousemove.resizer', doResize); // Adiciona listener para movimento do mouse.
                    $(document).on('mouseup.resizer', stopResize);   // Adiciona listener para soltar o botão do mouse.
                    $('#remanejamento-grid').css('cursor', 'col-resize'); // Altera o cursor.
                    $tableWrapper.css('user-select', 'none'); // Previne seleção de texto durante o redimensionamento.
                });

                function doResize(e) {
                    const newWidth = startWidth + (e.pageX - startX);
                    $th.width(newWidth); // Aplica a nova largura à coluna.
                }

                function stopResize() {
                    $(document).off('mousemove.resizer'); // Remove listeners.
                    $(document).off('mouseup.resizer');
                    $('#remanejamento-grid').css('cursor', ''); // Reseta o cursor.
                    $tableWrapper.css('user-select', ''); // Reseta a seleção de texto.
                    // Salva a nova largura no projectData.
                    const colIndex = $headers.index($th); 
                    if (projectData.columns[colIndex]) {
                        projectData.columns[colIndex].width = $th.width();
                        markGridChanged(); // Marca a grade como alterada.
                    }
                }
            });
        }

        // Event listener para input/change nas células da tabela.
        $tableBody.on('input change', '.cell-input', function() {
            const $input = $(this);
            const colKey = $input.data('col-key'); // Chave da coluna.
            const rowIndex = $input.closest('tr').index(); // Índice da linha.
            let value = $input.val(); // Valor do input.

            if (projectData.rows[rowIndex]) {
                projectData.rows[rowIndex][colKey] = value; // Atualiza o valor no projectData.
                markGridChanged(); // Marca a grade como alterada.
            }
        });

        // Event listener para adicionar linha (botão no tfoot).
        $('#remanejamento-grid').on('click', '.btn-add-row', function() {
            const newRow = {};
            // Popula a nova linha com campos vazios para cada coluna.
            projectData.columns.forEach(col => { 
                newRow[col.key] = '';
            });
            projectData.rows.push(newRow); // Adiciona a nova linha aos dados do projeto.
            renderGrid(); // Re-renderiza a grade.
            markGridChanged(); // Marca a grade como alterada.
        });

        // Event listener para remover linha (botão dentro das células).
        $tableBody.on('click', '.btn-remove-row', function() {
            const rowIndex = $(this).closest('tr').index(); // Obtém o índice da linha a ser removida.
            displayMessageBox('Tem certeza que deseja remover esta linha?', true, (confirmed) => {
                if (confirmed) {
                    projectData.rows.splice(rowIndex, 1); // Remove a linha dos dados.
                    if (projectData.rows.length === 0) {
                        // Se todas as linhas forem removidas, adiciona uma nova linha vazia para não ficar sem nenhuma.
                        const newRow = {}; 
                        projectData.columns.forEach(col => { newRow[col.key] = ''; });
                        projectData.rows.push(newRow);
                    }
                    renderGrid(); // Re-renderiza a grade.
                    markGridChanged(); // Marca a grade como alterada.
                }
            });
        });

        // Event listener para adicionar coluna (botão no tfoot).
        $('#add-column-btn').on('click', function() {
            // Abre um modal de input para o usuário digitar o nome da nova coluna.
            displayMessageBox('Digite o nome da nova coluna:', true, (result) => { 
                if (result === true) { // Se o usuário confirmar no modal.
                    const newColName = $('#message-box-input').val().trim(); // Obtém o nome digitado.
                    if (newColName) {
                        const newColKey = 'col_' + Date.now(); // Gera uma chave única para a nova coluna.
                        projectData.columns.push({ key: newColKey, label: newColName, width: 150 }); // Adiciona a nova coluna ao projectData.
                        projectData.rows.forEach(row => {
                            row[newColKey] = ''; // Adiciona a nova coluna a todas as linhas existentes, com valor vazio.
                        });
                        renderGrid(); // Re-renderiza a grade para exibir a nova coluna.
                        markGridChanged(); // Marca a grade como alterada.
                    } else {
                        displayMessageBox('O nome da coluna não pode ser vazio.');
                    }
                }
            }, true); // O quarto parâmetro 'true' indica que é um modal de input.
        });
        
        // Event listener para remover coluna (botão no cabeçalho da coluna).
        $tableHead.on('click', '.delete-column', function() {
            const colIndex = $(this).data('col-index'); // Obtém o índice da coluna a ser removida.
            const colLabel = projectData.columns[colIndex]?.label; // Obtém o rótulo da coluna.
            if (!colLabel) return;

            // Previne a remoção da última coluna.
            if (projectData.columns.length <= 1) { 
                displayMessageBox('Não é possível remover a última coluna.');
                return;
            }

            // Confirma a exclusão da coluna.
            displayMessageBox(`Tem certeza que deseja remover a coluna "<b>${htmlspecialchars(colLabel)}</b>"? Esta ação é irreversível e removerá todos os dados desta coluna.`, true, (confirmed) => { 
                if (confirmed) {
                    const colKeyToDelete = projectData.columns[colIndex].key; // Obtém a chave da coluna.
                    projectData.columns.splice(colIndex, 1); // Remove a coluna do projectData.
                    projectData.rows.forEach(row => {
                        delete row[colKeyToDelete]; // Remove os dados da coluna de todas as linhas.
                    });
                    renderGrid(); // Re-renderiza a grade.
                    markGridChanged(); // Marca a grade como alterada.
                }
            });
        });

        // --- Gerenciamento de Listas Suspensas (Solicitantes/Justificativas) ---
        let currentEditingListType = ''; // Armazena o tipo da lista sendo editada ('solicitantes' ou 'justificativas').

        // Lida com o clique no botão "Gerenciar lista" no cabeçalho das colunas.
        $tableHead.on('click', '.edit-dropdown-list', function() { 
            currentEditingListType = $(this).data('list-type'); // Define o tipo de lista.
            // Define o título do modal com base no tipo de lista.
            const title = currentEditingListType === 'solicitantes' ? 'Gerenciar Escolas/Solicitantes' : 'Gerenciar Justificativas'; 
            $('#edit-dropdown-modal-title').text(title); // Atualiza o título do modal.
            renderDropdownListItems(); // Renderiza os itens da lista no modal.
            openModal($editDropdownModal); // Abre o modal de edição de lista.
        });

        /**
         * Renderiza os itens dentro do modal de edição de lista suspensa.
         */
        function renderDropdownListItems() {
            const $listUl = $('#dropdown-items-list');
            $listUl.empty(); // Limpa a lista existente.
            // Obtém os itens da lista atual.
            const items = projectData.dropdown_lists[currentEditingListType] || []; 

            if (items.length === 0) {
                // Exibe uma mensagem se a lista estiver vazia.
                $listUl.append('<li class="no-content-message" style="margin-top:0; padding:10px;">Nenhum item nesta lista.</li>'); 
            } else {
                // Adiciona cada item à lista no modal.
                items.forEach((item, index) => { 
                    $listUl.append(`
                        <li>
                            <span>${htmlspecialchars(item)}</span>
                            <button type="button" class="btn-action-mini delete-dropdown-item" data-index="${index}" title="Remover"><i class="fas fa-trash-alt"></i></button>
                        </li>
                    `);
                });
            }
        }

        // Lida com o clique no botão "Adicionar" no modal de edição de lista.
        $('#add-dropdown-item-btn').on('click', function() { 
            const newItemText = $('#new-dropdown-item').val().trim(); // Obtém o texto do novo item.
            if (!newItemText) { // Valida se o texto não está vazio.
                displayMessageBox('Digite um item para adicionar.');
                return;
            }
            if (!projectData.dropdown_lists[currentEditingListType]) {
                projectData.dropdown_lists[currentEditingListType] = [];
            }
            // Verifica se o item já existe na lista.
            if (projectData.dropdown_lists[currentEditingListType].includes(newItemText)) { 
                displayMessageBox('Este item já existe na lista.');
                return;
            }
            // Adiciona o novo item à lista.
            projectData.dropdown_lists[currentEditingListType].push(newItemText); 
            $('#new-dropdown-item').val(''); // Limpa o campo de input.
            renderDropdownListItems(); // Re-renderiza a lista no modal.
            markGridChanged(); // Marca o projeto como alterado para salvar.
        });

        // Lida com o clique no botão "Remover" de um item da lista no modal.
        $('#dropdown-items-list').on('click', '.delete-dropdown-item', function() { 
            const indexToDelete = $(this).data('index'); // Obtém o índice do item a ser removido.
            displayMessageBox('Tem certeza que deseja remover este item da lista?', true, (confirmed) => {
                if (confirmed) {
                    // Remove o item da lista.
                    projectData.dropdown_lists[currentEditingListType].splice(indexToDelete, 1); 
                    renderDropdownListItems(); // Re-renderiza a lista.
                    markGridChanged(); // Marca o projeto como alterado.
                }
            });
        });

        // Lida com o clique no botão "Salvar Lista" no modal de edição de lista.
        $('#save-dropdown-list-btn').on('click', function() { 
            // Os itens da lista já são atualizados em tempo real no `projectData`.
            // Apenas re-renderiza a grade principal para que os `select` da tabela sejam atualizados.
            renderGrid(); 
            closeModal($editDropdownModal); // Fecha o modal.
        });


        // --- Gerenciamento de Projetos no Modal Lateral ---
        const $manageProjectsList = $('#manage-projects-modal .projects-list');

        /**
         * Renderiza a lista de projetos dentro do modal de gerenciamento.
         */
        function renderManageProjectsList() {
            $manageProjectsList.empty(); // Limpa a lista existente.
            // A variável global `projetos_remanejamento` é carregada inicialmente pelo PHP.
            const allProjects = <?php echo json_encode($projetos_remanejamento); ?>; 

            if (allProjects.length === 0) {
                // Exibe uma mensagem se não houver projetos.
                $manageProjectsList.html('<li class="no-content-message">Nenhum projeto de remanejamento criado.</li>'); 
                return;
            }

            // Ordena os projetos por data de atualização decrescente (mais recente primeiro).
            allProjects.sort((a,b) => new Date(b.updated_at) - new Date(a.updated_at)); 

            // Agrupa os projetos por mês/ano para exibição.
            const groupedProjects = {};
            allProjects.forEach(proj => {
                const date_obj = new Date(proj.updated_at);
                const group_key = date_obj.getFullYear() + '-' + (date_obj.getMonth() + 1).toString().padStart(2, '0');
                const group_label_base = date_obj.toLocaleString('default', { month: 'long', year: 'numeric' });
                const meses = {
                    'January': 'Janeiro', 'February': 'Fevereiro', 'March': 'Março', 'April': 'Abril',
                    'May': 'Maio', 'June': 'Junho', 'July': 'Julho', 'August': 'Agosto',
                    'September': 'Setembro', 'October': 'Outubro', 'November': 'Novembro', 'December': 'Dezembro'
                };
                const group_label = group_label_base.replace(/\w+/g, function(word) {
                    return meses[word] || word;
                });
                if (!groupedProjects[group_key]) {
                    groupedProjects[group_key] = { label: group_label, projects: [] };
                }
                groupedProjects[group_key].projects.push(proj);
            });

            // Renderiza os grupos e seus projetos.
            Object.keys(groupedProjects).sort().reverse().forEach(group_key => {
                const group_data = groupedProjects[group_key];
                const $groupDetails = $(`
                    <details open>
                        <summary style="font-weight: bold; padding: 5px 0; cursor: pointer; color: var(--color-primary-dark);">
                            <i class="fas fa-folder" style="margin-right: 8px; color: var(--color-accent);"></i> ${htmlspecialchars(group_data.label)}
                        </summary>
                        <ul style="list-style: none; padding-left: 20px; margin-top: 5px;"></ul>
                    </details>
                `);
                const $ul = $groupDetails.find('ul');
                group_data.projects.forEach(proj => {
                    const formattedDate = new Date(proj.updated_at).toLocaleDateString('pt-BR');
                    $ul.append(`
                        <li class="project-item-entry" data-project-id="${proj.id}" data-project-name="${htmlspecialchars(proj.nome_projeto)}">
                            <span class="project-name">${htmlspecialchars(proj.nome_projeto)}</span>
                            <span class="project-meta-info" style="font-size:0.75em;color:var(--color-text-light);">Modif.: ${formattedDate}</span>
                            <div class="project-actions-mini">
                                <button class="btn-action-mini open-project" title="Abrir"><i class="fas fa-folder-open"></i></button>
                                <button class="btn-action-mini rename-project" title="Renomear"><i class="fas fa-pencil-alt"></i></button>
                                <button class="btn-action-mini duplicate-project" title="Duplicar"><i class="fas fa-copy"></i></button>
                                <button class="btn-action-mini delete-project delete" title="Excluir"><i class="fas fa-trash-alt"></i></button>
                            </div>
                        </li>
                    `);
                });
                $manageProjectsList.append($groupDetails);
            });
        }

        // Lida com o clique no botão "Abrir" de um projeto no modal de gerenciamento.
        $manageProjectsList.on('click', '.open-project', function() {
            const projectId = $(this).closest('.project-item-entry').data('project-id');
            // Redireciona para a página de remanejamentos com o ID do projeto selecionado.
            window.location.href = `remanejamentos.php?projeto_id=${projectId}`; 
        });

        // Lida com o clique no botão "Renomear" de um projeto no modal de gerenciamento.
        $manageProjectsList.on('click', '.rename-project', function() {
            const $item = $(this).closest('.project-item-entry');
            const projectId = $item.data('project-id');
            const oldName = $item.data('project-name');

            // Abre um modal de input para o novo nome.
            displayMessageBox('Digite o novo nome para o projeto:', true, (result) => { 
                if (result === true) { // Se o usuário confirmar.
                    const newName = $('#message-box-input').val().trim(); // Obtém o novo nome.
                    if (newName && newName !== oldName) {
                        // Envia requisição AJAX para renomear.
                        $.ajax({ 
                            url: 'remanejamento_actions.php',
                            method: 'POST',
                            data: { action: 'rename', projeto_id: projectId, novo_nome: newName },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    displayMessageBox('Projeto renomeado com sucesso!', false, () => {
                                        // Re-renderiza a lista do modal para refletir a alteração.
                                        renderManageProjectsList(); 
                                        // Se o projeto renomeado for o projeto atualmente em edição, atualiza o nome na tela principal.
                                        if (String(currentProjectId) === String(projectId)) { 
                                            currentProjectNameDisplay.text(`Projeto: ${newName}`);
                                        }
                                    });
                                } else {
                                    displayMessageBox('Erro ao renomear: ' + (response.message || 'Desconhecido.'));
                                }
                            },
                            error: function() { displayMessageBox('Erro de comunicação.'); }
                        });
                    } else if (newName === oldName) {
                        displayMessageBox('O nome é o mesmo.');
                    } else {
                        displayMessageBox('Nome inválido.');
                    }
                }
            }, true); // O quarto parâmetro 'true' indica que é um modal de input.
        });

        // Lida com o clique no botão "Duplicar" de um projeto no modal de gerenciamento.
        $manageProjectsList.on('click', '.duplicate-project', function() {
            const projectId = $(this).closest('.project-item-entry').data('project-id');
            const projectName = $(this).closest('.project-item-entry').data('project-name');

            // Confirma a duplicação.
            displayMessageBox(`Tem certeza que deseja duplicar o projeto "<b>${htmlspecialchars(projectName)}</b>"?`, true, (confirmed) => { 
                if (confirmed) {
                    // Envia requisição AJAX para duplicar.
                    $.ajax({ 
                        url: 'remanejamento_actions.php',
                        method: 'POST',
                        data: { action: 'duplicate', projeto_id: projectId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                displayMessageBox('Projeto duplicado com sucesso!', false, () => {
                                    // Re-renderiza a lista do modal para exibir o novo projeto duplicado.
                                    renderManageProjectsList(); 
                                });
                            } else {
                                displayMessageBox('Erro ao duplicar: ' + (response.message || 'Desconhecido.'));
                            }
                        },
                        error: function() { displayMessageBox('Erro de comunicação.'); }
                    });
                }
            });
        });

        // Lida com o clique no botão "Excluir" de um projeto no modal de gerenciamento.
        $manageProjectsList.on('click', '.delete-project', function() {
            const projectId = $(this).closest('.project-item-entry').data('project-id');
            const projectName = $(this).closest('.project-item-entry').data('project-name');

            // Confirma a exclusão.
            displayMessageBox(`Tem certeza que deseja EXCLUIR o projeto "<b>${htmlspecialchars(projectName)}</b>"? Esta ação é irreversível.`, true, (confirmed) => { 
                if (confirmed) {
                    // Envia requisição AJAX para excluir.
                    $.ajax({ 
                        url: 'remanejamento_actions.php',
                        method: 'POST',
                        data: { action: 'delete', projeto_id: projectId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                displayMessageBox('Projeto excluído com sucesso!', false, () => {
                                    // Se o projeto excluído for o que está atualmente em edição, redireciona para uma nova página (inicia um novo projeto).
                                    if (String(currentProjectId) === String(projectId)) { 
                                        window.location.href = 'remanejamentos.php';
                                    } else {
                                        // Caso contrário, apenas re-renderiza a lista do modal.
                                        renderManageProjectsList(); 
                                    }
                                });
                            } else {
                                displayMessageBox('Erro ao excluir: ' + (response.message || 'Desconhecido.'));
                            }
                        },
                        error: function() { displayMessageBox('Erro de comunicação.'); }
                    });
                }
            });
        });


        // --- Inicialização ---
        renderGrid(); // Renderiza a grade da tabela na carga da página.

        // Se for um novo projeto (sem ID na URL), exibe uma mensagem de boas-vindas.
        if (!currentProjectId) { 
            displayMessageBox('Este é um novo projeto de remanejamento. Dê um nome e salve-o para começar!');
        }
    });
    </script>
</body>
</html>