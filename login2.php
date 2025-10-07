<?php
// cardapio_auto/login.php - VERSÃO FINAL COM DESIGN MODERNIZADO

// --- Bloco Padronizado de Configuração de Sessão ---
$session_cookie_path = '/';
$session_name = "CARDAPIOSESSID";
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $session_cookie_path,
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}
session_name($session_name);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurações de erro para depuração e log.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_log("--- Acesso a login.php (LP NutriPNAE) --- | SID: " . session_id());

// Inicializa variáveis para mensagens e inputs.
$errors = [];
$username_input = '';
$success_message = '';
$page_title = "NutriPNAE - Inovação em Gestão da Alimentação Escolar";
$db_connection_error = false;
$pdo = null;

// --- Bloco de Conexão com o Banco de Dados ---
try {
    include_once __DIR__ . '/includes/db_connect.php';
    if (!isset($pdo) || $pdo === null) {
        throw new PDOException("db_connect.php falhou em estabelecer a conexão PDO.");
    }
} catch (PDOException $e) {
    $db_connection_error = true;
    error_log("Erro Crítico de Conexão com o Banco de Dados: " . $e->getMessage());
    $errors[] = "Erro interno do servidor: Não foi possível acessar o serviço de login no momento. Por favor, entre em contato com o suporte.";
    $pdo = null;
}

// Redireciona se já estiver logado.
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit();
}

// Processa o formulário de login.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    if (!$db_connection_error && $pdo) {
        $username_input = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_EMAIL);
        $password = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

        if (empty($username_input) || empty($password)) {
            $errors[] = "Por favor, preencha todos os campos para fazer login.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id, username, password_hash, is_active FROM cardapio_usuarios WHERE username = :username");
                $stmt->execute([':username' => $username_input]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['is_active']) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        session_regenerate_id(true);
                        header('Location: home.php');
                        exit();
                    } else {
                        $errors[] = "Sua conta está inativa. Por favor, entre em contato com o suporte.";
                    }
                } else {
                    $errors[] = "Nome de usuário ou senha incorretos.";
                }
            } catch (PDOException $e) {
                error_log("Erro de PDO ao tentar login na query: " . $e->getMessage());
                $errors[] = "Ocorreu um erro ao tentar fazer login. Por favor, tente novamente mais tarde.";
            }
        }
    }
}

