<?php
/**
 * ملف الاتصال بقاعدة البيانات
 * يستخدم PDO مع Prepared Statements للحماية
 */

require_once __DIR__ . '/config.php';

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    public $conn;
    
    // الحصول على اتصال قاعدة البيانات
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            $this->logError("فشل الاتصال بقاعدة البيانات: " . $exception->getMessage());
            throw new Exception("خطأ في الاتصال بقاعدة البيانات");
        }
        
        return $this->conn;
    }
    
    // تسجيل الأخطاء
    private function logError($message) {
        $logFile = __DIR__ . '/../logs/database.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message" . PHP_EOL;
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    // اختبار الاتصال
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->query("SELECT 1");
            return $stmt !== false;
        } catch(Exception $e) {
            return false;
        }
    }
    
    // إنشاء الجداول
    public function createTables() {
        try {
            $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
            $conn = $this->getConnection();
            $conn->exec($sql);
            return true;
        } catch(Exception $e) {
            $this->logError("خطأ في إنشاء الجداول: " . $e->getMessage());
            return false;
        }
    }
}

// إنشاء كائن قاعدة البيانات العالمي
$database = new Database();
?>