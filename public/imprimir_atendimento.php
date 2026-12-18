<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario']);
$pdo = db();
$empresaId = current_empresa_id();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT a.*, p.nome AS pet_nome, p.especie, p.raca, p.sexo, p.peso AS peso_cadastro, t.nome AS tutor_nome, t.documento, t.whatsapp, u.nome AS veterinario_nome FROM atendimentos a INNER JOIN pets p ON p.id=a.pet_id INNER JOIN tutores t ON t.id=a.tutor_id LEFT JOIN usuarios u ON u.id=a.veterinario_id WHERE a.id=? AND a.empresa_id=? LIMIT 1');
$stmt->execute([$id, $empresaId]);
$a = $stmt->fetch();
if (!$a) { exit('Atendimento não encontrado.'); }
$empresa = empresa_atual($pdo);
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Atendimento #<?= (int)$a['id'] ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{font-family:Arial,sans-serif;background:#f6f6f6;color:#111}.page{max-width:900px;margin:24px auto;background:#fff;padding:32px;border-radius:18px}.header{border-bottom:3px solid #047857;padding-bottom:16px;margin-bottom:20px}.logo{font-size:24px;font-weight:900;color:#047857}.box{border:1px solid #ddd;border-radius:12px;padding:14px;margin-bottom:14px}.label{font-size:12px;text-transform:uppercase;color:#666;font-weight:700}.no-print{margin:20px auto;max-width:900px}@media print{body{background:#fff}.page{margin:0;max-width:none;border-radius:0}.no-print{display:none}}</style></head><body>
<div class="no-print"><button onclick="window.print()" class="btn btn-success">Imprimir / Salvar PDF</button> <a href="atendimento_form.php?id=<?= (int)$a['id'] ?>" class="btn btn-light border">Voltar</a></div>
<div class="page">
  <div class="header d-flex justify-content-between gap-3"><div><div class="logo"><?= h($empresa['nome'] ?: APP_NAME) ?></div><div><?= h($empresa['endereco'] ?? '') ?></div><div><?= h($empresa['telefone'] ?? '') ?> <?= h($empresa['whatsapp'] ?? '') ?></div></div><div class="text-end"><strong>Prontuário / Atendimento</strong><br>#<?= (int)$a['id'] ?><br><?= date_br($a['data_atendimento'], true) ?></div></div>
  <div class="row"><div class="col-md-6"><div class="box"><div class="label">Tutor</div><strong><?= h($a['tutor_nome']) ?></strong><br>Documento: <?= h($a['documento'] ?: '-') ?><br>WhatsApp: <?= h($a['whatsapp'] ?: '-') ?></div></div><div class="col-md-6"><div class="box"><div class="label">Paciente</div><strong><?= h($a['pet_nome']) ?></strong><br><?= h($a['especie'] ?: '-') ?> · <?= h($a['raca'] ?: '-') ?> · <?= h($a['sexo'] ?: '-') ?><br>Peso: <?= h($a['peso'] ?: $a['peso_cadastro'] ?: '-') ?> kg</div></div></div>
  <div class="box"><div class="label">Sinais e dados</div>Temperatura: <?= h($a['temperatura'] ?: '-') ?> °C · FC: <?= h($a['fc'] ?: '-') ?> · FR: <?= h($a['fr'] ?: '-') ?> · Retorno: <?= date_br($a['retorno_em']) ?></div>
  <?php foreach ([['Queixa principal','queixa'],['Anamnese','anamnese'],['Exame físico','exame_fisico'],['Diagnóstico','diagnostico'],['Conduta','conduta'],['Receita / prescrição','receita']] as $field): if(trim((string)$a[$field[1]])==='') continue; ?><div class="box"><div class="label"><?= h($field[0]) ?></div><div style="white-space:pre-wrap"><?= h($a[$field[1]]) ?></div></div><?php endforeach; ?>
  <div class="mt-5 row"><div class="col-6"><div style="border-top:1px solid #222;padding-top:6px;text-align:center">Responsável / tutor</div></div><div class="col-6"><div style="border-top:1px solid #222;padding-top:6px;text-align:center"><?= h($a['veterinario_nome'] ?: 'Veterinário responsável') ?></div></div></div>
</div>
</body></html>
