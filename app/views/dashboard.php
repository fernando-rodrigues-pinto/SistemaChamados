<div class="page-heading">
    <h1><?= e($title) ?></h1>
    <?php if (!$isAdmin): ?>
        <a class="button" href="/chamado/novo">Abrir chamado</a>
    <?php endif; ?>
</div>

<dl class="status-summary" aria-label="Resumo por status">
    <div><dt>Pendentes</dt><dd><?= e($counts['pendente']) ?></dd></div>
    <div><dt>Em atendimento</dt><dd><?= e($counts['em_atendimento']) ?></dd></div>
    <div><dt>Resolvidos</dt><dd><?= e($counts['resolvido']) ?></dd></div>
</dl>

<?php if ($tickets === []): ?>
    <p class="empty-state"><?= $isAdmin ? 'Nenhum chamado foi aberto.' : 'Você ainda não abriu nenhum chamado.' ?></p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Lista de chamados">
        <table>
            <thead>
                <tr>
                    <th scope="col">Chamado</th>
                    <th scope="col">Status</th>
                    <th scope="col">Prioridade</th>
                    <?php if ($isAdmin): ?><th scope="col">Autor</th><?php endif; ?>
                    <th scope="col">Abertura</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): ?>
                    <tr>
                        <th scope="row"><a href="<?= e(ticketUrl($ticket['id'])) ?>"><?= e($ticket['titulo']) ?></a></th>
                        <td><span class="status status-<?= e($ticket['status']) ?>"><?= e(TICKET_STATUSES[$ticket['status']]) ?></span></td>
                        <td><?= e(TICKET_PRIORITIES[$ticket['prioridade']]) ?></td>
                        <?php if ($isAdmin): ?><td><?= e($ticket['autor']) ?></td><?php endif; ?>
                        <td class="table-date"><?= e(displayDate($ticket['created_at'], 'd/m/Y')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
