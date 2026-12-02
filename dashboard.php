<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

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
            die("Ошибка подключения: " . $e->getMessage());
        }
        return $this->conn;
    }
}

$database = new Database();
$dbConnection = $database->getConnection();

// ПО ТЗ МОДУЛЯ 2: Массив жестко заданных курсов от заказчика
$courses = [
    1 => ['title' => 'Основы алгоритмизации и программирования', 'price' => 25000],
    2 => ['title' => 'Основы веб-дизайна', 'price' => 30000],
    3 => ['title' => 'Основы проектирования баз данных', 'price' => 28000]
];

$appsStmt = $dbConnection->prepare("SELECT id, course_id, preferred_start_date, payment_method, status FROM applications WHERE user_id = :user_id ORDER BY id DESC");
$appsStmt->bindParam(":user_id", $_SESSION['user_id']);
$appsStmt->execute();
$myApplications = $appsStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_application'])) {
    $insertStmt = $dbConnection->prepare("INSERT INTO applications (user_id, course_id, preferred_start_date, payment_method) VALUES (:user_id, :course_id, :start_date, :payment_method)");
    $insertStmt->bindParam(":user_id", $_SESSION['user_id']);
    $insertStmt->bindParam(":course_id", $_POST['course_id']);
    $insertStmt->bindParam(":start_date", $_POST['start_date']);
    $insertStmt->bindParam(":payment_method", $_POST['payment_method']);
    if ($insertStmt->execute()) {
        header("Location: dashboard.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кабинет | Корочки.есть</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #121214; color: #e1e1e6; margin: 0; padding: 15px; }
        .header { background: #202024; padding: 15px; border-radius: 8px; margin-bottom: 15px; display: flex; flex-direction: column; gap: 10px; }
        .card { background: #202024; padding: 20px; border-radius: 8px; margin-bottom: 15px; box-sizing: border-box; }
        h3 { margin-top: 0; color: #00b37e; border-bottom: 1px solid #29292e; padding-bottom: 8px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 6px; font-size: 14px; color: #c4c4cc; }
        select, input { width: 100%; padding: 12px; background: #121214; border: 1px solid #29292e; border-radius: 6px; color: #fff; font-size: 15px; box-sizing: border-box; }
        .btn { background: #00875f; color: white; padding: 14px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; width: 100%; font-size: 16px; }
        .btn:hover { background: #00b37e; }
        .logout-btn { color: #f75a68; text-decoration: none; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; margin-top: 10px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #29292e; }
        th { background: #121214; color: #c4c4cc; }
        .status { padding: 3px 6px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-review { background: #292212; color: #ffb800; }
        .status-approved { background: #1c352d; color: #04d361; }
        .status-rejected { background: #291e20; color: #f75a68; }
        
        /* Адаптивная таблица для мобилок 390px */
        @media (max-width: 450px) {
            table, thead, tbody, th, td, tr { display: block; }
            thead { display: none; }
            tr { margin-bottom: 15px; background: #121214; padding: 10px; border-radius: 6px; }
            td { border: none; padding: 6px 0; display: flex; justify-content: space-between; }
            td::before { content: attr(data-label); font-weight: bold; color: #8d8d99; }
        }
    </style>
</head>
<body>

<div class="header">
    <div style="font-size: 20px; font-weight: bold; color: #00b37e;">🎓 Корочки.есть</div>
    <div class="small">
        Студент: <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong> 
        | <a href="logout.php" class="logout-btn">Выйти</a>
    </div>
</div>

<div class="card">
    <h3>Сформировать заявку</h3>
    <form action="dashboard.php" method="POST">
        <div class="form-group">
            <label>Наименование курса:</label>
            <select name="course_id" required>
                <option value="">-- Выберите курс --</option>
                <?php foreach ($courses as $id => $c): ?>
                    <option value="<?php echo $id; ?>"><?php echo $c['title'] . " (" . $c['price'] . " руб.)"; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Желаемая дата начала (ДД.ММ.ГГГГ):</label>
            <input type="date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
        </div>
        <div class="form-group">
            <label>Способ оплаты:</label>
            <select name="payment_method" required>
                <option value="Банковская карта">Банковская карта</option>
                <option value="СБП">СБП</option>
                <option value="Рассрочка">Рассрочка</option>
            </select>
        </div>
        <button type="submit" name="submit_application" class="btn">Подать заявку</button>
    </form>
</div>

<div class="card">
    <h3>Мои заявки на обучение</h3>
    <?php if (count($myApplications) > 0): ?>
        <table>
            <thead>
                <tr><th>ID</th><th>Курс</th><th>Дата старта</th><th>Статус</th></tr>
            </thead>
            <tbody>
                <?php foreach ($myApplications as $app): ?>
                    <tr>
                        <td data-label="ID">#<?php echo $app['id']; ?></td>
                        <td data-label="Курс"><?php echo htmlspecialchars($courses[$app['course_id']]['title'] ?? 'Неизвестный курс'); ?></td>
                        <td data-label="Дата старта"><?php echo date('d.m.Y', strtotime($app['preferred_start_date'])); ?></td>
                        <td data-label="Статус">
                            <?php 
                                $statusClass = 'status-review';
                                if ($app['status'] == 'Одобрена') $statusClass = 'status-approved';
                                if ($app['status'] == 'Отклонена') $statusClass = 'status-rejected';
                            ?>
                            <span class="status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($app['status']); ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color: #8d8d99;">У вас пока нет поданных заявок.</p>
    <?php endif; ?>
</div>

</body>
</html>
