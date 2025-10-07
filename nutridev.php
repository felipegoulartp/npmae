<?php
// cardapio_auto/nutridev.php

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
ini_set('error_log', __DIR__ . '/php_error_nutridev.log');

error_log("--- Acesso a nutridev.php --- | SID: " . session_id());

$page_title = "NutriDEV - Capacitação Digital para Nutricionistas";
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
    <meta name="description" content="NutriDEV: Capacitação gratuita para nutricionistas criarem plataformas e sites do zero, usando IA e ferramentas sem código. Desenvolva sua presença digital e renda extra!">
    <meta name="keywords" content="NutriDEV, nutricionista, desenvolvimento web, sites para nutricionistas, plataformas para nutricionistas, IA para desenvolvedores, inteligência artificial, sem código, no-code, web design, renda extra nutricionista, capacitação digital gratuita, hospedagem gratuita, ferramentas online para nutricionistas">
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest" onerror="this.onerror=null;this.href='/fallback-site.webmanifest';">
    <meta property="og:title" content="NutriDEV - Capacitação Digital para Nutricionistas">
    <meta property="og:description" content="Aprenda a construir sua presença digital do zero, sem programação e com o apoio de Inteligências Artificiais.">
    <meta property="og:image" content="https://nutripnae.com/images/og-image-nutridev.jpg"> <!-- Substitua pela URL da sua imagem -->
    <meta property="og:url" content="https://nutripnae.com/nutridev.php">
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
            color: #000;
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 25px;
            text-align: center;
        }
        h2::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--color-nutridev); /* NutriDEV color for main titles */
            border-radius: 2px;
        }

        /* Estilo para outros títulos de seção (h3, h4) com detalhe */
        .solutions-segment h3.section-subtitle,
        .features-grid-section h3.section-subtitle,
        .testimonials-section h3.section-subtitle,
        .contact-section h3.section-subtitle,
        .faq-section h3.section-subtitle {
            font-size: 1.8em;
            line-height: 1.4;
            color: #000;
            position: relative;
            padding-bottom: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .solutions-segment h3.section-subtitle::after,
        .features-grid-section h3.section-subtitle::after,
        .testimonials-section h3.section-subtitle::after,
        .contact-section h3.section-subtitle::after,
        .faq-section h3.section-subtitle::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--color-nutridev); /* NutriDEV color */
            border-radius: 1.5px;
        }

        /* Títulos de blocos dentro das seções (h3, h4, h5) */
        .segment-card h3,
        .feature-item h3 {
            font-size: 1.8em;
            margin-bottom: 15px;
            color: #000;
            text-align: center;
        }

        h1 { font-size: 2.8em; line-height: 1.2; color: #fff; }
        h4 { font-size: 1.5em; }

        p {
            margin-bottom: 1em;
        }

        a {
            color: var(--color-nutridev);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        a:hover {
            color: var(--color-nutridev-dark);
        }

        /* Utilities */
        .container {
            max-width: 1500px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .text-center { text-align: center; }
        .text-primary { color: var(--color-primary); }
        .text-nutrigestor { color: var(--color-nutrigestor); }
        .text-nutridev { color: var(--color-nutridev); }
        .bg-primary { background-color: var(--color-primary); }
        .bg-nutrigestor { background-color: var(--color-nutrigestor); }
        .bg-nutridev { background-color: var(--color-nutridev); }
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

        .btn-outline { /* Outline button, uses NutriDEV color */
            background-color: transparent;
            color: var(--color-nutridev);
            border: 2px solid var(--color-nutridev);
        }

        .btn-outline:hover {
            background-color: var(--color-nutridev);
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
            /* Adjust the gap between logos */
            gap: 20px; /* Reduced gap for better fit */
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-family: var(--font-headings);
            font-size: 1.6em;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Specific logo styles for images */
        .navbar-brand-image {
            height: 30px; /* Adjust height as needed */
            width: auto; /* Maintain aspect ratio */
            margin-right: 5px; /* Space between logo and text, if any */
        }

        .navbar-brand i {
            margin-right: 8px;
            font-size: 1.2em;
        }

        .navbar-brand.pnae { color: var(--color-primary); }
        .navbar-brand.nutrigestor { color: var(--color-nutrigestor); }
        .navbar-brand.nutridev { color: var(--color-nutridev); }

        .navbar-toggler {
            display: none;
            background: none;
            border: none;
            font-size: 1.8em;
            cursor: pointer;
            color: var(--color-nutridev-dark); /* Toggler color */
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
            background-color: var(--color-nutridev-light); /* Light NutriDEV background on hover */
            border-color: var(--color-nutridev); /* NutriDEV border on hover */
            color: var(--color-text-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .navbar-nav li #openLoginModalBtnNutriDEV {
            background-color: transparent;
            color: var(--color-nutridev);
            border: 2px solid var(--color-nutridev);
            box-shadow: none;
        }
        .navbar-nav li #openLoginModalBtnNutriDEV:hover {
            background-color: var(--color-nutridev);
            color: var(--color-text-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        .navbar-nav li .btn-nutridev {
            background: linear-gradient(135deg, var(--color-nutridev), var(--color-nutridev-dark));
            color: var(--color-text-light);
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .navbar-nav li .btn-nutridev:hover {
            background: linear-gradient(135deg, var(--color-nutridev-dark), #5A1775);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }


        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('images/hero_nutridev.jpg') no-repeat center center/cover;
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

        /* Seção "Nossas Soluções" (Ajustado para foco único) */
        .solutions-segment {
            background-color: #fff;
            padding: 80px 0;
            text-align: center;
        }

        .solutions-segment .content-wrapper {
            max-width: 900px;
            margin: 0 auto;
        }

        /* Call to Action Section */
        .cta-section {
            background-color: var(--color-nutridev-light);
            padding: 60px 0;
            text-align: center;
        }
        .cta-section h3 {
            color: var(--color-nutridev-dark);
            font-size: 2em;
            margin-bottom: 20px;
        }
        .cta-section p {
            font-size: 1.1em;
            max-width: 800px;
            margin: 0 auto 30px auto;
            color: var(--color-text-dark);
        }


        /* Features Section (Ajustado para foco no NutriDEV) */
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
            border-top: 4px solid var(--color-nutridev); /* NutriDEV color for borders */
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
            color: var(--color-nutridev); /* NutriDEV color for icons */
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
            font-weight: bold; /* Ensures strong tags render as bold */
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


        /* How It Works Section */
        .how-it-works-section {
            background-color: var(--color-background-gray);
            padding: 80px 0;
            text-align: center;
        }

        .how-it-works-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .step-item {
            background-color: #fff;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            border-top: 4px solid var(--color-nutridev);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
        }
        .step-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .step-item .step-number {
            background-color: var(--color-nutridev);
            color: var(--color-text-light);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8em;
            font-weight: 700;
            margin-bottom: 20px;
            border: 3px solid var(--color-nutridev-dark);
        }

        .step-item h3 {
            font-size: 1.5em;
            color: #000;
            margin-bottom: 15px;
            text-align: center;
        }
        .step-item p {
            font-size: 1em;
            color: #555;
            text-align: center;
            flex-grow: 1;
        }
        .step-item img {
            max-width: 100%;
            height: 150px;
            object-fit: contain;
            margin-top: 15px;
            border-radius: var(--border-radius);
        }


        /* Testimonials */
        .testimonials-section {
            background-color: var(--color-nutridev);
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
            background-color: var(--color-nutridev-light); /* Light NutriDEV color for FAQ questions */
            color: var(--color-nutridev-dark); /* Darker NutriDEV color for text */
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
            background-color: #c9bfe4; /* Slightly darker light NutriDEV on hover */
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
            max-height: 600px; /* Adjust as needed */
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
            font-weight: bold; /* Ensures strong tags render as bold */
        }
        .faq-answer ul li i {
            position: absolute;
            left: 0;
            top: 4px;
            font-size: 0.9em;
            color: var(--color-nutridev); /* NutriDEV color for checkmarks */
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
            border-color: var(--color-nutridev);
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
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
            background-color: var(--color-nutridev-dark);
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
            color: var(--color-nutridev-dark); /* Modal H2 uses NutriDEV color */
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
            border-color: var(--color-nutridev);
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
            outline: none;
        }

        .login-modal-content .btn-nutridev {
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
            color: var(--color-nutridev);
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
            background-color: #ffebee;
            color: var(--color-error);
            border: 1px solid var(--color-error);
        }

        .modal-alert.success {
            background-color: #e8f5e9;
            color: var(--color-success);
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

            .features-grid, .how-it-works-steps, .testimonial-grid {
                grid-template-columns: 1fr;
            }

            .contact-form-container {
                padding: 25px;
            }

            .login-modal-content {
                width: 95%;
                padding: 20px;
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
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand-group">
                <a href="/" class="navbar-brand">
                    <img src="images/nutripnae_logo_original.png" alt="NutriPNAE Logo" class="navbar-brand-image" onerror="this.onerror=null;this.src='https://placehold.co/100x30/2196F3/ffffff?text=PNAE';">
                </a>
                <a href="/restaurantes.php" class="navbar-brand">
                    <img src="images/nutrigestor_logo_original.png" alt="NutriGestor Logo" class="navbar-brand-image" onerror="this.onerror=null;this.src='https://placehold.co/100x30/EA1D2C/ffffff?text=Gestor';">
                </a>
                <a href="/nutridev.php" class="navbar-brand">
                    <img src="images/nutridev_logo_original.png" alt="NutriDEV Logo" class="navbar-brand-image" onerror="this.onerror=null;this.src='https://placehold.co/100x30/8A2BE2/ffffff?text=DEV';">
                </a>
            </div>
            <button class="navbar-toggler" id="navbar-toggler">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="navbar-nav" id="navbar-nav">
                <li><a href="#what-is-nutridev">O que é?</a></li>
                <li><a href="#features-section">Benefícios</a></li>
                <li><a href="#how-it-works-section">Como Funciona</a></li>
                <li><a href="#testimonials-section">Depoimentos</a></li>
                <li><a href="#faq-section">FAQ</a></li>
                <li><a href="#contact-section">Contato</a></li>
                <li><button class="btn btn-outline" id="openLoginModalBtnNutriDEV">Entrar</button></li>
                <li><a href="register.php?tipo=nutridev" class="btn btn-nutridev">Começar Grátis</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>NUTRIÇÃO E TECNOLOGIA: O FUTURO DA SUA CARREIRA COMEÇA AQUI.</h1>
            <p>
                NutriDEV capacita nutricionistas a criarem suas próprias plataformas e sites, sem precisar de código!
                Aprenda a usar o poder da Inteligência Artificial e de ferramentas gratuitas para construir sua presença digital,
                atrair mais clientes e gerar novas fontes de renda.
            </p>
            <div class="btn-group">
                <a href="register.php?tipo=nutridev" class="btn btn-nutridev btn-lg">Comece a Desenvolver Grátis <i class="fas fa-laptop-code" style="margin-left: 8px;"></i></a>
            </div>
        </div>
    </section>

    <!-- What is NutriDEV Section -->
    <section class="solutions-segment section-padding" id="what-is-nutridev">
        <div class="container">
            <h2 class="text-center">NutriDEV: O Que É e Por Que Você Precisa?</h2>
            <p class="text-center">
                NutriDEV é uma iniciativa inovadora que oferece capacitação **totalmente gratuita** para nutricionistas
                que desejam construir sua presença online e expandir suas possibilidades de atuação.
                Aqui, você aprenderá a criar desde um site profissional até plataformas interativas,
                mesmo que não saiba absolutamente nada de programação.
            </p>
            <div class="cta-section">
                <div class="container">
                    <h3 class="text-center">Quebre a Barreira da Tecnologia!</h3>
                    <p>
                        Muitos nutricionistas sonham em ter um site próprio, uma plataforma para gerenciar pacientes
                        ou até mesmo criar um infoproduto digital, mas se esbarram na complexidade da programação
                        e nos altos custos de desenvolvimento. O NutriDEV foi criado para mudar essa realidade,
                        democratizando o acesso à tecnologia e ao conhecimento digital.
                    </p>
                    <a href="register.php?tipo=nutridev" class="btn btn-nutridev btn-lg">Quero Aprender a Desenvolver!</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section (Benefits) -->
    <section class="features-grid-section section-padding-sm" id="features-section">
        <div class="container">
            <h2 class="text-center">Benefícios do NutriDEV para Nutricionistas</h2>
            <p class="text-center">Descubra como o NutriDEV pode transformar sua carreira:</p>
            <div class="features-grid">
                <div class="feature-item">
                    <i class="fas fa-brain"></i>
                    <h3>Desenvolvimento com IA</h3>
                    <img src="images/nutridev_ia.png" alt="Desenvolvimento com IA" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=IA';">
                    <p>Utilize Inteligências Artificiais (como ChatGPT, Gemini) para gerar código, textos, ideias e otimizar seu trabalho, mesmo sem saber programar.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Geração de código:</strong> Peça à IA para escrever trechos de código para você.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Sugestão de design:</strong> IAs podem ajudar a criar layouts e interfaces.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Conteúdo otimizado:</strong> Produza textos para seu site, blog e redes sociais.</li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-hand-holding-usd"></i>
                    <h3>Renda Extra e Autonomia</h3>
                    <img src="images/nutridev_renda_extra.png" alt="Renda Extra e Autonomia" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Renda';">
                    <p>Crie e venda seus próprios infoprodutos, gerencie pacientes online, ou desenvolva sites para colegas.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Sites e blogs:</strong> Crie sua vitrine profissional.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Plataformas de gestão:</strong> Desenvolva ferramentas para seu consultório.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Infoprodutos:</strong> Cursos, e-books, consultorias digitais.</li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <h3>Hospedagem Gratuita</h3>
                    <img src="images/nutridev_hospedagem.png" alt="Hospedagem Gratuita" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Hospedagem';">
                    <p>Nós indicamos e ensinamos a usar serviços de hospedagem web gratuitos e confiáveis para seus projetos.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Zero custo inicial:</strong> Não pague por hospedagem para seus primeiros projetos.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Facilidade de uso:</strong> Plataformas ideais para iniciantes.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Ambiente de testes:</strong> Perfeito para aprender e experimentar.</li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-code-branch"></i>
                    <h3>Sem Precisar Programar</h3>
                    <img src="images/nutridev_no_code.png" alt="Sem precisar programar" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=NoCode';">
                    <p>Aprenda a criar sites e plataformas utilizando ferramentas 'no-code' e a Inteligência Artificial para te auxiliar.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Ferramentas visuais:</strong> Arraste e solte elementos para construir.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Templates personalizáveis:</strong> Comece com modelos prontos.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Construção intuitiva:</strong> Crie sem escrever uma linha de código.</li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <h3>Aulas e Conteúdo Exclusivo</h3>
                    <img src="images/nutridev_aulas.png" alt="Aulas e Conteúdo Exclusivo" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Aulas';">
                    <p>Acesse materiais didáticos, videoaulas e tutoriais passo a passo para construir seus projetos.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Guia completo do zero:</strong> Desde a ideia até a publicação do site.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Comunidade de apoio:</strong> Troque experiências com outros nutricionistas.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Atualizações constantes:</strong> Conteúdo sempre novo e relevante.</li>
                        </ul>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-rocket"></i>
                    <h3>Impulsione sua Carreira</h3>
                    <img src="images/nutridev_carreira.png" alt="Impulsione sua Carreira" class="feature-block-image" onerror="this.onerror=null;this.src='https://placehold.co/300x180/cccccc/555555?text=Carreira';">
                    <p>Adquira uma habilidade valiosa no mercado e se destaque como um nutricionista inovador e tecnológico.</p>
                    <div class="detailed-info">
                        <ul>
                            <li><i class="fas fa-check-circle"></i> <strong>Diferencial competitivo:</strong> Mais visibilidade e clientes.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Novas oportunidades:</strong> Crie serviços e produtos digitais.</li>
                            <li><i class="fas fa-check-circle"></i> <strong>Atualização profissional:</strong> Mantenha-se à frente no mercado.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works-section section-padding" id="how-it-works-section">
        <div class="container">
            <h2 class="text-center">Como Funciona o NutriDEV: Seu Caminho para o Digital</h2>
            <p class="text-center">O NutriDEV te guia passo a passo, do zero ao seu primeiro projeto online:</p>
            <div class="how-it-works-steps">
                <div class="step-item">
                    <div class="step-number">1</div>
                    <h3>Ideia e Planejamento com IA</h3>
                    <img src="images/nutridev_step1.png" alt="Ideia e Planejamento com IA" onerror="this.onerror=null;this.src='https://placehold.co/200x150/cccccc/555555?text=Passo+1';">
                    <p>Utilize Inteligências Artificiais para brainstorm, planejar a estrutura do seu site ou plataforma, definir o público-alvo e o conteúdo inicial. A IA será sua aliada na criação do escopo do projeto.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">2</div>
                    <h3>Escolha de Ferramentas e Design</h3>
                    <img src="images/nutridev_step2.png" alt="Escolha de Ferramentas e Design" onerror="this.onerror=null;this.src='https://placehold.co/200x150/cccccc/555555?text=Passo+2';">
                    <p>Aprenda sobre as melhores ferramentas "no-code" e "low-code" gratuitas. Use as IAs para ajudar a escolher templates, paletas de cores e elementos visuais que se encaixem na sua marca. Você construirá tudo visualmente.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">3</div>
                    <h3>Construção e Conteúdo Otimizado</h3>
                    <img src="images/nutridev_step3.png" alt="Construção e Conteúdo Otimizado" onerror="this.onerror=null;this.src='https://placehold.co/200x150/cccccc/555555?text=Passo+3';">
                    <p>Com as ferramentas selecionadas, comece a montar seu site ou plataforma. A IA pode te auxiliar na criação de textos persuasivos, descrições de produtos e até mesmo no SEO, para que seu projeto seja encontrado no Google.</p>
                </div>
                <div class="step-item">
                    <div class="step-number">4</div>
                    <h3>Hospedagem Gratuita e Lançamento</h3>
                    <img src="images/nutridev_step4.png" alt="Hospedagem Gratuita e Lançamento" onerror="this.onerror=null;this.src='https://placehold.co/200x150/cccccc/555555?text=Passo+4';">
                    <p>Indicamos plataformas de hospedagem gratuitas onde você poderá lançar seu projeto online sem custos. Aprenda a configurar tudo para que seu site esteja acessível para o mundo! Seu primeiro projeto digital, sem gastar nada.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section section-padding" id="testimonials-section">
        <div class="container">
            <h2 class="text-center">Quem Já Está Transformando Sua Carreira com NutriDEV</h2>
            <div class="testimonial-grid">
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_nutri_analia.png" alt="Nutricionista Analia S." onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Analia';">
                        <div class="author-info">
                            <h4>Analia S.</h4>
                            <p>Nutricionista Clínica</p>
                        </div>
                    </div>
                    <blockquote>"Nunca imaginei que eu, **sem nenhum conhecimento de programação**, conseguiria criar meu próprio site. Com o NutriDEV e a ajuda das IAs, lancei meu consultório online e já conquistei mais pacientes!"</blockquote>
                </div>
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_nutri_rodrigo.png" alt="Nutricionista Esportivo Rodrigo P." onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Rodrigo';">
                        <div class="author-info">
                            <h4>Rodrigo P.</h4>
                            <p>Nutricionista Esportivo</p>
                        </div>
                    </div>
                    <blockquote>"O curso me abriu a mente para o potencial da tecnologia. Criei uma plataforma para gerenciar meus alunos de forma muito mais eficiente. É realmente para quem **não sabe nada de código**!"</blockquote>
                </div>
                <div class="testimonial-item">
                    <div class="testimonial-author">
                        <img src="images/testimonial_nutri_fernanda.png" alt="Nutricionista e Criadora de Conteúdo Fernanda L." onerror="this.onerror=null;this.src='https://placehold.co/60x60/cccccc/555555?text=Fernanda';">
                        <div class="author-info">
                            <h4>Fernanda L.</h4>
                            <p>Nutricionista e Criadora de Conteúdo</p>
                        </div>
                    </div>
                    <blockquote>"A metodologia do NutriDEV é incrível. A IA me ajudou a estruturar meu e-book e a criar a página de vendas. Em pouco tempo, comecei a gerar uma **renda extra significativa**."</blockquote>
                </div>
            </div>
        </div>
    </section>

    <!-- Main CTA Section -->
    <section class="main-cta-section section-padding">
        <div class="container">
            <h2 class="text-center">Sua Presença Digital Começa Aqui, Totalmente Grátis!</h2>
            <p>
                Não perca mais tempo! A era digital exige que você esteja online, e o NutriDEV oferece
                todas as ferramentas e conhecimentos necessários para que nutricionistas como você
                possam construir, crescer e monetizar sua presença na internet.
                Dê o primeiro passo em direção à sua independência digital.
            </p>
            <a href="register.php?tipo=nutridev" class="btn btn-nutridev btn-lg">Quero Criar Minha Plataforma!</a>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section section-padding" id="faq-section">
        <div class="container">
            <h2 class="text-center">Perguntas Frequentes sobre NutriDEV</h2>
            <div class="faq-container">
                 <div class="faq-item">
                    <div class="faq-question">
                        Preciso ter algum conhecimento de programação para usar o NutriDEV? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p style="margin-top: 20px;">Absolutamente **não**! O NutriDEV foi criado para nutricionistas que não têm nenhum conhecimento prévio em programação. Nosso foco é te capacitar a criar sites e plataformas utilizando ferramentas "no-code" (sem código) e o auxílio de Inteligências Artificiais. Tudo é ensinado passo a passo, de forma visual e intuitiva.</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> **Para iniciantes:** Conteúdo desenvolvido do zero para quem nunca programou.</li>
                            <li><i class="fas fa-check-circle"></i> **Ferramentas visuais:** Arraste e solte elementos para construir.</li>
                            <li><i class="fas fa-check-circle"></i> **IA como assistente:** A inteligência artificial te ajuda a gerar textos, ideias e até código se precisar, sem que você precise entender a sintaxe.</li>
                        </ul>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Quais Inteligências Artificiais são sugeridas e como elas ajudam? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Sugerimos e ensinamos a usar IAs generativas populares como **ChatGPT, Gemini, e outras ferramentas específicas de design e conteúdo**.</p>
                        <p>Elas podem auxiliar em diversas etapas:</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> **Geração de conteúdo:** Escrever textos para seu site, blog, e-mails, descrições de produtos.</li>
                            <li><i class="fas fa-check-circle"></i> **Ideação e brainstorming:** Sugerir nomes para seu projeto, temas, funcionalidades.</li>
                            <li><i class="fas fa-check-circle"></i> **Assistência no design:** Gerar ideias de layout, paletas de cores, estilos visuais.</li>
                            <li><i class="fas fa-check-circle"></i> **Otimização para SEO:** Ajudar a encontrar palavras-chave e otimizar o conteúdo para motores de busca.</li>
                            <li><i class="fas fa-check-circle"></i> **Resolução de dúvidas:** Funcionar como um "professor" particular para questões técnicas.</li>
                        </ul>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        A capacitação e as ferramentas são realmente gratuitas? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Sim, o NutriDEV se compromete a oferecer um caminho completo para sua capacitação digital sem custos diretos para você.</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> **Conteúdo 100% Gratuito:** Todas as aulas, tutoriais e materiais didáticos do NutriDEV são acessíveis gratuitamente.</li>
                            <li><i class="fas fa-check-circle"></i> **Ferramentas Gratuitas:** Focamos em ensinar o uso de ferramentas "no-code" e serviços de hospedagem que possuem planos gratuitos robustos o suficiente para você iniciar e até mesmo manter muitos de seus projetos.</li>
                            <li><i class="fas fa-check-circle"></i> **Sem custos ocultos:** Nosso objetivo é democratizar o acesso ao desenvolvimento digital para nutricionistas.</li>
                        </ul>
                        <p>Você só terá custos se, no futuro, decidir escalar seu projeto e optar por planos pagos de ferramentas ou hospedagens que ofereçam funcionalidades mais avançadas ou maior capacidade.</p>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Que tipo de projetos posso criar com o conhecimento do NutriDEV? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>As possibilidades são vastas! Com o NutriDEV, você poderá criar:</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> **Sites profissionais:** Para divulgar seu consultório, serviços e portfólio.</li>
                            <li><i class="fas fa-check-circle"></i> **Blogs de nutrição:** Para compartilhar conteúdo e atrair seu público.</li>
                            <li><i class="fas fa-check-circle"></i> **Páginas de vendas:** Para divulgar e vender seus infoprodutos (e-books, cursos, workshops).</li>
                            <li><i class="fas fa-check-circle"></i> **Plataformas de gestão de pacientes:** Para organizar seus atendimentos e acompanhamentos.</li>
                            <li><i class="fas fa-check-circle"></i> **Calculadoras nutricionais interativas:** Ferramentas úteis para seus clientes.</li>
                            <li><i class="fas fa-check-circle"></i> E muito mais, limitado apenas pela sua criatividade!</li>
                        </ul>
                    </div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">
                        Como posso começar no NutriDEV? <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>É muito simples!</p>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> **Passo 1:** Clique no botão "Começar Grátis" ou "Quero Criar Minha Plataforma!" nesta página.</li>
                            <li><i class="fas fa-check-circle"></i> **Passo 2:** Crie sua conta gratuita em nossa plataforma.</li>
                            <li><i class="fas fa-check-circle"></i> **Passo 3:** Acesse nossos módulos de treinamento, tutoriais e comece a colocar a mão na massa com o auxílio das IAs e ferramentas sugeridas.</li>
                        </ul>
                        <p>Não há pré-requisitos, apenas a vontade de aprender e inovar!</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Form Section -->
    <section class="contact-section section-padding" id="contact-section">
        <div class="container">
            <h2 class="text-center">Fale Conosco sobre NutriDEV</h2>
            <p class="text-center">
                Tem alguma dúvida adicional, sugestão de conteúdo ou precisa de um suporte mais personalizado?
                Nossa equipe está à disposição para te ajudar a dar os primeiros passos e ir além no mundo digital.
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
                    <button type="submit" class="btn btn-nutridev">Enviar Mensagem</button>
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
            <p>&copy; <?php echo date("Y"); ?> NutriDEV. Todos os direitos reservados.</p>
        </div>
    </footer>

    <!-- Modal de Login -->
    <div id="loginModalNutriDEV" class="login-modal">
        <div class="login-modal-content">
            <span class="close-button" id="closeLoginModalNutriDEVBtn">&times;</span>
            <h2>Acessar Sua Conta</h2>
            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="modal-alert error"><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (isset($success_message) && !empty($success_message)): ?>
                <div class="modal-alert success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <form action="login.php?from=nutridev" method="POST">
                <div class="form-group">
                    <label for="modal_username_nutridev">Usuário:</label>
                    <input type="text" id="modal_username_nutridev" name="username" value="<?php echo htmlspecialchars($username_input); ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="modal_password_nutridev">Senha:</label>
                    <input type="password" id="modal_password_nutridev" name="password" required>
                </div>
                <button type="submit" class="btn btn-nutridev">Entrar</button>
            </form>
            <div class="login-options">
                <a href="#">Esqueceu a senha?</a>
                <span>|</span>
                <a href="register.php?tipo=nutridev">Criar uma conta</a>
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
            const loginModalNutriDEV = document.getElementById('loginModalNutriDEV');
            const openLoginModalBtnNutriDEV = document.getElementById('openLoginModalBtnNutriDEV');
            const closeLoginModalBtnNutriDEV = document.getElementById('closeLoginModalNutriDEVBtn');
            const modalUsernameFieldNutriDEV = document.getElementById('modal_username_nutridev');

            function openModalNutriDEV() {
                if (loginModalNutriDEV) {
                    loginModalNutriDEV.classList.add('active');
                    if (modalUsernameFieldNutriDEV) {
                        modalUsernameFieldNutriDEV.focus();
                    }
                }
            }

            function closeModalNutriDEV() {
                if (loginModalNutriDEV) {
                    loginModalNutriDEV.classList.remove('active');
                }
            }

            if (openLoginModalBtnNutriDEV) openLoginModalBtnNutriDEV.addEventListener('click', openModalNutriDEV);
            if (closeLoginModalBtnNutriDEV) closeLoginModalBtnNutriDEV.addEventListener('click', closeModalNutriDEV);

            if (loginModalNutriDEV) {
                loginModalNutriDEV.addEventListener('click', function(event) {
                    if (event.target === loginModalNutriDEV) {
                        closeModalNutriDEV();
                    }
                });
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === "Escape" && loginModalNutriDEV && loginModalNutriDEV.classList.contains('active')) {
                    closeModalNutriDEV();
                }
            });

            // Open modal if there are login errors on POST request (from PHP logic)
            <?php if(!empty($errors) && (($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['from']) && $_GET['from'] === 'nutridev') || isset($_GET['login_attempt'])) ): ?>
            openModalNutriDEV();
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

            console.log("Página NutriDEV. Session ID: <?php echo htmlspecialchars(session_id());?>");
        });
    </script>
</body>
</html>
