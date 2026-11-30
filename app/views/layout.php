<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Central de Chamados</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
    <header class="masthead">
        <div class="wrap header-inner">
            <a class="wordmark" href="<?= $user === null ? '/login' : e(dashboardPath($user)) ?>">Central de Chamados</a>
            <?php if ($user !== null): ?>
                <div class="account">
                    <span><?= e($user['nome']) ?></span>
                    <form method="post" action="/logout">
                        <?php csrfField(); ?>
                        <button class="button button-quiet" type="submit">Sair</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <main class="wrap <?= $user === null ? 'guest-main' : '' ?>" id="conteudo">
        <?php if (is_string($notice)): ?>
            <p class="notice notice-success" role="status"><?= e($notice) ?></p>
        <?php endif; ?>
        <?php require __DIR__ . '/' . $view . '.php'; ?>
    </main>
</body>
</html>
