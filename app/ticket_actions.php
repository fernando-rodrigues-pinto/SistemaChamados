<?php

declare(strict_types=1);

function dashboardAction(array $user): void
{
    [$tickets, $counts] = dashboardTickets(database(), $user);
    $isAdmin = $user['perfil'] === 'administrador';

    render('dashboard', $isAdmin ? 'Fila de chamados' : 'Meus chamados', $user, compact('tickets', 'counts', 'isAdmin'));
}

function ticketDetailAction(array $user): void
{
    renderTicketDetail($user, ticketForUser(database(), ticketId(), $user));
}

function renderTicketDetail(array $user, array $ticket, array $errors = [], ?string $response = null): void
{
    $response ??= $ticket['resposta'] ?? '';
    $isAdmin = $user['perfil'] === 'administrador';

    render('ticket', $ticket['titulo'], $user, compact('ticket', 'isAdmin', 'errors', 'response'));
}

function ticketCreateAction(array $user): void
{
    $values = ticketValues([]);
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $values = ticketValues($_POST);
        $errors = ticketErrors($values);

        if ($errors === []) {
            $pdo = database();
            $statement = $pdo->prepare(
                "INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status)
                 VALUES (?, ?, ?, ?, ?, 'pendente')"
            );
            $statement->execute([$user['id'], ...array_values($values)]);
            notify('Chamado aberto.');
            redirect(ticketUrl($pdo->lastInsertId()));
        }

        http_response_code(422);
    }

    $formAction = '/chamado/novo';
    $back = dashboardPath($user);
    render('ticket_form', 'Abrir chamado', $user, compact('values', 'errors', 'formAction', 'back'));
}

function ticketEditAction(array $user): void
{
    $pdo = database();
    $id = ticketId();
    $ticket = ticketForUser($pdo, $id, $user);
    requirePending($ticket);
    $values = ticketValues($ticket);
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $values = ticketValues($_POST);
        $errors = ticketErrors($values);

        if ($errors === []) {
            $statement = $pdo->prepare(
                "UPDATE tickets SET titulo = ?, descricao = ?, categoria = ?, prioridade = ?
                 WHERE id = ? AND user_id = ? AND status = 'pendente'"
            );
            $statement->execute([...array_values($values), $id, $user['id']]);
            if ($statement->rowCount() === 0) {
                requirePending(ticketForUser($pdo, $id, $user));
            }

            notify('Chamado atualizado.');
            redirect(ticketUrl($id));
        }

        http_response_code(422);
    }

    $formAction = ticketUrl($id, '/chamado/editar');
    $back = ticketUrl($id);
    render('ticket_form', 'Editar chamado', $user, compact('values', 'errors', 'formAction', 'back'));
}

function ticketDeleteAction(array $user): void
{
    $pdo = database();
    $id = ticketId();
    $ticket = ticketForUser($pdo, $id, $user);
    $isEmployee = $user['perfil'] === 'funcionario';
    if ($isEmployee) {
        requirePending($ticket);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        render('ticket_delete', 'Excluir chamado', $user, compact('ticket'));
        return;
    }

    $sql = 'DELETE FROM tickets WHERE id = ?';
    $params = [$id];
    if ($isEmployee) {
        $sql .= " AND user_id = ? AND status = 'pendente'";
        $params[] = $user['id'];
    }
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    if ($statement->rowCount() === 0) {
        throw new HttpError('O chamado já foi alterado ou excluído. Atualize a lista.', 409);
    }

    notify('Chamado excluído.');
    redirect(dashboardPath($user));
}

function ticketStatusAction(array $user): never
{
    $pdo = database();
    $id = ticketId();
    $ticket = ticketForUser($pdo, $id, $user);
    $target = textInput($_POST, 'status');
    if (!isset(TICKET_STATUSES[$target])) {
        throw new HttpError('Escolha um status válido.', 422);
    }
    if ((NEXT_STATUS[$ticket['status']] ?? null) !== $target) {
        throw new HttpError('Esta mudança de status não é permitida. Atualize o chamado.', 409);
    }

    $statement = $pdo->prepare('UPDATE tickets SET status = ? WHERE id = ? AND status = ?');
    $statement->execute([$target, $id, $ticket['status']]);
    if ($statement->rowCount() !== 1) {
        throw new HttpError('O chamado já foi alterado ou excluído. Atualize a lista.', 409);
    }

    notify('Status atualizado.');
    redirect(ticketUrl($id));
}

function ticketResponseAction(array $user): void
{
    $pdo = database();
    $id = ticketId();
    $ticket = ticketForUser($pdo, $id, $user);
    $rawResponse = $_POST['resposta'] ?? null;
    $response = textInput($_POST, 'resposta');

    if (!is_string($rawResponse) || !mb_check_encoding($rawResponse, 'UTF-8')
        || ($response !== '' && !validText($response, 4000, true))) {
        http_response_code(422);
        renderTicketDetail($user, $ticket, ['resposta' => 'Informe uma resposta com até 4.000 caracteres.'], $response);
        return;
    }

    $statement = $pdo->prepare('UPDATE tickets SET resposta = ? WHERE id = ?');
    $statement->execute([$response === '' ? null : $response, $id]);
    if ($statement->rowCount() === 0) {
        ticketForUser($pdo, $id, $user);
    }

    notify('Resposta atualizada.');
    redirect(ticketUrl($id));
}
