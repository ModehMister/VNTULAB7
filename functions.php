<?php
// Встановлюємо часовий пояс (Київ) для коректної фіксації дати та часу
date_default_timezone_set('Europe/Kyiv');

define('SURVEY_DIR', __DIR__ . '/survey');

// Перевірка та створення папки survey, якщо вона ще не існує
function ensureSurveyDir(): void {
    if (!is_dir(SURVEY_DIR)) {
        mkdir(SURVEY_DIR, 0777, true);
    }
}

// Збереження відповіді респондента у JSON-файл з датою та часом у назві
function saveSurveyResponse(string $name, string $email, array $answers): string {
    ensureSurveyDir();

    $now = new DateTime();
    $displayTime = $now->format('d.m.Y H:i:s');
    // Формат імені файлу: survey_2026-12-05_14-30-15_a1b2.json
    $fileTimestamp = $now->format('Y-m-d_H-i-s');
    $uniqueSuffix = substr(uniqid(), -4);
    $filename = SURVEY_DIR . "/survey_{$fileTimestamp}_{$uniqueSuffix}.json";

    $data = [
        'submitted_at' => $displayTime,
        'name' => htmlspecialchars(trim($name), ENT_QUOTES, 'UTF-8'),
        'email' => htmlspecialchars(trim($email), ENT_QUOTES, 'UTF-8'),
        'answers' => $answers
    ];

    file_put_contents($filename, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

    return $displayTime;
}

// Отримання всіх збережених відповідей для адмін-панелі
function getAllResponses(): array {
    ensureSurveyDir();
    $files = glob(SURVEY_DIR . '/*.json');
    $responses = [];

    if ($files) {
        // Сортуємо так, щоб найновіші відповіді були зверху
        rsort($files);
        foreach ($files as $file) {
            $content = file_get_contents($file);
            $decoded = json_decode($content, true);
            if ($decoded) {
                $decoded['filename'] = basename($file);
                $responses[] = $decoded;
            }
        }
    }

    return $responses;
}

// Видалення конкретного файлу відповіді (із захистом від Path Traversal через basename)
function deleteResponse(string $filename): bool {
    $safeName = basename($filename);
    $fullPath = SURVEY_DIR . '/' . $safeName;

    if (is_file($fullPath) && pathinfo($fullPath, PATHINFO_EXTENSION) === 'json') {
        return unlink($fullPath);
    }
    return false;
}

// Експорт усіх відповідей у CSV-файл для завантаження адміністратором
function exportResponsesCsv(): void {
    $responses = getAllResponses();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="survey_export_' . date('Y-m-d_H-i') . '.csv"');

    $output = fopen('php://output', 'w');
    // Додаємо BOM для коректного відображення кирилиці в Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($output, ['Дата та час', 'Ім\'я', 'Email', 'Питання 1 (ОС)', 'Питання 2 (Мова)', 'Питання 3 (Редактор)', 'Питання 4 (Коментар)'], ';');

    foreach ($responses as $r) {
        $ans = $r['answers'];
        fputcsv($output, [
            $r['submitted_at'] ?? '',
            $r['name'] ?? '',
            $r['email'] ?? '',
            $ans['os'] ?? '',
            $ans['lang'] ?? '',
            $ans['editor'] ?? '',
            $ans['comment'] ?? ''
        ], ';');
    }

    fclose($output);
    exit;
}