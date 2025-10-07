<?php
// TCCMaker - questionario_pnae.php - Questionário para Nutricionistas do PNAE

// ====================================================================
// 1. Configuração de Sessão (baseada em home.php)
// Esta seção é comentada para que o questionário possa ser uma página stand-alone
// ====================================================================
/*
$session_cookie_path = '/';
@session_set_cookie_params([
    'lifetime' => 0, 'path' => $session_cookie_path, 'domain' => $_SERVER['HTTP_HOST'] ?? '',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', 'httponly' => true, 'samesite' => 'Lax'
]);
@session_name("CARDAPIOSESSID");
if (session_status() === PHP_SESSION_NONE) {
     @session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$logged_user_id = $_SESSION['user_id'] ?? null;
$logged_username = $_SESSION['username'] ?? 'Usuário';

if (!$is_logged_in) {
    ob_start(); header('Location: login.php'); ob_end_flush(); exit;
}
*/

// ====================================================================
// 2. Lógica do Formulário e Salvamento em CSV
// Adaptada da sua versão original para incluir novas perguntas
// ====================================================================

// Define o nome do arquivo para salvar as respostas
$arquivo_csv = "respostas_questionario_pnae.csv";

/**
 * Salva um array de dados em uma linha do arquivo CSV.
 * @param array $dados Array associativo com os dados a serem salvos.
 * @param string $arquivo_csv O caminho para o arquivo CSV.
 */
function salvar_respostas($dados, $arquivo_csv) {
    // Abre o arquivo em modo de escrita ('a' para adicionar no final)
    $fp = fopen($arquivo_csv, 'a');
    // Se o arquivo estiver vazio, escreve o cabeçalho
    if (filesize($arquivo_csv) == 0) {
        $cabecalho = array_keys($dados);
        fputcsv($fp, $cabecalho, ';');
    }
    // Escreve a linha de dados
    fputcsv($fp, $dados, ';');
    // Fecha o arquivo
    fclose($fp);
}

