<?php

declare(strict_types=1);

const TICKET_CATEGORIES = ['hardware' => 'Hardware', 'software' => 'Software', 'rede' => 'Rede', 'outros' => 'Outros'];
const TICKET_PRIORITIES = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'];
const TICKET_STATUSES = ['pendente' => 'Pendente', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'];
const NEXT_STATUS = ['pendente' => 'em_atendimento', 'em_atendimento' => 'resolvido'];

function ticketId(): int
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    if ($id === false) {
        throw new HttpError('Chamado não encontrado.', 404);
    }

    return $id;
}

function ticketForUser(PDO $pdo, int $id, array $user): array
{
    $sql = 'SELECT t.*, u.nome AS autor FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.id = ?';
    $params = [$id];
    if ($user['perfil'] === 'funcionario') {
        $sql .= ' AND t.user_id = ?';
        $params[] = $user['id'];
    }

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $ticket = $statement->fetch();
    if (!$ticket) {
        throw new HttpError('Chamado não encontrado.', 404);
    }

    return $ticket;
}

function dashboardTickets(PDO $pdo, array $user): array
{
    $scope = $user['perfil'] === 'funcionario' ? ' WHERE t.user_id = ?' : '';
    $params = $scope === '' ? [] : [$user['id']];

    $statement = $pdo->prepare(
        'SELECT t.id, t.titulo, t.prioridade, t.status, t.created_at, u.nome AS autor
         FROM tickets t JOIN users u ON u.id = t.user_id' . $scope . ' ORDER BY t.created_at DESC, t.id DESC'
    );
    $statement->execute($params);
    $tickets = $statement->fetchAll();

    $counts = array_fill_keys(array_keys(TICKET_STATUSES), 0);
    foreach ($tickets as $ticket) {
        $counts[$ticket['status']]++;
    }

    return [$tickets, $counts];
}

function ticketValues(array $input): array
{
    return [
        'titulo' => textInput($input, 'titulo'),
        'descricao' => textInput($input, 'descricao'),
        'categoria' => textInput($input, 'categoria'),
        'prioridade' => textInput($input, 'prioridade'),
    ];
}

function ticketErrors(array $values): array
{
    $errors = [];
    if (!validText($values['titulo'], 120)) {
        $errors['titulo'] = 'Informe um título com até 120 caracteres.';
    }
    if (!validText($values['descricao'], 4000, true)) {
        $errors['descricao'] = 'Descreva o problema em até 4.000 caracteres.';
    }
    if (!isset(TICKET_CATEGORIES[$values['categoria']])) {
        $errors['categoria'] = 'Escolha uma categoria da lista.';
    }
    if (!isset(TICKET_PRIORITIES[$values['prioridade']])) {
        $errors['prioridade'] = 'Escolha uma prioridade da lista.';
    }

    return $errors;
}

function requirePending(array $ticket): void
{
    if ($ticket['status'] !== 'pendente') {
        throw new HttpError('Apenas chamados pendentes podem ser editados ou excluídos pelo funcionário.', 409);
    }
}

function ticketUrl(int|string $id, string $path = '/chamado'): string
{
    return $path . '?id=' . (int) $id;
}

function displayDate(string $date, string $format): string
{
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('America/Sao_Paulo'))
        ->format($format);
}
