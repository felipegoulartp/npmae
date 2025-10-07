<?php
// api/data_source.php - Ponto Central de Acesso aos Dados do Banco de Dados
// -------------------------------------------------------------
// Retorna JSON com todos os dados iniciais necessários ao front-end:
//  - ingredientes (tabela ingredientes)
//  - fichas_tecnicas do usuário logado + seus ingredientes (ingredientes_receitas)
//  - porcoes_padrao
//  - faixas_etarias
// -------------------------------------------------------------

// --- Sessão / Cookies / Erros (API hardened) ---
$session_cookie_path = '/';
@session_set_cookie_params([
    'lifetime' => 0,
    'path' => $session_cookie_path,
    'domain' => $_SERVER['HTTP_HOST'] ?? '',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Lax'
]);
@session_name("CARDAPIOSESSID");
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 0); // não expor erros na API
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../php_error_api.log');

header('Content-Type: application/json; charset=utf-8');

// --- Helpers ---
function json_response($data, $success = true, $http_status_code = 200) {
    http_response_code($http_status_code);
    echo json_encode(['success' => $success, 'data' => $data]);
    exit;
}

// --- Autenticação mínima ---
$logged_user_id = $_SESSION['user_id'] ?? null;
if (!$logged_user_id) {
    json_response(['message' => 'Acesso não autorizado. Sessão inválida.'], false, 403);
}

// --- Conexão com DB (ajuste o caminho se necessário) ---
try {
    require_once __DIR__ . '/../includes/db_connect.php'; // deve definir $pdo (PDO)
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new \RuntimeException("Conexão PDO não foi estabelecida.");
    }
} catch (\Throwable $e) {
    error_log("Erro Crítico de Conexão DB em data_source.php: " . $e->getMessage());
    json_response(['message' => 'Erro interno do servidor ao conectar com a base de dados.'], false, 500);
}

// --- Router de ações ---
$action = $_GET['action'] ?? 'invalid';

switch ($action) {
    case 'get_initial_data':
        try {
            $selectable_items = get_all_selectable_items($pdo, (int)$logged_user_id);
            $portions = get_all_portions($pdo);
            $pnae_refs = get_all_pnae_refs($pdo);

            // Também retornar meta info (versão, timestamp) para cache no front-end
            $meta = [
                'generated_at' => date('c'),
                'items_count' => count($selectable_items['alimentosCompletos'] ?? []),
            ];

            json_response([
                'alimentosCompletos' => $selectable_items['alimentosCompletos'],
                'alimentosIdNomeMap' => $selectable_items['alimentosIdNomeMap'],
                'todasPorcoesDb' => $portions,
                'todosPnaeRef' => $pnae_refs,
                'meta' => $meta
            ]);
        } catch (\Throwable $e) {
            error_log("Erro em get_initial_data (data_source.php): " . $e->getMessage());
            json_response(['message' => 'Falha ao buscar dados iniciais.'], false, 500);
        }
        break;

    default:
        json_response(['message' => 'Ação inválida ou não especificada.'], false, 400);
        break;
}


// ========================================================================
// FUNÇÕES (faça ajustes finos conforme seu esquema real de colunas)
// ========================================================================

/**
 * Busca todos os itens selecionáveis: ingredientes básicos + fichas do usuário (com seus ingredientes).
 *
 * Retorna array com:
 *  - 'alimentosCompletos' => [id => {...}]
 *  - 'alimentosIdNomeMap' => [id => nome]
 */
