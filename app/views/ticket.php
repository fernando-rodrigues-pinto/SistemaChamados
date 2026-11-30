<a class="back-link" href="<?= e(dashboardPath($user)) ?>">Voltar aos chamados</a>
<div class="page-heading detail-heading">
    <h1><?= e($ticket['titulo']) ?></h1>
    <span class="status status-<?= e($ticket['status']) ?>"><?= e(TICKET_STATUSES[$ticket['status']]) ?></span>
</div>

<dl class="ticket-meta">
    <?php if ($isAdmin): ?><div><dt>Autor</dt><dd><?= e($ticket['autor']) ?></dd></div><?php endif; ?>
    <div><dt>Categoria</dt><dd><?= e(TICKET_CATEGORIES[$ticket['categoria']]) ?></dd></div>
    <div><dt>Prioridade</dt><dd><?= e(TICKET_PRIORITIES[$ticket['prioridade']]) ?></dd></div>
    <div><dt>Abertura</dt><dd><?= e(displayDate($ticket['created_at'], 'd/m/Y H:i')) ?></dd></div>
</dl>

<section class="ticket-section">
    <h2>Descrição</h2>
    <p class="user-content"><?= e($ticket['descricao']) ?></p>
</section>
<section class="ticket-section">
    <h2>Resposta da equipe</h2>
    <?php if ($isAdmin): ?>
        <?php errorSummary($errors); ?>
        <form class="stack" method="post" action="<?= e(ticketUrl($ticket['id'], '/chamado/resposta')) ?>">
            <?php csrfField(); ?>
            <div class="field">
                <label for="resposta">Resposta</label>
                <p id="resposta-ajuda" class="hint">Opcional. A resposta aparece para quem abriu o chamado.</p>
                <textarea id="resposta" name="resposta" rows="4" maxlength="4000"<?php fieldAttributes($errors, 'resposta', 'resposta-ajuda'); ?>><?= e($response) ?></textarea>
                <?php fieldError($errors, 'resposta'); ?>
            </div>
            <div><button class="button" type="submit">Salvar resposta</button></div>
        </form>
    <?php elseif ($ticket['resposta'] !== null): ?>
        <p class="user-content"><?= e($ticket['resposta']) ?></p>
    <?php else: ?>
        <p class="muted">A equipe ainda não registrou uma resposta.</p>
    <?php endif; ?>
</section>

<?php if ($isAdmin || $ticket['status'] === 'pendente'): ?>
    <section class="ticket-section">
        <h2>Ações</h2>
        <div class="actions">
            <?php if ($isAdmin && isset(NEXT_STATUS[$ticket['status']])): ?>
                <?php $next = NEXT_STATUS[$ticket['status']]; ?>
                <form method="post" action="<?= e(ticketUrl($ticket['id'], '/chamado/status')) ?>">
                    <?php csrfField(); ?>
                    <input type="hidden" name="status" value="<?= e($next) ?>">
                    <button class="button button-secondary" type="submit"><?= $next === 'em_atendimento' ? 'Iniciar atendimento' : 'Marcar como resolvido' ?></button>
                </form>
            <?php elseif (!$isAdmin): ?>
                <a class="button button-secondary" href="<?= e(ticketUrl($ticket['id'], '/chamado/editar')) ?>">Editar chamado</a>
            <?php endif; ?>
            <a class="danger-link" href="<?= e(ticketUrl($ticket['id'], '/chamado/excluir')) ?>">Excluir chamado</a>
        </div>
    </section>
<?php endif; ?>
