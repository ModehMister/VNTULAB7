<?php
header('Content-Type: application/json; charset=utf-8');

$url = 'http://lab.vntu.org/api-server/lab7.php';
$context = stream_context_create([
    'http' => ['timeout' => 5]
]);

$response = @file_get_contents($url, false, $context);

if ($response !== false && !empty(trim($response))) {
    echo $response;
} else {
    // Резервні дані у форматі API ВНТУ, якщо сервер кафедри тимчасово недоступний
    echo json_encode([
        ['name' => 'Luke Skywalker', 'affiliation' => 'Rebel Alliance', 'rank' => 'Jedi Knight'],
        ['name' => 'Darth Vader', 'affiliation' => 'Galactic Empire', 'rank' => 'Sith Lord'],
        ['name' => 'Leia Organa', 'affiliation' => 'Rebel Alliance', 'rank' => 'General'],
        ['name' => 'Han Solo', 'affiliation' => 'Smugglers / Rebels', 'rank' => 'Captain'],
        ['name' => 'Emperor Palpatine', 'affiliation' => 'Galactic Empire', 'rank' => 'Emperor'],
        ['name' => 'Obi-Wan Kenobi', 'affiliation' => 'Jedi Order', 'rank' => 'Jedi Master']
    ], JSON_UNESCAPED_UNICODE);
}