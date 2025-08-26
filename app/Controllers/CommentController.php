<?php

namespace App\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\AuthService;
use App\Middleware\CsrfMiddleware;

class CommentController
{
    private $commentModel;
    private $postModel;
    private $authService;
    private $csrfMiddleware;

    public function __construct()
    {
        $this->commentModel = new Comment();
        $this->postModel = new Post();
        $this->authService = new AuthService();
        $this->csrfMiddleware = new CsrfMiddleware();
    }

    /**
     * Create a new comment
     */
    public function create()
    {
        // Verify user is authenticated
        if (!$this->authService->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $postId = $input['post_id'] ?? '';
        $content = $input['content'] ?? '';
        $parentId = $input['parent_id'] ?? null;

        if (empty($postId) || empty(trim($content))) {
            http_response_code(400);
            echo json_encode(['error' => 'Post ID and content are required']);
            return;
        }

        // Verify post exists
        if (!$this->postModel->find($postId)) {
            http_response_code(404);
            echo json_encode(['error' => 'Post not found']);
            return;
        }

        $userId = $this->authService->getCurrentUserId();
        $comment = $this->commentModel->create([
            'user_id' => $userId,
            'post_id' => $postId,
            'content' => trim($content),
            'parent_id' => $parentId
        ]);

        if ($comment) {
            echo json_encode([
                'message' => 'Comment created successfully',
                'comment' => $comment
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create comment']);
        }
    }

    /**
     * Update a comment
     */
    public function update($id)
    {
        // Verify user is authenticated
        if (!$this->authService->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $content = $input['content'] ?? '';

        if (empty(trim($content))) {
            http_response_code(400);
            echo json_encode(['error' => 'Content is required']);
            return;
        }

        $userId = $this->authService->getCurrentUserId();
        $comment = $this->commentModel->find($id);

        if (!$comment) {
            http_response_code(404);
            echo json_encode(['error' => 'Comment not found']);
            return;
        }

        // Verify user owns the comment or is admin/moderator
        if ($comment['user_id'] != $userId && !$this->authService->hasRole(['admin', 'moderator'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $success = $this->commentModel->update($id, [
            'content' => trim($content),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        if ($success) {
            echo json_encode(['message' => 'Comment updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update comment']);
        }
    }

    /**
     * Delete a comment
     */
    public function delete($id)
    {
        // Verify user is authenticated
        if (!$this->authService->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $userId = $this->authService->getCurrentUserId();
        $comment = $this->commentModel->find($id);

        if (!$comment) {
            http_response_code(404);
            echo json_encode(['error' => 'Comment not found']);
            return;
        }

        // Verify user owns the comment or is admin/moderator
        if ($comment['user_id'] != $userId && !$this->authService->hasRole(['admin', 'moderator'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $success = $this->commentModel->delete($id);

        if ($success) {
            echo json_encode(['message' => 'Comment deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete comment']);
        }
    }

    /**
     * Get comments for a post
     */
    public function getByPost($postId)
    {
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;

        $comments = $this->commentModel->getByPost($postId, $page, $limit);
        
        echo json_encode([
            'comments' => $comments['data'],
            'total' => $comments['total'],
            'page' => $page,
            'limit' => $limit
        ]);
    }

    /**
     * Like/unlike a comment
     */
    public function toggleLike($id)
    {
        // Verify user is authenticated
        if (!$this->authService->isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $userId = $this->authService->getCurrentUserId();
        $comment = $this->commentModel->find($id);

        if (!$comment) {
            http_response_code(404);
            echo json_encode(['error' => 'Comment not found']);
            return;
        }

        $success = $this->commentModel->toggleLike($id, $userId);
        
        if ($success) {
            echo json_encode(['message' => 'Like toggled successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to toggle like']);
        }
    }
}
