<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use CCalcagno\Session\Session;
use CCalcagno\Session\SessionConfig;

$session = Session::start(new SessionConfig());

switch ($_SERVER['REQUEST_METHOD']) {
  case 'POST':
    $request = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?? [];
    switch (strtoupper($request['_method'] ?? 'POST')) {
      case 'POST':
        try {
          if ($request['nome'] == null || $request['nome'] == '') {
            $session->flash->setErrors(['nome' => ['Campo nome obrigatório']]);
            $session->flash->setOldInput($request);

            header("Location: index.php");
            exit;
          }

          if ($request['email'] == null || $request['email'] == '') {
            throw new DomainException("Erro interno desconhecido");
          }

          $session->flash->success('Cadastro salvao com sucesso');
          header("Location: index.php");
          break;
        } catch (\Throwable $th) {

          $session->flash->danger('Ocorreu um erro inesperado');
          header("Location: index.php");
          break;
        }

      case 'PUT':
        header("Location: index.php");
        break;

      default:
        http_response_code(405);
        exit('Método não permitido.');
    }

    break;

  case 'GET':
    var_dump($session->flash->getErrors());
    var_dump($session->flash->getOldInput());
    var_dump($session->flash->alerts());
    break;

  default:
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método não permitido.');
}


?>


<form action="" method="post" class="row g-3">

  <input type="hidden" name="_method" value="POST">

  <div class="col-6">
    <label for="nome" class="form-label required">Nome</label>
    <input type="text" name="nome" class="form-control <?= isset($errors['nome']) ? 'is-invalid' : '' ?>" value="">
    <?php if (isset($errors['nome'])) : ?>
      <div class="invalid-feedback">
        <?= reset($errors['nome']) ?>
      </div>
    <?php endif ?>
  </div>

  <div class="col-3">
    <label for="telefone2" class="form-label">Telefone</label>
    <input type="tel" name="telefone2" class="form-control phone" value="">
  </div>

  <div class="col-6">
    <label for="email" class="form-label">E-mail</label>
    <input type="text" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="" autocomplete="off">
    <?php if (isset($errors['email'])) : ?>
      <div class="invalid-feedback">
        <?= reset($errors['email']) ?>
      </div>
    <?php endif ?>
  </div>




  <div class="col-12 text-end">
    <button type="submit" class="btn btn-primary">Salvar</button>
  </div>

</form>