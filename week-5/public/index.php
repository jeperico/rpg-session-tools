<?php

declare(strict_types=1);

// Serve static files for built-in server
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($requestUri === '/') {
    $requestUri = '/index.html';
}
$filePath = __DIR__ . $requestUri;
if (is_file($filePath) && !str_ends_with($filePath, '.php')) {
    $mimeTypes = ['html' => 'text/html', 'css' => 'text/css', 'js' => 'application/javascript', 'json' => 'application/json', 'png' => 'image/png', 'svg' => 'image/svg+xml'];
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
    readfile($filePath);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\AuthService;
use App\Battle\BattleService;
use App\Battle\BattleRepository;
use App\Dice\DiceService;
use App\Dice\DiceRepository;
use App\Http\JsonResponse;
use App\Http\Router;
use App\Quest\QuestService;
use App\Quest\QuestRepository;
use App\Timeline\EventService;
use App\Timeline\EventRepository;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$dbDir = __DIR__ . '/../' . dirname($_ENV['DB_PATH']);
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0755, true);
}

$pdo = new PDO('sqlite:' . __DIR__ . '/../' . $_ENV['DB_PATH']);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA journal_mode=WAL');
$pdo->exec('PRAGMA foreign_keys=ON');

// DI
$auth = new AuthService($pdo, $_ENV['JWT_SECRET'], (int) ($_ENV['JWT_EXPIRY'] ?? 3600));
$diceRepo = new DiceRepository($pdo);
$diceService = new DiceService($diceRepo);
$battleRepo = new BattleRepository($pdo);
$battleService = new BattleService($battleRepo);
$questRepo = new QuestRepository($pdo);
$questService = new QuestService($questRepo);
$eventRepo = new EventRepository($pdo);
$eventService = new EventService($eventRepo);

// Helpers
function requireAuth(AuthService $auth): array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
    if ($token === null) {
        JsonResponse::send(error: 'Unauthorized', status: 401);
    }
    $payload = $auth->validateToken($token);
    if ($payload === null) {
        JsonResponse::send(error: 'Unauthorized', status: 401);
    }
    return $payload;
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || !json_validate($raw)) {
        throw new \InvalidArgumentException('Invalid JSON body');
    }
    return json_decode($raw, true);
}

$router = new Router();