// Processa o formulário quando um POST é enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Array com as respostas do formulário
    $respostas = $_POST;
    
    // Adiciona o timestamp para rastreabilidade
    $linha_salvar = ['timestamp' => date('Y-m-d H:i:s')];

    // Trata os arrays de checkboxes, incluindo a opção "Outro"
    if (isset($respostas['C4'])) {
        $outros_c4 = isset($respostas['C4_outro']) ? trim($respostas['C4_outro']) : '';
        $respostas['C4'] = implode(', ', $respostas['C4']);
        if (!empty($outros_c4)) {
            $respostas['C4'] .= ', Outra: ' . $outros_c4;
        }
    }
    if (isset($respostas['D4'])) {
        $outros_d4 = isset($respostas['D4_outro']) ? trim($respostas['D4_outro']) : '';
        $respostas['D4'] = implode(', ', $respostas['D4']);
        if (!empty($outros_d4)) {
            $respostas['D4'] .= ', Outra: ' . $outros_d4;
        }
    }

    // Mescla as respostas com o array a ser salvo
    $linha_salvar = array_merge($linha_salvar, $respostas);
    
    // Remove os campos de "Outro" individuais para evitar duplicação no CSV
    unset($linha_salvar['C4_outro']);
    unset($linha_salvar['D4_outro']);

    // Salva a linha no arquivo CSV
    salvar_respostas($linha_salvar, $arquivo_csv);

    // Exibe uma mensagem de sucesso com o novo layout
    echo '<!DOCTYPE html><html lang="pt-br"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Questionário PNAE - Sucesso</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" /><style>body{font-family: Poppins,sans-serif;text-align: center;padding: 50px;background: linear-gradient(180deg, #FFFFFF 0%, #F5F5F5 100%);color: #343a40;}.container{max-width: 600px;margin: 0 auto;background-color: white;padding: 40px;border-radius: 12px;box-shadow: 0 8px 16px rgba(0,0,0,0.1);border-left: 5px solid #28a745;}.h2{color: #28a745;font-size: 2.5em;margin-bottom: 0.5em;}.p{color: #5a6268;font-size: 1.2em;}a{color: #1976D2;text-decoration: none;font-weight: 500;}.button{display: inline-block;padding: 12px 24px;background-color: #1976D2;color: white;border-radius: 50px;text-decoration: none;margin-top: 20px;transition: all 0.3s ease;} .button:hover{background-color: #115293;transform: translateY(-2px);}</style></head><body><div class="container"><h2><i class="fas fa-check-circle" style="color:#28a745;"></i> Sucesso!</h2><p>Sua participação é muito importante. Obrigado por contribuir para nossa pesquisa!</p><a href="' . $_SERVER['PHP_SELF'] . '" class="button">Voltar para o questionário</a></div></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionário PMAE - Uberlândia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        :root {
            --font-primary: 'Poppins', sans-serif;
            --font-secondary: 'Roboto', sans-serif;
            --font-size-base: 16px;
            --color-primary: #2196F3;
            --color-primary-dark: #1976D2;
            --color-primary-light: #BBDEFB;
            --color-primary-xtralight: #EBF4FF;
            --color-accent: #FFC107;
            --color-accent-dark: #FFA000;
            --color-secondary: #6c757d;
            --color-secondary-light: #adb5bd;
            --color-bg-light: #f2f2f2;
            --color-bg-white: #FFFFFF;
            --color-text-dark: #343a40;
            --color-text-light: #6c757d;
            --color-text-on-dark: #FFFFFF;
            --color-border: #DEE2E6;
            --color-light-border: #E9ECEF;
            --color-success: #28a745;
            --color-error: #dc3545;
            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --box-shadow-hover: 0 6px 16px rgba(0, 0, 0, 0.12);
            --transition-speed: 0.25s;
            --nutrigestor-red: #EA1D2C;
            --nutridev-purple: #8A2BE2;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--font-secondary);
            line-height: 1.6;
            color: var(--color-text-dark);
            background: linear-gradient(180deg, #FFFFFF 0%, #F5F5F5 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-size: var(--font-size-base);
        }
        h1, h2, h3, h4 {
            font-family: var(--font-primary);
            color: var(--color-primary-dark);
            margin-bottom: 0.5em;
        }
        p {
            margin-bottom: 1em;
            font-size: 1em;
        }
        a {
            color: var(--color-primary);
            text-decoration: none;
            transition: color var(--transition-speed);
        }
        a:hover {
            color: var(--color-primary-dark);
        }
        
        /* Estilos da barra de navegação superior, baseados em home.php */
        .navbar {
            background-color: var(--color-primary-dark);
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
            color: var(--color-text-on-dark);
            transition: background-color var(--transition-speed), color var(--transition-speed);
            padding: 5px 10px;
            border-radius: var(--border-radius);
        }
        .navbar-brand i {
            margin-right: 8px;
            font-size: 1.2em;
            color: var(--color-text-on-dark);
        }
        .navbar-brand.pnae:hover {
            background-color: var(--color-accent);
            color: var(--color-text-dark);
        }
        .navbar-brand.pnae:hover i {
            color: var(--color-text-dark);
        }
        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .user-greeting {
            font-size: 1.1em;
            color: var(--color-text-on-dark);
            font-weight: 500;
            font-family: var(--font-primary);
        }
        .user-greeting span {
            color: var(--color-accent);
        }
        .btn-header-action {
            padding: 8px 18px;
            border: 1px solid rgba(255,255,255,0.4);
            color: var(--color-text-on-dark);
            background-color: transparent;
            border-radius: var(--border-radius);
            font-family: var(--font-primary);
            font-weight: 500;
            font-size: 0.9em;
            transition: all var(--transition-speed);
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
            border-color: var(--color-error);
        }
        .btn-header-action.logout:hover {
            background-color: #a71d2a;
            border-color: #a71d2a;
        }
        
        .main-wrapper {
            flex-grow: 1;
            padding: 30px;
            display: flex;
            justify-content: center;
        }
        .page-content-wrapper {
            max-width: 1200px; /* Ajustado para 1200px */
            width: 100%;
        }
        .page-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .page-header h1 {
            font-size: 2.5em;
            color: var(--color-primary-dark);
            margin-bottom: 0.2em;
            font-family: var(--font-primary);
        }
        .page-header h1 i {
            color: var(--color-accent);
        }
        .page-header p {
            max-width: 100%;
            margin: 15px auto;
            color: var(--color-text-light);
            font-size: 1em;
            line-height: 1.6;
            font-family: var(--font-secondary);
        }
        .card-container {
            width: 100%;
            padding: 35px;
            background-color: var(--color-bg-white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--color-light-border);
        }
        .form-section {
            margin-bottom: 30px;
            padding: 25px;
            border: 1px solid var(--color-light-border);
            border-radius: var(--border-radius);
        }
        .form-section h2 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.6em;
            font-weight: 600;
            color: var(--color-primary-dark);
            padding-bottom: 10px;
            border-bottom: 2px solid var(--color-primary-xtralight);
            margin-bottom: 15px;
            font-family: var(--font-primary);
        }
        .form-section h3 {
            font-family: var(--font-primary);
            font-size: 1.3em;
            font-weight: 500;
            margin-bottom: 10px;
            color: var(--color-text-dark);
        }
        .form-section p {
            font-size: 1em;
            color: var(--color-text-light);
            margin-bottom: 15px;
            font-family: var(--font-secondary);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: flex;
            align-items: center;
            font-family: var(--font-primary);
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--color-text-dark);
            font-size: 1.1em;
            gap: 8px;
        }
        select, input[type="text"], input[type="number"], textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--color-border);
            border-radius: var(--border-radius);
            font-size: 1em;
            font-family: var(--font-secondary);
            transition: border-color var(--transition-speed), box-shadow var(--transition-speed);
        }
        select:focus, input[type="text"]:focus, input[type="number"]:focus, textarea:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px var(--color-primary-xtralight);
            outline: none;
        }
        textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* Likert scale styling */
        .likert-question {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed var(--color-light-border);
        }
        .likert-question:last-child {
            border-bottom: none;
        }
        .likert-question p {
            font-family: var(--font-primary);
            font-weight: 600;
            font-size: 1.1em;
            margin-bottom: 10px;
            color: var(--color-text-dark);
        }
        .likert-options {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 5px;
        }
        .likert-options label {
            flex-grow: 1;
            text-align: center;
            cursor: pointer;
            padding: 10px 5px;
            border-radius: var(--border-radius);
            background-color: var(--color-bg-light);
            border: 1px solid var(--color-border);
            transition: all var(--transition-speed);
            font-family: var(--font-secondary);
        }
        .likert-options label:hover {
            background-color: var(--color-primary-light);
            border-color: var(--color-primary);
            color: var(--color-primary-dark);
        }
        .likert-options input[type="radio"] {
            display: none;
        }
        .likert-options input[type="radio"]:checked + label {
            background-color: var(--color-primary);
            border-color: var(--color-primary-dark);
            color: var(--color-text-on-dark);
            font-weight: 600;
            transform: scale(1.02);
        }
        /* Checkbox styling */
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 1em;
            color: var(--color-text-dark);
            font-family: var(--font-secondary);
        }
        input[type="checkbox"] {
            transform: scale(1.2);
            accent-color: var(--color-primary-dark);
        }
        .other-option-input {
            margin-left: 20px;
            font-size: 0.95em;
        }

        .submit-button-container {
            text-align: center;
            margin-top: 40px;
        }
        .submit-button {
            padding: 15px 40px;
            font-size: 1.3em;
            font-weight: 600;
            border-radius: 50px;
            border: none;
            cursor: pointer;
            background-color: var(--color-success);
            color: var(--color-text-on-dark);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
            transition: all var(--transition-speed);
        }
        .submit-button:hover {
            background-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }
        .main-footer-bottom {
            text-align: center;
            padding: 20px;
            margin-top: auto;
            background-color: var(--color-primary-dark);
            color: var(--color-primary-xtralight);
            font-size: 0.9em;
            border-top: 1px solid var(--color-primary);
        }
        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }
            .navbar-brand-group {
                order: 1;
            }
            .main-wrapper {
                padding: 15px;
            }
            .page-header h1 {
                font-size: 2em;
            }
            .card-container {
                padding: 15px;
            }
            .form-section {
                padding: 15px;
            }
            .form-section h2 {
                font-size: 1.3em;
                flex-direction: column;
                align-items: flex-start;
            }
            .form-section p {
                font-size: 0.95em;
            }
            .likert-options {
                flex-direction: column;
                gap: 10px;
            }
            .submit-button {
                padding: 12px 30px;
                font-size: 1.1em;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar Superior, baseada no home.php -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand-group">
                <a href="#" class="navbar-brand pnae">
                    <i class="fas fa-utensils"></i>NutriPNAE
                </a>
            </div>
            <div class="navbar-actions">
                <a href="#" class="btn-header-action"><i class="fas fa-question-circle"></i> Ajuda</a>
                <a href="#" class="btn-header-action"><i class="fas fa-file-alt"></i> Documentos</a>
                <a href="#" class="btn-header-action"><i class="fas fa-comments"></i> Fale Conosco</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-wrapper">
        <div class="page-content-wrapper">
            <div class="page-header">
                <h1><i class="fas fa-clipboard-list"></i> Questionário: Gestão do PNAE em Uberlândia</h1>
                <p>
                    Prezado(a) nutricionista,
                    <br>
                    Este questionário faz parte de uma pesquisa acadêmica do curso de Nutrição da Universidade Federal de Uberlândia. Seu objetivo é diagnosticar os desafios na gestão do Programa Municipal de Alimentação Escolar (PMAE) e avaliar o potencial de adoção de uma plataforma digital integrada para otimizar os processos.
                </p>
                <p>
                    As questões estão divididas em sessões, começando com seu perfil profissional (**A**) para contextualizar a sua experiência. Em seguida, as seções **B**, **C** e **D** buscam entender as dificuldades e ferramentas que você utiliza atualmente, focando em processos, agricultura familiar e tecnologia. Por fim, as seções **E** e **F** permitem que você nos ajude a idealizar as funcionalidades e prioridades para uma futura plataforma digital.
                </p>
                <p>
                    Sua participação é voluntária e fundamental. O preenchimento levará cerca de **12 a 15 minutos**. Todas as respostas são confidenciais, anônimas e serão utilizadas exclusivamente para fins de pesquisa.
                </p>
            </div>

            <div class="card-container">
                <form method="POST">
                    
                    <!-- Helper function for Likert blocks -->
                    <?php
                    /**
                     * Generates a Likert-style question block with radio buttons.
                     * @param string $titulo The title for the block.
                     * @param string $texto_descritivo The descriptive text for the block.
                     * @param array $questoes An associative array of questions with their IDs.
                     */
                    function bloco_likert($titulo, $texto_descritivo, $questoes) {
                        echo "<div class='form-section'>";
                        echo "<h2><i class='fas fa-chart-bar'></i> $titulo</h2>";
                        echo "<p>$texto_descritivo</p>";
                        echo "<p>Para cada afirmação, por favor, escolha a opção que melhor reflete sua percepção, onde **1 = Discordo totalmente** e **5 = Concordo totalmente**.</p>";
                        echo "<div class='likert'>";
                        foreach($questoes as $k => $q) {
                            echo "<div class='likert-question'>";
                            echo "<p>$q</p>";
                            echo "<div class='likert-options'>";
                            for($i = 1; $i <= 5; $i++) {
                                echo "<input type='radio' name='$k' value='$i' id='$k-$i' required><label for='$k-$i'>$i</label>";
                            }
                            echo "</div>";
                            echo "</div>";
                        }
                        echo "</div>";
                        echo "</div>";
                    }
                    ?>
                    
                    <!-- Seção A: Perfil Profissional -->
                    <div class="form-section">
                        <h2><i class="fas fa-user-circle"></i> A) Perfil Profissional</h2>
                        <p>Nesta seção, buscamos entender um pouco sobre sua trajetória no PNAE para contextualizar as suas respostas.</p>
                        
                        <div class="form-group">
                            <label for="A1"><i class="fas fa-clock" style="color: #999;"></i> A1. Qual o seu tempo total de atuação no PNAE (em anos)?</label>
                            <input type="number" name="A1" min="0" max="30" step="1" placeholder="Ex: 5" required>
                        </div>
                        <div class="form-group">
                            <label for="A2"><i class="fas fa-user-tie" style="color: #999;"></i> A2. Qual seu vínculo empregatício com a Prefeitura?</label>
                            <select name="A2" required>
                                <option value="">-- Selecione --</option>
                                <option value="Efetivo">Efetivo(a)</option>
                                <option value="Temporario">Temporário(a)</option>
                                <option value="Terceirizado">Terceirizado(a)</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="A3"><i class="fas fa-school" style="color: #999;"></i> A3. Atualmente, em quantas escolas você atua como Responsável Técnico?</label>
                            <input type="number" name="A3" min="0" max="50" step="1" placeholder="Ex: 15" required>
                        </div>
                        <div class="form-group">
                            <label for="A4"><i class="fas fa-hourglass-half" style="color: #999;"></i> A4. Qual sua carga horária semanal dedicada ao PNAE?</label>
                            <input type="number" name="A4" min="0" max="60" step="1" placeholder="Ex: 40" required>
                        </div>
                        <div class="form-group">
                            <label for="A5"><i class="fas fa-medal" style="color: #999;"></i> A5. Possui alguma formação complementar relevante? (ex: Pós-graduação, cursos)</label>
                            <input type="text" name="A5" placeholder="Ex: Pós-graduação em Gestão de UAN">
                        </div>
                    </div>

                    <!-- Seção B: Processos de Gestão e Desafios Operacionais -->
                    <?php
                    bloco_likert(
                        "B) Gestão do PNAE na Prática",
                        "Avalie o nível de dificuldade em sua rotina de trabalho. Isso nos ajudará a entender melhor os desafios operacionais que uma solução digital poderia resolver.",
                        [
                            "B1" => "O planejamento de cardápios e o cálculo nutricional são realizados de forma ágil e precisa.",
                            "B2" => "O monitoramento de estoque, evitando perdas e faltas de alimentos, é feito em tempo real.",
                            "B3" => "A comunicação com escolas, fornecedores e outros setores é eficiente e padronizada.",
                            "B4" => "A geração de relatórios para prestação de contas (FNDE, CAE) é um processo simples e automatizado.",
                            "B5" => "As informações sobre compras e contratos estão sempre atualizadas e integradas ao planejamento.",
                        ]
                    );
                    ?>

                    <!-- Seção C: Agricultura Familiar (AF) -->
                    <?php
                    bloco_likert(
                        "C) Compras da Agricultura Familiar",
                        "Gostaríamos de entender sua percepção sobre os processos de aquisição de alimentos da Agricultura Familiar (AF), que é um pilar do PNAE.",
                        [
                            "C1" => "A logística e a regularidade das entregas da AF são bem gerenciadas, sem grandes contratempos.",
                            "C2" => "É fácil monitorar e comprovar o cumprimento da meta de 30% de compras da AF com as ferramentas atuais.",
                            "C3" => "As informações sobre a oferta de produtos da AF e os preços são de fácil acesso para o planejamento dos cardápios.",
                        ]
                    );
                    ?>
                    <div class="form-section">
                        <h3><i class="fas fa-seedling" style="color: var(--color-success-dark);"></i> C4. Quais são as principais barreiras para a compra de produtos da Agricultura Familiar? (Marque todas que se aplicam)</h3>
                        <div class="checkbox-group">
                            <label><input type="checkbox" name="C4[]" value="Oferta/regularidade"><i class="fas fa-truck" style="color: #999;"></i> Oferta limitada ou falta de regularidade dos produtos.</label>
                            <label><input type="checkbox" name="C4[]" value="Preco"><i class="fas fa-dollar-sign" style="color: #999;"></i> Preço mais elevado em comparação com o mercado convencional.</label>
                            <label><input type="checkbox" name="C4[]" value="Logistica"><i class="fas fa-route" style="color: #999;"></i> Dificuldades de logística e distribuição dos produtos.</label>
                            <label><input type="checkbox" name="C4[]" value="Documentacao"><i class="fas fa-file-invoice" style="color: #999;"></i> Burocracia na documentação e nos contratos.</label>
                            <label><input type="checkbox" name="C4[]" value="Planejamento"><i class="fas fa-calendar-alt" style="color: #999;"></i> Dificuldade em conciliar o planejamento do cardápio com a safra.</label>
                            <label><input type="checkbox" name="C4[]" value="Comunicacao"><i class="fas fa-comment-dots" style="color: #999;"></i> Falhas de comunicação com as cooperativas e produtores.</label>
                            <label><input type="checkbox" name="C4[]" value="Outro"> <i class="fas fa-ellipsis-h" style="color: #999;"></i> Outra (especifique abaixo)</label>
                        </div>
                        <div class="other-option-input">
                            <input type="text" name="C4_outro" placeholder="Especifique outra barreira para as compras da AF...">
                        </div>
                    </div>

                    <!-- Seção D: Ferramentas de Trabalho e Tecnologia -->
                    <?php
                    bloco_likert(
                        "D) Ferramentas de Trabalho e Tecnologia",
                        "Esta seção busca entender quais ferramentas você utiliza e como a tecnologia pode ser uma aliada para aprimorar a gestão do PNAE.",
                        [
                            "D1" => "As ferramentas de trabalho atuais (planilhas, sistemas) são totalmente integradas e evitam retrabalho.",
                            "D2" => "Acredito que uma plataforma digital, com acesso por computador e celular, seria uma grande melhoria no meu dia a dia.",
                            "D3" => "Sinto que a equipe está pronta e tem o apoio da gestão para adotar uma nova ferramenta digital.",
                        ]
                    );
                    ?>
                    <div class="form-section">
                        <h3><i class="fas fa-tools" style="color: var(--color-primary);"></i> D4. Quais ferramentas você utiliza com mais frequência? (Marque todas que se aplicam)</h3>
                        <div class="checkbox-group">
                            <label><input type="checkbox" name="D4[]" value="Planilhas"><i class="fas fa-file-excel" style="color: #999;"></i> Planilhas (Excel, Google Sheets, etc.).</label>
                            <label><input type="checkbox" name="D4[]" value="Sistema municipal"><i class="fas fa-building" style="color: #999;"></i> Sistema de gestão municipal (financeiro, compras, etc.).</label>
                            <label><input type="checkbox" name="D4[]" value="SIGPNAE"><i class="fas fa-laptop" style="color: #999;"></i> SIGPNAE (Sistema de Gestão do PNAE).</label>
                            <label><input type="checkbox" name="D4[]" value="ePNAE"><i class="fas fa-mobile-alt" style="color: #999;"></i> ePNAE (Aplicativo de Controle Social).</label>
                            <label><input type="checkbox" name="D4[]" value="Outro"> <i class="fas fa-ellipsis-h" style="color: #999;"></i> Outra (especifique abaixo)</label>
                        </div>
                        <div class="other-option-input">
                            <input type="text" name="D4_outro" placeholder="Especifique outra ferramenta...">
                        </div>
                    </div>
                    
                    <!-- Nova Seção E: Gestão de Cardápios e Fichas Técnicas -->
                    <?php
                    bloco_likert(
                        "E) Gestão de Cardápios e Fichas Técnicas",
                        "Avalie sua percepção sobre as dificuldades atuais relacionadas à criação e gestão de cardápios, fichas técnicas e análise de custos. Isso nos ajudará a validar a necessidade de módulos específicos para essas tarefas.",
                        [
                            "E1" => "O registro e a gestão de fichas técnicas de preparo de forma digital me poupariam tempo e garantiriam a padronização das receitas.",
                            "E2" => "O cálculo de custos dos cardápios é um processo manual e complexo que poderia ser automatizado.",
                            "E3" => "A criação e o ajuste de cardápios com base em dados nutricionais por faixa etária são tarefas que poderiam ser mais eficientes com uma ferramenta digital.",
                            "E4" => "Um sistema de gestão de receitas e insumos me ajudaria a reduzir o desperdício de alimentos nas escolas."
                        ]
                    );
                    ?>

                    <!-- Nova Seção F: Logística e Controle de Estoque -->
                    <?php
                    bloco_likert(
                        "F) Logística e Controle de Estoque",
                        "Gostaríamos de entender como o controle de estoque, remanejamentos e a logística de distribuição impactam seu trabalho, e como uma plataforma poderia auxiliar nesses processos.",
                        [
                            "F1" => "O controle de estoque atual permite um registro preciso das entradas e saídas de alimentos (incluindo remanejamentos), evitando perdas.",
                            "F2" => "A comunicação com o almoxarifado (DAD) para remanejamento de insumos é eficiente e bem documentada.",
                            "F3" => "Um sistema que oferecesse alertas de estoque baixo ou de validade próxima seria muito útil para minha rotina.",
                            "F4" => "A logística de distribuição de alimentos entre o depósito central e as escolas é um processo transparente e fácil de ser acompanhado."
                        ]
                    );
                    ?>

                    <!-- Nova Seção G: Conformidade, Fiscalização e Nutrição Especial -->
                    <?php
                    bloco_likert(
                        "G) Conformidade, Fiscalização e Nutrição Especial",
                        "Avalie sua percepção sobre o cumprimento das normas e a gestão de casos de nutrição especial. Suas respostas ajudarão a fundamentar a proposta de módulos que atendam a essas necessidades.",
                        [
                            "G1" => "O registro e o acompanhamento de casos de alunos com nutrição especial (ex: dietas específicas, fornecimento de fórmulas) são um processo fácil de ser gerenciado.",
                            "G2" => "A aplicação e a documentação de checklists de fiscalização do CAE e testes de aceitabilidade são tarefas ágeis e eficientes.",
                            "G3" => "Tenho acesso fácil e rápido a relatórios para comprovar o cumprimento das normas nutricionais do PNAE.",
                            "G4" => "Um sistema digital ajudaria a garantir a conformidade com as leis de nutrição (ex: restrição de açúcar, sódio, gorduras)."
                        ]
                    );
                    ?>

                    <!-- Seção H: Observações e Sugestões Finais -->
                    <div class="form-section">
                        <h2><i class="fas fa-comment-dots"></i> H) Observações e Sugestões Finais</h2>
                        <p>Sua perspectiva é essencial para este estudo. Por favor, utilize este espaço para compartilhar opiniões, sugestões ou desafios que não foram totalmente abordados nas seções anteriores.</p>
                        <div class="form-group">
                            <label for="H1"><i class="fas fa-lightbulb" style="color: #999;"></i> H1. Que funcionalidade de uma plataforma digital você considera mais inovadora para o PNAE em Uberlândia?</label>
                            <textarea name="H1" rows="3" placeholder="Escreva suas sugestões aqui..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="H2"><i class="fas fa-users" style="color: #999;"></i> H2. Quais são os maiores desafios na gestão do PNAE que impactam diretamente o seu trabalho como nutricionista?</label>
                            <textarea name="H2" rows="3" placeholder="Escreva seus comentários aqui..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="H3"><i class="fas fa-handshake" style="color: #999;"></i> H3. Que tipo de funcionalidade poderia fortalecer a parceria entre o PNAE e as cooperativas de agricultores familiares?</label>
                            <textarea name="H3" rows="3" placeholder="Ex: Um painel de pedidos automatizado, um canal de comunicação direto..."></textarea>
                        </div>
                    </div>

                    <div class="submit-button-container">
                        <button type="submit" class="submit-button"><i class="fas fa-paper-plane"></i> Enviar Respostas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer, baseada no home.php -->
    <footer class="main-footer-bottom">
        <p>© <?php echo date("Y"); ?> TCC Maker - Trabalho de Conclusão de Curso em Nutrição.</p>
    </footer>

</body>
</html>
