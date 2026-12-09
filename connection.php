<?php

class Database {

    public static $connection;

    public static function setUpConnection() {
        if (!isset(Database::$connection)) {
            $hostHeader = $_SERVER["HTTP_HOST"] ?? "localhost";
            $isLocal = (strpos($hostHeader, "localhost") !== false || strpos($hostHeader, "127.0.0.1") !== false);

            if ($isLocal) {
                $dbHost = "localhost";
                $dbUser = "root";
                $dbPass = "";
                $dbName = "ai_freelance_db";
            } else {
                // InfinityFree MySQL credentials
                $dbHost = "sql306.infinityfree.com";
                $dbUser = "if0_42785479";
                $dbPass = "2pT9yaFxtmkeZs3";
                $dbName = "if0_42785479_freelancer";
            }

            Database::$connection = new mysqli($dbHost, $dbUser, $dbPass, $dbName, 3306);
            if (Database::$connection->connect_error) {
                die("Database connection failed: " . Database::$connection->connect_error);
            }
            Database::$connection->set_charset("utf8mb4");
        }
    }

    public static function iud($q) {
        Database::setUpConnection();
        return Database::$connection->query($q);
    }

    public static function search($q) {
        Database::setUpConnection();
        return Database::$connection->query($q);
    }

    public static function escape($value) {
        Database::setUpConnection();
        return Database::$connection->real_escape_string((string) $value);
    }

    public static function insertId() {
        Database::setUpConnection();
        return Database::$connection->insert_id;
    }

    public static function beginTransaction() {
        Database::setUpConnection();
        Database::$connection->begin_transaction();
    }

    public static function commit() {
        Database::setUpConnection();
        Database::$connection->commit();
    }

    public static function rollback() {
        Database::setUpConnection();
        Database::$connection->rollback();
    }
}
?>