<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

class Database {
    private $host = "127.0.0.1";
    private $db_name = "korochki_db";
    private $username = "root";
    private $password = ""; 
    private $port = 3306;
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Ошибка подключения к БД: " . $e->getMessage());
        }
        return $this->conn;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $database = new Database();
    $db = $database->getConnection();

    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $full_name = trim($_POST['full_name'] ?? ' ');

    // Серверная валидация
    if (!preg_match('/^[А-Яа-яЁё\s]+$/u', $full_name)) {
        header("Location: register.html?error=name_invalid");
        exit();
    }
    if (!preg_match('/^[A-Za-z0-9]{6,}$/', $login)) {
        header("Location: register.html?error=login_invalid");
        exit();
    }
    if (strlen($password) < 8) {
        header("Location: register.html?error=password_invalid");
        exit();
    }

    // Проверка уникальности логина
    $stmt = $db->prepare("SELECT id FROM users WHERE login = :login LIMIT 1");
    $stmt->bindParam(":login", $login);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        header("Location: register.html?error=login_taken");
        exit();
    }

    // Хэширование и запись
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $insertStmt = $db->prepare("INSERT INTO users (login, password_hash, full_name) VALUES (:login, :password_hash, :full_name)");
    $insertStmt->bindParam(":login", $login);
    $insertStmt->bindParam(":password_hash", $passwordHash);
    $insertStmt->bindParam(":full_name", $full_name);

    if ($insertStmt->execute()) {
        header("Location: login.html?status=registered");
        exit();
    }
}
?>
