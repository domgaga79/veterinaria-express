<?php if (!headers_sent()): http_response_code(403); endif; ?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Acesso negado</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-5"><div class="card shadow-sm border-0 rounded-4"><div class="card-body p-5"><h1 class="h3">Acesso negado</h1><p class="text-muted">Seu perfil não tem permissão para acessar esta área.</p><a href="dashboard.php" class="btn btn-success">Voltar ao dashboard</a></div></div></main></body></html>
