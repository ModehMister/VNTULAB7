<?php
session_start();
require_once __DIR__ . '/functions.php';

// Облікові дані адміністратора
define('ADMIN_LOGIN', 'admin');
define('ADMIN_PASS', 'vntu2026');

$loginError = '';

// Вихід із системи
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Обробка форми входу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'], $_POST['password'])) {
    if ($_POST['login'] === ADMIN_LOGIN && $_POST['password'] === ADMIN_PASS) {
        $_SESSION['is_admin'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'Невірний логін або пароль!';
    }
}

$isAdmin = !empty($_SESSION['is_admin']);

// Дії авторизованого адміністратора: експорт та видалення
if ($isAdmin) {
    if (isset($_GET['action']) && $_GET['action'] === 'export') {
        exportResponsesCsv();
    }

    if (isset($_GET['delete'])) {
        deleteResponse($_GET['delete']);
        header('Location: admin.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель адміністратора — Результати опитування</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #121212;
            color: #e4e4e7;
            margin: 0;
            padding: 30px;
        }
        .login-box {
            max-width: 360px;
            margin: 80px auto;
            background: #1e1e24;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #2e2e38;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            border-radius: 6px;
            border: 1px solid #3f3f46;
            background: #27272a;
            color: #fff;
            box-sizing: border-box;
        }
        .btn {
            display: inline-block;
            padding: 9px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border: none;
        }
        .btn-primary { background: #38bdf8; color: #09090b; }
        .btn-export { background: #10b981; color: #052e16; }
        .btn-danger { background: #ef4444; color: #fff; padding: 6px 10px; font-size: 12px; }
        .btn-logout { background: #3f3f46; color: #fff; }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #1e1e24;
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 14px;
            border-bottom: 1px solid #2e2e38;
            text-align: left;
            font-size: 14px;
        }
        th { background: #27272a; color: #38bdf8; }
        .error { color: #f87171; margin-bottom: 10px; }
    </style>
</head>
<body>

<?php if (!$isAdmin): ?>
    <div class="login-box">
        <h2 style="margin-top:0;">Вхід в адмін-панель</h2>
        <?php if ($loginError): ?>
            <div class="error"><?= $loginError ?></div>
        <?php endif; ?>
        <form method="POST">
            <label>Логін</label>
            <input type="text" name="login" required>
            <label>Пароль</label>
            <input type="password" name="password" required>
            <button type="submit" class="btn btn-primary" style="width:100%;">Увійти</button>
        </form>
        <p style="text-align:center; margin-bottom:0;"><a href="survey.php" style="color:#a1a1aa; font-size:13px;">← Повернутися до анкети</a></p>
    </div>
<?php else: ?>
    <?php $responses = getAllResponses(); ?>
    <div class="header-bar">
        <h2 style="margin:0;">Відповіді респондентів (<?= count($responses) ?>)</h2>
        <div>
            <a href="survey.php" class="btn btn-primary">До анкети</a>
            <a href="admin.php?action=export" class="btn btn-export">Експорт у CSV</a>
            <a href="admin.php?logout=1" class="btn btn-logout">Вийти</a>
        </div>
    </div>

    <?php if (empty($responses)): ?>
        <p>Поки що немає жодної відповіді.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Дата та час</th>
                    <th>Ім'я</th>
                    <th>Email</th>
                    <th>ОС</th>
                    <th>Мова</th>
                    <th>Редактор</th>
                    <th>Коментар</th>
                    <th>Дія</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($responses as $r): ?>
                    <tr>
                        <td><?= $r['submitted_at'] ?></td>
                        <td><?= $r['name'] ?></td>
                        <td><?= $r['email'] ?></td>
                        <td><?= $r['answers']['os'] ?? '-' ?></td>
                        <td><?= $r['answers']['lang'] ?? '-' ?></td>
                        <td><?= $r['answers']['editor'] ?? '-' ?></td>
                        <td><?= $r['answers']['comment'] ?: '—' ?></td>
                        <td>
                            <a href="admin.php?delete=<?= urlencode($r['filename']) ?>"
                               class="btn btn-danger"
                               onclick="return confirm('Видалити цей запис?');">Видалити</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>

</body>
</html>