// Processa o formulário de contato.
$contact_form_success_message = '';
$contact_form_error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact_form'])) {
    $contact_name = filter_input(INPUT_POST, 'contact_name', FILTER_SANITIZE_STRING);
    $contact_email = filter_input(INPUT_POST, 'contact_email', FILTER_VALIDATE_EMAIL);
    $contact_phone = filter_input(INPUT_POST, 'contact_phone', FILTER_SANITIZE_STRING);
    $contact_message = filter_input(INPUT_POST, 'contact_message', FILTER_SANITIZE_STRING);
    $contact_subject = "Mensagem do Formulário de Contato NutriPNAE";

    if (empty($contact_name) || empty($contact_email) || empty($contact_message)) {
        $contact_form_error_message = "Por favor, preencha nome, e-mail e mensagem.";
    } elseif (!$contact_email) {
        $contact_form_error_message = "Por favor, insira um e-mail válido.";
    } else {
        $to = "contato@nutripnae.com"; // SEU EMAIL DE CONTATO
        $headers = "From: " . $contact_email . "\r\n";
        $headers .= "Reply-To: " . $contact_email . "\r\n";
        $headers .= "Content-type: text/plain; charset=UTF-8\r\n";
        $email_body = "Nome: " . htmlspecialchars($contact_name) . "\n";
        $email_body .= "Email: " . htmlspecialchars($contact_email) . "\n";
        $email_body .= "Telefone: " . htmlspecialchars(($contact_phone ? $contact_phone : 'Não fornecido')) . "\n\n";
        $email_body .= "Mensagem:\n" . htmlspecialchars($contact_message);

        if (mail($to, $contact_subject, $email_body, $headers)) {
            $contact_form_success_message = "Mensagem enviada com sucesso! Em breve entraremos em contato.";
            $_POST = [];
        } else {
            $contact_form_error_message = "Ocorreu um erro ao enviar sua mensagem. Tente novamente mais tarde.";
            error_log("Erro ao enviar email do formulário de contato para: " . $contact_email);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="NutriPNAE: solução completa para gestão da alimentação escolar. Planejamento de cardápios, controle de custos, conformidade com FNDE e mais.">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        :root {
            --color-primary: #2196F3;
            --color-primary-dark: #1976D2;
            --color-primary-light: #BBDEFB;
            --color-primary-xtralight: #EBF4FF;
            --color-accent: #FFC107;
            --color-text-dark: #333;
            --color-text-light: #f8f8f8;
            --color-background-light: #f4f6f9;
            --color-error: #D32F2F;
            --color-success: #388E3C;
            --font-main: 'Roboto', sans-serif;
            --font-headings: 'Poppins', sans-serif;
            --box-shadow-light: 0 4px 15px rgba(0, 0, 0, 0.1);
            --box-shadow-strong: 0 8px 32px rgba(0, 0, 0, 0.2);
            --border-radius: 12px;
            --transition-speed: 0.3s ease;
        }

        html { scroll-behavior: smooth; }
        body {
            font-family: var(--font-main);
            margin: 0;
            color: var(--color-text-dark);
            background-color: var(--color-background-light);
            line-height: 1.6;
        }
        *, *::before, *::after { box-sizing: border-box; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        /* --- EFEITO DE MOVIMENTO "FOLHA DE PAPEL" E GLASSMORFISM --- */
        .interactive-card {
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow-light);
            transition: transform var(--transition-speed), box-shadow var(--transition-speed);
            position: relative;
        }
        .interactive-card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: var(--box-shadow-strong);
        }

        /* --- NAVBAR --- */
        .navbar {
            background-color: #fff;
            padding: 15px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .navbar .container { display: flex; justify-content: space-between; align-items: center; }
        .navbar-brand {
            display: flex;
            align-items: center;
            font-family: var(--font-headings);
            font-size: 1.7em;
            font-weight: 700;
            color: var(--color-primary-dark);
            text-decoration: none;
        }
        .navbar-brand i { margin-right: 8px; font-size: 1.2em; color: var(--color-primary); }
        .navbar-nav { display: flex; list-style: none; margin: 0; padding: 0; align-items: center; gap: 10px; }
        .navbar-nav li a, .navbar-nav li .btn {
            font-weight: 500;
            font-size: 0.9em;
            padding: 8px 15px;
            border-radius: var(--border-radius);
            transition: all var(--transition-speed);
            text-transform: uppercase;
            text-decoration: none;
        }
        .navbar-nav li a { color: var(--color-text-dark); }
        .navbar-nav li a:hover { background-color: var(--color-primary-xtralight); color: var(--color-primary-dark); }
        .btn { display: inline-block; cursor: pointer; }
        .btn-primary { background: linear-gradient(135deg, var(--color-primary), var(--color-primary-dark)); color: var(--color-text-light); border: none; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(33, 150, 243, 0.4); }

        /* --- HERO SECTION --- */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('images/fundo_hero_nutripnae.png') no-repeat center center/cover;
            color: var(--color-text-light);
            padding: 120px 0;
            text-align: center;
        }
        .hero h1 { font-size: 3.5em; margin-bottom: 20px; }
        .hero p { font-size: 1.4em; max-width: 800px; margin: 0 auto 30px auto; }

        /* --- SEÇÕES DE CONTEÚDO --- */
        .section-padding { padding: 80px 0; }
        .section-title {
            font-size: 2.5em;
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 50px;
            text-align: center;
        }
        .section-title::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--color-accent);
            border-radius: 2px;
        }
        .section-subtitle {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 50px auto;
            font-size: 1.1em;
            color: #555;
        }

        /* --- FUNCIONALIDADES (RESUMIDA) --- */
        #funcionalidades { background-color: #fff; }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
        }
        .module-card { text-align: left; padding: 30px; }
        .module-header { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .module-header .icon-box {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8em;
            flex-shrink: 0;
            background-color: var(--color-primary-xtralight);
            color: var(--color-primary-dark);
        }
        .module-header h3 { font-size: 1.5em; margin: 0; color: var(--color-text-dark); }
        .module-card p { font-size: 1em; line-height: 1.6; color: #555; margin-bottom: 0; }

        /* --- DEPOIMENTOS E OUTRAS SEÇÕES --- */
        .testimonials-section { background-color: var(--color-primary-dark); color: var(--color-text-light); }
        .testimonials-section .section-title { color: #fff; }
        .testimonials-section .section-title::after { background-color: var(--color-accent); }
        .testimonial-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        .testimonial-item { padding: 30px; text-align: center; }
        .testimonial-author img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 4px solid var(--color-primary-light); }
        .author-info h4 { font-size: 1.2em; color: var(--color-text-dark); margin: 0; }
        .author-info p { font-size: 0.9em; margin: 0; color: #666; }
        .testimonial-item blockquote { font-size: 1.1em; margin-top: 20px; font-style: italic; color: #444; }

        #contact-section { background-color: #fff; }
        .contact-form-container { max-width: 700px; margin: 0 auto; padding: 40px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: var(--border-radius); font-size: 1em; }
        .form-group textarea { min-height: 120px; resize: vertical; }

        /* --- FOOTER --- */
        .footer { background-color: #2c3e50; color: var(--color-text-light); padding: 50px 0; text-align: center; font-size: 0.9em; }
        .footer p { margin: 0; opacity: 0.9; }

        /* --- MODAL DE LOGIN --- */
        .login-modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: opacity var(--transition-speed), visibility var(--transition-speed);
        }
        .login-modal.active { opacity: 1; visibility: visible; }
        .login-modal-content {
            background: #fff;
            padding: 30px;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 450px;
            position: relative;
            transform: translateY(-20px);
            transition: transform var(--transition-speed);
        }
        .login-modal.active .login-modal-content { transform: translateY(0); }
        .close-button {
            position: absolute;
            top: 15px; right: 25px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }
        .close-button:hover { color: #333; }
        .modal-alert { padding: 10px; margin-bottom: 15px; border-radius: var(--border-radius); text-align: center; }
        .modal-alert.error { background-color: #ffebee; color: var(--color-error); }
        .login-options { margin-top: 20px; font-size: 0.9em; }
    </style>
</head>
<body>
    
    <nav class="navbar">
        <div class="container">
            <a href="#home" class="navbar-brand pnae">
                <i class="fas fa-utensils"></i>NutriPNAE
            </a>
            <ul class="navbar-nav" id="navbar-nav">
                <li><a href="#funcionalidades">Funcionalidades</a></li>
                <li><a href="#testimonials-section">Depoimentos</a></li>
                <li><a href="#faq-section">FAQ</a></li>
                <li><a href="#contact-section">Contato</a></li>
                <li><button class="btn" id="open-login-modal-btn" style="border-color: var(--color-primary); color: var(--color-primary);">Entrar</button></li>
                <li><a href="register.php" class="btn btn-primary">Criar Conta</a></li>
            </ul>
        </div>
    </nav>

    <main>
        <section class="hero" id="home">
            <div class="hero-content">
                <h1>Sua Solução Completa e Gratuita para a Gestão da Alimentação Escolar</h1>
                <p>
                    O NutriPNAE transforma a gestão da alimentação escolar, garantindo conformidade com o FNDE,
                    otimizando cardápios e processos, e elevando a qualidade nutricional.
                    <br><br>Comece a sua jornada de excelência hoje mesmo, <strong>totalmente sem custo</strong>!
                </p>
                <div class="btn-group">
                    <a href="register.php" class="btn btn-primary btn-lg">Comece a Usar Gratuitamente</a>
                </div>
            </div>
        </section>

        <section class="features-section section-padding" id="funcionalidades">
            <div class="container">
                <h2 class="section-title">Funcionalidades do NutriPNAE</h2>
                <p class="section-subtitle">A plataforma NutriPNAE oferece um conjunto robusto de ferramentas para otimizar cada etapa da gestão da alimentação escolar.</p>
                <div class="features-grid">
                    <div class="module-card interactive-card">
                        <div class="module-header">
                            <div class="icon-box"><i class="fas fa-book-open"></i></div>
                            <h3>Planejamento de Cardápios</h3>
                        </div>
                        <p>Cálculo nutricional automático e adequação às diretrizes do FNDE para todas as etapas de ensino.</p>
                    </div>
                    <div class="module-card interactive-card">
                        <div class="module-header">
                            <div class="icon-box"><i class="fas fa-file-invoice"></i></div>
                            <h3>Criação de Fichas Técnicas</h3>
                        </div>
                        <p>Padronize receitas, controle ingredientes e otimize o preparo das refeições com um banco de dados integrado.</p>
                    </div>
                    <div class="module-card interactive-card">
                        <div class="module-header">
                            <div class="icon-box"><i class="fas fa-calculator"></i></div>
                            <h3>Cálculo de Custos Automático</h3>
                        </div>
                        <p>Gere previsões de custos e listas de compras a partir dos seus cardápios para manter o orçamento sob controle.</p>
                    </div>
                    <div class="module-card interactive-card">
                        <div class="module-header">
                            <div class="icon-box"><i class="fas fa-heartbeat"></i></div>
                            <h3>Nutrição Especial</h3>
                        </div>
                        <p>Registre e acompanhe alunos com restrições ou seletividade alimentar, criando planos nutricionais individualizados.</p>
                    </div>
                    <div class="module-card interactive-card">
                        <div class="module-header">
                            <div class="icon-box"><i class="fas fa-truck-moving"></i></div>
                            <h3>Remanejamentos</h3>
                        </div>
                        <p>Planeje e acompanhe a logística de distribuição de alimentos, otimizando a cadeia de suprimentos.</p>
                    </div>
                    <div class="module-card interactive-card">
                        <div class="module-header">
                            <div class="icon-box"><i class="fas fa-list-check"></i></div>
                            <h3>Criação de Checklists</h3>
                        </div>
                        <p>Facilite a aplicação de instrumentos da ANVISA e otimize as visitas técnicas escolares com formulários digitais.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="testimonials-section section-padding" id="testimonials-section">
            <div class="container">
                <h2 class="section-title">O que nossas nutricionistas dizem</h2>
                <div class="testimonial-grid">
                    <div class="testimonial-item interactive-card">
                        <div class="testimonial-author">
                            <img src="images/testimonial_ana_paula.png" alt="Nutricionista Ana Paula" onerror="this.onerror=null;this.src='https://i.pravatar.cc/80?u=ana'">
                            <div class="author-info">
                                <h4>Ana Paula</h4>
                                <p>Nutricionista Escolar</p>
                            </div>
                        </div>
                        <blockquote>"O NutriPNAE transformou a minha rotina! Agora consigo planejar cardápios e preparar a prestação de contas com uma agilidade que eu nem imaginava."</blockquote>
                    </div>
                    <div class="testimonial-item interactive-card">
                        <div class="testimonial-author">
                            <img src="images/testimonial_maria_luiza.png" alt="Coordenadora de UAN Maria Luiza" onerror="this.onerror=null;this.src='https://i.pravatar.cc/80?u=maria'">
                            <div class="author-info">
                                <h4>Maria Luiza</h4>
                                <p>Coordenadora de UAN</p>
                            </div>
                        </div>
                        <blockquote>"A organização das fichas técnicas e o controle de validade me poupam horas de trabalho. Sinto que tenho um controle muito maior sobre todos os processos."</blockquote>
                    </div>
                    <div class="testimonial-item interactive-card">
                        <div class="testimonial-author">
                            <img src="images/testimonial_carla_vieira.png" alt="Nutricionista Carla Vieira" onerror="this.onerror=null;this.src='https://i.pravatar.cc/80?u=carla'">
                            <div class="author-info">
                                <h4>Carla Vieira</h4>
                                <p>Nutricionista de Rede Pública</p>
                            </div>
                        </div>
                        <blockquote>"A comunicação com as escolas e a gestão centralizada dos cardápios são cruciais. A plataforma tornou tudo mais transparente e ágil."</blockquote>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="contact-section section-padding" id="contact-section">
             <div class="container">
                <h2 class="section-title">Fale Conosco</h2>
                <p class="section-subtitle">Tem alguma dúvida ou quer explorar como o NutriPNAE pode se adaptar às suas necessidades? Entre em contato conosco!</p>
                <div class="contact-form-container interactive-card">
                    <?php if (!empty($contact_form_success_message)): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($contact_form_success_message); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($contact_form_error_message)): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($contact_form_error_message); ?></div>
                    <?php endif; ?>
                    <form action="#contact-section" method="POST">
                        <input type="hidden" name="submit_contact_form" value="1">
                        <div class="form-group">
                            <label for="contact_name">Nome:</label>
                            <input type="text" id="contact_name" name="contact_name" value="<?php echo htmlspecialchars($_POST['contact_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_email">E-mail:</label>
                            <input type="email" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($_POST['contact_email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_message">Mensagem:</label>
                            <textarea id="contact_message" name="contact_message" required><?php echo htmlspecialchars($_POST['contact_message'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="submit_contact_form" class="btn btn-primary" style="width: 100%;">Enviar Mensagem</button>
                    </form>
                </div>
             </div>
        </section>

    </main>

    <footer class="footer">
        <p>&copy; <?php echo date("Y"); ?> NutriPNAE. Todos os direitos reservados.</p>
    </footer>

    <div id="login-modal" class="login-modal">
        <div class="login-modal-content interactive-card">
            <span class="close-button" id="close-login-modal-btn">&times;</span>
            <h2>Acessar Sua Conta</h2>
            <?php if (!empty($errors)): ?>
                <div class="modal-alert error">
                    <?php foreach ($errors as $error) echo htmlspecialchars($error) . "<br>"; ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="modal-username">Usuário:</label>
                    <input type="text" id="modal-username" name="username" value="<?php echo htmlspecialchars($username_input); ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="modal-password">Senha:</label>
                    <input type="password" id="modal-password" name="password" required>
                </div>
                <button type="submit" name="login_submit" class="btn btn-primary" style="width: 100%;">Entrar</button>
            </form>
            <div class="login-options">
                <a href="#">Esqueceu a senha?</a> | <a href="register.php">Criar uma conta</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Modal de Login
            const loginModal = document.getElementById('login-modal');
            const openBtn = document.getElementById('open-login-modal-btn');
            const closeBtn = document.getElementById('close-login-modal-btn');
            
            const openModal = () => {
                if(loginModal) {
                    loginModal.style.display = 'flex';
                    setTimeout(() => loginModal.classList.add('active'), 10);
                }
            };
            const closeModal = () => {
                if(loginModal) {
                    loginModal.classList.remove('active');
                    setTimeout(() => loginModal.style.display = 'none', 300);
                }
            };

            if (openBtn) openBtn.addEventListener('click', openModal);
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (loginModal) loginModal.addEventListener('click', e => (e.target === loginModal) && closeModal());
            document.addEventListener('keydown', e => (e.key === "Escape") && closeModal());

            <?php if (!empty($errors) && isset($_POST['login_submit'])): ?>
                openModal();
            <?php endif; ?>
        });
    </script>
</body>
</html>