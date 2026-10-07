<?php
/**
 * نموذج المواد الدراسية (Subject)
 * يتعامل مع جدول Subjects بقاعدة البيانات
 */

class Subject
{
    private $conn;
    private $table = "Subjects";

    public $id;
    public $school_id;
    public $name;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء مادة جديدة
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . " (school_id, name)
                  VALUES (:school_id, :name)";

        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));

        $stmt->bindParam(":school_id", $this->school_id);
        $stmt->bindParam(":name", $this->name);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * جلب كل المواد الخاصة بمدرسة معينة
     */
    public function getAllBySchool($school_id)
    {
        $query = "SELECT id, school_id, name FROM " . $this->table . "
                  WHERE school_id = :school_id
                  ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
