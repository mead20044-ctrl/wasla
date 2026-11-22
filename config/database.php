<?php
/**
 * Database connection (PDO).
 * Settings come from the .env file.
 */

require_once __DIR__ . '/env.php';

class Database
{
    public $conn;

    public function connect()
    {
        $this->conn = null;

        $host = env('DB_HOST', 'localhost');
        $name = env('DB_NAME', 'wasla');
        $user = env('DB_USER', 'root');
        $pass = env('DB_PASS', '');

        try {
            $this->conn = new PDO(
                "mysql:host=$host;dbname=$name;charset=utf8mb4",
                $user,
                $pass
            );

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            // log the real reason on the server, don't show it to the client
            error_log("Database connection failed: " . $e->getMessage());

            http_response_code(500);
            header("Content-Type: application/json; charset=UTF-8");
            echo json_encode(["message" => "تعذر الاتصال بقاعدة البيانات"]);
            exit();
        }

        return $this->conn;
    }
}