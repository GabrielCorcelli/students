<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use App\Models\User;

class UserTest extends TestCase
{
    private User $userModel;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->userModel = new User();
    }
    
    public function testCreateUserWithValidData()
    {
        $userData = [
            'name' => 'João Silva',
            'email' => 'joao@example.com',
            'password' => 'Senha123!@#',
            'age' => 16,
            'school' => 'Escola Estadual São Paulo',
            'academic_interests' => ['Matemática', 'Física', 'Programação']
        ];
        
        $userId = $this->userModel->createUser($userData);
        
        $this->assertIsInt($userId);
        $this->assertGreaterThan(0, $userId);
    }
    
    public function testCreateUserWithInvalidAge()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Idade deve estar entre 13 e 25 anos');
        
        $userData = [
            'name' => 'João Silva',
            'email' => 'joao@example.com',
            'password' => 'Senha123!@#',
            'age' => 12, // Idade inválida
            'school' => 'Escola Estadual São Paulo',
            'academic_interests' => ['Matemática', 'Física']
        ];
        
        $this->userModel->createUser($userData);
    }
    
    public function testCreateUserWithWeakPassword()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Senha deve ter pelo menos 12 caracteres');
        
        $userData = [
            'name' => 'João Silva',
            'email' => 'joao@example.com',
            'password' => '123', // Senha muito curta
            'age' => 16,
            'school' => 'Escola Estadual São Paulo',
            'academic_interests' => ['Matemática', 'Física']
        ];
        
        $this->userModel->createUser($userData);
    }
    
    public function testVerifyPasswordWithValidCredentials()
    {
        // Primeiro criar um usuário
        $userData = [
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'password' => 'Senha123!@#',
            'age' => 17,
            'school' => 'Escola Municipal Santos',
            'academic_interests' => ['História', 'Geografia']
        ];
        
        $this->userModel->createUser($userData);
        
        // Verificar se a senha é válida
        $isValid = $this->userModel->verifyPassword('maria@example.com', 'Senha123!@#');
        
        $this->assertTrue($isValid);
    }
    
    public function testVerifyPasswordWithInvalidCredentials()
    {
        $isValid = $this->userModel->verifyPassword('usuario@inexistente.com', 'senha123');
        
        $this->assertFalse($isValid);
    }
    
    public function testFollowUser()
    {
        // Criar dois usuários
        $user1Data = [
            'name' => 'Pedro Costa',
            'email' => 'pedro@example.com',
            'password' => 'Senha123!@#',
            'age' => 15,
            'school' => 'Escola Técnica',
            'academic_interests' => ['Química', 'Biologia']
        ];
        
        $user2Data = [
            'name' => 'Ana Lima',
            'email' => 'ana@example.com',
            'password' => 'Senha123!@#',
            'age' => 16,
            'school' => 'Escola Técnica',
            'academic_interests' => ['Química', 'Biologia']
        ];
        
        $user1Id = $this->userModel->createUser($user1Data);
        $user2Id = $this->userModel->createUser($user2Data);
        
        // Usuário 1 segue usuário 2
        $success = $this->userModel->follow($user1Id, $user2Id);
        
        $this->assertTrue($success);
        
        // Verificar se está seguindo
        $isFollowing = $this->userModel->isFollowing($user1Id, $user2Id);
        $this->assertTrue($isFollowing);
    }
    
    public function testFollowSelf()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Usuário não pode seguir a si mesmo');
        
        $this->userModel->follow(1, 1);
    }
    
    public function testGetUsersBySchool()
    {
        // Criar usuários da mesma escola
        $schoolName = 'Escola Modelo';
        
        $user1Data = [
            'name' => 'Carlos Silva',
            'email' => 'carlos@example.com',
            'password' => 'Senha123!@#',
            'age' => 14,
            'school' => $schoolName,
            'academic_interests' => ['Matemática']
        ];
        
        $user2Data = [
            'name' => 'Fernanda Costa',
            'email' => 'fernanda@example.com',
            'password' => 'Senha123!@#',
            'age' => 15,
            'school' => $schoolName,
            'academic_interests' => ['Português']
        ];
        
        $this->userModel->createUser($user1Data);
        $this->userModel->createUser($user2Data);
        
        // Buscar usuários da escola
        $users = $this->userModel->getUsersBySchool($schoolName);
        
        $this->assertIsArray($users);
        $this->assertGreaterThanOrEqual(2, count($users));
        
        foreach ($users as $user) {
            $this->assertEquals($schoolName, $user['school']);
        }
    }
    
    public function testGetUsersByInterests()
    {
        $interests = ['Programação', 'Tecnologia'];
        
        // Criar usuários com interesses similares
        $user1Data = [
            'name' => 'Lucas Tech',
            'email' => 'lucas@example.com',
            'password' => 'Senha123!@#',
            'age' => 16,
            'school' => 'Escola Técnica',
            'academic_interests' => $interests
        ];
        
        $user2Data = [
            'name' => 'Julia Dev',
            'email' => 'julia@example.com',
            'password' => 'Senha123!@#',
            'age' => 17,
            'school' => 'Escola Técnica',
            'academic_interests' => ['Programação', 'Matemática']
        ];
        
        $this->userModel->createUser($user1Data);
        $this->userModel->createUser($user2Data);
        
        // Buscar usuários por interesses
        $users = $this->userModel->getUsersByInterests($interests);
        
        $this->assertIsArray($users);
        $this->assertGreaterThanOrEqual(1, count($users));
        
        // Verificar se pelo menos um dos interesses está presente
        foreach ($users as $user) {
            $hasCommonInterest = false;
            foreach ($interests as $interest) {
                if (in_array($interest, $user['academic_interests'])) {
                    $hasCommonInterest = true;
                    break;
                }
            }
            $this->assertTrue($hasCommonInterest);
        }
    }
    
    public function testSearchUsers()
    {
        $query = 'Silva';
        
        // Criar usuários com nomes que contenham a query
        $user1Data = [
            'name' => 'João Silva',
            'email' => 'joao.silva@example.com',
            'password' => 'Senha123!@#',
            'age' => 16,
            'school' => 'Escola A',
            'academic_interests' => ['Matemática']
        ];
        
        $user2Data = [
            'name' => 'Maria Silva Costa',
            'email' => 'maria.silva@example.com',
            'password' => 'Senha123!@#',
            'age' => 17,
            'school' => 'Escola B',
            'academic_interests' => ['História']
        ];
        
        $this->userModel->createUser($user1Data);
        $this->userModel->createUser($user2Data);
        
        // Buscar usuários
        $users = $this->userModel->searchUsers($query);
        
        $this->assertIsArray($users);
        $this->assertGreaterThanOrEqual(2, count($users));
        
        foreach ($users as $user) {
            $this->assertStringContainsString($query, $user['name']);
        }
    }
    
    public function testUserRoleManagement()
    {
        // Criar usuário
        $userData = [
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'Senha123!@#',
            'age' => 18,
            'school' => 'Escola Admin',
            'academic_interests' => ['Administração']
        ];
        
        $userId = $this->userModel->createUser($userData);
        
        // Verificar role padrão (deve ser student = 3)
        $role = $this->userModel->getRole($userId);
        $this->assertEquals(3, $role['id']);
        $this->assertEquals('student', $role['name']);
        
        // Verificar permissões
        $this->assertFalse($this->userModel->isAdmin($userId));
        $this->assertFalse($this->userModel->isModerator($userId));
    }
    
    protected function tearDown(): void
    {
        // Limpar dados de teste se necessário
        parent::tearDown();
    }
}
