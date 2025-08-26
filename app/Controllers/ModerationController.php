<?php

namespace App\Controllers;

use App\Models\Post;
use App\Models\Comment;
use App\Models\User;
use App\Services\AuthService;
use App\Middleware\CsrfMiddleware;

class ModerationController
{
    private $postModel;
    private $commentModel;
    private $userModel;
    private $authService;
    private $csrfMiddleware;

    public function __construct()
    {
        $this->postModel = new Post();
        $this->commentModel = new Comment();
        $this->userModel = new User();
        $this->authService = new AuthService();
        $this->csrfMiddleware = new CsrfMiddleware();
    }

    /**
     * Get flagged content for moderation
     */
    public function getFlaggedContent()
    {
        // Verify moderator role
        if (!$this->authService->hasRole(['moderator', 'admin'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $type = $_GET['type'] ?? ''; // 'post' or 'comment'

        $content = $this->postModel->getFlaggedContent($page, $limit, $type);
        
        echo json_encode([
            'content' => $content['data'],
            'total' => $content['total'],
            'page' => $page,
            'limit' => $limit
        ]);
    }

    /**
     * Approve flagged content
     */
    public function approveContent($id)
    {
        // Verify moderator role
        if (!$this->authService->hasRole(['moderator', 'admin'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $type = $input['type'] ?? '';

        if (!in_array($type, ['post', 'comment'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid content type']);
            return;
        }

        $success = false;
        if ($type === 'post') {
            $success = $this->postModel->approveContent($id);
        } else {
            $success = $this->commentModel->approveContent($id);
        }
        
        if ($success) {
            echo json_encode(['message' => 'Content approved successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to approve content']);
        }
    }

    /**
     * Remove flagged content
     */
    public function removeContent($id)
    {
        // Verify moderator role
        if (!$this->authService->hasRole(['moderator', 'admin'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $type = $input['type'] ?? '';
        $reason = $input['reason'] ?? '';

        if (!in_array($type, ['post', 'comment'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid content type']);
            return;
        }

        $success = false;
        if ($type === 'post') {
            $success = $this->postModel->removeContent($id, $reason);
        } else {
            $success = $this->commentModel->removeContent($id, $reason);
        }
        
        if ($success) {
            echo json_encode(['message' => 'Content removed successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to remove content']);
        }
    }

    /**
     * Warn user about content
     */
    public function warnUser($userId)
    {
        // Verify moderator role
        if (!$this->authService->hasRole(['moderator', 'admin'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        // Validate CSRF token
        if (!$this->csrfMiddleware->validateToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $reason = $input['reason'] ?? '';
        $warningType = $input['warning_type'] ?? 'minor'; // minor, major, critical

        if (!in_array($warningType, ['minor', 'major', 'critical'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid warning type']);
            return;
        }

        $success = $this->userModel->addWarning($userId, $reason, $warningType);
        
        if ($success) {
            echo json_encode(['message' => 'Warning issued successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to issue warning']);
        }
    }

    /**
     * Get moderation statistics
     */
    public function getModerationStats()
    {
        // Verify moderator role
        if (!$this->authService->hasRole(['moderator', 'admin'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $stats = [
            'flagged_posts' => $this->postModel->countFlagged(),
            'flagged_comments' => $this->commentModel->countFlagged(),
            'pending_review' => $this->postModel->countPendingReview() + $this->commentModel->countPendingReview()
        ];

        echo json_encode($stats);
    }
}
