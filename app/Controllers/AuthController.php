<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Middleware\CsrfMiddleware;

class AuthController
{
    private AuthService $authService;
    private CsrfMiddleware $csrfMiddleware;
    
    public function __construct()
    {
        $this->authService = new AuthService();
        $this->csrfMiddleware = new CsrfMiddleware();
    }
    
    public function register(): void
    {
        try {
            // Validar CSRF
            if (!$this->csrfMiddleware->handle()) {
                return;
            }
            
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input) {
                $this->sendErrorResponse('Dados inválidos', 400);
                return;
            }
            
            // Registrar usuário
            $result = $this->authService->register($input);
            
            $this->sendSuccessResponse($result['message'], $result);
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function login(): void
    {
        try {
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input || !isset($input['email']) || !isset($input['password'])) {
                $this->sendErrorResponse('Email e senha são obrigatórios', 400);
                return;
            }
            
            // Fazer login
            $result = $this->authService->login($input['email'], $input['password']);
            
            $this->sendSuccessResponse('Login realizado com sucesso', $result);
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 401);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function logout(): void
    {
        try {
            // Obter usuário autenticado do middleware
            $tokenData = $this->getAuthenticatedUser();
            if (!$tokenData) {
                return;
            }
            
            // Fazer logout
            $this->authService->logout($tokenData['user_id']);
            
            $this->sendSuccessResponse('Logout realizado com sucesso');
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function refresh(): void
    {
        try {
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input || !isset($input['refresh_token'])) {
                $this->sendErrorResponse('Refresh token é obrigatório', 400);
                return;
            }
            
            // Renovar token
            $result = $this->authService->refreshToken($input['refresh_token']);
            
            $this->sendSuccessResponse('Token renovado com sucesso', $result);
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 401);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function activate(string $token): void
    {
        try {
            // Ativar conta
            $this->authService->activateAccount($token);
            
            $this->sendSuccessResponse('Conta ativada com sucesso');
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function changePassword(): void
    {
        try {
            // Validar CSRF
            if (!$this->csrfMiddleware->handle()) {
                return;
            }
            
            // Obter usuário autenticado
            $tokenData = $this->getAuthenticatedUser();
            if (!$tokenData) {
                return;
            }
            
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input || !isset($input['current_password']) || !isset($input['new_password'])) {
                $this->sendErrorResponse('Senha atual e nova senha são obrigatórias', 400);
                return;
            }
            
            // Alterar senha
            $this->authService->changePassword(
                $tokenData['user_id'],
                $input['current_password'],
                $input['new_password']
            );
            
            $this->sendSuccessResponse('Senha alterada com sucesso');
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function requestPasswordReset(): void
    {
        try {
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input || !isset($input['email'])) {
                $this->sendErrorResponse('Email é obrigatório', 400);
                return;
            }
            
            // Solicitar reset de senha
            $this->authService->requestPasswordReset($input['email']);
            
            $this->sendSuccessResponse('Email de reset de senha enviado com sucesso');
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getCsrfToken(): void
    {
        $token = $this->csrfMiddleware->generateToken();
        
        $this->sendSuccessResponse('Token CSRF gerado com sucesso', [
            'csrf_token' => $token
        ]);
    }
    
    private function getJsonInput(): ?array
    {
        $input = file_get_contents('php://input');
        if (!$input) {
            return null;
        }
        
        $data = json_decode($input, true);
        return json_last_error() === JSON_ERROR_NONE ? $data : null;
    }
    
    private function getAuthenticatedUser(): ?array
    {
        // Este método seria chamado pelo middleware de autenticação
        // Por enquanto, retornamos null para simular
        return null;
    }
    
    private function sendSuccessResponse(string $message, array $data = []): void
    {
        http_response_code(200);
        header('Content-Type: application/json');
        
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if (!empty($data)) {
            $response['data'] = $data;
        }
        
        echo json_encode($response);
    }
    
    private function sendErrorResponse(string $message, int $statusCode = 400): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
    }
}
