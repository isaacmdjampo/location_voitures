<?php

namespace App\Utils;

class Database
{
    private static $connection = null;
    private $pdo;

    public function __construct()
    {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $db_config = $config['db'];

        try {
            $dsn = "mysql:host={$db_config['host']}:{$db_config['port']};dbname={$db_config['name']};charset=utf8mb4";
            $this->pdo = new \PDO($dsn, $db_config['user'], $db_config['password'], [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ]);
        } catch (\PDOException $e) {
            die('Erreur connexion BD: ' . $e->getMessage());
        }
    }

    public static function getInstance()
    {
        if (self::$connection === null) {
            self::$connection = new self();
        }
        return self::$connection;
    }

    public function query($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch($sql, $params = [])
    {
        return $this->query($sql, $params)->fetch();
    }

    public function fetchAll($sql, $params = [])
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function insert($table, $data)
    {
        $columns = implode(', ', array_keys($data));
        $values = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO $table ($columns) VALUES ($values)";
        
        $this->query($sql, array_values($data));
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where, $where_params = [])
    {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
        $sql = "UPDATE $table SET $set WHERE $where";
        
        return $this->query($sql, array_merge(array_values($data), $where_params));
    }

    public function delete($table, $where, $params = [])
    {
        $sql = "DELETE FROM $table WHERE $where";
        return $this->query($sql, $params);
    }

    public function getPDO()
    {
        return $this->pdo;
    }
}
