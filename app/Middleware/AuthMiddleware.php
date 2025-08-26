<?php

namespace App\Middleware;

use App\Services\AuthService;

class AuthMiddleware
{
    private AuthService $authService;
    
    public function __construct()
    {
        $this->authService = new AuthService();
    }
    
    public function handle(): ?array
    {
        // Obter token do header Authorization
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        
        if (!$authHeader) {
            $this->sendUnauthorizedResponse('Token de autenticação não fornecido');
            return null;
        }
        
        // Verificar formato do header
        if (!preg_match('/^Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $this->sendUnauthorizedResponse('Formato de token inválido');
            return null;
        }
        
        $token = $matches[1];
        
        // Validar token
        $tokenData = $this->authService->validateToken($token);
        if (!$tokenData) {
            $this->sendUnauthorizedResponse('Token inválido ou expirado');
            return null;
        }
        
        // Retornar dados do usuário autenticado
        return $tokenData;
    }
    
    public function requireRole(string $roleName): callable
    {
        return function () use ($roleName) {
            $tokenData = $this->handle();
            if (!$tokenData) {
                return null;
            }
            
            // Verificar se o usuário tem a role necessária
            $userModel = new \App\Models\User();
            if (!$userModel->hasRole($tokenData['user_id'], $roleName)) {
                $this->sendForbiddenResponse('Acesso negado. Permissão insuficiente.');
                return null;
            }
            
            return $tokenData;
        };
    }
    
    public function requireAdmin(): callable
    {
        return $this->requireRole('admin');
    }
    
    public function requireModerator(): callable
    {
        return $this->requireRole('moderator');
    }
    
    public function requireStudent(): callable
    {
        return $this->requireRole('student');
    }
    
    private function sendUnauthorizedResponse(string $message): void
    {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Unauthorized',
            'message' => $message
        ]);
        exit;
    }
    
    private function sendForbiddenResponse(string $message): void
    {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Forbidden',
            'message' => $message
        ]);
        exit;
    }
}
