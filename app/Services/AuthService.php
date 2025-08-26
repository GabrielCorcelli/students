<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Ramsey\Uuid\Uuid;

class AuthService
{
    private array $config;
    private User $userModel;
    
    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/jwt.php';
        $this->userModel = new User();
    }
    
    public function register(array $data): array
    {
        // Validações
        $this->validateRegistrationData($data);
        
        // Verificar se o email já existe
        if ($this->userModel->findByEmail($data['email'])) {
            throw new \InvalidArgumentException('Email já está em uso');
        }
        
        // Verificar se a escola é válida (implementar validação específica se necessário)
        if (empty($data['school']) || strlen($data['school']) < 2) {
            throw new \InvalidArgumentException('Nome da escola é obrigatório e deve ter pelo menos 2 caracteres');
        }
        
        // Verificar interesses acadêmicos
        if (empty($data['academic_interests']) || !is_array($data['academic_interests'])) {
            throw new \InvalidArgumentException('Interesses acadêmicos são obrigatórios');
        }
        
        // Criar usuário
        $userId = $this->userModel->createUser($data);
        
        // Gerar token de ativação
        $activationToken = $this->generateActivationToken($userId);
        
        // Enviar email de ativação (implementar serviço de email)
        // $this->sendActivationEmail($data['email'], $activationToken);
        
        return [
            'success' => true,
            'message' => 'Usuário registrado com sucesso. Verifique seu email para ativar a conta.',
            'user_id' => $userId
        ];
    }
    
    public function login(string $email, string $password): array
    {
        // Validações básicas
        if (empty($email) || empty($password)) {
            throw new \InvalidArgumentException('Email e senha são obrigatórios');
        }
        
        // Verificar se o usuário existe e está ativo
        $user = $this->userModel->findActiveByEmail($email);
        if (!$user) {
            throw new \InvalidArgumentException('Credenciais inválidas');
        }
        
        // Verificar senha
        if (!$this->userModel->verifyPassword($email, $password)) {
            throw new \InvalidArgumentException('Credenciais inválidas');
        }
        
        // Gerar tokens
        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user['id']);
        
        // Salvar refresh token no banco
        $this->saveRefreshToken($user['id'], $refreshToken);
        
        return [
            'success' => true,
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => $this->config['expiration']
        ];
    }
    
    public function refreshToken(string $refreshToken): array
    {
        // Verificar se o refresh token é válido
        $tokenData = $this->validateRefreshToken($refreshToken);
        if (!$tokenData) {
            throw new \InvalidArgumentException('Refresh token inválido');
        }
        
        // Buscar usuário
        $user = $this->userModel->find($tokenData['user_id']);
        if (!$user) {
            throw new \InvalidArgumentException('Usuário não encontrado');
        }
        
        // Gerar novo access token
        $newAccessToken = $this->generateAccessToken($user);
        
        return [
            'success' => true,
            'access_token' => $newAccessToken,
            'expires_in' => $this->config['expiration']
        ];
    }
    
    public function logout(int $userId): bool
    {
        // Revogar refresh token
        $this->revokeRefreshToken($userId);
        
        return true;
    }
    
    public function validateToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->config['secret'], $this->config['algorithm']));
            
            // Verificar se o usuário ainda existe e está ativo
            $user = $this->userModel->find($decoded->user_id);
            if (!$user || !$user['is_active']) {
                return null;
            }
            
            return [
                'user_id' => $decoded->user_id,
                'email' => $decoded->email,
                'role' => $decoded->role,
                'iat' => $decoded->iat,
                'exp' => $decoded->exp
            ];
        } catch (ExpiredException $e) {
            return null;
        } catch (SignatureInvalidException $e) {
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
    
    public function activateAccount(string $token): bool
    {
        // Buscar token de ativação
        $activationData = $this->getActivationToken($token);
        if (!$activationData) {
            throw new \InvalidArgumentException('Token de ativação inválido');
        }
        
        // Verificar se não expirou
        if (strtotime($activationData['expires_at']) < time()) {
            throw new \InvalidArgumentException('Token de ativação expirado');
        }
        
        // Ativar usuário
        $this->userModel->updateUser($activationData['user_id'], [
            'is_active' => true,
            'email_verified_at' => date('Y-m-d H:i:s')
        ]);
        
        // Remover token de ativação
        $this->removeActivationToken($token);
        
        return true;
    }
    
    private function validateRegistrationData(array $data): void
    {
        $requiredFields = ['name', 'email', 'password', 'age', 'school', 'academic_interests'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Campo {$field} é obrigatório");
            }
        }
        
        // Validar email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Email inválido');
        }
        
        // Validar senha (mínimo 12 caracteres, letras, números e símbolos)
        if (strlen($data['password']) < 12) {
            throw new \InvalidArgumentException('Senha deve ter pelo menos 12 caracteres');
        }
        
        if (!preg_match('/^(?=.*[a-zA-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/', $data['password'])) {
            throw new \InvalidArgumentException('Senha deve conter letras, números e símbolos');
        }
        
        // Validar idade
        if ($data['age'] < 13 || $data['age'] > 25) {
            throw new \InvalidArgumentException('Idade deve estar entre 13 e 25 anos');
        }
        
        // Validar nome
        if (strlen($data['name']) < 2 || strlen($data['name']) > 255) {
            throw new \InvalidArgumentException('Nome deve ter entre 2 e 255 caracteres');
        }
    }
    
    private function generateAccessToken(array $user): string
    {
        $payload = [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role_id'],
            'iat' => time(),
            'exp' => time() + $this->config['expiration'],
            'iss' => $this->config['issuer'],
            'aud' => $this->config['audience']
        ];
        
        return JWT::encode($payload, $this->config['secret'], $this->config['algorithm']);
    }
    
    private function generateRefreshToken(int $userId): string
    {
        return Uuid::uuid4()->toString();
    }
    
    private function generateActivationToken(int $userId): string
    {
        return Uuid::uuid4()->toString();
    }
    
    private function saveRefreshToken(int $userId, string $token): bool
    {
        $sql = "INSERT INTO refresh_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)";
        $stmt = $this->userModel->raw($sql, [
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => date('Y-m-d H:i:s', time() + $this->config['refresh_expiration'])
        ]);
        
        return $stmt->rowCount() > 0;
    }
    
    private function validateRefreshToken(string $token): ?array
    {
        $sql = "SELECT * FROM refresh_tokens WHERE token = :token AND is_revoked = 0 AND expires_at > NOW()";
        $stmt = $this->userModel->raw($sql, ['token' => $token]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    private function revokeRefreshToken(int $userId): bool
    {
        $sql = "UPDATE refresh_tokens SET is_revoked = 1 WHERE user_id = :user_id";
        $stmt = $this->userModel->raw($sql, ['user_id' => $userId]);
        
        return $stmt->rowCount() > 0;
    }
    
    private function getActivationToken(string $token): ?array
    {
        $sql = "SELECT * FROM activation_tokens WHERE token = :token";
        $stmt = $this->userModel->raw($sql, ['token' => $token]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    private function removeActivationToken(string $token): bool
    {
        $sql = "DELETE FROM activation_tokens WHERE token = :token";
        $stmt = $this->userModel->raw($sql, ['token' => $token]);
        
        return $stmt->rowCount() > 0;
    }
    
    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        // Buscar usuário
        $user = $this->userModel->find($userId);
        if (!$user) {
            throw new \InvalidArgumentException('Usuário não encontrado');
        }
        
        // Verificar senha atual
        if (!$this->userModel->verifyPassword($user['email'], $currentPassword)) {
            throw new \InvalidArgumentException('Senha atual incorreta');
        }
        
        // Validar nova senha
        if (strlen($newPassword) < 12) {
            throw new \InvalidArgumentException('Nova senha deve ter pelo menos 12 caracteres');
        }
        
        if (!preg_match('/^(?=.*[a-zA-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/', $newPassword)) {
            throw new \InvalidArgumentException('Nova senha deve conter letras, números e símbolos');
        }
        
        // Atualizar senha
        return $this->userModel->updateUser($userId, ['password' => $newPassword]);
    }
    
    public function requestPasswordReset(string $email): bool
    {
        // Verificar se o usuário existe
        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            // Por segurança, não revelar se o email existe ou não
            return true;
        }
        
        // Gerar token de reset
        $resetToken = Uuid::uuid4()->toString();
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hora
        
        // Salvar token no banco (implementar tabela password_reset_tokens)
        // $this->savePasswordResetToken($user['id'], $resetToken, $expiresAt);
        
        // Enviar email de reset (implementar serviço de email)
        // $this->sendPasswordResetEmail($email, $resetToken);
        
        return true;
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated()
    {
        $headers = getallheaders();
        $token = $headers['Authorization'] ?? '';
        
        if (empty($token) || !str_starts_with($token, 'Bearer ')) {
            return false;
        }
        
        $token = substr($token, 7);
        
        try {
            $decoded = $this->validateToken($token);
            return !empty($decoded);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get current user ID from token
     */
    public function getCurrentUserId()
    {
        $headers = getallheaders();
        $token = $headers['Authorization'] ?? '';
        
        if (empty($token) || !str_starts_with($token, 'Bearer ')) {
            return null;
        }
        
        $token = substr($token, 7);
        
        try {
            $decoded = $this->validateToken($token);
            return $decoded['user_id'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Check if user has specific role(s)
     */
    public function hasRole($roles)
    {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return false;
        }
        
        $user = $this->userModel->find($userId);
        if (!$user) {
            return false;
        }
        
        if (is_array($roles)) {
            return in_array($user['role_id'], $roles);
        }
        
        return $user['role_id'] === $roles;
    }
}
