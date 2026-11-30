<section class="form-column">
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <p><a href="<?= $user === null ? '/login' : e(dashboardPath($user)) ?>"><?= $user === null ? 'Ir para o login' : 'Voltar aos chamados' ?></a></p>
</section>
