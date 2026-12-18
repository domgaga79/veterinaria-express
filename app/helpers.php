<?php
require_once __DIR__ . '/../config/config.php';

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function asset(string $path): string
{
    $base = rtrim(str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($base === '/' || $base === '\\') {
        $base = '';
    }
    return $base . '/' . ltrim($path, '/');
}

function app_url(string $path = ''): string
{
    $base = rtrim(str_replace('\\\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($base === '/' || $base === '\\') {
        $base = '';
    }
    return $base . '/' . ltrim($path, '/');
}

function money_br(float $value): string
{
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function date_br(?string $date, bool $withTime = false): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    if (!$ts) return h($date);
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

function input_date(?string $date): string
{
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date('Y-m-d', $ts) : '';
}

function input_datetime(?string $date): string
{
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date('Y-m-d\\TH:i', $ts) : '';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION[CSRF_KEY])) {
        $_SESSION[CSRF_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_KEY];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!$token || !hash_equals($_SESSION[CSRF_KEY] ?? '', $token)) {
        http_response_code(419);
        exit('Sessão expirada ou token inválido. Volte e tente novamente.');
    }
}

function only_numbers(?string $value): string
{
    return preg_replace('/\D+/', '', (string)$value);
}

function whatsapp_link(?string $phone, string $message = ''): string
{
    $number = only_numbers($phone);
    if ($number && strlen($number) <= 11) {
        $number = '55' . $number;
    }
    return 'https://wa.me/' . $number . ($message ? '?text=' . rawurlencode($message) : '');
}

function status_badge(string $status): string
{
    $map = [
        'ativo' => 'success', 'inativo' => 'secondary',
        'agendado' => 'primary', 'confirmado' => 'success', 'em_atendimento' => 'warning', 'concluido' => 'dark', 'cancelado' => 'danger',
        'aberto' => 'success', 'fechado' => 'secondary', 'pago' => 'success', 'pendente' => 'warning',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge rounded-pill text-bg-' . $class . '">' . h(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

function current_empresa_id(): int
{
    return (int)($_SESSION['usuario']['empresa_id'] ?? 1);
}

function empresa_atual(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT * FROM empresas WHERE id = ? LIMIT 1');
    $stmt->execute([current_empresa_id()]);
    return $stmt->fetch() ?: ['nome' => APP_NAME, 'telefone' => '', 'whatsapp' => '', 'email' => '', 'endereco' => ''];
}
