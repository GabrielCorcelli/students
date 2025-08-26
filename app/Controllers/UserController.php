<?php

namespace App\Controllers;

use App\Models\User;
use App\Middleware\CsrfMiddleware;

class UserController
{
    private User $userModel;
    private CsrfMiddleware $csrfMiddleware;
    
    public function __construct()
    {
        $this->userModel = new User();
        $this->csrfMiddleware = new CsrfMiddleware();
    }
    
    public function getProfile(int $userId): void
    {
        try {
            // Buscar perfil do usuário
            $user = $this->userModel->find($userId);
            if (!$user) {
                $this->sendErrorResponse('Usuário não encontrado', 404);
                return;
            }
            
            $this->sendSuccessResponse('Perfil carregado com sucesso', $user);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function updateProfile(int $userId): void
    {
        try {
            // Validar CSRF
            if (!$this->csrfMiddleware->handle()) {
                return;
            }
            
            // Verificar se o usuário está atualizando seu próprio perfil
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser || $authenticatedUser['user_id'] !== $userId) {
                $this->sendErrorResponse('Acesso negado', 403);
                return;
            }
            
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input) {
                $this->sendErrorResponse('Dados inválidos', 400);
                return;
            }
            
            // Remover campos que não podem ser atualizados
            unset($input['email'], $input['role_id'], $input['is_active']);
            
            // Atualizar perfil
            $success = $this->userModel->updateUser($userId, $input);
            
            if ($success) {
                $updatedUser = $this->userModel->find($userId);
                $this->sendSuccessResponse('Perfil atualizado com sucesso', $updatedUser);
            } else {
                $this->sendErrorResponse('Erro ao atualizar perfil', 500);
            }
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function searchUsers(): void
    {
        try {
            // Obter parâmetros da query string
            $query = $_GET['q'] ?? '';
            $page = (int) ($_GET['page'] ?? 1);
            $limit = (int) ($_GET['limit'] ?? 20);
            
            if (empty($query)) {
                $this->sendErrorResponse('Query de busca é obrigatória', 400);
                return;
            }
            
            // Buscar usuários
            $result = $this->userModel->searchUsers($query, $page, $limit);
            
            $this->sendSuccessResponse('Usuários encontrados com sucesso', $result);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getUsersBySchool(): void
    {
        try {
            // Obter parâmetros da query string
            $school = $_GET['school'] ?? '';
            $limit = (int) ($_GET['limit'] ?? 20);
            
            if (empty($school)) {
                $this->sendErrorResponse('Nome da escola é obrigatório', 400);
                return;
            }
            
            // Buscar usuários por escola
            $users = $this->userModel->getUsersBySchool($school, $limit);
            
            $this->sendSuccessResponse('Usuários encontrados com sucesso', [
                'users' => $users,
                'school' => $school,
                'total' => count($users)
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getUsersByInterests(): void
    {
        try {
            // Obter parâmetros da query string
            $interests = $_GET['interests'] ?? '';
            $limit = (int) ($_GET['limit'] ?? 20);
            
            if (empty($interests)) {
                $this->sendErrorResponse('Interesses são obrigatórios', 400);
                return;
            }
            
            // Converter string de interesses em array
            $interestsArray = explode(',', $interests);
            $interestsArray = array_map('trim', $interestsArray);
            $interestsArray = array_filter($interestsArray);
            
            if (empty($interestsArray)) {
                $this->sendErrorResponse('Interesses inválidos', 400);
                return;
            }
            
            // Buscar usuários por interesses
            $users = $this->userModel->getUsersByInterests($interestsArray, $limit);
            
            $this->sendSuccessResponse('Usuários encontrados com sucesso', [
                'users' => $users,
                'interests' => $interestsArray,
                'total' => count($users)
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function follow(int $userId): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            $followerId = $authenticatedUser['user_id'];
            
            // Verificar se não está tentando seguir a si mesmo
            if ($followerId === $userId) {
                $this->sendErrorResponse('Usuário não pode seguir a si mesmo', 400);
                return;
            }
            
            // Seguir usuário
            $success = $this->userModel->follow($followerId, $userId);
            
            if ($success) {
                $this->sendSuccessResponse('Usuário seguido com sucesso');
            } else {
                $this->sendErrorResponse('Usuário já está sendo seguido', 400);
            }
            
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function unfollow(int $userId): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            $followerId = $authenticatedUser['user_id'];
            
            // Deixar de seguir usuário
            $success = $this->userModel->unfollow($followerId, $userId);
            
            if ($success) {
                $this->sendSuccessResponse('Deixou de seguir o usuário com sucesso');
            } else {
                $this->sendErrorResponse('Usuário não estava sendo seguido', 400);
            }
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getFollowers(int $userId): void
    {
        try {
            // Obter seguidores
            $followers = $this->userModel->getFollowers($userId);
            
            $this->sendSuccessResponse('Seguidores carregados com sucesso', [
                'followers' => $followers,
                'total' => count($followers)
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getFollowing(int $userId): void
    {
        try {
            // Obter usuários que está seguindo
            $following = $this->userModel->getFollowing($userId);
            
            $this->sendSuccessResponse('Usuários seguidos carregados com sucesso', [
                'following' => $following,
                'total' => count($following)
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function isFollowing(int $userId): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            $followerId = $authenticatedUser['user_id'];
            
            // Verificar se está seguindo
            $isFollowing = $this->userModel->isFollowing($followerId, $userId);
            
            $this->sendSuccessResponse('Status de seguindo verificado com sucesso', [
                'is_following' => $isFollowing
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getSuggestedUsers(): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            $userId = $authenticatedUser['user_id'];
            $limit = (int) ($_GET['limit'] ?? 10);
            
            // Buscar usuário atual para obter interesses
            $currentUser = $this->userModel->find($userId);
            if (!$currentUser || empty($currentUser['academic_interests'])) {
                $this->sendErrorResponse('Usuário sem interesses configurados', 400);
                return;
            }
            
            // Buscar usuários com interesses similares
            $suggestedUsers = $this->userModel->getUsersByInterests(
                $currentUser['academic_interests'], 
                $limit
            );
            
            // Filtrar usuários que já está seguindo
            $following = $this->userModel->getFollowing($userId);
            $followingIds = array_column($following, 'id');
            
            $suggestedUsers = array_filter($suggestedUsers, function($user) use ($followingIds, $userId) {
                return !in_array($user['id'], $followingIds) && $user['id'] !== $userId;
            });
            
            $this->sendSuccessResponse('Usuários sugeridos carregados com sucesso', [
                'suggested_users' => array_values($suggestedUsers),
                'total' => count($suggestedUsers)
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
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
