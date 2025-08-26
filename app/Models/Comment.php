<?php

namespace App\Models;

class Comment extends Model
{
    protected string $table = 'comments';
    protected array $fillable = [
        'post_id', 'user_id', 'content', 'parent_id'
    ];
    protected array $casts = [
        'post_id' => 'int',
        'user_id' => 'int',
        'parent_id' => 'int',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    public function createComment(array $data): int
    {
        // Validar se o post existe
        $postModel = new Post();
        if (!$postModel->find($data['post_id'])) {
            throw new \InvalidArgumentException('Post não encontrado');
        }
        
        // Validar se o usuário pode acessar o post
        if (!$postModel->canUserAccess($data['post_id'], $data['user_id'])) {
            throw new \InvalidArgumentException('Usuário não tem permissão para comentar neste post');
        }
        
        // Se for um comentário aninhado, validar o comentário pai
        if (isset($data['parent_id']) && $data['parent_id']) {
            $parentComment = $this->find($data['parent_id']);
            if (!$parentComment || $parentComment['post_id'] !== $data['post_id']) {
                throw new \InvalidArgumentException('Comentário pai inválido');
            }
        }
        
        return $this->create($data);
    }
    
    public function getCommentsByPost(int $postId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} WHERE post_id = :post_id";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['post_id' => $postId]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT c.*, u.name as author_name, u.avatar_url as author_avatar,
                       (SELECT COUNT(*) FROM comments WHERE parent_id = c.id) as replies_count
                FROM {$this->table} c
                INNER JOIN users u ON c.user_id = u.id
                WHERE c.post_id = :post_id AND c.parent_id IS NULL
                ORDER BY c.created_at ASC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':post_id', $postId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        
        return [
            'data' => $results,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total)
            ]
        ];
    }
    
    public function getReplies(int $commentId, int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} WHERE parent_id = :comment_id";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['comment_id' => $commentId]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT c.*, u.name as author_name, u.avatar_url as author_avatar
                FROM {$this->table} c
                INNER JOIN users u ON c.user_id = u.id
                WHERE c.parent_id = :comment_id
                ORDER BY c.created_at ASC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':comment_id', $commentId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        
        return [
            'data' => $results,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total)
            ]
        ];
    }
    
    public function getCommentWithAuthor(int $commentId): ?array
    {
        $sql = "SELECT c.*, u.name as author_name, u.avatar_url as author_avatar, u.school as author_school
                FROM {$this->table} c
                INNER JOIN users u ON c.user_id = u.id
                WHERE c.id = :comment_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['comment_id' => $commentId]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    public function updateComment(int $commentId, int $userId, array $data): bool
    {
        // Verificar se o comentário pertence ao usuário
        $comment = $this->find($commentId);
        if (!$comment || $comment['user_id'] !== $userId) {
            throw new \InvalidArgumentException('Comentário não encontrado ou usuário sem permissão');
        }
        
        // Remover campos que não podem ser atualizados
        unset($data['post_id'], $data['user_id'], $data['parent_id']);
        
        return $this->update($commentId, $data);
    }
    
    public function deleteComment(int $commentId, int $userId): bool
    {
        // Verificar se o comentário pertence ao usuário ou se o usuário é admin/moderador
        $comment = $this->find($commentId);
        if (!$comment) {
            throw new \InvalidArgumentException('Comentário não encontrado');
        }
        
        $userModel = new User();
        $canDelete = $comment['user_id'] === $userId || 
                     $userModel->isModerator($userId) || 
                     $userModel->isAdmin($userId);
        
        if (!$canDelete) {
            throw new \InvalidArgumentException('Usuário sem permissão para deletar este comentário');
        }
        
        // Deletar comentário e todas as respostas
        $this->db->beginTransaction();
        
        try {
            // Deletar respostas primeiro
            $sql = "DELETE FROM {$this->table} WHERE parent_id = :comment_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['comment_id' => $commentId]);
            
            // Deletar o comentário principal
            $result = $this->delete($commentId);
            
            $this->db->commit();
            return $result;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    public function getCommentsByUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['user_id' => $userId]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT c.*, p.content as post_content, p.id as post_id
                FROM {$this->table} c
                INNER JOIN posts p ON c.post_id = p.id
                WHERE c.user_id = :user_id
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        
        return [
            'data' => $results,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total)
            ]
        ];
    }
    
    public function searchComments(string $query, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} c
                     INNER JOIN users u ON c.user_id = u.id
                     WHERE c.content LIKE :query";
        
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['query' => "%{$query}%"]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT c.*, u.name as author_name, u.avatar_url as author_avatar,
                       p.content as post_content, p.id as post_id
                FROM {$this->table} c
                INNER JOIN users u ON c.user_id = u.id
                INNER JOIN posts p ON c.post_id = p.id
                WHERE c.content LIKE :query
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':query', "%{$query}%");
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        
        return [
            'data' => $results,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total)
            ]
        ];
    }

    /**
     * Get comments by post with pagination
     */
    public function getByPost(int $postId, int $page = 1, int $limit = 20): array
    {
        return $this->getCommentsByPost($postId, $page, $limit);
    }

    /**
     * Toggle like on comment
     */
    public function toggleLike(int $id, int $userId): bool
    {
        // Check if already liked
        $sql = "SELECT COUNT(*) FROM comment_likes WHERE user_id = :user_id AND comment_id = :comment_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'comment_id' => $id
        ]);
        
        if ($stmt->fetchColumn() > 0) {
            // Unlike
            $sql = "DELETE FROM comment_likes WHERE user_id = :user_id AND comment_id = :comment_id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'user_id' => $userId,
                'comment_id' => $id
            ]);
        } else {
            // Like
            $sql = "INSERT INTO comment_likes (user_id, comment_id) VALUES (:user_id, :comment_id)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'user_id' => $userId,
                'comment_id' => $id
            ]);
        }
    }

    /**
     * Approve flagged content
     */
    public function approveContent(int $id): bool
    {
        return $this->update($id, [
            'is_flagged' => 0,
            'flagged_at' => null,
            'flagged_reason' => null
        ]);
    }

    /**
     * Remove flagged content
     */
    public function removeContent(int $id, string $reason): bool
    {
        // Log the removal reason
        $sql = "INSERT INTO content_removals (content_type, content_id, reason, removed_at) 
                VALUES ('comment', :content_id, :reason, :removed_at)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'content_id' => $id,
            'reason' => $reason,
            'removed_at' => date('Y-m-d H:i:s')
        ]);
        
        // Soft delete the comment
        return $this->update($id, [
            'deleted_at' => date('Y-m-d H:i:s'),
            'is_flagged' => 0
        ]);
    }

    /**
     * Count flagged comments
     */
    public function countFlagged(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE is_flagged = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    /**
     * Count comments pending review
     */
    public function countPendingReview(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE is_flagged = 1 AND flagged_at IS NOT NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    }
}
