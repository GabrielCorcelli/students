<?php

namespace App\Controllers;

use App\Models\Post;
use App\Models\Comment;
use App\Middleware\CsrfMiddleware;

class PostController
{
    private Post $postModel;
    private Comment $commentModel;
    private CsrfMiddleware $csrfMiddleware;
    
    public function __construct()
    {
        $this->postModel = new Post();
        $this->commentModel = new Comment();
        $this->csrfMiddleware = new CsrfMiddleware();
    }
    
    public function getFeed(): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            // Obter parâmetros da query string
            $page = (int) ($_GET['page'] ?? 1);
            $limit = (int) ($_GET['limit'] ?? 15);
            
            // Buscar feed
            $feed = $this->postModel->getFeed($authenticatedUser['user_id'], $page, $limit);
            
            $this->sendSuccessResponse('Feed carregado com sucesso', $feed);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function createPost(): void
    {
        try {
            // Validar CSRF
            if (!$this->csrfMiddleware->handle()) {
                return;
            }
            
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input || !isset($input['content'])) {
                $this->sendErrorResponse('Conteúdo do post é obrigatório', 400);
                return;
            }
            
            // Validar conteúdo
            if (empty(trim($input['content'])) || strlen(trim($input['content'])) > 10000) {
                $this->sendErrorResponse('Conteúdo deve ter entre 1 e 10.000 caracteres', 400);
                return;
            }
            
            // Preparar dados do post
            $postData = [
                'user_id' => $authenticatedUser['user_id'],
                'content' => trim($input['content']),
                'is_public' => $input['is_public'] ?? true
            ];
            
            // Adicionar tags se fornecidas
            if (isset($input['tags']) && is_array($input['tags'])) {
                $postData['tags'] = array_slice($input['tags'], 0, 10); // Máximo 10 tags
            }
            
            // Criar post
            $postId = $this->postModel->create($postData);
            
            // Buscar post criado com detalhes
            $post = $this->postModel->getPostWithDetails($postId, $authenticatedUser['user_id']);
            
            $this->sendSuccessResponse('Post criado com sucesso', $post);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getPost(int $postId): void
    {
        try {
            // Obter usuário autenticado (opcional)
            $authenticatedUser = $this->getAuthenticatedUser();
            $userId = $authenticatedUser ? $authenticatedUser['user_id'] : null;
            
            // Buscar post
            $post = $this->postModel->getPostWithDetails($postId, $userId);
            if (!$post) {
                $this->sendErrorResponse('Post não encontrado', 404);
                return;
            }
            
            // Verificar se o usuário pode acessar o post
            if ($userId && !$this->postModel->canUserAccess($postId, $userId)) {
                $this->sendErrorResponse('Acesso negado a este post', 403);
                return;
            }
            
            $this->sendSuccessResponse('Post carregado com sucesso', $post);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function updatePost(int $postId): void
    {
        try {
            // Validar CSRF
            if (!$this->csrfMiddleware->handle()) {
                return;
            }
            
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            // Buscar post
            $post = $this->postModel->find($postId);
            if (!$post) {
                $this->sendErrorResponse('Post não encontrado', 404);
                return;
            }
            
            // Verificar se o usuário é o autor do post
            if ($post['user_id'] !== $authenticatedUser['user_id']) {
                $this->sendErrorResponse('Apenas o autor pode editar este post', 403);
                return;
            }
            
            // Obter dados do request
            $input = $this->getJsonInput();
            if (!$input) {
                $this->sendErrorResponse('Dados inválidos', 400);
                return;
            }
            
            // Preparar dados para atualização
            $updateData = [];
            
            if (isset($input['content'])) {
                if (empty(trim($input['content']))) {
                    $this->sendErrorResponse('Conteúdo não pode estar vazio', 400);
                    return;
                }
                $updateData['content'] = trim($input['content']);
            }
            
            if (isset($input['is_public'])) {
                $updateData['is_public'] = (bool) $input['is_public'];
            }
            
            if (isset($input['tags']) && is_array($input['tags'])) {
                $updateData['tags'] = array_slice($input['tags'], 0, 10);
            }
            
            if (empty($updateData)) {
                $this->sendErrorResponse('Nenhum dado para atualizar', 400);
                return;
            }
            
            // Atualizar post
            $success = $this->postModel->update($postId, $updateData);
            
            if ($success) {
                $updatedPost = $this->postModel->getPostWithDetails($postId, $authenticatedUser['user_id']);
                $this->sendSuccessResponse('Post atualizado com sucesso', $updatedPost);
            } else {
                $this->sendErrorResponse('Erro ao atualizar post', 500);
            }
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function deletePost(int $postId): void
    {
        try {
            // Validar CSRF
            if (!$this->csrfMiddleware->handle()) {
                return;
            }
            
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            // Buscar post
            $post = $this->postModel->find($postId);
            if (!$post) {
                $this->sendErrorResponse('Post não encontrado', 404);
                return;
            }
            
            // Verificar se o usuário é o autor do post ou tem permissão de moderador
            $userModel = new \App\Models\User();
            $canDelete = $post['user_id'] === $authenticatedUser['user_id'] || 
                         $userModel->isModerator($authenticatedUser['user_id']);
            
            if (!$canDelete) {
                $this->sendErrorResponse('Acesso negado para deletar este post', 403);
                return;
            }
            
            // Deletar post
            $success = $this->postModel->delete($postId);
            
            if ($success) {
                $this->sendSuccessResponse('Post deletado com sucesso');
            } else {
                $this->sendErrorResponse('Erro ao deletar post', 500);
            }
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function likePost(int $postId): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            // Verificar se o post existe
            $post = $this->postModel->find($postId);
            if (!$post) {
                $this->sendErrorResponse('Post não encontrado', 404);
                return;
            }
            
            // Verificar se o usuário pode acessar o post
            if (!$this->postModel->canUserAccess($postId, $authenticatedUser['user_id'])) {
                $this->sendErrorResponse('Acesso negado a este post', 403);
                return;
            }
            
            // Curtir post
            $success = $this->postModel->likePost($authenticatedUser['user_id'], $postId);
            
            if ($success) {
                $this->sendSuccessResponse('Post curtido com sucesso');
            } else {
                $this->sendErrorResponse('Post já foi curtido', 400);
            }
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function unlikePost(int $postId): void
    {
        try {
            // Obter usuário autenticado
            $authenticatedUser = $this->getAuthenticatedUser();
            if (!$authenticatedUser) {
                $this->sendErrorResponse('Usuário não autenticado', 401);
                return;
            }
            
            // Deixar de curtir post
            $success = $this->postModel->unlikePost($authenticatedUser['user_id'], $postId);
            
            if ($success) {
                $this->sendSuccessResponse('Curtida removida com sucesso');
            } else {
                $this->sendErrorResponse('Post não estava curtido', 400);
            }
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getLikes(int $postId): void
    {
        try {
            // Verificar se o post existe
            $post = $this->postModel->find($postId);
            if (!$post) {
                $this->sendErrorResponse('Post não encontrado', 404);
                return;
            }
            
            // Obter curtidas
            $likes = $this->postModel->getLikes($postId);
            
            $this->sendSuccessResponse('Curtidas carregadas com sucesso', [
                'likes' => $likes,
                'total' => count($likes)
            ]);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getComments(int $postId): void
    {
        try {
            // Verificar se o post existe
            $post = $this->postModel->find($postId);
            if (!$post) {
                $this->sendErrorResponse('Post não encontrado', 404);
                return;
            }
            
            // Obter parâmetros da query string
            $page = (int) ($_GET['page'] ?? 1);
            $limit = (int) ($_GET['limit'] ?? 20);
            
            // Obter comentários
            $comments = $this->postModel->getComments($postId, $page, $limit);
            
            $this->sendSuccessResponse('Comentários carregados com sucesso', $comments);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function searchPosts(): void
    {
        try {
            // Obter parâmetros da query string
            $query = $_GET['q'] ?? '';
            $page = (int) ($_GET['page'] ?? 1);
            $limit = (int) ($_GET['limit'] ?? 15);
            
            if (empty($query)) {
                $this->sendErrorResponse('Query de busca é obrigatória', 400);
                return;
            }
            
            // Buscar posts
            $result = $this->postModel->searchPosts($query, $page, $limit);
            
            $this->sendSuccessResponse('Posts encontrados com sucesso', $result);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getPostsByTag(): void
    {
        try {
            // Obter parâmetros da query string
            $tag = $_GET['tag'] ?? '';
            $page = (int) ($_GET['page'] ?? 1);
            $limit = (int) ($_GET['limit'] ?? 15);
            
            if (empty($tag)) {
                $this->sendErrorResponse('Tag é obrigatória', 400);
                return;
            }
            
            // Buscar posts por tag
            $result = $this->postModel->getPostsByTag($tag, $page, $limit);
            
            $this->sendSuccessResponse('Posts encontrados com sucesso', $result);
            
        } catch (\Exception $e) {
            $this->sendErrorResponse('Erro interno do servidor', 500);
        }
    }
    
    public function getPostsByUser(int $userId): void
    {
        try {
            // Obter parâmetros da query string
            $page = (int) ($_GET['page'] ?? 1);
            $limit = (int) ($_GET['limit'] ?? 15);
            
            // Buscar posts do usuário
            $result = $this->postModel->getPostsByUser($userId, $page, $limit);
            
            $this->sendSuccessResponse('Posts do usuário carregados com sucesso', $result);
            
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
