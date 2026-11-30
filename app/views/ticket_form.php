<section class="form-column">
    <a class="back-link" href="<?= e($back) ?>">Voltar</a>
    <h1><?= e($title) ?></h1>
    <?php errorSummary($errors); ?>
    <form class="stack" method="post" action="<?= e($formAction) ?>">
        <?php csrfField(); ?>
        <div class="field">
            <label for="titulo">Título</label>
            <input id="titulo" name="titulo" maxlength="120" value="<?= e($values['titulo']) ?>" required<?php fieldAttributes($errors, 'titulo'); ?>>
            <?php fieldError($errors, 'titulo'); ?>
        </div>
        <div class="field">
            <label for="descricao">Descrição</label>
            <p id="descricao-ajuda" class="hint">Inclua o que aconteceu e, se houver, a mensagem de erro.</p>
            <textarea id="descricao" name="descricao" rows="6" maxlength="4000" required<?php fieldAttributes($errors, 'descricao', 'descricao-ajuda'); ?>><?= e($values['descricao']) ?></textarea>
            <?php fieldError($errors, 'descricao'); ?>
        </div>
        <div class="form-grid">
            <?php foreach (['categoria' => ['Categoria', TICKET_CATEGORIES], 'prioridade' => ['Prioridade', TICKET_PRIORITIES]] as $name => [$label, $options]): ?>
                <div class="field">
                    <label for="<?= e($name) ?>"><?= e($label) ?></label>
                    <select id="<?= e($name) ?>" name="<?= e($name) ?>" required<?php fieldAttributes($errors, $name); ?>>
                        <option value="">Selecione</option>
                        <?php foreach ($options as $value => $text): ?>
                            <option value="<?= e($value) ?>"<?= $values[$name] === $value ? ' selected' : '' ?>><?= e($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php fieldError($errors, $name); ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div><button class="button" type="submit"><?= $formAction === '/chamado/novo' ? 'Abrir chamado' : 'Salvar alterações' ?></button></div>
    </form>
</section>
