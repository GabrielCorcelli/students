<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Post;
use App\Services\AuthService;
use App\Middleware\CsrfMiddleware;

class AdminController
{
    private $userModel;
    private $postModel;
    private $authService;
    private $csrfMiddleware;

    public function __construct()
    {
        $this->userModel = new User();
        $this->postModel = new Post();
        $this->authService = new AuthService();
        $this->csrfMiddleware = new CsrfMiddleware();
    }

    /**
     * Get all users with pagination and filtering
     */
    public function getUsers()
    {
        // Verify admin role
        if (!$this->authService->hasRole('admin')) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $search = $_GET['search'] ?? '';
        $role = $_GET['role'] ?? '';
        $status = $_GET['status'] ?? '';

        $users = $this->userModel->getUsersForAdmin($page, $limit, $search, $role, $status);
        
        echo json_encode([
            'users' => $users['data'],
            'total' => $users['total'],
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($users['total'] / $limit)
        ]);
    }

    /**
     * Update user role
     */
    public function updateUserRole($id)
    {
        // Verify admin role
        if (!$this->authService->hasRole('admin')) {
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
        $role = $input['role'] ?? '';

        if (!in_array($role, ['student', 'moderator', 'admin'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid role']);
            return;
        }

        $success = $this->userModel->updateRole($id, $role);
        
        if ($success) {
            echo json_encode(['message' => 'User role updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update user role']);
        }
    }

    /**
     * Update user status (active/inactive)
     */
    public function updateUserStatus($id)
    {
        // Verify admin role
        if (!$this->authService->hasRole('admin')) {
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
        $status = $input['status'] ?? '';

        if (!in_array($status, ['active', 'inactive'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid status']);
            return;
        }

        $success = $this->userModel->updateStatus($id, $status);
        
        if ($success) {
            echo json_encode(['message' => 'User status updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update user status']);
        }
    }

    /**
     * Get system statistics
     */
    public function getStatistics()
    {
        // Verify admin role
        if (!$this->authService->hasRole('admin')) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $stats = [
            'total_users' => $this->userModel->count(),
            'total_posts' => $this->postModel->count(),
            'active_users' => $this->userModel->countByStatus('active'),
            'inactive_users' => $this->userModel->countByStatus('inactive'),
            'users_by_role' => [
                'students' => $this->userModel->countByRole('student'),
                'moderators' => $this->userModel->countByRole('moderator'),
                'admins' => $this->userModel->countByRole('admin')
            ]
        ];

        echo json_encode($stats);
    }

    /**
     * Get audit logs
     */
    public function getAuditLogs()
    {
        // Verify admin role
        if (!$this->authService->hasRole('admin')) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            return;
        }

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $action = $_GET['action'] ?? '';
        $userId = $_GET['user_id'] ?? '';

        // This would typically connect to an audit log table
        // For now, return a placeholder response
        echo json_encode([
            'logs' => [],
            'total' => 0,
            'page' => $page,
            'limit' => $limit
        ]);
    }
}
