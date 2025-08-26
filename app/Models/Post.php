<?php

namespace App\Models;

class Post extends Model
{
    protected string $table = 'posts';
    protected array $fillable = [
        'user_id', 'content', 'tags', 'is_public'
    ];
    protected array $casts = [
        'user_id' => 'int',
        'is_public' => 'bool',
        'tags' => 'json',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    public function getFeed(int $userId, int $page = 1, int $perPage = 15): array
    {
        // Buscar posts de usuários que o usuário segue + posts públicos
        $sql = "SELECT DISTINCT p.*, u.name as author_name, u.avatar_url as author_avatar,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = :user_id) as user_liked
                FROM posts p
                INNER JOIN users u ON p.user_id = u.id
                LEFT JOIN followers f ON (f.following_id = p.user_id AND f.follower_id = :user_id)
                WHERE (p.is_public = 1 OR f.follower_id = :user_id OR p.user_id = :user_id)
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $offset = ($page - 1) * $perPage;
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        return array_map([$this, 'castAttributes'], $results);
    }
    
    public function getPostsByUser(int $userId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['user_id' => $userId]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT p.*, 
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
                FROM {$this->table} p
                WHERE p.user_id = :user_id
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        $data = array_map([$this, 'castAttributes'], $results);
        
        return [
            'data' => $data,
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
    
    public function getPostWithDetails(int $postId, int $userId = null): ?array
    {
        $sql = "SELECT p.*, u.name as author_name, u.avatar_url as author_avatar, u.school as author_school,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count";
        
        if ($userId) {
            $sql .= ", (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = :user_id) as user_liked";
        }
        
        $sql .= " FROM {$this->table} p
                  INNER JOIN users u ON p.user_id = u.id
                  WHERE p.id = :post_id";
        
        $stmt = $this->db->prepare($sql);
        $params = ['post_id' => $postId];
        
        if ($userId) {
            $params['user_id'] = $userId;
        }
        
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return $result ? $this->castAttributes($result) : null;
    }
    
    public function searchPosts(string $query, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} p
                     INNER JOIN users u ON p.user_id = u.id
                     WHERE (p.content LIKE :query OR u.name LIKE :query OR u.school LIKE :query)
                     AND p.is_public = 1";
        
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['query' => "%{$query}%"]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT p.*, u.name as author_name, u.avatar_url as author_avatar,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
                FROM {$this->table} p
                INNER JOIN users u ON p.user_id = u.id
                WHERE (p.content LIKE :query OR u.name LIKE :query OR u.school LIKE :query)
                AND p.is_public = 1
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':query', "%{$query}%");
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        $data = array_map([$this, 'castAttributes'], $results);
        
        return [
            'data' => $data,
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
    
    public function getPostsByTag(string $tag, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM {$this->table} 
                     WHERE JSON_CONTAINS(tags, :tag) AND is_public = 1";
        
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['tag' => json_encode($tag)]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT p.*, u.name as author_name, u.avatar_url as author_avatar,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
                FROM {$this->table} p
                INNER JOIN users u ON p.user_id = u.id
                WHERE JSON_CONTAINS(p.tags, :tag) AND p.is_public = 1
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tag', json_encode($tag));
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        $data = array_map([$this, 'castAttributes'], $results);
        
        return [
            'data' => $data,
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
    
    public function likePost(int $userId, int $postId): bool
    {
        // Verificar se já curtiu
        $sql = "SELECT COUNT(*) FROM likes WHERE user_id = :user_id AND post_id = :post_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'post_id' => $postId
        ]);
        
        if ($stmt->fetchColumn() > 0) {
            return false; // Já curtiu
        }
        
        // Criar like
        $sql = "INSERT INTO likes (user_id, post_id) VALUES (:user_id, :post_id)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'post_id' => $postId
        ]);
    }
    
    public function unlikePost(int $userId, int $postId): bool
    {
        $sql = "DELETE FROM likes WHERE user_id = :user_id AND post_id = :post_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'post_id' => $postId
        ]);
    }
    
    public function getLikes(int $postId): array
    {
        $sql = "SELECT u.id, u.name, u.avatar_url FROM users u
                INNER JOIN likes l ON u.id = l.user_id
                WHERE l.post_id = :post_id
                ORDER BY l.created_at ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['post_id' => $postId]);
        
        return $stmt->fetchAll();
    }
    
    public function getComments(int $postId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $countSql = "SELECT COUNT(*) FROM comments WHERE post_id = :post_id";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(['post_id' => $postId]);
        $total = (int) $countStmt->fetchColumn();
        
        $sql = "SELECT c.*, u.name as author_name, u.avatar_url as author_avatar
                FROM comments c
                INNER JOIN users u ON c.user_id = u.id
                WHERE c.post_id = :post_id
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
    
    public function canUserAccess(int $postId, int $userId): bool
    {
        $post = $this->find($postId);
        if (!$post) {
            return false;
        }
        
        // Se o post é público, qualquer usuário pode acessar
        if ($post['is_public']) {
            return true;
        }
        
        // Se o usuário é o autor, pode acessar
        if ($post['user_id'] === $userId) {
            return true;
        }
        
        // Se o usuário segue o autor, pode acessar
        $userModel = new User();
        return $userModel->isFollowing($userId, $post['user_id']);
    }

    /**
     * Get flagged content for moderation
     */
    public function getFlaggedContent(int $page = 1, int $limit = 20, string $type = ''): array
    {
        $offset = ($page - 1) * $limit;
        $whereConditions = ['p.is_flagged = 1'];
        $params = [];
        
        if (!empty($type) && $type === 'post') {
            $whereConditions[] = "p.id IS NOT NULL";
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        
        $sql = "SELECT p.*, u.name as author_name, u.avatar_url as author_avatar,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
                FROM {$this->table} p
                INNER JOIN users u ON p.user_id = u.id
                {$whereClause}
                ORDER BY p.flagged_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        // Get total count
        $countSql = "SELECT COUNT(*) FROM {$this->table} p 
                     INNER JOIN users u ON p.user_id = u.id 
                     {$whereClause}";
        $countStmt = $this->db->prepare($countSql);
        
        foreach ($params as $key => $value) {
            $countStmt->bindValue(":{$key}", $value);
        }
        
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        return [
            'data' => array_map([$this, 'castAttributes'], $results),
            'total' => $total
        ];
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
                VALUES ('post', :content_id, :reason, :removed_at)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'content_id' => $id,
            'reason' => $reason,
            'removed_at' => date('Y-m-d H:i:s')
        ]);
        
        // Soft delete the post
        return $this->update($id, [
            'deleted_at' => date('Y-m-d H:i:s'),
            'is_flagged' => 0
        ]);
    }

    /**
     * Count flagged posts
     */
    public function countFlagged(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE is_flagged = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    /**
     * Count posts pending review
     */
    public function countPendingReview(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE is_flagged = 1 AND flagged_at IS NOT NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    }
}
