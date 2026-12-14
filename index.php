<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use CCalcagno\Session\PresentationConfig;
use CCalcagno\Session\Session;
use CCalcagno\Session\SessionConfig;

function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $name): string
{
    $value = $_POST[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

// Para outra convenção de CSS: new SessionConfig(invalidClass: 'has-error')


$session = Session::start(
    new SessionConfig(),
    new PresentationConfig(
        invalidFieldClass: 'is-invalid',
        alertPrefix: 'alert-',
        toastPrefix: 'text-bg-',
    )
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_token'] ?? null;

    if (!is_string($token) || !$session->csrf->validate($token)) {
        http_response_code(419);
        exit('Token CSRF inválido ou expirado.');
    }

    $errors = [];

    if (input('nome') === '') {
        $errors['nome'] = ['Campo nome obrigatório'];
    }

    if (input('email') === '') {
        $errors['email'] = ['Campo e-mail obrigatório'];
    }

    if ($errors !== []) {
        $session->errors->set($errors);
        $session->old->set($_POST);
        $session->alerts->danger('Corrija os campos destacados.');
    } else {
        $session->alerts->success('Cadastro salvo com sucesso.');
    }

    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método não permitido.');
}
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <title>Exemplo — CCalcagno\Session</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="container py-4">

    <?php foreach ($session->alerts->all() as $alert) : ?>
        <div class="alert <?= e($alert->class) ?>">
            <?= e($alert->text) ?>
        </div>
    <?php endforeach ?>

    <form action="" method="post" class="row g-3">

        <input type="hidden" name="_token" value="<?= e($session->csrf->token()) ?>">

        <div class="col-6">
            <label for="nome" class="form-label">Nome</label>
            <input type="text" id="nome" name="nome"
                class="form-control <?= $session->errors->invalidClass('nome') ?>"
                value="<?= e($session->old->get('nome')) ?>">
            <?php if ($session->errors->has('nome')) : ?>
                <div class="invalid-feedback"><?= e($session->errors->first('nome')) ?></div>
            <?php endif ?>
        </div>

        <div class="col-3">
            <label for="telefone2" class="form-label">Telefone</label>
            <input type="tel" id="telefone2" name="telefone2" class="form-control"
                value="<?= e($session->old->get('telefone2')) ?>">
        </div>

        <div class="col-6">
            <label for="email" class="form-label">E-mail</label>
            <input type="text" id="email" name="email" autocomplete="off"
                class="form-control <?= $session->errors->invalidClass('email') ?>"
                value="<?= e($session->old->get('email')) ?>">
            <?php if ($session->errors->has('email')) : ?>
                <div class="invalid-feedback"><?= e($session->errors->first('email')) ?></div>
            <?php endif ?>
        </div>

        <div class="col-12 text-end">
            <button type="submit" class="btn btn-primary">Salvar</button>
        </div>

    </form>

</body>

</html>
