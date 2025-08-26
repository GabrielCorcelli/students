<?php

namespace App\Models;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name', 'email', 'password_hash', 'age', 'school', 
        'academic_interests', 'avatar_url', 'bio', 'is_active', 
        'email_verified_at', 'role_id'
    ];
    protected array $casts = [
        'age' => 'int',
        'is_active' => 'bool',
        'academic_interests' => 'json',
        'email_verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }
    
    public function findActiveByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email AND is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        
        $result = $stmt->fetch();
        return $result ? $this->castAttributes($result) : null;
    }
    
    public function createUser(array $data): int
    {
        // Validar idade mínima
        if ($data['age'] < 13 || $data['age'] > 25) {
            throw new \InvalidArgumentException('Idade deve estar entre 13 e 25 anos');
        }
        
        // Hash da senha
        $data['password_hash'] = password_hash($data['password'], PASSWORD_ARGON2ID);
        unset($data['password']);
        
        // Definir role padrão como estudante
        if (!isset($data['role_id'])) {
            $data['role_id'] = 3; // student
        }
        
        return $this->create($data);
    }
    
    public function updateUser(int $id, array $data): bool
    {
        // Se estiver atualizando a senha, fazer hash
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_ARGON2ID);
            unset($data['password']);
        }
        
        // Validar idade se estiver sendo atualizada
        if (isset($data['age']) && ($data['age'] < 13 || $data['age'] > 25)) {
            throw new \InvalidArgumentException('Idade deve estar entre 13 e 25 anos');
        }
        
        return $this->update($id, $data);
    }
    
    public function verifyPassword(string $email, string $password): bool
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return false;
        }
        
        return password_verify($password, $user['password_hash']);
    }
    
    public function getFollowers(int $userId): array
    {
        $sql = "SELECT u.* FROM users u 
                INNER JOIN followers f ON u.id = f.follower_id 
                WHERE f.following_id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        
        $results = $stmt->fetchAll();
        return array_map([$this, 'castAttributes'], $results);
    }
    
    public function getFollowing(int $userId): array
    {
        $sql = "SELECT u.* FROM users u 
                INNER JOIN followers f ON u.id = f.following_id 
                WHERE f.follower_id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        
        $results = $stmt->fetchAll();
        return array_map([$this, 'castAttributes'], $results);
    }
    
    public function follow(int $followerId, int $followingId): bool
    {
        // Verificar se não está seguindo a si mesmo
        if ($followerId === $followingId) {
            throw new \InvalidArgumentException('Usuário não pode seguir a si mesmo');
        }
        
        // Verificar se já está seguindo
        $sql = "SELECT COUNT(*) FROM followers WHERE follower_id = :follower_id AND following_id = :following_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'follower_id' => $followerId,
            'following_id' => $followingId
        ]);
        
        if ($stmt->fetchColumn() > 0) {
            return false; // Já está seguindo
        }
        
        // Criar relacionamento de follow
        $sql = "INSERT INTO followers (follower_id, following_id) VALUES (:follower_id, :following_id)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'follower_id' => $followerId,
            'following_id' => $followingId
        ]);
    }
    
    public function unfollow(int $followerId, int $followingId): bool
    {
        $sql = "DELETE FROM followers WHERE follower_id = :follower_id AND following_id = :following_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'follower_id' => $followerId,
            'following_id' => $followingId
        ]);
    }
    
    public function isFollowing(int $followerId, int $followingId): bool
    {
        $sql = "SELECT COUNT(*) FROM followers WHERE follower_id = :follower_id AND following_id = :following_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'follower_id' => $followerId,
            'following_id' => $followingId
        ]);
        
        return $stmt->fetchColumn() > 0;
    }
    
    public function getUsersBySchool(string $school, int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE school = :school AND is_active = 1 LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':school', $school);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        return array_map([$this, 'castAttributes'], $results);
    }
    
    public function getUsersByInterests(array $interests, int $limit = 20): array
    {
        $placeholders = str_repeat('?,', count($interests) - 1) . '?';
        $sql = "SELECT * FROM {$this->table} 
                WHERE JSON_OVERLAPS(academic_interests, JSON_ARRAY({$placeholders})) 
                AND is_active = 1 
                LIMIT ?";
        
        $params = array_merge($interests, [$limit]);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        $results = $stmt->fetchAll();
        return array_map([$this, 'castAttributes'], $results);
    }
    
    public function searchUsers(string $query, int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE (name LIKE :query OR school LIKE :query OR bio LIKE :query) 
                AND is_active = 1 
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':query', "%{$query}%");
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        return array_map([$this, 'castAttributes'], $results);
    }
    
    public function getRole(int $userId): ?array
    {
        $sql = "SELECT r.* FROM roles r 
                INNER JOIN users u ON r.id = u.role_id 
                WHERE u.id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    public function hasRole(int $userId, string $roleName): bool
    {
        $role = $this->getRole($userId);
        return $role && $role['name'] === $roleName;
    }
    
    public function isAdmin(int $userId): bool
    {
        return $this->hasRole($userId, 'admin');
    }
    
    public function isModerator(int $userId): bool
    {
        return $this->hasRole($userId, 'moderator') || $this->isAdmin($userId);
    }

    /**
     * Get users for admin management
     */
    public function getUsersForAdmin(int $page = 1, int $limit = 20, string $search = '', string $role = '', string $status = ''): array
    {
        $offset = ($page - 1) * $limit;
        $whereConditions = [];
        $params = [];
        
        if (!empty($search)) {
            $whereConditions[] = "(name LIKE :search OR email LIKE :search OR school LIKE :search)";
            $params['search'] = "%{$search}%";
        }
        
        if (!empty($role)) {
            $whereConditions[] = "r.name = :role";
            $params['role'] = $role;
        }
        
        if (!empty($status)) {
            $whereConditions[] = "is_active = :status";
            $params['status'] = $status === 'active' ? 1 : 0;
        }
        
        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        $sql = "SELECT u.*, r.name as role_name FROM {$this->table} u 
                LEFT JOIN roles r ON u.role_id = r.id 
                {$whereClause} 
                ORDER BY u.created_at DESC 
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
        $countSql = "SELECT COUNT(*) FROM {$this->table} u 
                     LEFT JOIN roles r ON u.role_id = r.id 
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
     * Update user role
     */
    public function updateRole(int $id, string $role): bool
    {
        $roleId = $this->getRoleIdByName($role);
        if (!$roleId) {
            return false;
        }
        
        return $this->update($id, ['role_id' => $roleId]);
    }

    /**
     * Update user status
     */
    public function updateStatus(int $id, string $status): bool
    {
        $isActive = $status === 'active' ? 1 : 0;
        return $this->update($id, ['is_active' => $isActive]);
    }

    /**
     * Count users by status
     */
    public function countByStatus(string $status): int
    {
        $isActive = $status === 'active' ? 1 : 0;
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE is_active = :status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $isActive]);
        return $stmt->fetchColumn();
    }

    /**
     * Count users by role
     */
    public function countByRole(string $role): int
    {
        $roleId = $this->getRoleIdByName($role);
        if (!$roleId) {
            return 0;
        }
        
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE role_id = :role_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['role_id' => $roleId]);
        return $stmt->fetchColumn();
    }

    /**
     * Add warning to user
     */
    public function addWarning(int $userId, string $reason, string $warningType): bool
    {
        $sql = "INSERT INTO user_warnings (user_id, reason, warning_type, created_at) 
                VALUES (:user_id, :reason, :warning_type, :created_at)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'reason' => $reason,
            'warning_type' => $warningType,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get role ID by name
     */
    private function getRoleIdByName(string $roleName): ?int
    {
        $sql = "SELECT id FROM roles WHERE name = :name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['name' => $roleName]);
        $result = $stmt->fetchColumn();
        return $result ?: null;
    }
}
