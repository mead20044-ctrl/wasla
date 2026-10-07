<?php
/**
 * نموذج الإشعارات (Notification)
 * يتعامل مع جدول Notifications بقاعدة البيانات
 */

class Notification
{
    private $conn;
    private $table = "Notifications";

    public $id;
    public $user_id;
    public $content_type;
    public $content_id;
    public $is_read;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء إشعار لمستخدم واحد
     * نستخدمها من داخل APIs ثانية (مثلاً بعد إضافة واجب، ننشئ إشعار لكل ولي أمر بالفصل)
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . " (user_id, content_type, content_id)
                  VALUES (:user_id, :content_type, :content_id)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content_type", $this->content_type);
        $stmt->bindParam(":content_id", $this->content_id);

        return $stmt->execute();
    }

    /**
     * إنشاء إشعار لكل أولياء أمور فصل معين دفعة وحدة
     * نستخدمها عند نشر إعلان/واجب/اختبار جديد لفصل
     */
    public function notifyClassParents($class_id, $content_type, $content_id)
    {
        $query = "SELECT DISTINCT sg.parent_id
                  FROM StudentGuardians sg
                  JOIN Students s ON s.id = sg.student_id
                  WHERE s.class_id = :class_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $insert_query = "INSERT INTO " . $this->table . " (user_id, content_type, content_id)
                          VALUES (:user_id, :content_type, :content_id)";
        $insert_stmt = $this->conn->prepare($insert_query);

        foreach ($parents as $parent) {
            $insert_stmt->bindParam(":user_id", $parent['parent_id']);
            $insert_stmt->bindParam(":content_type", $content_type);
            $insert_stmt->bindParam(":content_id", $content_id);
            $insert_stmt->execute();
        }
    }

    /**
     * جلب كل إشعارات مستخدم معين
     */
    public function getAllByUser($user_id)
    {
        $query = "SELECT id, content_type, content_id, is_read, created_at
                  FROM " . $this->table . "
                  WHERE user_id = :user_id
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * تحديد إشعار معين كمقروء
     */
    public function markAsRead($id, $user_id)
    {
        $query = "UPDATE " . $this->table . "
                  SET is_read = 1
                  WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":user_id", $user_id);

        return $stmt->execute();
    }
}