function get_all_selectable_items(PDO $pdo, int $user_id): array
{
    // Ingredientes base
    $stmt = $pdo->query("SELECT * FROM ingredientes ORDER BY nome ASC");
    // Usar fetchAll e reindexar por id (assumindo coluna id)
    $ingredientes_base = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // normalizar tipos básicos
        $id = (int)$row['id'];
        $row['kcal'] = isset($row['kcal']) ? (float)$row['kcal'] : 0.0;
        $row['proteina'] = isset($row['proteina']) ? (float)$row['proteina'] : 0.0;
        // ... demais colunas mantidas como estão
        $ingredientes_base[$id] = $row;
    }

    // Fichas técnicas do usuário
    $stmt2 = $pdo->prepare("SELECT * FROM fichas_tecnicas WHERE usuario_id = :uid ORDER BY nome ASC");
    $stmt2->execute([':uid' => $user_id]);
    $fichas_tecnicas_usuario = [];
    while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        $id = (int)$row['id'];
        $fichas_tecnicas_usuario[$id] = $row;
    }

    // Ingredientes das fichas (buscar em massa)
    if (!empty($fichas_tecnicas_usuario)) {
        $ficha_ids = array_keys($fichas_tecnicas_usuario);
        $placeholders = implode(',', array_fill(0, count($ficha_ids), '?'));
        $sql = "SELECT * FROM ingredientes_receitas WHERE ficha_tecnica_id IN ($placeholders)";
        $stmt3 = $pdo->prepare($sql);
        $stmt3->execute($ficha_ids);
        while ($row = $stmt3->fetch(PDO::FETCH_ASSOC)) {
            $ficha_id = (int)$row['ficha_tecnica_id'];
            if (!isset($fichas_tecnicas_usuario[$ficha_id]['ingredientes_db'])) {
                $fichas_tecnicas_usuario[$ficha_id]['ingredientes_db'] = [];
            }
            $fichas_tecnicas_usuario[$ficha_id]['ingredientes_db'][] = [
                'foodId' => (string)$row['ingrediente_id'],
                'qty'    => (float)$row['peso_bruto_g'],
                'fc'     => isset($row['fator_coccao']) ? (float)$row['fator_coccao'] : 1.0
            ];
        }
    }

    // Montar estruturas finais para o front-end
    $alimentos_para_js = [];
    $alimentos_id_nome_map = [];

    // Ingredientes base: id => objeto padronizado
    foreach ($ingredientes_base as $id => $data) {
        $id_str = (string)$id;
        $alimentos_id_nome_map[$id_str] = $data['nome'] ?? "Ingrediente #{$id_str}";
        $alimentos_para_js[$id_str] = [
            'id' => $id_str,
            'nome' => $data['nome'] ?? '',
            'porcao_padrao' => 100,
            'isPreparacao' => false,
            'ingredientes' => [] // ingrediente base não tem sub-ingredientes
        ];
        // opcionalmente incluir dados nutricionais no map (não duplicar em listas grandes)
        // necessário se o front-end quiser acesso direto sem outra API
        $alimentos_para_js[$id_str]['nutrientes'] = array_intersect_key($data, array_flip(['kcal','proteina','lipideos','carboidratos']));
    }

    // Fichas do usuário
    foreach ($fichas_tecnicas_usuario as $id => $data) {
        $id_str = (string)$id;
        $alimentos_id_nome_map[$id_str] = $data['nome'] ?? "Ficha #{$id_str}";
        $alimentos_para_js[$id_str] = [
            'id' => $id_str,
            'nome' => $data['nome'] ?? '',
            'porcao_padrao' => isset($data['porcao_padrao_g']) ? (int)$data['porcao_padrao_g'] : 100,
            'isPreparacao' => true,
            'ingredientes' => $data['ingredientes_db'] ?? []
        ];
    }

    // Ordenar por nome para facilitar a busca do front
    uasort($alimentos_para_js, function($a, $b) {
        return strcasecmp($a['nome'] ?? '', $b['nome'] ?? '');
    });

    return [
        'alimentosCompletos' => $alimentos_para_js,
        'alimentosIdNomeMap' => $alimentos_id_nome_map
    ];
}

/**
 * Busca todas as porcoes_padrao do banco e organiza em array [faixa][alimento_id] => porcao_g
 */
function get_all_portions(PDO $pdo): array
{
    $res = [];
    $stmt = $pdo->query("SELECT faixa_etaria_id, alimento_id, porcao_g FROM porcoes_padrao");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $faixa = $row['faixa_etaria_id'];
        $alimento = (string)$row['alimento_id'];
        $res[$faixa][$alimento] = (int)$row['porcao_g'];
    }
    return $res;
}

/**
 * Busca todas as faixas etarias (PNAE refs)
 */
function get_all_pnae_refs(PDO $pdo): array
{
    $res = [];
    $stmt = $pdo->query("SELECT id, nome FROM faixas_etarias ORDER BY id");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $res[$row['id']] = ['faixa' => $row['nome']];
    }
    return $res;
}
