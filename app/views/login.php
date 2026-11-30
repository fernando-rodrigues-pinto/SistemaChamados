<section class="form-column">
    <h1>Entrar</h1>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form class="stack" method="post" action="/login">
        <?php csrfField(); ?>
        <div class="field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" maxlength="254" autocomplete="username" value="<?= e($email) ?>" required>
        </div>
        <div class="field">
            <label for="senha">Senha</label>
            <input id="senha" name="senha" type="password" autocomplete="current-password" required>
        </div>
        <div><button class="button" type="submit">Entrar</button></div>
    </form>
    <p class="alternate">Primeiro acesso? <a href="/cadastro">Criar conta</a></p>
</section>
