<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/http.php';
require __DIR__ . '/../app/session.php';
require __DIR__ . '/../app/csrf.php';
require __DIR__ . '/../app/access.php';
require __DIR__ . '/../app/validation.php';
require __DIR__ . '/../app/form.php';
require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/tickets.php';
require __DIR__ . '/../app/ticket_actions.php';

$routes = [
    '/' => ['GET' => ['homeAction', null]],
    '/login' => ['GET' => ['loginAction', null], 'POST' => ['loginAction', null]],
    '/cadastro' => ['GET' => ['registerAction', null], 'POST' => ['registerAction', null]],
    '/logout' => ['POST' => ['logoutAction', 'autenticado']],
    '/chamados' => ['GET' => ['dashboardAction', 'funcionario']],
    '/admin' => ['GET' => ['dashboardAction', 'administrador']],
    '/chamado' => ['GET' => ['ticketDetailAction', 'autenticado']],
    '/chamado/novo' => ['GET' => ['ticketCreateAction', 'funcionario'], 'POST' => ['ticketCreateAction', 'funcionario']],
    '/chamado/editar' => ['GET' => ['ticketEditAction', 'funcionario'], 'POST' => ['ticketEditAction', 'funcionario']],
    '/chamado/excluir' => ['GET' => ['ticketDeleteAction', 'autenticado'], 'POST' => ['ticketDeleteAction', 'autenticado']],
    '/chamado/status' => ['POST' => ['ticketStatusAction', 'administrador']],
    '/chamado/resposta' => ['POST' => ['ticketResponseAction', 'administrador']],
];

secureHeaders();
$user = null;
ob_start();
try {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $methods = $routes[$path] ?? null;
    if ($methods === null) {
        throw new HttpError('A página que você pediu não foi encontrada.', 404);
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $route = $methods[$method] ?? null;
    if ($route === null) {
        header('Allow: ' . implode(', ', array_keys($methods)));
        throw new HttpError('Este endereço não aceita o método informado.', 405);
    }

    startSession();
    $user = currentUser();
    [$action, $role] = $route;

    if ($role !== null) {
        requireRole($user, $role);
    }
    if ($method === 'POST') {
        requireCsrf($_POST['csrf_token'] ?? null);
    }

    $action($user);
} catch (Throwable $error) {
    ob_clean();

    if ($error instanceof HttpError) {
        $status = $error->getCode();
        $message = $error->getMessage();
    } else {
        error_log('Central de Chamados: ' . $error::class . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')');
        $status = 500;
        $message = 'Não foi possível concluir a operação. Tente novamente mais tarde.';
    }

    http_response_code($status);
    render('error', 'Não foi possível continuar', $user, compact('message'));
}
