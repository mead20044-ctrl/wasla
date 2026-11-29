<?php
/**
 * نموذج «تم الاطلاع» على الإعلانات (AnnouncementRead)
 * يتعامل مع جدول AnnouncementReads بقاعدة البيانات
 */

class AnnouncementRead
{
    private $conn;
    private $table = "AnnouncementReads";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * جلب إعلان مع مدرسة فصله (نحتاجه لفحص الصلاحيات)
     */
    public function findAnnouncement($announcement_id)
    {
        $query = "SELECT a.id, a.class_id, a.title, a.is_urgent, c.school_id
                  FROM Announcements a
                  JOIN Classes c ON c.id = a.class_id
                  WHERE a.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $announcement_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * هل لولي الأمر ابن بهذا الفصل؟
     */
    public function parentHasChildInClass($parent_id, $class_id)
    {
        $query = "SELECT sg.id
                  FROM StudentGuardians sg
                  JOIN Students st ON st.id = sg.student_id
                  WHERE sg.parent_id = :parent_id AND st.class_id = :class_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * تسجيل اطلاع ولي الأمر (مرة وحدة بس، والتكرار ما يسوي شي)
     */
    public function markRead($announcement_id, $parent_id)
    {
        $query = "INSERT IGNORE INTO " . $this->table . " (announcement_id, parent_id)
                  VALUES (:announcement_id, :parent_id)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":announcement_id", $announcement_id);
        $stmt->bindParam(":parent_id", $parent_id);

        return $stmt->execute();
    }

    /**
     * أرقام الإعلانات اللي اطلع عليها ولي الأمر
     */
    public function getReadIdsByParent($parent_id)
    {
        $query = "SELECT announcement_id FROM " . $this->table . "
                  WHERE parent_id = :parent_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * أولياء أمور فصل الإعلان وحالة اطلاع كل واحد (اللي ما اطلع يظهر أول)
     */
    public function getSummary($announcement_id, $class_id)
    {
        $query = "SELECT u.id, u.full_name, ar.read_at,
                         GROUP_CONCAT(DISTINCT st.full_name ORDER BY st.full_name SEPARATOR '، ') AS students
                  FROM StudentGuardians sg
                  JOIN Students st ON st.id = sg.student_id
                  JOIN Users u ON u.id = sg.parent_id
                  LEFT JOIN " . $this->table . " ar
                         ON ar.parent_id = u.id AND ar.announcement_id = :announcement_id
                  WHERE st.class_id = :class_id
                  GROUP BY u.id, u.full_name, ar.read_at
                  ORDER BY (ar.read_at IS NULL) DESC, u.full_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":announcement_id", $announcement_id);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}