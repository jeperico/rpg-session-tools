<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/AuthService.php';
require_once __DIR__ . '/QuestDanger.php';
require_once __DIR__ . '/QuestRepository.php';
require_once __DIR__ . '/QuestService.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/QuestController.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($method === 'POST' && $path === '/register') {
    AuthController::register();
} elseif ($method === 'POST' && $path === '/login') {
    AuthController::login();
} elseif ($method === 'POST' && $path === '/quests') {
    QuestController::create();
} elseif ($method === 'GET' && $path === '/quests') {
    QuestController::list();
} elseif ($method === 'GET' && preg_match('#^/quests/([A-Z0-9]+)$#i', $path, $m)) {
    QuestController::resolve($m[1]);
} elseif ($method === 'DELETE' && preg_match('#^/quests/([A-Z0-9]+)$#i', $path, $m)) {
    QuestController::delete($m[1]);
} else {
    jsonResponse(404, null, 'Not found');
}
