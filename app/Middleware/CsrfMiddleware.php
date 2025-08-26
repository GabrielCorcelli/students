<?php

namespace App\Middleware;

class CsrfMiddleware
{
    private string $secret;
    
    public function __construct()
    {
        $this->secret = $_ENV['CSRF_SECRET'] ?? 'default-csrf-secret';
    }
    
    public function generateToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
        
        return $token;
    }
    
    public function validateToken(string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Verificar se o token existe na sessão
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Verificar se o token não expirou (24 horas)
        if (time() - $_SESSION['csrf_token_time'] > 86400) {
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }
        
        // Verificar se o token é válido
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        
        // Token válido, remover da sessão para uso único
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        
        return true;
    }
    
    public function validateRequest(): bool
    {
        // Apenas validar para métodos que modificam dados
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return true;
        }
        
        // Obter token do request
        $token = $this->getTokenFromRequest();
        if (!$token) {
            return false;
        }
        
        return $this->validateToken($token);
    }
    
    private function getTokenFromRequest(): ?string
    {
        // Tentar obter do header X-CSRF-TOKEN
        $headers = getallheaders();
        $headerToken = $headers['X-CSRF-TOKEN'] ?? $headers['x-csrf-token'] ?? null;
        if ($headerToken) {
            return $headerToken;
        }
        
        // Tentar obter do campo _token do POST
        if (isset($_POST['_token'])) {
            return $_POST['_token'];
        }
        
        // Tentar obter do campo csrf_token do POST
        if (isset($_POST['csrf_token'])) {
            return $_POST['csrf_token'];
        }
        
        // Tentar obter do JSON body
        $input = file_get_contents('php://input');
        if ($input) {
            $data = json_decode($input, true);
            if (isset($data['_token'])) {
                return $data['_token'];
            }
            if (isset($data['csrf_token'])) {
                return $data['csrf_token'];
            }
        }
        
        return null;
    }
    
    public function handle(): bool
    {
        if (!$this->validateRequest()) {
            $this->sendCsrfErrorResponse();
            return false;
        }
        
        return true;
    }
    
    private function sendCsrfErrorResponse(): void
    {
        http_response_code(419);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'CSRF Token Mismatch',
            'message' => 'Token CSRF inválido ou expirado. Por favor, recarregue a página e tente novamente.'
        ]);
        exit;
    }
    
    public function getTokenField(): string
    {
        $token = $this->generateToken();
        return "<input type=\"hidden\" name=\"_token\" value=\"{$token}\">";
    }
    
    public function getTokenMeta(): string
    {
        $token = $this->generateToken();
        return "<meta name=\"csrf-token\" content=\"{$token}\">";
    }
    
    public function getTokenHeader(): string
    {
        $token = $this->generateToken();
        return "X-CSRF-TOKEN: {$token}";
    }
}
