<?php
require_once __DIR__ . '/functions.php';

// Обробка фонового AJAX-запиту анкети (метод POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');

    $respondentName = $_POST['name'] ?? 'Анонім';
    $email = $_POST['email'] ?? '';

    $answers = [
        'os' => htmlspecialchars($_POST['os'] ?? 'Не вказано', ENT_QUOTES, 'UTF-8'),
        'lang' => htmlspecialchars($_POST['lang'] ?? 'Не вказано', ENT_QUOTES, 'UTF-8'),
        'editor' => htmlspecialchars($_POST['editor'] ?? 'Не вказано', ENT_QUOTES, 'UTF-8'),
        'comment' => htmlspecialchars(trim($_POST['comment'] ?? ''), ENT_QUOTES, 'UTF-8')
    ];

    $submittedTime = saveSurveyResponse($respondentName, $email, $answers);

    echo json_encode([
        'status' => 'ok',
        'name' => htmlspecialchars($respondentName, ENT_QUOTES, 'UTF-8'),
        'submitted_at' => $submittedTime
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Анкета опитування (AJAX) — Лабораторна робота №7</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #121212;
            color: #e4e4e7;
            display: flex;
            justify-content: center;
            padding: 40px 15px;
            margin: 0;
        }
        .container {
            background-color: #1e1e24;
            padding: 30px;
            border-radius: 12px;
            max-width: 550px;
            width: 100%;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
            border: 1px solid #2e2e38;
        }
        h2 { margin-top: 0; color: #38bdf8; }

        /* Рекламний банер генератора відмазок */
        .promo-banner {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px dashed #f59e0b;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 22px;
            cursor: pointer;
            transition: transform 0.15s, border-color 0.2s;
            position: relative;
        }
        .promo-banner:hover {
            transform: translateY(-2px);
            border-color: #fbbf24;
        }
        .promo-badge {
            display: inline-block;
            background-color: #f59e0b;
            color: #09090b;
            font-size: 10px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .promo-title {
            font-weight: 700;
            font-size: 15px;
            color: #fef3c7;
            margin: 0;
        }
        .promo-widget {
            display: none;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #334155;
        }
        .promo-text {
            background-color: #27272a;
            border-left: 3px solid #f59e0b;
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 14px;
            color: #f4f4f5;
            margin-bottom: 10px;
        }
        .promo-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn-mini {
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            background-color: #f59e0b;
            color: #09090b;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: auto;
        }
        .btn-mini:hover { background-color: #fbbf24; }
        .promo-link {
            color: #38bdf8;
            font-size: 12px;
            text-decoration: none;
        }
        .promo-link:hover { text-decoration: underline; }

        .form-group { margin-bottom: 18px; }
        label.title { display: block; font-weight: 600; margin-bottom: 8px; }
        input[type="text"], input[type="email"], select, textarea {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #3f3f46;
            background-color: #27272a;
            color: #fff;
            font-size: 14px;
            box-sizing: border-box;
        }
        .radio-group label { display: block; margin-bottom: 6px; cursor: pointer; }
        button.submit-btn {
            width: 100%;
            padding: 12px;
            background-color: #38bdf8;
            color: #09090b;
            font-weight: bold;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        button.submit-btn:hover { background-color: #7dd3fc; }
        #result-box {
            display: none;
            background-color: #064e3b;
            border: 1px solid #10b981;
            color: #d1fae5;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .admin-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #a1a1aa;
            font-size: 13px;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Інтерактивна рекламна вивіска з динамічним підвантаженням через AJAX -->
    <div class="promo-banner" id="promoBanner">
        <span class="promo-badge">Реклама</span>
        <p class="promo-title">Хочеш легко відмазатися перед начальником? Тут є відмазки! 👉</p>

        <div class="promo-widget" id="promoWidget">
            <div class="promo-text" id="promoExcuseText">Завантаження відмазки...</div>
            <div class="promo-actions">
                <button type="button" class="btn-mini" id="nextExcuseBtn">Інша відмазка</button>
                <a href="excuses.html" class="promo-link">Відкрити на окремій сторінці →</a>
            </div>
        </div>
    </div>

    <h2>Опитування розробників (AJAX без перезавантаження)</h2>

    <div id="result-box"></div>

    <form id="surveyForm" method="POST" action="survey.php">
        <div class="form-group">
            <label class="title" for="name">Ваше ім'я *</label>
            <input type="text" id="name" name="name" placeholder="Введіть ваше ім'я" required>
        </div>

        <div class="form-group">
            <label class="title" for="email">Ваш Email *</label>
            <input type="email" id="email" name="email" placeholder="student@example.com" required>
        </div>

        <div class="form-group">
            <label class="title">1. Яку операційну систему ви використовуєте для розробки?</label>
            <div class="radio-group">
                <label><input type="radio" name="os" value="Linux" required> Linux (Arch, EndeavourOS, Ubuntu тощо)</label>
                <label><input type="radio" name="os" value="Windows"> Windows 10 / 11</label>
                <label><input type="radio" name="os" value="Dual-boot (Windows + Linux)"> Dual-boot (Windows + Linux)</label>
                <label><input type="radio" name="os" value="macOS"> macOS</label>
            </div>
        </div>

        <div class="form-group">
            <label class="title" for="lang">2. Яка мова програмування вам подобається найбільше?</label>
            <select id="lang" name="lang">
                <option value="C#">C#</option>
                <option value="PHP">PHP</option>
                <option value="JavaScript / TypeScript">JavaScript / TypeScript</option>
                <option value="C++">C++</option>
                <option value="Python">Python</option>
            </select>
        </div>

        <div class="form-group">
            <label class="title">3. Який редактор коду або IDE ви обираєте?</label>
            <div class="radio-group">
                <label><input type="radio" name="editor" value="VSCodium / VS Code" required> VSCodium / VS Code</label>
                <label><input type="radio" name="editor" value="JetBrains IDE"> JetBrains (Rider, PhpStorm тощо)</label>
                <label><input type="radio" name="editor" value="Neovim / Vim"> Neovim / Vim</label>
            </div>
        </div>

        <div class="form-group">
            <label class="title" for="comment">4. Ваші побажання або коментар щодо лаби:</label>
            <textarea id="comment" name="comment" rows="3" placeholder="Напишіть короткий відгук..."></textarea>
        </div>

        <button type="submit" class="submit-btn" id="submitBtn">Надіслати відповідь</button>
    </form>

    <a href="admin.php" class="admin-link">Вхід для адміністратора →</a>
</div>

<script>
    // --- 1. Логіка рекламного банера (динамічне завантаження з excuses.txt через AJAX) ---
    const promoBanner = document.getElementById('promoBanner');
    const promoWidget = document.getElementById('promoWidget');
    const promoExcuseText = document.getElementById('promoExcuseText');
    const nextExcuseBtn = document.getElementById('nextExcuseBtn');
    let lastExcuseIdx = -1;
    let isWidgetOpened = false;

    function fetchExcuseForBanner() {
        const xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) {
                const lines = xhr.responseText
                    .split('\n')
                    .map(line => line.trim())
                    .filter(line => line.length > 0);

                if (lines.length > 0) {
                    let idx;
                    do {
                        idx = Math.floor(Math.random() * lines.length);
                    } while (lines.length > 1 && idx === lastExcuseIdx);

                    lastExcuseIdx = idx;
                    promoExcuseText.textContent = `«${lines[idx]}»`;
                }
            }
        };
        xhr.open('GET', 'excuses.txt?t=' + Date.now(), true);
        xhr.send();
    }

    promoBanner.addEventListener('click', function (e) {
        // Не перехоплюємо клік, якщо натиснули на посилання переходу на окрему сторінку
        if (e.target.tagName === 'A') return;

        if (!isWidgetOpened) {
            isWidgetOpened = true;
            promoWidget.style.display = 'block';
            fetchExcuseForBanner();
        }
    });

    nextExcuseBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        fetchExcuseForBanner();
    });

    // --- 2. Логіка відправки анкети без перезавантаження сторінки ---
    const surveyForm = document.getElementById('surveyForm');
    const resultBox = document.getElementById('result-box');
    const submitBtn = document.getElementById('submitBtn');

    surveyForm.addEventListener('submit', function (event) {
        event.preventDefault();

        submitBtn.disabled = true;
        submitBtn.textContent = 'Надсилання...';

        const formData = new FormData(surveyForm);
        formData.append('ajax', '1');

        const xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Надіслати відповідь';

                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.status === 'ok') {
                        resultBox.style.display = 'block';
                        resultBox.innerHTML =
                            `<strong>Дякуємо, ${response.name}!</strong><br>` +
                            `Вашу відповідь успішно збережено без перезавантаження сторінки.<br>` +
                            `Дата та час заповнення форми: <strong>${response.submitted_at}</strong>`;
                        surveyForm.reset();
                    }
                } else {
                    alert('Помилка під час надсилання форми на сервер.');
                }
            }
        };

        xhr.open('POST', 'survey.php', true);
        xhr.send(formData);
    });
</script>

</body>
</html>