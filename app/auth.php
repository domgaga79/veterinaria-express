<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

function current_user(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function is_logged(): bool
{
    return !empty($_SESSION['usuario']);
}

function login_user(string $email, string $senha): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT u.*, e.nome AS empresa_nome FROM usuarios u INNER JOIN empresas e ON e.id = u.empresa_id WHERE u.email = ? AND u.ativo = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($senha, $user['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => (int)$user['id'],
            'empresa_id' => (int)$user['empresa_id'],
            'empresa_nome' => $user['empresa_nome'],
            'nome' => $user['nome'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        return true;
    }
    return false;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_auth(): void
{
    if (!is_logged()) {
        redirect('login.php');
    }
}

function require_role(array $roles): void
{
    require_auth();
    $role = current_user()['role'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        require __DIR__ . '/../public/acesso_negado.php';
        exit;
    }
}

function can(string $area): bool
{
    $role = current_user()['role'] ?? '';
    $rules = [
        'admin' => ['*'],
        'gestor' => ['dashboard','tutores','pets','agenda','atendimentos','vacinas','produtos','estoque','caixa','relatorios','usuarios','configuracoes'],
        'veterinario' => ['dashboard','tutores','pets','agenda','atendimentos','vacinas','relatorios'],
        'recepcao' => ['dashboard','tutores','pets','agenda','vacinas','caixa'],
        'banho_tosa' => ['dashboard','tutores','pets','agenda'],
        'caixa' => ['dashboard','caixa','produtos','relatorios'],
    ];
    return in_array('*', $rules[$role] ?? [], true) || in_array($area, $rules[$role] ?? [], true);
}
