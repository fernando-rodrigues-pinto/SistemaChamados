<section class="form-column">
    <h1>Criar conta</h1>
    <?php errorSummary($errors); ?>
    <form class="stack" method="post" action="/cadastro">
        <?php csrfField(); ?>
        <div class="field">
            <label for="nome">Nome</label>
            <input id="nome" name="nome" maxlength="120" autocomplete="name" value="<?= e($values['nome']) ?>" required<?php fieldAttributes($errors, 'nome'); ?>>
            <?php fieldError($errors, 'nome'); ?>
        </div>
        <div class="field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= e($values['email']) ?>" required<?php fieldAttributes($errors, 'email'); ?>>
            <?php fieldError($errors, 'email'); ?>
        </div>
        <div class="field">
            <label for="senha">Senha</label>
            <p id="senha-ajuda" class="hint">Use pelo menos 8 caracteres e no máximo 72 bytes.</p>
            <input id="senha" name="senha" type="password" minlength="8" autocomplete="new-password" required<?php fieldAttributes($errors, 'senha', 'senha-ajuda'); ?>>
            <?php fieldError($errors, 'senha'); ?>
        </div>
        <div class="field">
            <label for="confirmacao">Confirme a senha</label>
            <input id="confirmacao" name="confirmacao" type="password" autocomplete="new-password" required<?php fieldAttributes($errors, 'confirmacao'); ?>>
            <?php fieldError($errors, 'confirmacao'); ?>
        </div>
        <div><button class="button" type="submit">Criar conta</button></div>
    </form>
    <p class="alternate"><a href="/login">Voltar para entrar</a></p>
</section>
