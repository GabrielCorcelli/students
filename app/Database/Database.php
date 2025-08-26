<?php

namespace App\Database;

use PDO;
use PDOException;
use PDOStatement;

class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;
    private array $config;
    
    private function __construct()
    {
        $this->config = require __DIR__ . '/../../config/database.php';
        $this->connect();
    }
    
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect(): void
    {
        try {
            $connection = $this->config['connections'][$this->config['default']];
            
            $dsn = $this->buildDsn($connection);
            
            $this->connection = new PDO(
                $dsn,
                $connection['username'],
                $connection['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ]
            );
        } catch (PDOException $e) {
            throw new DatabaseException("Erro na conexão com o banco: " . $e->getMessage());
        }
    }
    
    private function buildDsn(array $connection): string
    {
        if ($connection['driver'] === 'mysql') {
            return "mysql:host={$connection['host']};port={$connection['port']};dbname={$connection['database']};charset=utf8mb4";
        }
        
        if ($connection['driver'] === 'pgsql') {
            return "pgsql:host={$connection['host']};port={$connection['port']};dbname={$connection['database']}";
        }
        
        throw new DatabaseException("Driver de banco não suportado: {$connection['driver']}");
    }
    
    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }
    
    public function prepare(string $sql): PDOStatement
    {
        return $this->getConnection()->prepare($sql);
    }
    
    public function query(string $sql): PDOStatement
    {
        return $this->getConnection()->query($sql);
    }
    
    public function lastInsertId(): string
    {
        return $this->getConnection()->lastInsertId();
    }
    
    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }
    
    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }
    
    public function rollBack(): bool
    {
        return $this->getConnection()->rollBack();
    }
    
    public function inTransaction(): bool
    {
        return $this->getConnection()->inTransaction();
    }
}

class DatabaseException extends \Exception
{
}
