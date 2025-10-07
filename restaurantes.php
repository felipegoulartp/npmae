<?php
// cardapio_auto/restaurantes.php

// --- Bloco Padronizado de Configuração de Sessão ---
$session_cookie_path = '/';
$session_name = "CARDAPIOSESSID"; // Mantenha o mesmo nome de sessão do site principal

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

// Configurações de erro
error_reporting(E_ALL);
ini_set('display_errors', 0); // EM PRODUÇÃO: Mantenha 0.
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error_restaurantes.log');

error_log("--- Acesso a restaurantes.php (Final vLogo/Cores/Nutri) --- | SID: " . session_id());

$page_title = "NutriGestor - Gestão Inteligente para Restaurantes e UANs";
$errors = [];
$username_input = '';
$success_message = '';

if (isset($_SESSION['success_message_alt'])) {
    $success_message = $_SESSION['success_message_alt'];
    unset($_SESSION['success_message_alt']);
}
if (isset($_SESSION['errors_alt'])) {
    $errors = $_SESSION['errors_alt'];
    unset($_SESSION['errors_alt']);
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Otimize a gestão do seu restaurante, lanchonete, padaria ou cozinha industrial com NutriGestor. Fichas técnicas, CMV, controle de estoque e cálculo nutricional para maior lucratividade.">
    <meta name="keywords" content="gestão de restaurantes, software para cozinhas industriais, ficha técnica restaurante, CMV, controle de estoque, engenharia de cardápio, cálculo nutricional, food service, UAN, gestão de UAN, custos UAN">
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest" onerror="this.onerror=null;this.href='/fallback-site.webmanifest';">
    <meta property="og:title" content="NutriGestor - Gestão Inteligente para Restaurantes e UANs">
    <meta property="og:description" content="Sua solução completa para otimização de custos e processos em restaurantes e UANs.">
    <meta property="og:image" content="https://nutripnae.com/images/og-image-nutrigestor.jpg"> <!-- Substitua pela URL da sua imagem -->
    <meta property="og:url" content="https://nutripnae.com/restaurantes.php">
    <meta property="og:type" content="website">

    <title><?php echo htmlspecialchars($page_title); ?></title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        :root {
            --color-primary: #2196F3; /* Azul vibrante (PNAE) */
            --color-primary-dark: #1976D2; /* Azul mais escuro (PNAE) */
            --color-primary-light: #BBDEFB; /* Azul mais claro (PNAE) */
            --color-accent-original: #FFC107; /* Amarelo dourado (PNAE) */
            --color-accent-original-dark: #FFA000; /* Amarelo mais escuro (PNAE) */

            --color-nutrigestor: #EA1D2C; /* Vermelho principal (NutriGestor) */
            --color-nutrigestor-dark: #B51522; /* Vermelho mais escuro (NutriGestor) */
            --color-nutrigestor-light: #FBE8E9; /* Vermelho mais claro (NutriGestor) */

            --color-nutridev: #8A2BE2; /* Roxo forte para NutriDEV */
            --color-nutridev-dark: #6A1B9A; /* Roxo mais escuro para NutriDEV */
            --color-nutridev-light: #D1C4E9; /* Roxo mais claro para NutriDEV */

            --color-text-dark: #333; /* Texto escuro padrão */
            --color-text-light: #f8f8f8; /* Texto claro para fundos escuros */
            --color-background-light: #f2f2f2; /* Fundo claro */
            --color-background-gray: #e0e0e0; /* Fundo cinza suave */
            --color-background-dark: #3f51b5; /* Fundo azul escuro */
            --color-error: #D32F2F; /* Vermelho para erros */
            --color-success: #388E3C; /* Verde para sucesso */

            --font-main: 'Roboto', sans-serif;
            --font-headings: 'Poppins', sans-serif;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --border-radius: 8px;
        }

        body {
            font-family: var(--font-main);
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            color: var(--color-text-dark);
            background-color: var(--color-background-light);
            line-height: 1.6;
        }

        *, *::before, *::after {
            box-sizing: inherit;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--font-headings);
            margin-top: 0;
            margin-bottom: 0.5em;
        }

        /* Títulos de seção principais (h2) */
        h2 {
            font-size: 2.2em;
            line-height: 1.3;
            color: #000; /* Cor preta para os títulos principais */
            position: relative;
            padding-bottom: 15px; /* Espaço para o detalhe dourado */
            margin-bottom: 25px; /* Espaço abaixo do título e do detalhe */
            text-align: center; /* Garantir centralização para o detalhe */
        }
        h2::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 80px; /* Largura do detalhe dourado */
            height: 4px; /* Altura do detalhe dourado */
            background-color: var(--color-nutrigestor); /* Cor Vermelha para NutriGestor */
            border-radius: 2px;
        }

        /* Estilo para outros títulos de seção (h3, h4) com detalhe dourado */
        .solutions-segment h3.section-subtitle,
        .features-grid-section h3.section-subtitle,
        .roi-calculator-section h3.section-subtitle,
        .contact-section h3.section-subtitle,
        .faq-section h3.section-subtitle {
            font-size: 1.8em; /* Tamanho ajustado para subtítulos de seção */
            line-height: 1.4;
            color: #000; /* Preto para todos os títulos de seção */
            position: relative;
            padding-bottom: 10px; /* Espaço para o detalhe dourado */
            margin-bottom: 20px; /* Espaço abaixo do título e do detalhe */
            text-align: center; /* Garantir centralização para o detalhe */
        }
        .solutions-segment h3.section-subtitle::after,
        .features-grid-section h3.section-subtitle::after,
        .roi-calculator-section h3.section-subtitle::after,
        .contact-section h3.section-subtitle::after,
        .faq-section h3.section-subtitle::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 60px; /* Largura menor para subtítulos */
            height: 3px; /* Altura menor para subtítulos */
            background-color: var(--color-nutrigestor); /* Cor Vermelha para NutriGestor */
            border-radius: 1.5px;
        }

        /* Títulos de blocos dentro das seções (h3, h4, h5) */
        .segment-card h3,
        .feature-item h3 {
            font-size: 1.8em;
            margin-bottom: 15px;
            color: #000; /* Cor preta para títulos de card/feature */
            text-align: center; /* Centralizar texto */
        }

        .solution-block-detailed .block-header h4 {
            font-size: 1.6em;
            margin: 0;
            color: #000; /* Cor preta para títulos de blocos de solução detalhados */
        }
        .solution-block-detailed h5 {
            font-size: 1.3em;
            color: #000; /* Cor preta para títulos de desafio/solução dentro dos blocos */
            margin-top: 25px;
            margin-bottom: 10px;
            padding-bottom: 5px;
        }


        h1 { font-size: 2.8em; line-height: 1.2; color: #fff; }
        h4 { font-size: 1.5em; }

        p {
            margin-bottom: 1em;
        }

        a {
            color: var(--color-nutrigestor); /* Links uses NutriGestor red */
            text-decoration: none;
            transition: color 0.3s ease;
        }

        a:hover {
            color: var(--color-nutrigestor-dark);
        }

        /* Utilities */
        .container {
            max-width: 1500px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .text-center { text-align: center; }
        .text-primary { color: var(--color-primary); } /* For PNAE blue */
        .text-nutrigestor { color: var(--color-nutrigestor); } /* For NutriGestor red */
        .bg-primary { background-color: var(--color-primary); }
        .bg-nutrigestor { background-color: var(--color-nutrigestor); }
        .bg-light-gray { background-color: var(--color-background-gray); }
        .section-padding { padding: 80px 0; }
        .section-padding-sm { padding: 40px 0; }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            font-size: 1em;
            font-weight: 600;
            border-radius: var(--border-radius);
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-primary { /* Primary button for PNAE */
            background: linear-gradient(135deg, var(--color-primary), var(--color-primary-dark));
            color: var(--color-text-light);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--color-primary-dark), #1565C0);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }

        .btn-nutrigestor { /* Specific button for NutriGestor */
            background: linear-gradient(135deg, var(--color-nutrigestor), var(--color-nutrigestor-dark));
            color: var(--color-text-light);
            border: none;
        }

        .btn-nutrigestor:hover {
            background: linear-gradient(135deg, var(--color-nutrigestor-dark), #9b101b);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }

        .btn-nutridev { /* Specific button for NutriDEV */
            background: linear-gradient(135deg, var(--color-nutridev), var(--color-nutridev-dark));
            color: var(--color-text-light);
            border: none;
        }
        .btn-nutridev:hover {
            background: linear-gradient(135deg, var(--color-nutridev-dark), #5A1775);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }

        .btn-outline { /* Outline button, uses NutriGestor red */
            background-color: transparent;
            color: var(--color-nutrigestor);
            border: 2px solid var(--color-nutrigestor);
        }

        .btn-outline:hover {
            background-color: var(--color-nutrigestor);
            color: var(--color-text-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        .btn-lg {
            padding: 15px 30px;
            font-size: 1.1em;
        }

        .alert {
            padding: 10px 20px;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            text-align: center;
            font-weight: 600;
        }

        .alert-error {
            background-color: #ffebee;
            color: var(--color-error);
            border: 1px solid var(--color-error);
        }

        .alert-success {
            background-color: #e8f5e9;
            color: var(--color-success);
            border: 1px solid var(--color-success);
        }

        /* Navbar */
        .navbar {
            background-color: #fff;
            padding: 15px 0;
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }

        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand-group {
            display: flex;
            align-items: center;
            margin-left: -25px;
            padding-left: 0;
            gap: 25px;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-family: var(--font-headings);
            font-size: 1.6em;
            font-weight: 700;
            white-space: nowrap;
        }

        .navbar-brand i {
            margin-right: 8px;
            font-size: 1.2em;
        }

        .navbar-brand.pnae { color: var(--color-primary-dark); }
        .navbar-brand.nutrigestor { color: var(--color-nutrigestor); }
        .navbar-brand.nutridev { color: var(--color-nutridev); }

        .navbar-toggler {
            display: none;
            background: none;
            border: none;
            font-size: 1.8em;
            cursor: pointer;
            color: var(--color-nutrigestor-dark); /* Toggler color */
        }

        .navbar-nav {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            align-items: center;
            gap: 8px;
        }

        .navbar-nav li a,
        .navbar-nav li .btn {
            font-family: var(--font-main);
            font-weight: 500;
            font-size: 0.85em;
            padding: 8px 15px;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
            text-transform: uppercase;
            text-decoration: none;
            white-space: nowrap;
        }

        .navbar-nav li a {
            color: var(--color-text-dark);
            background-color: transparent;
            border: 1px solid transparent;
        }

        .navbar-nav li a:hover {
            background-color: var(--color-nutrigestor-light); /* Light red background on hover */
            border-color: var(--color-nutrigestor); /* Red border on hover */
            color: var(--color-text-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .navbar-nav li #openLoginModalBtnRestaurant {
            background-color: transparent;
            color: var(--color-nutrigestor);
            border: 2px solid var(--color-nutrigestor);
            box-shadow: none;
        }
        .navbar-nav li #openLoginModalBtnRestaurant:hover {
            background-color: var(--color-nutrigestor);
            color: var(--color-text-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        .navbar-nav li .btn-nutrigestor {
            background: linear-gradient(135deg, var(--color-nutrigestor), var(--color-nutrigestor-dark));
            color: var(--color-text-light);
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .navbar-nav li .btn-nutrigestor:hover {
            background: linear-gradient(135deg, var(--color-nutrigestor-dark), #9b101b);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('images/cozinha.jpg') no-repeat center center/cover;
            color: var(--color-text-light);
            padding: 120px 0;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 500px;
        }

        .hero-content {
            max-width: 900px;
            padding: 0 20px;
        }

        .hero h1 {
            color: #fff;
            font-size: 3.8em;
            margin-bottom: 25px;
            line-height: 1.1;
        }

        .hero p {
            font-size: 1.5em;
            margin-bottom: 40px;
            opacity: 0.95;
            line-height: 1.6;
        }

        .hero .btn-group {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        /* Seção "Nossas Soluções por Segmento" */
        .solutions-segment {
            background-color: #fff;
            padding: 80px 0;
            text-align: center;
        }

        .solutions-segment .segment-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .segment-card {
            background-color: var(--color-background-light);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .segment-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 8px 12px rgba(0, 0, 0, 0.15);
        }

        .segment-card i {
            font-size: 3em;
            color: var(--color-primary); /* Default for PNAE card */
            margin-bottom: 20px;
        }
        .segment-card.nutrigestor-card i {
            color: var(--color-nutrigestor);
        }
        .segment-card.nutridev-card i {
            color: var(--color-nutridev);
        }

        .segment-card p {
            font-size: 1em;
            line-height: 1.6;
            margin-bottom: 25px;
            flex-grow: 1;
        }

        .segment-card .btn {
            margin-top: auto;
        }

        /* Consolidated Challenges and Solutions Section */
        .challenges-solutions-detailed {
            padding: 80px 0;
            background-color: var(--color-background-light);
            text-align: center;
        }

        .challenges-solutions-detailed .solution-blocks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 40px;
            margin-top: 50px;
            justify-content: center;
        }

        .solution-block-detailed {
            background-color: #fff;
            border-radius: var(--border-radius);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
            padding: 30px;
            text-align: left;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-top: 5px solid transparent; /* Colored border top */
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }
        .solution-block-detailed:hover {
            transform: translateY(-10px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.25);
        }

        .solution-block-detailed.pnae-section { border-top-color: var(--color-primary); }
        .solution-block-detailed.nutrigestor-section { border-top-color: var(--color-nutrigestor); }
        .solution-block-detailed.nutridev-section { border-top-color: var(--color-nutridev); }

        .solution-block-detailed .block-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .solution-block-detailed .block-header .icon-box {
            min-width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8em;
            flex-shrink: 0;
        }
        .solution-block-detailed.pnae-section .icon-box { background-color: var(--color-primary-light); color: var(--color-primary-dark); }
        .solution-block-detailed.nutrigestor-section .icon-box { background-color: var(--color-nutrigestor-light); color: var(--color-nutrigestor); }
        .solution-block-detailed.nutridev-section .icon-box { background-color: var(--color-nutridev-light); color: var(--color-nutridev); }

        .solution-block-detailed .block-image {
            width: 100%;
            height: 200px;
            background-color: var(--color-background-gray);
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            overflow: hidden;
        }
        .solution-block-detailed .block-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: var(--border-radius);
        }

        .solution-block-detailed ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .solution-block-detailed ul li {
            margin-bottom: 10px;
            position: relative;
            padding-left: 30px;
            font-size: 1em;
            color: #555;
        }

        .solution-block-detailed ul li strong {
            font-weight: bold;
        }

        .solution-block-detailed ul li:last-child {
            margin-bottom: 0;
        }

        .solution-block-detailed ul li i {
            position: absolute;
            left: 0;
            top: 3px;
            font-size: 1.1em;
        }

        /* Cores dos ícones de desafios */
        .solution-block-detailed ul li.challenge i { color: var(--color-accent-original-dark); } /* Laranja */
        /* Cores dos ícones de soluções por segmento */
        .solution-block-detailed.pnae-section ul li.solution i { color: var(--color-primary); }
        .solution-block-detailed.nutrigestor-section ul li.solution i { color: var(--color-nutrigestor); }
        .solution-block-detailed.nutridev-section ul li.solution i { color: var(--color-nutridev); }


        /* Calculadora de ROI e Benefícios */
        .roi-calculator-section {
            background: linear-gradient(135deg, #f8f8f8, #e0e0e0);
            padding: 80px 0;
            text-align: center;
        }

        .roi-container-wrapper {
            max-width: 1250px;
            margin: 0 auto;
            padding: 40px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            border-radius: var(--border-radius);
            background-color: #fff;
            display: grid;
            grid-template-columns: 2fr 3fr;
            grid-template-areas:
                "form table"
                "results results";
            gap: 30px;
        }

        .roi-calculator-section h2 {
            color: #000;
            margin-bottom: 20px;
        }

        .roi-calculator-section p {
            font-size: 1.1em;
            margin-bottom: 40px;
            opacity: 0.9;
            color: var(--color-text-dark);
        }

        .roi-form-container {
            grid-area: form;
            padding: 0;
            box-shadow: none;
            background-color: transparent;
            text-align: left;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
        }

        .roi-benefit-table-container {
            grid-area: table;
            padding: 0;
            box-shadow: none;
            background-color: transparent;
            text-align: left;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
        }

        .roi-benefit-table-container h3.section-subtitle {
            font-size: 1.6em; /* Slightly smaller than 1.8em */
            margin-bottom: 20px;
        }
        .roi-benefit-table-container h3.section-subtitle::after {
            width: 50px;
            height: 2px;
            background-color: var(--color-nutrigestor); /* Uses NutriGestor red */
        }


        .roi-calculator-section .form-group {
            margin-bottom: 20px;
        }

        .roi-calculator-section label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .roi-calculator-section input[type="text"],
        .roi-calculator-section input[type="email"],
        .roi-calculator-section input[type="tel"],
        .roi-calculator-section input[type="number"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: var(--border-radius);
            font-size: 1em;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .roi-calculator-section input[type="text"]:focus,
        .roi-calculator-section input[type="email"]:focus,
        .roi-calculator-section input[type="tel"]:focus,
        .roi-calculator-section input[type="number"]:focus {
            border-color: var(--color-nutrigestor);
            box-shadow: 0 0 0 3px rgba(234, 29, 44, 0.2);
            outline: none;
        }

        .roi-calculator-section input[type="checkbox"] {
            margin-right: 10px;
        }

        .roi-calculator-section .btn {
            width: 100%;
            margin-top: 20px;
        }

        .roi-results-container {
            grid-area: results;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 0;
            justify-content: space-between;
            align-items: stretch;
        }

        .roi-results, .roi-qualitative-results {
            flex: 1;
            background-color: #f7f7f7;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            color: var(--color-nutrigestor-dark);
            font-size: 1.2em;
            font-weight: 700;
            border: 2px solid var(--color-nutrigestor); /* Uses NutriGestor red */
            min-width: 250px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .roi-results h3, .roi-qualitative-results h3 {
            color: #000;
            margin-bottom: 15px;
        }

        .roi-results p {
            margin-bottom: 10px;
            text-align: center;
            font-weight: normal;
        }

        .roi-results p strong {
            color: var(--color-success);
            font-size: 1.3em;
            font-weight: 700;
        }
        
        .roi-qualitative-results ul {
            list-style: none;
            padding: 0;
            text-align: left;
            margin: 0;
        }

        .roi-qualitative-results ul li {
            margin-bottom: 5px;
            color: #555;
            position: relative;
            padding-left: 20px;
            font-weight: normal;
        }

        .roi-qualitative-results ul li::before {
            content: "\2022";
            color: var(--color-nutrigestor); /* Uses NutriGestor red */
            font-weight: bold;
            display: inline-block;
            width: 1em;
            margin-left: -1em;
        }


        /* Tabela de Benefícios Quantificáveis */
        .roi-benefit-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
            box-shadow: none;
            border-radius: var(--border-radius);
            overflow: hidden;
            background-color: #fff;
            margin-top: 0;
        }

        .roi-benefit-table th, .roi-benefit-table td {
            padding: 12px 18px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 0.9em;
        }

        .roi-benefit-table th {
            background: linear-gradient(to right, var(--color-nutrigestor), var(--color-nutrigestor-dark));
            color: var(--color-text-light); /* Changed to light text for better contrast on red background */
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .roi-benefit-table tbody tr:nth-child(even) {
            background-color: var(--color-nutrigestor-light); /* Light red for even rows */
        }

        .roi-benefit-table tbody tr:hover {
            background-color: var(--color-nutrigestor-light); /* Darker light red on hover */
            transform: scale(1.005);
            transition: all 0.2s ease-in-out;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 0;
        }

        .roi-benefit-table td {
            font-size: 0.95em;
            color: var(--color-text-dark);
        }

        .roi-benefit-table td strong {
            color: #000; /* Black */
        }
        .roi-benefit-table td:nth-child(2) {
            font-weight: 600;
            color: var(--color-nutrigestor-dark); /* Darker NutriGestor red */
        }
        .roi-benefit-table td:nth-child(3) {
            color: #555;
        }


        /* Features Section */
        .features-grid-section {
            padding: 80px 0 40px 0;
            text-align: center;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 50px;
        }

        .feature-item {
            background-color: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-top: 4px solid var(--color-nutrigestor); /* Always NutriGestor red for this page */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .feature-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .feature-item > i.fas {
            font-size: 3.5em;
            margin-bottom: 20px;
            display: block;
            text-align: center;
            color: var(--color-nutrigestor); /* Uses NutriGestor red */
        }

        .feature-item .feature-block-image {
            width: calc(100% + 60px);
            margin: 0 -30px 20px -30px;
            height: 180px;
            object-fit: cover;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .feature-item p {
            flex-grow: 1;
            margin-bottom: 15px;
        }

        .feature-item .detailed-info {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #eee;
            text-align: left;
            font-size: 0.95em;
            color: #666;
        }

        .feature-item .detailed-info ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .feature-item .detailed-info ul li {
            margin-bottom: 8px;
            position: relative;
            padding-left: 25px;
            font-size: 0.9em;
            color: #555;
        }

        .feature-item .detailed-info ul li strong {
            font-weight: bold;
        }

        .feature-item .detailed-info ul li:last-child {
            margin-bottom: 0;
        }

        .feature-item .detailed-info ul li i {
            position: absolute;
            left: 0;
            top: 3px;
            font-size: 0.9em;
            color: var(--color-success);
        }


        /* Testimonials */
        .testimonials-section {
            background-color: var(--color-nutrigestor); /* Uses NutriGestor red */
            color: var(--color-text-light);
            padding: 80px 0;
            text-align: center;
        }

        .testimonials-section h2 {
            color: #fff;
            margin-bottom: 50px;
        }
        .testimonials-section h2::after {
            background-color: var(--color-accent-original); /* Uses original accent color (yellow) */
        }


        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }

        .testimonial-item {
            background-color: #fff;
            color: var(--color-text-dark);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border: 1px solid #eee;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .testimonial-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .testimonial-item blockquote {
            font-size: 1.1em;
            line-height: 1.8;
            margin-bottom: 25px;
            font-style: italic;
            opacity: 0.95;
            color: var(--color-text-dark);
        }

        .testimonial-author {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 15px;
        }

        .testimonial-author img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
            border: 3px solid #ccc;
        }

        .author-info {
            text-align: center;
        }

        .author-info h4 {
            color: #000;
            margin: 0;
            font-size: 1.2em;
        }

        .author-info p {
            margin: 0;
            font-size: 0.9em;
            opacity: 0.8;
            color: #555;
        }

        /* Main CTA */
        .main-cta-section {
            background-color: var(--color-background-light);
            padding: 80px 0;
            text-align: center;
        }

        .main-cta-section h2 {
            color: #000;
            margin-bottom: 20px;
        }

        .main-cta-section p {
            font-size: 1.2em;
            max-width: 800px;
            margin: 0 auto 40px auto;
        }

        /* FAQ Section */
        .faq-section {
            padding: 80px 0;
            background-color: var(--color-background-gray);
            text-align: center;
        }

        .faq-section h2 {
            color: #000;
            margin-bottom: 40px;
        }

        .faq-container {
            max-width: 900px;
            margin: 0 auto;
        }

        .faq-item {
            background-color: #fff;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            box-shadow: var(--box-shadow);
            overflow: hidden;
            transition: box-shadow 0.3s ease;
        }
        .faq-item:hover {
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .faq-question {
            padding: 20px 25px;
            background-color: var(--color-nutrigestor-light); /* Light red for FAQ questions */
            color: var(--color-nutrigestor-dark); /* Darker red for text */
            font-weight: 600;
            font-size: 1.1em;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: background-color 0.3s ease, border-radius 0.3s ease;
        }

        .faq-question:hover {
            background-color: #f7d2d6; /* Slightly darker light red on hover */
        }

        .faq-question i {
            transition: transform 0.3s ease;
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-out, padding 0.5s ease-out;
            padding: 0 25px;
            font-size: 0.95em;
            line-height: 1.6;
        }

        .faq-answer.expanded {
            max-height: 600px;
            padding: 25px;
        }

        .faq-answer p {
            margin-bottom: 10px;
            color: #555;
        }
        .faq-answer ul {
            list-style: none;
            padding: 0;
            margin-top: 10px;
        }
        .faq-answer ul li {
            margin-bottom: 5px;
            position: relative;
            padding-left: 25px;
            color: #666;
        }
        .faq-answer ul li strong {
            font-weight: bold;
        }
        .faq-answer ul li i {
            position: absolute;
            left: 0;
            top: 4px;
            font-size: 0.9em;
            color: var(--color-nutrigestor); /* Uses NutriGestor red */
        }


        .faq-question.expanded {
            border-bottom: none;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .faq-question.expanded i {
            transform: rotate(180deg);
        }


        /* Contact Form */
        .contact-section {
            padding: 80px 0;
            background-color: #fff;
            text-align: center;
        }

        .contact-section h2 {
            color: #000;
            margin-bottom: 40px;
        }

        .contact-form-container {
            max-width: 700px;
            margin: 0 auto;
            background-color: var(--color-background-light);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            text-align: left;
        }

        .contact-form-container .form-group {
            margin-bottom: 20px;
        }

        .contact-form-container label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .contact-form-container input[type="text"],
        .contact-form-container input[type="email"],
        .contact-form-container input[type="tel"],
        .contact-form-container textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: var(--border-radius);
            font-size: 1em;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .contact-form-container input[type="text"]:focus,
        .contact-form-container input[type="email"]:focus,
        .contact-form-container input[type="tel"]:focus,
        .contact-form-container textarea:focus {
            border-color: var(--color-nutrigestor);
            box-shadow: 0 0 0 3px rgba(234, 29, 44, 0.2);
            outline: none;
        }

        .contact-form-container textarea {
            min-height: 120px;
            resize: vertical;
        }

        .contact-form-container .btn {
            width: 100%;
            margin-top: 10px;
        }

        /* Footer */
        .footer {
            background-color: var(--color-nutrigestor-dark); /* Darker NutriGestor red */
            color: var(--color-text-light);
            padding: 50px 0;
            text-align: center;
            font-size: 0.9em;
        }

        .footer .container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
        }

        .footer-social-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            gap: 20px;
        }

        .footer-social-links li a {
            color: var(--color-text-light);
            font-size: 1.8em;
            transition: color 0.3s ease, transform 0.3s ease;
        }

        .footer-social-links li a:hover {
            color: var(--color-accent-original); /* Uses original accent color (yellow) */
            transform: translateY(-3px);
        }

        .footer-nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .footer-nav-links li a {
            color: var(--color-text-light);
            font-weight: 400;
            transition: color 0.3s ease;
        }

        .footer-nav-links li a:hover {
            color: var(--color-accent-original);
        }

        .footer p {
            margin: 0;
            opacity: 0.9;
        }

        /* Modal Login */
        .login-modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .login-modal.active {
            display: flex;
            opacity: 1;
            visibility: visible;
        }

        .login-modal-content {
            background-color: #fefefe;
            margin: auto;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 450px;
            position: relative;
            transform: translateY(-20px);
            transition: transform 0.3s ease;
        }

        .login-modal.active .login-modal-content {
            transform: translateY(0);
        }

        .close-button {
            color: #aaa;
            position: absolute;
            top: 15px;
            right: 25px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-button:hover,
        .close-button:focus {
            color: #333;
            text-decoration: none;
        }

        .login-modal-content h2 {
            text-align: center;
            color: var(--color-nutrigestor-dark); /* Modal H2 uses NutriGestor red */
            margin-bottom: 25px;
        }

        .login-modal-content .form-group {
            margin-bottom: 15px;
        }

        .login-modal-content label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--color-text-dark);
        }

        .login-modal-content input[type="text"],
        .login-modal-content input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1em;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .login-modal-content input[type="text"]:focus,
        .login-modal-content input[type="password"]:focus {
            border-color: var(--color-nutrigestor);
            box-shadow: 0 0 0 3px rgba(234, 29, 44, 0.2);
            outline: none;
        }

        .login-modal-content .btn-nutrigestor {
            width: 100%;
            padding: 12px;
            font-size: 1.1em;
            margin-top: 20px;
        }

        .login-modal-content .login-options {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9em;
        }

        .login-modal-content .login-options a {
            margin: 0 10px;
            color: var(--color-nutrigestor);
        }

        /* Mensagens de erro/sucesso no modal */
        .modal-alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: var(--border-radius);
            text-align: center;
            font-weight: 500;
        }

        .modal-alert.error {
            background-color: var(--error-light);
            color: var(--error-dark);
            border: 1px solid var(--color-error);
        }

        .modal-alert.success {
            background-color: var(--success-light);
            color: var(--success-dark);
            border: 1px solid var(--color-success);
        }

        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .navbar-nav {
                flex-direction: column;
                position: absolute;
                width: 100%;
                left: 0;
                top: 70px;
                background-color: #fff;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                padding: 20px 0;
                display: none;
            }
            .navbar-nav.active {
                display: flex;
            }
            .navbar-toggler {
                display: block;
            }
            .navbar-nav li {
                width: 100%;
                text-align: center;
            }
            .navbar-nav li a,
            .navbar-nav li .btn {
                width: calc(100% - 40px);
                margin: 0 auto;
                padding: 12px 0;
                white-space: normal;
            }

            .hero h1 {
                font-size: 2.5em;
            }

            .hero p {
                font-size: 1.1em;
            }

            .solution-blocks-grid {
                grid-template-columns: 1fr;
            }

            .roi-container-wrapper {
                max-width: 95%;
                padding: 25px;
                grid-template-columns: 1fr;
                grid-template-areas:
                    "form"
                    "table"
                    "results";
            }

            .roi-form-container,
            .roi-benefit-table-container {
                min-width: unset;
                max-width: 100%;
            }

            .roi-results-container {
                flex-direction: column;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .testimonial-grid {
                grid-template-columns: 1fr;
            }

            .footer .container {
                flex-direction: column;
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            h1 { font-size: 2.2em; }
            h2 { font-size: 1.8em; }
            h3 { font-size: 1.5em; }

            .section-padding { padding: 60px 0; }
            .section-padding-sm { padding: 30px 0; }

            .hero {
                padding: 80px 0;
            }

            .roi-calculator-section .roi-benefit-table {
                display: block;
                width: 100%;
                border: 0;
            }

            .roi-calculator-section .roi-benefit-table thead {
                display: none;
            }

            .roi-calculator-section .roi-benefit-table tr {
                margin-bottom: 15px;
                display: block;
                border: 1px solid #e0e0e0;
                border-radius: var(--border-radius);
                box-shadow: var(--box-shadow);
                background-color: #fff;
            }

            .roi-calculator-section .roi-benefit-table td {
                display: block;
                text-align: right;
                border-bottom: 1px solid #eee;
                position: relative;
                padding-left: 50%;
                font-size: 1em;
            }

            .roi-calculator-section .roi-benefit-table td:last-child {
                border-bottom: 0;
            }

            .roi-calculator-section .roi-benefit-table td::before {
                content: attr(data-label);
                position: absolute;
                left: 10px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                text-align: left;
                font-weight: 700;
                color: var(--color-text-dark);
            }

            .contact-form-container {
                padding: 25px;
            }

            .login-modal-content {
                width: 95%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand-group">
                <a href="login.php" class="navbar-brand pnae">
                    <i class="fas fa-utensils"></i>NutriPNAE
                </a>
                <a href="#home" class="navbar-brand nutrigestor">
                    <i class="fas fa-concierge-bell"></i>NutriGestor
                </a>
                <a href="nutridev.php" class="navbar-brand nutridev">
                    <i class="fas fa-laptop-code"></i>NutriDEV
                </a>
            </div>
            <button class="navbar-toggler" id="navbar-toggler">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="navbar-nav" id="navbar-nav">
                <li><a href="#solutions-segment">Soluções</a></li>
                <li><a href="#features-section">Funcionalidades</a></li>
                <li><a href="#roi-calculator">ROI</a></li>
                <li><a href="#testimonials-section">Depoimentos</a></li>
                <li><a href="#faq-section">FAQ</a></li>
                <li><a href="#contact-section">Contato</a></li>
                <li><button class="btn btn-outline" id="openLoginModalBtnRestaurant">Entrar</button></li>
                <li><a href="register.php?tipo=restaurante" class="btn btn-nutrigestor">Criar Conta</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>GESTÃO EFICIENTE PARA<br>RESTAURANTES E COZINHAS INDUSTRIAIS</h1>
            <p>
                Eleve o nível da sua operação de food service com NutriGestor! Crie fichas técnicas detalhadas,
                calcule o Custo da Mercadoria Vendida (CMV) com precisão, controle seu estoque e otimize
                seus lucros com uma ferramenta completa e fácil de usar.
            </p>
            <div class="btn-group">
                <a href="register.php?tipo=restaurante" class="btn btn-nutrigestor btn-lg">Otimize sua Gestão Agora <i class="fas fa-chart-line" style="margin-left: 8px;"></i></a>
            </div>
        </div>
    </section>

    <!-- Seção "Nossas Soluções por Segmento" -->
    <section class="solutions-segment section-padding" id="solutions-segment">
        <div class="container">
            <h2 class="text-center">Soluções Inteligentes para Cada Desafio da Gestão Alimentar</h2>
            <p class="text-center">O NutriGestor oferece plataformas especializadas para a otimização de custos e processos em restaurantes, lanchonetes, padarias e UANs. Explore nossas soluções e eleve a eficiência da sua cozinha.</p>

            <div class="segment-cards">
                <div class="segment-card nutrigestor-card">
                    <i class="fas fa-concierge-bell"></i>
                    <h3>NutriGestor: Otimização para Restaurantes e UANs</h3>
                    <p>Ferramentas robustas para gerenciar o CMV, controlar estoque, otimizar compras, analisar DRE e padronizar receitas, elevando a eficiência e lucratividade de cozinhas comerciais e coletivas.</p>
                    <a href="#home" class="btn btn-nutrigestor">Saiba Mais sobre NutriGestor</a>
                </div>
                <div class="segment-card pnae-card">
                    <i class="fas fa-school"></i>
                    <h3>NutriPNAE: Excelência na Alimentação Escolar</h3>
                    <p>Foco total na conformidade com as resoluções do FNDE, planejamento de cardápios balanceados, controle de custos e facilitação da prestação de contas do Programa Nacional de Alimentação Escolar.</p>
                    <a href="login.php" class="btn btn-primary">Saiba Mais sobre NutriPNAE</a>
                </div>
                <div class="segment-card nutridev-card">
                    <i class="fas fa-laptop-code"></i>
                    <h3>NutriDEV: Autonomia Digital para Nutricionistas</h3>
                    <p>Capacitação e ferramentas para nutricionistas clínico/individual, esportivo ou especializado desenvolverem sua própria plataforma, com agendamentos, planos individualizados e muito mais.</p>
                    <a href="nutridev.php" class="btn btn-nutridev">Saiba Mais sobre NutriDEV</a>
                </div>
            </div>

            <h3 class="text-center section-subtitle" style="margin-top: 80px;">Desafios e Soluções para Restaurantes e UANs</h3>
            <div class="challenges-solutions-detailed">
                <div class="solution-blocks-grid">
                    <!-- NutriGestor Section (Primary for this page) -->
                    <div class="solution-block-detailed nutrigestor-section">
                        <div class="block-header">
                            <div class="icon-box"><i class="fas fa-concierge-bell"></i></div>
                            <h4>NutriGestor: Restaurantes & UANs</h4>
                        </div>
                        <div class="block-image">
                            <img src="images/solucoes_restaurantes.png" alt="Soluções para restaurantes" onerror="this.onerror=null;this.src='https://placehold.co/100%25x200/cccccc/555555?text=Restaurantes';">
                        </div>
                        <h5>Desafios Comuns:</h5>
                        <ul>
                            <li class="challenge"><i class="fas fa-exclamation-triangle"></i> <strong>CMV (Custo da Mercadoria Vendida) elevado</strong> e falta de controle preciso sobre os insumos e as compras.</li>
                            <li class="challenge"><i class="fas fa-exclamation-triangle"></i> <strong>Gestão ineficiente de estoque</strong>, resultando em desperdício de alimentos e perdas por vencimento.</li>
                            <li class="challenge"><i class="fas fa-exclamation-triangle"></i> <strong>Dificuldade na otimização do faturamento</strong> e na análise detalhada do DRE (Demonstrativo de Resultados).</li>
                            <li class="challenge"><i class="fas fa-exclamation-triangle"></i> Manter a <strong>eficiência operacional e a padronização das receitas</strong> em cozinhas comerciais e coletivas.</li>
                        </ul>
                        <h5>Nossas Soluções:</h5>
                        <ul>
                            <li class="solution"><i class="fas fa-check-circle"></i> <strong>Gestão de CMV Precisa:</strong> Monitoramento em tempo real, otimização de compras e relatórios financeiros detalhados.</li>
                            <li class="solution"><i class="fas fa-check-circle"></i> <strong>Inventário Automatizado e Validade:</strong> Redução de desperdícios, controle total do estoque e alertas de produtos próximos ao vencimento.</li>
                            <li class="solution"><i class="fas fa-check-circle"></i> <strong>Análise de Faturamento e DRE:</strong> Relatórios completos para decisões estratégicas que elevam a lucratividade do seu negócio.</li>
                            <li class="solution"><i class="fas fa-check-circle"></i> <strong>Padronização de Receitas e Processos:</strong> Garante a qualidade e a consistência das preparações, melhorando a eficiência operacional.</li>
                        </ul>
                    </div>

                    <!-- Link to PNAE Section -->
                    <div class="solution-block-detailed pnae-section">
                        <div class="block-header">
                            <div class="icon-box"><i class="fas fa-school"></i></div>
                            <h4>NutriPNAE: Alimentação Escolar</h4>
                        </div>
                        <div class="block-image">
                            <img src="images/solucoes_alimentacao_escolar.png" alt="Soluções para alimentação escolar" onerror="this.onerror=null;this.src='https://placehold.co/100%25x200/cccccc/555555?text=Alimentacao+Escolar';">
                        </div>
                        <p style="text-align: center; margin-top: 20px;">
                            Interessado em soluções para a gestão da alimentação escolar?
                            <br><a href="login.php#solutions-segment" class="text-primary" style="font-weight: 600;">Conheça o NutriPNAE aqui!</a>
                        </p>
                    </div>

                    <!-- Link to NutriDEV Section -->
                    <div class="solution-block-detailed nutridev-section">
                        <div class="block-header">
                            <div class="icon-box"><i class="fas fa-laptop-code"></i></div>
                            <h4>NutriDEV: Nutricionista Clínico/Individual</h4>
                        </div>
                        <div class="block-image">
                            <img src="images/solucoes_nutricionistas.png" alt="Soluções para nutricionistas" onerror="this.onerror=null;this.src='https://placehold.co/100%25x200/cccccc/555555?text=Nutricionistas';">
                        </div>
                        <p style="text-align: center; margin-top: 20px;">
                            Para nutricionistas que buscam autonomia e personalização digital.
                            <br><a href="nutridev.php" class="text-nutridev" style="font-weight: 600;">Saiba mais sobre o NutriDEV!</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-grid-section section-padding-sm" id="features-section">
        <div class="container">
            <h2 class="text-center">Funcionalidades Essenciais para Sua Gestão</h2>
            <p class="text-center">Conheça as principais ferramentas que o NutriGestor oferece para otimizar seu dia a dia.</p>
            <div class="features-grid">
                <!-- NutriGestor Features -->
                <div class="feature-item">
                    <i class="fas fa-receipt"></i>
                    <h3>Fichas Técnicas Padronizadas</h3>
                    <img src="images/funcionalidade_fichas_tecnicas.png" alt="Fichas técnicas padronizadas" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Ficha';">
                    <p>Crie fichas detalhadas com ingredientes, modo de preparo e informações nutricionais.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Cálculo de custo por porção.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Controle de rendimento e fator de correção.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Padronização de qualidade e porções.</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-dollar-sign"></i>
                    <h3>Controle de Custos Real (CMV)</h3>
                    <img src="images/funcionalidade_controle_custos.png" alt="Controle de custos real" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Custos';">
                    <p>Monitore despesas e otimize seu orçamento com precisão, incluindo o CMV.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Acompanhamento do Custo da Mercadoria Vendida (CMV).</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Análise de Despesas e Receitas (DRE).</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Comparativo de preços de fornecedores.</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-boxes"></i>
                    <h3>Gestão de Estoque Completa</h3>
                    <img src="images/funcionalidade_gestao_estoque.png" alt="Gestão de estoque completa" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Estoque';">
                    <p>Gerencie seus insumos com eficiência, evitando perdas e faltas.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Inventário automatizado e controle de validade.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Alertas de estoque mínimo e máximo.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Rastreabilidade de produtos.</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-bar"></i>
                    <h3>Análise Financeira Avançada</h3>
                    <img src="images/funcionalidade_analise_financeira.png" alt="Análise financeira avançada" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Financas';">
                    <p>Acompanhe o desempenho financeiro para decisões estratégicas que elevam a lucratividade.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Relatórios detalhados de faturamento e rentabilidade.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Projeção de gastos e lucros futuros.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Análise de KPIs financeiros.</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-balance-scale-right"></i>
                    <h3>Cálculo Nutricional Detalhado</h3>
                    <img src="images/funcionalidade_calculo_nutricional.png" alt="Cálculo nutricional detalhado" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Calculo';">
                    <p>Calcule valores nutricionais dos seus pratos automaticamente, ideal para menus saudáveis.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Cálculo de tabela nutricional completa por porção.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Análise de adequação de nutrientes.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Emissão de relatórios nutricionais.</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-file-export"></i>
                    <h3>Relatórios Gerenciais e de Conformidade</h3>
                    <img src="images/funcionalidade_relatorios_pnae.png" alt="Relatórios gerenciais e de conformidade" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Relatorios';">
                    <p>Gere relatórios completos para auditorias, prestação de contas e análise de desempenho.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Relatórios de custos e consumo por período.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Histórico de produção e vendas.</strong></li>
                            <li><i class="fas fa-check-circle"></i> <strong>Conformidade com normas sanitárias.</strong></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Calculadora de ROI -->
    <section class="roi-calculator-section section-padding" id="roi-calculator">
        <div class="container">
            <h2 class="text-center">Calcule o Potencial de Economia e Benefícios para Seu Restaurante!</h2>
            <p class="text-center">
                Descubra o impacto financeiro direto que as soluções NutriGestor podem trazer para a sua gestão.
                Nossa calculadora de ROI foi desenvolvida para oferecer uma estimativa clara e personalizada da economia e eficiência
                que você pode alcançar. Preencha os campos abaixo e visualize o poder da otimização em suas finanças!
            </p>

            <div class="roi-container-wrapper">
                <div class="roi-form-container">
                    <div class="form-group">
                        <label for="roi-name">Nome:</label>
                        <input type="text" id="roi-name" name="roi_name" placeholder="Seu nome completo" required>
                    </div>
                    <div class="form-group">
                        <label for="roi-phone">Telefone:</label>
                        <input type="tel" id="roi-phone" name="roi_phone" placeholder="(XX) XXXXX-XXXX" required>
                    </div>
                    <div class="form-group">
                        <label for="roi-email">E-mail:</label>
                        <input type="email" id="roi-email" name="roi_email" placeholder="seu.email@exemplo.com" required>
                    </div>
                    <div class="form-group">
                        <label for="roi-company">Empresa:</label>
                        <input type="text" id="roi-company" name="roi_company" placeholder="Nome do seu restaurante/UAN" required>
                    </div>
                    <div class="form-group">
                        <label for="roi-meals">Nº de refeições servidas por dia:</label>
                        <input type="number" id="roi-meals" name="roi_meals" placeholder="Ex: 500" required min="1">
                    </div>
                    <div class="form-group">
                        <label for="roi-price">Preço médio de cada refeição em R$:</label>
                        <input type="number" id="roi-price" name="roi_price" placeholder="Ex: 25.00" step="0.01" required min="0.01">
                    </div>
                    <div class="form-group">
                        <input type="checkbox" id="roi-privacy" name="roi_privacy" required>
                        <label for="roi-privacy">Li e concordo com os <a href="/politica-de-privacidade.php" target="_blank">Termos de Privacidade</a></label>
                    </div>
                    <button type="button" class="btn btn-nutrigestor btn-lg" id="calculate-roi-btn">Calcular Potencial de Economia</button>
                </div>

                <div class="roi-benefit-table-container">
                    <h3 class="text-center section-subtitle">Benefícios Quantificáveis do NutriGestor</h3>
                    <table class="roi-benefit-table">
                        <thead>
                            <tr>
                                <th>Área de Otimização</th>
                                <th>Impacto Estimado</th>
                                <th>Benefício com NutriGestor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td data-label="Área de Otimização"><strong>Redução de Custos de Insumos</strong></td>
                                <td data-label="Impacto Estimado">Até 2.0% de economia</td>
                                <td data-label="Benefício com NutriGestor">Fichas técnicas precisas, engenharia de cardápio, otimização de compras.</td>
                            </tr>
                            <tr>
                                <td data-label="Área de Otimização"><strong>Otimização de Despesas de Compras</strong></td>
                                <td data-label="Impacto Estimado">Até 2.0% de economia</td>
                                <td data-label="Benefício com NutriGestor">Cotação e registro de preços de fornecedores, demandas de compra inteligentes.</td>
                            </tr>
                            <tr>
                                <td data-label="Área de Otimização"><strong>Melhora nos Níveis de Estoque</strong></td>
                                <td data-label="Impacto Estimado">Até 1.5% de economia</td>
                                <td data-label="Benefício com NutriGestor">Controle de porcionamento, gestão de validade, inventário automatizado.</td>
                            </tr>
                            <tr>
                                <td data-label="Área de Otimização"><strong>Aumento de Eficiência Operacional</strong></td>
                                <td data-label="Impacto Estimado">Até 1.5% de ganho</td>
                                <td data-label="Benefício com NutriGestor">Gestão de CMV e DRE mais clara, otimização de processos que liberam tempo.</td>
                            </tr>
                            <tr>
                                <td data-label="Área de Otimização"><strong>Otimização do Faturamento</strong></td>
                                <td data-label="Impacto Estimado">Infinitas possibilidades</td>
                                <td data-label="Benefício com NutriGestor">Precificação estratégica baseada em dados, identificação de pratos mais rentáveis.</td>
                            </tr>
                            <tr>
                                <td data-label="Área de Otimização"><strong>Economia Média Mensal Total</strong></td>
                                <td data-label="Impacto Estimado">Até 7% de economia</td>
                                <td data-label="Benefício com NutriGestor">Otimização integrada em todas as etapas da gestão alimentar, gerando resultados financeiros.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="roi-results-container" style="display:none;">
                    <div class="roi-results">
                        <h3>Seu Potencial de Economia Estimado:</h3>
                        <p>Economia Mensal Estimada: <br><strong>R$ <span id="monthly-savings">0,00</span></strong></p>
                        <p>Economia Anual Estimada: <br><strong>R$ <span id="annual-savings">0,00</span></strong></p>
                        <p style="font-size: 0.9em; font-weight: 400; margin-top: 10px; margin-bottom: 0;">*Estas são estimativas. Os resultados reais podem variar.</p>
                    </div>
                    <div class="roi-qualitative-results">
                        <h3>Benefícios Qualitativos:</h3>
                        <ul>
                            <li>Aumento da <strong>eficiência operacional</strong>.</li>
                            <li>Melhora na <strong>tomada de decisões</strong> com dados claros.</li>
                            <li>Redução de <strong>desperdícios</strong> e perdas.</li>
                            <li>Mais tempo para foco em <strong>ações estratégicas</strong>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section section-padding" id="testimonials-section">
        <div class="container">
            <h2 class="text-center">O que Dizem Nossos Clientes de Restaurantes e UANs</h2>
            <div class="testimonial-grid">
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_carlos_silva.png" alt="Gerente de Restaurante Carlos Silva" onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Carlos';">
                        <div class="author-info">
                            <h4>Carlos Silva</h4>
                            <p>Gerente de Restaurante</p>
                        </div>
                    </div>
                    <blockquote>"Com o NutriGestor, conseguimos reduzir significativamente nosso CMV e otimizar nosso estoque. A plataforma é intuitiva e o suporte é excelente. Essencial para qualquer restaurante que busca eficiência!"</blockquote>
                </div>
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_joao_pereira.png" alt="Proprietário de Restaurante João Pereira" onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Joao';">
                        <div class="author-info">
                            <h4>João Pereira</h4>
                            <p>Proprietário de Restaurante</p>
                        </div>
                    </div>
                    <blockquote>"Impressionado com a capacidade do NutriGestor em me fornecer dados precisos sobre o CMV. Agora consigo tomar decisões muito mais assertivas para o meu negócio."</blockquote>
                </div>
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_amanda_chef.png" alt="Chef de Cozinha Amanda K." onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Chef';">
                        <div class="author-info">
                            <h4>Chef Amanda K.</h4>
                            <p>Chef de Cozinha</p>
                        </div>
                    </div>
                    <blockquote>"O NutriGestor organizou minha cozinha! As fichas técnicas são fáceis de criar e o controle de CMV me ajudou a aumentar a lucratividade."</blockquote>
                </div>
                 <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_felipe_gerente.png" alt="Gerente de Food Service Felipe Goulart" onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Felipe';">
                        <div class="author-info">
                            <h4>Felipe Goulart</h4>
                            <p>Gerente de Food Service</p>
                        </div>
                    </div>
                    <blockquote>"Indispensável para a nossa cozinha industrial. O controle de estoque e o planejamento de produção ficaram muito mais eficientes com a plataforma."</blockquote>
                </div>
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_barbara_proprietaria.png" alt="Proprietária, Bistrô Delícia Bárbara F." onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Barbara';">
                        <div class="author-info">
                            <h4>Bárbara F.</h4>
                            <p>Proprietária, Bistrô Delícia</p>
                        </div>
                    </div>
                    <blockquote>"Ótima ferramenta que me ajuda a entender e planejar os custos do meu bistrô. A precificação ficou muito mais assertiva! Recomendo."</blockquote>
                </div>
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_nutri_coletiva.png" alt="Nutricionista de Cozinha Coletiva" onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Nutri';">
                        <div class="author-info">
                            <h4>Patrícia S.</h4>
                            <p>Nutricionista UAN</p>
                        </div>
                    </div>
                    <blockquote>"Para a gestão de UAN, o NutriGestor é perfeito. Consigo controlar tudo, desde a entrada de mercadorias até o cálculo nutricional das dietas. Ganhamos muito em tempo e precisão."</blockquote>
                </div>
            </div>
        </div>
    </section>

    <!-- Main CTA Section -->
    <section class="main-cta-section section-padding">
        <div class="container">
            <h2 class="text-center">Pronto para Otimizar a Gestão do Seu Restaurante ou UAN?</h2>
            <p>
                Não deixe que a complexidade da gestão alimentar e a burocracia atrapalhem seu potencial.
                A plataforma NutriGestor é a chave para transformar sua rotina,
                controlar custos, otimizar processos e impulsionar seus resultados.
                Dê o próximo passo em direção à eficiência e lucratividade.
            </p>
            <a href="register.php?tipo=restaurante" class="btn btn-nutrigestor btn-lg">Comece a Usar Agora</a>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section section-padding" id="faq-section">
        <div class="container">
            <h2 class="text-center">Perguntas Frequentes sobre NutriGestor para Restaurantes e UANs</h2>
            <div class="faq-container">
                 <div class="faq-item">
                    <div class="faq-question">
                        O que é uma UAN e como o NutriGestor pode ajudar? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p style="margin-top: 20px;">UAN significa Unidade de Alimentação e Nutrição. São locais que produzem e distribuem refeições em larga escala, como refeitórios de empresas, hospitais, escolas (fora do contexto PNAE), e cozinhas industriais.</p>
                        <p>O NutriGestor é fundamental para UANs pois oferece:</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Controle rigoroso de custos:</strong> Ideal para otimizar o orçamento em grandes volumes de refeições.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Gestão de estoque apurada:</strong> Minimiza desperdícios e garante a disponibilidade de insumos.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Padronização de processos:</strong> Assegura a consistência e qualidade das refeições produzidas em larga escala.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Cálculo nutricional preciso:</strong> Essencial para atender demandas específicas de dietas e conformidade com normas de saúde.</li>
                        </ul>
                        <p>Com o NutriGestor, a gestão de UANs se torna mais eficiente, segura e rentável.</p>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Como o NutriGestor ajuda a controlar o CMV do meu restaurante? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>O NutriGestor oferece um controle preciso do CMV (Custo da Mercadoria Vendida) através de várias funcionalidades integradas:</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Fichas Técnicas Detalhadas:</strong> Cada ingrediente e sua quantidade exata são registrados, permitindo calcular o custo de cada porção de forma precisa.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Atualização de Preços de Insumos:</strong> Permite registrar e atualizar constantemente os preços de compra dos seus ingredientes.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Controle de Estoque:</strong> O sistema abate automaticamente os insumos do estoque conforme as vendas, fornecendo um CMV real e atualizado.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Relatórios de Custo:</strong> Geração de relatórios que mostram o CMV por prato, por categoria e total, permitindo identificar gargalos e oportunidades de otimização.</li>
                        </ul>
                        <p>Com esses dados, você pode tomar decisões estratégicas para ajustar preços, negociar melhor com fornecedores e otimizar suas receitas.</p>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        O NutriGestor se integra com sistemas de PDV (Ponto de Venda)? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Sim, o NutriGestor é desenvolvido com a flexibilidade de integração em mente. Embora a plataforma seja completa e autônoma, compreendemos a importância da interoperabilidade no ecossistema de restaurantes e UANs.</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>APIs robustas:</strong> Oferecemos Interfaces de Programação de Aplicativos (APIs) que permitem a integração com sistemas de PDV (Ponto de Venda) e outros softwares de gestão.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Troca de dados:</strong> Facilita a sincronização de informações de vendas, estoque e CMV entre o NutriGestor e seu PDV, garantindo que você tenha uma visão unificada da sua operação.</li>
                        </ul>
                        <p>Se você tem um sistema de PDV específico e deseja verificar a compatibilidade, entre em contato com nossa equipe de suporte. Estamos prontos para analisar suas necessidades e encontrar a melhor solução de integração.</p>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Posso gerenciar múltiplos restaurantes ou filiais com o NutriGestor? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Sim, o NutriGestor é ideal para redes de restaurantes, franquias e UANs com múltiplas unidades!</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Visão Consolidada:</strong> Gerencie todas as suas unidades a partir de uma única interface, com dashboards e relatórios consolidados.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Controle Individual:</strong> Mantenha o controle individualizado de estoque, CMV e desempenho para cada unidade, permitindo análises comparativas.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Padronização Centralizada:</strong> Crie e distribua fichas técnicas e padrões de cardápio para todas as unidades, garantindo a consistência da marca.</li>
                        </ul>
                        <p>Com o NutriGestor, a gestão centralizada de múltiplas operações se torna simples e eficiente, otimizando a tomada de decisões em toda a sua rede.</p>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Existe suporte para o treinamento da minha equipe? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Sim, o NutriGestor se preocupa com a capacitação da sua equipe para que você aproveite ao máximo todas as funcionalidades da plataforma!</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Materiais de Treinamento:</strong> Oferecemos guias, tutoriais em vídeo e documentação detalhada para uso da plataforma.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Webinars e Workshops:</strong> Realizamos sessões de treinamento online e presenciais (sob demanda) para sua equipe.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Suporte Dedicado:</strong> Nossa equipe de suporte está disponível para auxiliar com dúvidas e garantir uma transição suave para a plataforma.</li>
                        </ul>
                        <p>Nosso objetivo é garantir que sua equipe utilize o NutriGestor de forma eficiente, otimizando os resultados do seu negócio.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Form Section -->
    <section class="contact-section section-padding" id="contact-section">
        <div class="container">
            <h2 class="text-center">Fale Conosco</h2>
            <p class="text-center">
                Tem alguma dúvida específica, precisa de uma demonstração detalhada das funcionalidades
                ou quer explorar como as soluções NutriGestor podem se adaptar às suas necessidades únicas?
                Entre em contato conosco! Nossa equipe especializada está pronta para atendê-lo e
                ajudá-lo a encontrar a melhor forma de otimizar a gestão do seu restaurante ou UAN.
            </p>

            <div class="contact-form-container">
                <?php if (!empty($contact_form_success_message)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($contact_form_success_message); ?></div>
                <?php endif; ?>
                <?php if (!empty($contact_form_error_message)): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($contact_form_error_message); ?></div>
                <?php endif; ?>
                <form action="login.php" method="POST"> <!-- Action points to login.php for contact form processing -->
                    <input type="hidden" name="submit_contact_form" value="1">
                    <div class="form-group">
                        <label for="contact_name">Nome:</label>
                        <input type="text" id="contact_name" name="contact_name" value="<?php echo isset($_POST['contact_name']) ? htmlspecialchars($_POST['contact_name']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="contact_email">E-mail:</label>
                        <input type="email" id="contact_email" name="contact_email" value="<?php echo isset($_POST['contact_email']) ? htmlspecialchars($_POST['contact_email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="contact_phone">Telefone (opcional):</label>
                        <input type="tel" id="contact_phone" name="contact_phone" value="<?php echo isset($_POST['contact_phone']) ? htmlspecialchars($_POST['contact_phone']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="contact_message">Mensagem:</label>
                        <textarea id="contact_message" name="contact_message" required><?php echo isset($_POST['contact_message']) ? htmlspecialchars($_POST['contact_message']) : ''; ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-nutrigestor">Enviar Mensagem</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-social-links">
                <li><a href="#"><i class="fab fa-facebook-f"></i></a></li>
                <li><a href="#"><i class="fab fa-instagram"></i></a></li>
                <li><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
            </div>
            <ul class="footer-nav-links">
                <li><a href="#">Política de Privacidade</a></li>
                <li><a href="#">Termos de Uso</a></li>
                <li><a href="#">Trabalhe Conosco</a></li>
            </ul>
            <p>&copy; <?php echo date("Y"); ?> NutriGestor. Todos os direitos reservados.</p>
        </div>
    </footer>

    <!-- Modal de Login -->
    <div id="loginModalRestaurant" class="login-modal">
        <div class="login-modal-content">
            <span class="close-button" id="closeLoginModalRestaurantBtn">&times;</span>
            <h2>Acessar Sua Conta</h2>
            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="modal-alert error"><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (isset($success_message) && !empty($success_message)): ?>
                <div class="modal-alert success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <form action="login.php?from=restaurantes" method="POST">
                <div class="form-group">
                    <label for="modal_username_rest">Usuário:</label>
                    <input type="text" id="modal_username_rest" name="username" value="<?php echo htmlspecialchars($username_input); ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="modal_password_rest">Senha:</label>
                    <input type="password" id="modal_password_rest" name="password" required>
                </div>
                <button type="submit" class="btn btn-nutrigestor">Entrar</button>
            </form>
            <div class="login-options">
                <a href="#">Esqueceu a senha?</a>
                <span>|</span>
                <a href="register.php?tipo=restaurante">Criar uma conta</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Navbar Toggler for Mobile
            const navbarToggler = document.getElementById('navbar-toggler');
            const navbarNav = document.getElementById('navbar-nav');

            if (navbarToggler) {
                navbarToggler.addEventListener('click', function() {
                    navbarNav.classList.toggle('active');
                });
            }

            // FAQ Section Functionality
            const faqQuestions = document.querySelectorAll('.faq-question');
            faqQuestions.forEach(question => {
                question.addEventListener('click', () => {
                    const answer = question.nextElementSibling;
                    question.classList.toggle('expanded');
                    answer.classList.toggle('expanded');
                });
            });

            // Modal Login Functionality
            const loginModalRestaurant = document.getElementById('loginModalRestaurant');
            const openLoginModalBtnRestaurant = document.getElementById('openLoginModalBtnRestaurant');
            const closeLoginModalBtnRestaurant = document.getElementById('closeLoginModalRestaurantBtn');
            const modalUsernameFieldRest = document.getElementById('modal_username_rest');

            function openModalRestaurant() {
                if (loginModalRestaurant) {
                    loginModalRestaurant.classList.add('active');
                    if (modalUsernameFieldRest) {
                        modalUsernameFieldRest.focus();
                    }
                }
            }

            function closeModalRestaurant() {
                if (loginModalRestaurant) {
                    loginModalRestaurant.classList.remove('active');
                }
            }

            if (openLoginModalBtnRestaurant) openLoginModalBtnRestaurant.addEventListener('click', openModalRestaurant);
            if (closeLoginModalBtnRestaurant) closeLoginModalBtnRestaurant.addEventListener('click', closeModalRestaurant);

            if (loginModalRestaurant) {
                loginModalRestaurant.addEventListener('click', function(event) {
                    if (event.target === loginModalRestaurant) {
                        closeModalRestaurant();
                    }
                });
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === "Escape" && loginModalRestaurant && loginModalRestaurant.classList.contains('active')) {
                    closeModalRestaurant();
                }
            });

            // Open modal if there are login errors on POST request (from PHP logic)
            <?php if(!empty($errors) && (($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['from']) && $_GET['from'] === 'restaurantes') || isset($_GET['login_attempt'])) ): ?>
            openModalRestaurant();
            <?php endif; ?>

            // Smooth Scroll for Navbar Links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    let href = this.getAttribute('href');
                    if (href === '#' || href.startsWith('tel:') || href.startsWith('mailto:')) return;

                    try {
                        const targetElement = document.querySelector(href);
                        if (targetElement) {
                            e.preventDefault();
                            let offsetValue = document.querySelector('.navbar').offsetHeight + 10;
                            if (href === '#home') offsetValue = 0;
                            window.scrollTo({
                                top: targetElement.offsetTop - offsetValue,
                                behavior: 'smooth'
                            });
                        }
                    } catch (error) {
                        console.warn("Smooth scroll target not found:", href);
                    }
                });
            });

            // ROI Calculator Logic
            const calculateRoiBtn = document.getElementById('calculate-roi-btn');
            const roiMealsInput = document.getElementById('roi-meals');
            const roiPriceInput = document.getElementById('roi-price');
            const roiPrivacyCheckbox = document.getElementById('roi-privacy');
            const roiResultsContainer = document.querySelector('.roi-results-container');
            const monthlySavingsSpan = document.getElementById('monthly-savings');
            const annualSavingsSpan = document.getElementById('annual-savings');

            if (calculateRoiBtn) {
                calculateRoiBtn.addEventListener('click', function() {
                    const meals = parseFloat(roiMealsInput.value);
                    const price = parseFloat(roiPriceInput.value);
                    const privacyChecked = roiPrivacyCheckbox.checked;

                    if (isNaN(meals) || meals <= 0) {
                        alert("Por favor, insira um número válido de refeições servidas por dia.");
                        return;
                    }
                    if (isNaN(price) || price <= 0) {
                        alert("Por favor, insira um preço médio válido por refeição.");
                        return;
                    }
                    if (!privacyChecked) {
                        alert("Você deve aceitar os Termos de Privacidade para calcular o ROI.");
                        return;
                    }

                    const costPerMonth = (meals * price) * 30;
                    const savingsPercentage = 0.07; // 7% average saving
                    const monthlySavings = costPerMonth * savingsPercentage;
                    const annualSavings = monthlySavings * 12;

                    monthlySavingsSpan.textContent = monthlySavings.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    annualSavingsSpan.textContent = annualSavings.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                    roiResultsContainer.style.display = 'flex';
                });
            }

            // Fallback para site.webmanifest para evitar erro 404 no console
            const linkManifest = document.querySelector('link[rel="manifest"]');
            if (linkManifest && linkManifest.href.includes('/fallback-site.webmanifest')) {
                // Se já estiver usando o fallback, não faça nada
            } else if (linkManifest) {
                linkManifest.addEventListener('error', function() {
                    console.warn("site.webmanifest not found. Using fallback manifest.");
                    this.href = 'data:application/json;base64,eyJpY29ucyI6IFt7InNyYyI6ICJodHRwczovL3BsYWNlaG9sZC5jby8xOTJ4MTkyLzAwMDAwMC9GRkZGRkY%2FdGV4dD1BcHBLb24iLCJzaXplcyI6ICIxOTJ4MTkyIiwidHlwZSI6ICJpbWFnZS9wbmciLCJwdXJwb3NlcyI6ICJhbnlttmFza2FibGUifV0sIm5hbWUiOiAiRmFsbGJhY2sgQXBwIiwic2hvcnRfbmFtZSI6ICJBcHBLb24iLCJzdGFydF91cmwiOiAiLi8iLCJkaXNwbGF5IjogInN0YW5kbG9uZSIsImJhY2tncm91bmRfY29sb3IiOiAiI2ZmZmZmZiIsInRoZW1lX2NvbG9yIjogIiMwMDAwMDAifX0%3D'; // Minimal Base64 encoded manifest
                });
            }

            console.log("Página Restaurantes (final). Session ID: <?php echo htmlspecialchars(session_id());?>");
        });
    </script>
</body>
</html>
