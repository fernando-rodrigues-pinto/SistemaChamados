<?php

declare(strict_types=1);

function fieldError(array $errors, string $name): void
{
    if (isset($errors[$name])) {
        echo '<p class="field-error" id="' . e($name) . '-erro">' . e($errors[$name]) . '</p>';
    }
}

function fieldAttributes(array $errors, string $name, ?string $hintId = null): void
{
    $ids = $hintId === null ? [] : [$hintId];
    if (isset($errors[$name])) {
        $ids[] = $name . '-erro';
        echo ' aria-invalid="true"';
    }

    if ($ids !== []) {
        echo ' aria-describedby="' . e(implode(' ', $ids)) . '"';
    }
}

function errorSummary(array $errors): void
{
    if ($errors === []) {
        return;
    }
    ?>
    <div class="notice notice-error" role="alert">
        <h2>Revise os campos indicados</h2>
        <ul>
            <?php foreach ($errors as $name => $message): ?>
                <li><a href="#<?= e($name) ?>"><?= e($message) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}
