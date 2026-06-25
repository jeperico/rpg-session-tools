<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Enum\EventStatus;
use App\Exception\NotFoundException;
use App\Exception\StateTransitionException;
use App\Exception\ValidationException;
use App\Http\JsonResponse;
use App\Http\Router;
use App\Repository\EventRepository;
use App\Service\AuthService;
use App\Service\EventService;
use App\Service\TimelineService;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$pdo = new PDO('sqlite:' . __DIR__ . '/../' . $_ENV['DB_PATH']);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA journal_mode=WAL');
$pdo->exec('PRAGMA foreign_keys=ON');

$repo = new EventRepository($pdo);
$auth = new AuthService($pdo, $_ENV['JWT_SECRET'], (int) ($_ENV['JWT_EXPIRY'] ?? 3600));
$eventService = new EventService($repo);
$timelineService = new TimelineService($repo);
$router = new Router();

function getAuthToken(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($header, 'Bearer ')) {
        return substr($header, 7);
    }
    return null;
}

function requireAuth(AuthService $auth): array
{
    $token = getAuthToken();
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
        throw new ValidationException('Invalid JSON body');
    }
    return json_decode($raw, true);
}

// Public routes
$router->add('POST', '/api/register', function () use ($auth) {
    try {
        $data = getJsonBody();
        $user = $auth->register($data['username'] ?? '', $data['password'] ?? '');
        JsonResponse::send(data: $user, status: 201);
    } catch (ValidationException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('POST', '/api/login', function () use ($auth) {
    try {
        $data = getJsonBody();
        $token = $auth->login($data['username'] ?? '', $data['password'] ?? '');
        JsonResponse::send(data: ['token' => $token]);
    } catch (ValidationException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

// Protected routes
$router->add('GET', '/api/events', function () use ($auth, $repo) {
    requireAuth($auth);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 10)));
    $result = $repo->findAll($page, $perPage);
    $items = array_map(fn($e) => $e->toArray(), $result['items']);
    JsonResponse::send(data: $items, meta: ['total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page']]);
});

$router->add('POST', '/api/events', function () use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $event = $eventService->create($data, (int) $payload['sub']);
        JsonResponse::send(data: $event->toArray(), status: 201);
    } catch (ValidationException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    }
});

$router->add('GET', '/api/events/{id}', function (string $id) use ($auth, $repo) {
    requireAuth($auth);
    $event = $repo->findById((int) $id);
    if ($event === null) {
        JsonResponse::send(error: 'Not found', status: 404);
    }
    JsonResponse::send(data: $event->toArray());
});

$router->add('PUT', '/api/events/{id}', function (string $id) use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $event = $eventService->update((int) $id, $data, (int) $payload['sub']);
        JsonResponse::send(data: $event->toArray());
    } catch (ValidationException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    } catch (NotFoundException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 404);
    }
});

$router->add('DELETE', '/api/events/{id}', function (string $id) use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $eventService->delete((int) $id, (int) $payload['sub']);
        JsonResponse::send(data: ['deleted' => true]);
    } catch (ValidationException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    } catch (NotFoundException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 404);
    }
});

$router->add('PATCH', '/api/events/{id}/status', function (string $id) use ($auth, $eventService) {
    $payload = requireAuth($auth);
    try {
        $data = getJsonBody();
        $status = EventStatus::tryFrom($data['status'] ?? '') ?? throw new ValidationException('Invalid status');
        $event = $eventService->changeStatus((int) $id, $status, (int) $payload['sub']);
        JsonResponse::send(data: $event->toArray());
    } catch (ValidationException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 400);
    } catch (NotFoundException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 404);
    } catch (StateTransitionException $e) {
        JsonResponse::send(error: $e->getMessage(), status: 422);
    }
});

$router->add('GET', '/api/timeline', function () use ($auth, $timelineService) {
    requireAuth($auth);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 10)));
    $result = $timelineService->getTimeline($page, $perPage);
    $items = array_map(fn($e) => $e->toArray(), $result['items']);
    JsonResponse::send(data: $items, meta: ['total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page']]);
});

$router->add('GET', '/api/timeline/critical-path', function () use ($auth, $timelineService) {
    requireAuth($auth);
    JsonResponse::send(data: $timelineService->getCriticalPath());
});

// Dispatch
$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$router->dispatch($method, $uri);
