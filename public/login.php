<?php
// Credenciais publicas de exemplo: somente no ambiente de demonstracao.
$bacuriDemo = getenv('BACURI_DEMO') === '1';
$demoEmail = $bacuriDemo ? 'admin@veterinaria.local' : '';
$demoPass = $bacuriDemo ? '123456' : '';
require_once __DIR__ . '/../app/auth.php';
if (is_logged()) {
    redirect('dashboard.php');
}
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    if (login_user($email, $senha)) {
        redirect('dashboard.php');
    }
    $erro = 'E-mail ou senha inválidos.';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Entrar · <?= h(APP_NAME) ?></title>
  <meta name="theme-color" content="#047857">
  <meta property="og:title" content="Veterinária Express">
  <meta property="og:description" content="Sistema completo para clínica veterinária, pet shop, agenda, prontuário, vacina, estoque e caixa.">
  <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= asset('assets/css/app.css') ?>?v=<?= h(APP_VERSION) ?>" rel="stylesheet">
</head>
<body class="login-page">
  <section class="login-card">
    <div class="login-hero">
      <!-- <div><img src="<?= asset('assets/img/logo.svg') ?>" alt="Veterinária Express"></div> -->
      <div>
        <span class="badge rounded-pill text-bg-light text-success mb-3">Bacuri Digital</span>
        <h1>Gestão veterinária completa, simples e pronta para vender.</h1>
        <p class="mb-0 opacity-75">Agenda, tutores, pets, prontuário, vacinas, estoque, caixa e relatórios em uma única plataforma mobile-first.</p>
      </div>
    </div>
    <div class="login-form">
      <h2>Acessar sistema</h2>
      <p class="text-muted">Informe suas credenciais para continuar.</p>
      <?php if ($erro): ?><div class="alert alert-danger"><?= h($erro) ?></div><?php endif; ?>
      <form method="post" class="vstack gap-3">
        <?= csrf_field() ?>
        <div>
          <label class="form-label">E-mail</label>
          <input type="email" name="email" class="form-control form-control-lg" value="<?= h($_POST['email'] ?? $demoEmail) ?>" required autofocus>
        </div>
        <div>
          <label class="form-label">Senha</label>
          <input type="password" name="senha" class="form-control form-control-lg" placeholder="Digite sua senha" required value="<?= htmlspecialchars($demoPass, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <button class="btn btn-success btn-lg w-100"><i class="bi bi-shield-lock me-1"></i> Entrar</button>
              <?php if ($bacuriDemo): ?>
            <div style="margin-top:16px;font-size:.85rem;line-height:1.5" role="note">
                <strong>Acesso de demonstração</strong><br>
                E-mail: <code><?= htmlspecialchars($demoEmail, ENT_QUOTES, 'UTF-8') ?></code><br>
                Senha: <code><?= htmlspecialchars($demoPass, ENT_QUOTES, 'UTF-8') ?></code>
            </div>
        <?php endif; ?>
    </form>
    </div>
  </section>
</body>
</html>
