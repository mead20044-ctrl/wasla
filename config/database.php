<?php
/**
 * ملف الاتصال بقاعدة البيانات
 * يستخدم PDO للاتصال بـ MySQL
 */

class Database
{
    private $host = "localhost";
    private $db_name = "wasla";
    private $username = "root";
    private $password = "";
    public $conn;

    public function connect()
    {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );

            // عشان الأخطاء تطلع واضحة وقت التطوير
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            echo "خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage();
        }

        return $this->conn;
    }
}