// Auth routes
$router->add('POST', '/api/register', function () use ($auth) {
    try {
        $data = getJsonBody();
        $user = $auth->register($data['username'] ?? '', $data['password'] ?? '');
        JsonResponse::send(data: $user, status: 201);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('POST', '/api/login', function () use ($auth) {
    try {
        $data = getJsonBody();
        $token = $auth->login($data['username'] ?? '', $data['password'] ?? '');
        JsonResponse::send(data: ['token' => $token]);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

// Dice routes
$router->add('POST', '/api/dice/roll', function () use ($auth, $diceService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $result = $diceService->roll($data['notation'] ?? '', (int) $payload['sub']);
        JsonResponse::send(data: $result);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/dice/history', function () use ($auth, $diceRepo) {
    $payload = requireAuth($auth);
    $history = $diceRepo->getHistory((int) $payload['sub']);
    JsonResponse::send(data: $history);
});

// Battle routes
$router->add('POST', '/api/combatants', function () use ($auth, $battleService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $result = $battleService->registerCombatant(
            (int) $payload['sub'],
            $data['name'] ?? '',
            (int) ($data['max_hp'] ?? 0),
            $data['type'] ?? '',
            (int) ($data['speed'] ?? 30),
        );
        JsonResponse::send(data: $result, status: 201);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/combatants', function () use ($auth, $battleService) {
    $payload = requireAuth($auth);
    JsonResponse::send(data: $battleService->listCombatants((int) $payload['sub']));
});

$router->add('POST', '/api/battles', function () use ($auth, $battleService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $result = $battleService->startBattle((int) $payload['sub'], $data['name'] ?? '', $data['combatants'] ?? []);
        JsonResponse::send(data: $result, status: 201);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/battles/{id}', function (string $id) use ($auth, $battleService) {
    requireAuth($auth);
    try {
        JsonResponse::send(data: $battleService->getBattle((int) $id));
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 404);
    }
});

$router->add('POST', '/api/battles/{id}/turn', function (string $id) use ($auth, $battleService) {
    requireAuth($auth);
    try {
        JsonResponse::send(data: $battleService->advanceTurn((int) $id));
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('POST', '/api/battles/{id}/damage', function (string $id) use ($auth, $battleService) {
    requireAuth($auth);
    try {
        $data = getJsonBody();
        JsonResponse::send(data: $battleService->damage((int) $id, (int) ($data['combatant_id'] ?? 0), (int) ($data['amount'] ?? 0)));
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('POST', '/api/battles/{id}/heal', function (string $id) use ($auth, $battleService) {
    requireAuth($auth);
    try {
        $data = getJsonBody();
        JsonResponse::send(data: $battleService->heal((int) $id, (int) ($data['combatant_id'] ?? 0), (int) ($data['amount'] ?? 0)));
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('POST', '/api/battles/{id}/end', function (string $id) use ($auth, $battleService) {
    requireAuth($auth);
    try {
        JsonResponse::send(data: $battleService->endBattle((int) $id));
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

// Quest routes
$router->add('POST', '/api/quests', function () use ($auth, $questService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $result = $questService->createQuest($data, (int) $payload['sub']);
        JsonResponse::send(data: $result, status: 201);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/quests', function () use ($auth, $questService) {
    $payload = requireAuth($auth);
    JsonResponse::send(data: $questService->listQuests((int) $payload['sub']));
});

$router->add('GET', '/api/quests/{rune}', function (string $rune) use ($auth, $questService) {
    requireAuth($auth);
    $quest = $questService->resolveQuest($rune);
    if ($quest === null) {
        JsonResponse::send(error: 'Quest not found', status: 404);
    }
    JsonResponse::send(data: $quest);
});

$router->add('DELETE', '/api/quests/{rune}', function (string $rune) use ($auth, $questService) {
    requireAuth($auth);
    $deleted = $questService->deleteQuest($rune);
    if (!$deleted) {
        JsonResponse::send(error: 'Quest not found', status: 404);
    }
    JsonResponse::send(data: ['deleted' => true]);
});

// Timeline/Event routes
$router->add('POST', '/api/events', function () use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $result = $eventService->create($data, (int) $payload['sub']);
        JsonResponse::send(data: $result, status: 201);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/events', function () use ($auth, $eventService) {
    $payload = requireAuth($auth);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 20)));
    $result = $eventService->getTimeline((int) $payload['sub'], $page, $perPage);
    JsonResponse::send(data: $result['items'], meta: ['total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page']]);
});

$router->add('PATCH', '/api/events/{id}/status', function (string $id) use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $result = $eventService->changeStatus((int) $id, $data['status'] ?? '', (int) $payload['sub']);
        JsonResponse::send(data: $result);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 422);
    }
});

$router->add('DELETE', '/api/events/{id}', function (string $id) use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $eventService->delete((int) $id, (int) $payload['sub']);
        JsonResponse::send(data: ['deleted' => true]);
    } catch (\InvalidArgumentException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/timeline', function () use ($auth, $eventService) {
    $payload = requireAuth($auth);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 20)));
    $result = $eventService->getTimeline((int) $payload['sub'], $page, $perPage);
    JsonResponse::send(data: $result['items'], meta: ['total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page']]);
});

$router->add('GET', '/api/timeline/critical-path', function () use ($auth, $eventService) {
    $payload = requireAuth($auth);
    JsonResponse::send(data: $eventService->getCriticalPath((int) $payload['sub']));
});

// Dispatch
$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$router->dispatch($method, $uri);
