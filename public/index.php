<?php

// Carregar autoloader do Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Carregar variáveis de ambiente
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}

// Configurar headers de segurança
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Configurar CORS para desenvolvimento
if ($_ENV['APP_ENV'] ?? 'development' === 'development') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-TOKEN');
    
    // Responder a requisições OPTIONS (preflight)
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

// Configurar timezone
date_default_timezone_set('America/Sao_Paulo');

// Configurar encoding
mb_internal_encoding('UTF-8');

// Iniciar sessão se necessário
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obter método HTTP e caminho da requisição
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remover /api do início do caminho se existir
if (strpos($path, '/api') === 0) {
    $path = substr($path, 4);
}

// Se não houver caminho, definir como /
if (empty($path)) {
    $path = '/';
}

// Carregar rotas da API
require_once __DIR__ . '/../routes/api.php';

// Despachar a requisição
try {
    Route::dispatch($method, $path);
} catch (Exception $e) {
    // Log do erro
    error_log("Erro na aplicação: " . $e->getMessage());
    
    // Resposta de erro genérica
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Erro interno do servidor',
        'message' => $_ENV['APP_ENV'] === 'development' ? $e->getMessage() : 'Algo deu errado'
    ]);
}
