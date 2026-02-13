<?php

namespace App\Config;

class Database
{
    private $host = 'localhost';
    private $db_name = 'sinergia';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $connection;

    public function connect()
    {
        $this->connection = null;

        $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=' . $this->charset;

        try {
            $this->connection = new \PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC
                ]
            );
        } catch (\PDOException $e) {
            die('Error de conexión: ' . $e->getMessage());
        }

        return $this->connection;
    }

    public function getConnection()
    {
        return $this->connection;
    }
}
