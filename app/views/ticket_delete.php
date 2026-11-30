<section class="form-column">
    <a class="back-link" href="<?= e(ticketUrl($ticket['id'])) ?>">Voltar ao chamado</a>
    <h1>Excluir chamado</h1>
    <p>Você vai excluir permanentemente o chamado <strong><?= e($ticket['titulo']) ?></strong>.</p>
    <form class="actions" method="post" action="<?= e(ticketUrl($ticket['id'], '/chamado/excluir')) ?>">
        <?php csrfField(); ?>
        <button class="button button-danger" type="submit">Confirmar exclusão</button>
        <a href="<?= e(ticketUrl($ticket['id'])) ?>">Cancelar</a>
    </form>
</section>
