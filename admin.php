<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header("Location: dashboard.php");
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
            die("Ошибка подключения к БД: " . $e->getMessage());
        }
        return $this->conn;
    }
}

$database = new Database();
$dbConnection = $database->getConnection();

// Обработка смены статуса с добавлением флага успешного сохранения в URL
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $updateStmt = $dbConnection->prepare("UPDATE applications SET status = :status WHERE id = :id");
    $updateStmt->bindParam(":status", $_POST['new_status']);
    $updateStmt->bindParam(":id", $_POST['application_id']);
    if ($updateStmt->execute()) {
        header("Location: admin.php?success=1");
        exit();
    }
}

$courses = [
    1 => ['title' => 'Основы алгоритмизации и программирования'],
    2 => ['title' => 'Основы веб-дизайна'],
    3 => ['title' => 'Основы проектирования баз данных']
];

$allAppsStmt = $dbConnection->prepare("SELECT a.id, u.full_name as user_name, a.course_id, a.preferred_start_date, a.payment_method, a.status FROM applications a JOIN users u ON a.user_id = u.id ORDER BY a.id DESC");
$allAppsStmt->execute();
$allApplications = $allAppsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админка | Корочки.есть</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #121214; color: #e1e1e6; margin: 0; padding: 15px; }
        .header { background: #202024; padding: 15px; border-radius: 8px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; border-left: 4px solid #f75a68; }
        .card { background: #202024; padding: 20px; border-radius: 8px; box-sizing: border-box; margin-bottom: 15px; }
        h3 { margin-top: 0; color: #f75a68; border-bottom: 1px solid #29292e; padding-bottom: 8px; }
        
        /* Стили фильтра по ТЗ */
        .filter-group { margin-bottom: 20px; display: flex; gap: 10px; align-items: center; }
        .filter-select { padding: 10px; background: #121214; border: 1px solid #29292e; border-radius: 6px; color: #fff; font-size: 14px; }
        
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #29292e; }
        th { background: #121214; color: #c4c4cc; }
        .status-select { padding: 8px; background: #121214; border: 1px solid #29292e; border-radius: 4px; color: #fff; }
        .action-btn { background: #00875f; color: white; padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .action-btn:hover { background: #00b37e; }
        .logout-btn { color: #ffb800; text-decoration: none; font-weight: bold; }

        /* Всплывающее уведомление по ТЗ */
        .toast-notification { position: fixed; bottom: 20px; right: 20px; background: #1c352d; border: 1px solid #00875f; color: #04d361; padding: 15px 25px; border-radius: 6px; font-weight: bold; box-shadow: 0 4px 12px rgba(0,0,0,0.3); display: none; z-index: 100; }
    </style>
</head>
<body>

<!-- Всплывающее сообщение -->
<div class="toast-notification" id="successToast">Статус заявки успешно обновлен!</div>

<div class="header">
    <div style="font-size: 20px; font-weight: bold; color: #f75a68;">🛠️ Панель Администратора</div>
    <div class="small"><a href="logout.php" class="logout-btn">Выйти</a></div>
</div>

<div class="card">
    <h3>Управление заявками на портале</h3>
    
    <!-- Фильтрация данных по требованию заказчика -->
    <div class="filter-group">
        <label for="statusFilter">Фильтр по статусу:</label>
        <select id="statusFilter" class="filter-select" onchange="filterTable()">
            <option value="all">Все заявки</option>
            <option value="На рассмотрении">На рассмотрении</option>
            <option value="Одобрена">Одобрена</option>
            <option value="Отклонена">Отклонена</option>
        </select>
    </div>

    <?php if (count($allApplications) > 0): ?>
        <table id="appsTable">
            <thead>
                <tr><th>ID</th><th>Студент</th><th>Курс</th><th>Дата</th><th>Статус</th><th>Действие</th></tr>
            </thead>
            <tbody>
                <?php foreach ($allApplications as $app): ?>
                    <tr data-status="<?php echo htmlspecialchars($app['status']); ?>">
                        <td>#<?php echo $app['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($app['user_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($courses[$app['course_id']]['title'] ?? 'Неизвестный курс'); ?></td>
                        <td><?php echo date('d.m.Y', strtotime($app['preferred_start_date'])); ?></td>
                        <form action="admin.php" method="POST">
                            <td>
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <select name="new_status" class="status-select">
                                    <option value="На рассмотрении" <?php if($app['status'] == 'На рассмотрении') echo 'selected'; ?>>На рассмотрении</option>
                                    <option value="Одобрена" <?php if($app['status'] == 'Одобрена') echo 'selected'; ?>>Одобрена</option>
                                    <option value="Отклонена" <?php if($app['status'] == 'Отклонена') echo 'selected'; ?>>Отклонена</option>
                                </select>
                            </td>
                            <td><button type="submit" name="update_status" class="action-btn">Сохранить</button></td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color: #8d8d99;">На портале пока нет ни одной поданной заявки.</p>
    <?php endif; ?>
</div>

<script>
    // Функция мгновенной фильтрации таблицы без перезагрузки страницы
    function filterTable() {
        const filterValue = document.getElementById('statusFilter').value;
        const rows = document.querySelectorAll('#appsTable tbody tr');
        
        rows.forEach(row => {
            if (filterValue === 'all' || row.getAttribute('data-status') === filterValue) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // Показ всплывающего сообщения при успешном POST-запросе
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('success') === '1') {
        const toast = document.getElementById('successToast');
        toast.style.display = 'block';
        setTimeout(() => { toast.style.display = 'none'; }, 4000); // Скрыть через 4 секунды
    }
</script>
</body>
</html>
