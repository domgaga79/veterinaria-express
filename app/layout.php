<?php
require_once __DIR__ . '/auth.php';

function nav_items(): array
{
    return [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'href' => 'dashboard.php'],
        ['key' => 'tutores', 'label' => 'Tutores', 'icon' => 'bi-people', 'href' => 'tutores.php'],
        ['key' => 'pets', 'label' => 'Pets', 'icon' => 'bi-heart-pulse', 'href' => 'pets.php'],
        ['key' => 'agenda', 'label' => 'Agenda', 'icon' => 'bi-calendar2-week', 'href' => 'agenda.php'],
        ['key' => 'atendimentos', 'label' => 'Prontuário', 'icon' => 'bi-clipboard2-pulse', 'href' => 'atendimentos.php'],
        ['key' => 'vacinas', 'label' => 'Vacinas', 'icon' => 'bi-shield-plus', 'href' => 'vacinas.php'],
        ['key' => 'servicos', 'label' => 'Serviços', 'icon' => 'bi-stars', 'href' => 'servicos.php'],
        ['key' => 'produtos', 'label' => 'Produtos', 'icon' => 'bi-box-seam', 'href' => 'produtos.php'],
        ['key' => 'estoque', 'label' => 'Estoque', 'icon' => 'bi-archive', 'href' => 'estoque.php'],
        ['key' => 'caixa', 'label' => 'Caixa', 'icon' => 'bi-cash-coin', 'href' => 'caixa.php'],
        ['key' => 'relatorios', 'label' => 'Relatórios', 'icon' => 'bi-bar-chart', 'href' => 'relatorios.php'],
        ['key' => 'usuarios', 'label' => 'Usuários', 'icon' => 'bi-person-gear', 'href' => 'usuarios.php'],
        ['key' => 'configuracoes', 'label' => 'Configurações', 'icon' => 'bi-gear', 'href' => 'configuracoes.php'],
    ];
}

function render_header(string $title, string $active = 'dashboard'): void
{
    $user = current_user();
    $empresaNome = $user['empresa_nome'] ?? APP_NAME;
    $flashes = get_flashes();
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= h($title) ?> · <?= h(APP_NAME) ?></title>
    <meta name="description" content="Sistema web para clínicas veterinárias, pet shops, prontuário, agenda, vacinas, estoque e caixa.">
    <meta name="theme-color" content="#047857">
    <meta property="og:title" content="<?= h($title) ?> · <?= h(APP_NAME) ?>">
    <meta property="og:description" content="Gestão veterinária completa com agenda, prontuário, vacinas, estoque e caixa.">
    <meta property="og:type" content="website">
    <link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="manifest" href="<?= asset('manifest.webmanifest') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('assets/css/app.css') ?>?v=<?= h(APP_VERSION) ?>" rel="stylesheet">
</head>
<body class="app-body">
<div class="app-shell">
    <aside class="sidebar d-none d-lg-flex flex-column">
        <a href="dashboard.php" class="brand-block text-decoration-none">
            <img src="<?= asset('assets/img/logo.svg') ?>" alt="Veterinária Express" class="brand-logo">
            <span class="brand-small">Bacuri Digital</span>
        </a>
        <nav class="sidebar-nav">
            <?php foreach (nav_items() as $item): if (!can($item['key'])) continue; ?>
                <a class="nav-link <?= $active === $item['key'] ? 'active' : '' ?>" href="<?= h($item['href']) ?>">
                    <i class="bi <?= h($item['icon']) ?>"></i><span><?= h($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="small text-muted">Logado como</div>
            <strong><?= h($user['nome'] ?? '') ?></strong>
            <span class="badge rounded-pill text-bg-light border mt-1"><?= h($user['role'] ?? '') ?></span>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <button class="btn btn-outline-success d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <span class="topbar-company"><?= h($empresaNome) ?></span>
                <h1><?= h($title) ?></h1>
            </div>
            <div class="topbar-actions">
                <?php if (can('configuracoes')): ?><a href="configuracoes.php" class="btn btn-light border d-none d-md-inline-flex"><i class="bi bi-gear me-1"></i> Configurações</a><?php endif; ?>
                <a href="logout.php" class="btn btn-success"><i class="bi bi-box-arrow-right me-1"></i> Sair</a>
            </div>
        </header>

        <?php if ($flashes): ?>
            <div class="flash-wrap">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
                        <?= h($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php
}

function render_footer(string $active = 'dashboard'): void
{
    ?>
    </main>
</div>

<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
    <div class="offcanvas-header">
        <div>
            <img src="<?= asset('assets/img/logo.svg') ?>" alt="Veterinária Express" class="mobile-logo">
            <div class="small text-muted">Menu do sistema</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
    </div>
    <div class="offcanvas-body">
        <nav class="mobile-nav">
            <?php foreach (nav_items() as $item): if (!can($item['key'])) continue; ?>
                <a class="mobile-nav-link <?= $active === $item['key'] ? 'active' : '' ?>" href="<?= h($item['href']) ?>">
                    <i class="bi <?= h($item['icon']) ?>"></i><span><?= h($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</div>

<nav class="bottom-nav d-lg-none">
    <?php
    $bottom = [
        ['dashboard','bi-house','dashboard.php','Início'],
        ['agenda','bi-calendar2-week','agenda.php','Agenda'],
        ['pets','bi-heart-pulse','pets.php','Pets'],
        ['caixa','bi-cash-coin','caixa.php','Caixa'],
        ['atendimentos','bi-clipboard2-pulse','atendimentos.php','Pront.'],
    ];
    foreach ($bottom as $item): if (!can($item[0])) continue; ?>
        <a href="<?= h($item[2]) ?>" class="<?= $active === $item[0] ? 'active' : '' ?>">
            <i class="bi <?= h($item[1]) ?>"></i><span><?= h($item[3]) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('assets/js/app.js') ?>?v=<?= h(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}
