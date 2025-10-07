<?php
// cardapio_auto/remanejamento_actions.php

// 1. Configuração de Sessão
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
ini_set('display_errors', 0); // Desabilitar em produção
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// 3. Verificação de Autenticação
$is_logged_in = isset($_SESSION['user_id']);
$logged_user_id = $_SESSION['user_id'] ?? null;

if (!$is_logged_in || !$logged_user_id) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado.']);
    exit;
}

// 4. Conexão com Banco de Dados
$pdo = null;
try {
    require_once 'includes/db_connect.php';
    if (!isset($pdo)) {
        throw new \RuntimeException("PDO não definido por db_connect.php");
    }
} catch (\PDOException $e) {
    error_log("PDOException remanejamento_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco de dados.']);
    exit;
} catch (\Throwable $th) {
    error_log("Throwable remanejamento_actions.php: " . $th->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro inesperado do servidor.']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'create':
        $nome_projeto = filter_input(INPUT_POST, 'nome_projeto', FILTER_SANITIZE_SPECIAL_CHARS);
        if (empty($nome_projeto)) {
            echo json_encode(['success' => false, 'message' => 'Nome do projeto é obrigatório.']);
            exit;
        }

        // Dados JSON iniciais para um novo projeto de remanejamento
        $initial_data = [
            'columns' => [ // Definir colunas padrão
                ['key' => 'col_data', 'label' => 'Data', 'width' => 120],
                ['key' => 'col_solicitante', 'label' => 'Solicitante', 'width' => 200],
                ['key' => 'col_alimentos', 'label' => 'Alimentos e Quantidade', 'width' => 300],
                ['key' => 'col_justificativa', 'label' => 'Justificativa', 'width' => 250],
                ['key' => 'col_responsavel', 'label' => 'Responsável', 'width' => 150],
            ],
            'rows' => [ // Primeira linha vazia por padrão
                ['col_data' => '', 'col_solicitante' => '', 'col_alimentos' => '', 'col_justificativa' => '', 'col_responsavel' => '']
            ],
            'dropdown_lists' => [ // Listas suspensas iniciais (vazias)
                'solicitantes' => [],
                'justificativas' => []
            ]
        ];
        $initial_data_json = json_encode($initial_data);

        try {
            $stmt = $pdo->prepare("INSERT INTO remanejamentos_projetos (usuario_id, nome_projeto, data_json, created_at, updated_at) VALUES (:usuario_id, :nome_projeto, :data_json, NOW(), NOW())");
            $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
            $stmt->bindParam(':nome_projeto', $nome_projeto, PDO::PARAM_STR);
            $stmt->bindParam(':data_json', $initial_data_json, PDO::PARAM_STR);
            $stmt->execute();
            $new_project_id = $pdo->lastInsertId();

            echo json_encode(['success' => true, 'message' => 'Projeto criado com sucesso!', 'projeto_id' => $new_project_id]);
        } catch (\PDOException $e) {
            error_log("Erro ao criar projeto de remanejamento: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Erro ao criar projeto.']);
        }
        break;

    case 'save':
        $projeto_id = filter_input(INPUT_POST, 'projeto_id', FILTER_VALIDATE_INT);
        $data_json = $_POST['data_json'] ?? null;

        if (!$projeto_id || !is_string($data_json)) {
            echo json_encode(['success' => false, 'message' => 'Dados inválidos para salvar.']);
            exit;
        }

        try {
            // Decodifica para validar se é JSON válido e depois codifica para salvar
            $decoded_data = json_decode($data_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'message' => 'Formato de dados JSON inválido.']);
                exit;
            }
            $sanitized_data_json = json_encode($decoded_data); // Re-encode para garantir JSON válido

            $stmt = $pdo->prepare("UPDATE remanejamentos_projetos SET data_json = :data_json, updated_at = NOW() WHERE id = :id AND usuario_id = :usuario_id");
            $stmt->bindParam(':data_json', $sanitized_data_json, PDO::PARAM_STR);
            $stmt->bindParam(':id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['success' => true, 'message' => 'Projeto salvo com sucesso!', 'updated_at_server' => date('Y-m-d H:i:s')]);
        } catch (\PDOException $e) {
            error_log("Erro ao salvar projeto de remanejamento ID {$projeto_id}: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar projeto.']);
        }
        break;

    case 'rename':
        $projeto_id = filter_input(INPUT_POST, 'projeto_id', FILTER_VALIDATE_INT);
        $novo_nome = filter_input(INPUT_POST, 'novo_nome', FILTER_SANITIZE_SPECIAL_CHARS);

        if (!$projeto_id || empty($novo_nome)) {
            echo json_encode(['success' => false, 'message' => 'Dados inválidos para renomear.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE remanejamentos_projetos SET nome_projeto = :nome_projeto, updated_at = NOW() WHERE id = :id AND usuario_id = :usuario_id");
            $stmt->bindParam(':nome_projeto', $novo_nome, PDO::PARAM_STR);
            $stmt->bindParam(':id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['success' => true, 'message' => 'Projeto renomeado com sucesso!', 'updated_at_server' => date('Y-m-d H:i:s')]);
        } catch (\PDOException $e) {
            error_log("Erro ao renomear projeto de remanejamento ID {$projeto_id}: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Erro ao renomear projeto.']);
        }
        break;

    case 'duplicate':
        $projeto_id = filter_input(INPUT_POST, 'projeto_id', FILTER_VALIDATE_INT);
        if (!$projeto_id) {
            echo json_encode(['success' => false, 'message' => 'ID do projeto inválido para duplicar.']);
            exit;
        }

        try {
            // Buscar projeto original
            $stmt = $pdo->prepare("SELECT nome_projeto, data_json FROM remanejamentos_projetos WHERE id = :id AND usuario_id = :usuario_id");
            $stmt->bindParam(':id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
            $stmt->execute();
            $original_project = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$original_project) {
                echo json_encode(['success' => false, 'message' => 'Projeto original não encontrado ou você não tem permissão.']);
                exit;
            }

            $new_name = $original_project['nome_projeto'] . " (Cópia)";
            $new_data_json = $original_project['data_json'];

            // Inserir nova cópia
            $stmt = $pdo->prepare("INSERT INTO remanejamentos_projetos (usuario_id, nome_projeto, data_json, created_at, updated_at) VALUES (:usuario_id, :nome_projeto, :data_json, NOW(), NOW())");
            $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
            $stmt->bindParam(':nome_projeto', $new_name, PDO::PARAM_STR);
            $stmt->bindParam(':data_json', $new_data_json, PDO::PARAM_STR);
            $stmt->execute();
            $new_project_id = $pdo->lastInsertId();

            echo json_encode([
                'success' => true,
                'message' => 'Projeto duplicado com sucesso!',
                'novo_projeto' => [
                    'id' => $new_project_id,
                    'nome_projeto' => $new_name,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]
            ]);

        } catch (\PDOException $e) {
            error_log("Erro ao duplicar projeto de remanejamento ID {$projeto_id}: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Erro ao duplicar projeto.']);
        }
        break;

    case 'delete':
        $projeto_id = filter_input(INPUT_POST, 'projeto_id', FILTER_VALIDATE_INT);
        if (!$projeto_id) {
            echo json_encode(['success' => false, 'message' => 'ID do projeto inválido para exclusão.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM remanejamentos_projetos WHERE id = :id AND usuario_id = :usuario_id");
            $stmt->bindParam(':id', $projeto_id, PDO::PARAM_INT);
            $stmt->bindParam(':usuario_id', $logged_user_id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Projeto excluído com sucesso!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Projeto não encontrado ou você não tem permissão para excluí-lo.']);
            }
        } catch (\PDOException $e) {
            error_log("Erro ao excluir projeto de remanejamento ID {$projeto_id}: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Erro ao excluir projeto.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
        break;
}
?>