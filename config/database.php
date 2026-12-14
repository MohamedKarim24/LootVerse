<?php

require_once __DIR__ . '/config.php';

class Database {

    private static $instance = null;
    private $conn;

    private $serverName = "localhost\SQLEXPRESS";
    private $database = "lootverse";
    private $username = "shop_admin";
    private $password = "Adm1n!Str0ng#2026";

    private function __construct() {
        try {
            $dsn = "sqlsrv:Server={$this->serverName};Database={$this->database};TrustServerCertificate=yes";

            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password
            );

            $this->conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->conn->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            die("Erreur de connexion à SQL Server : " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance->conn;
    }
}