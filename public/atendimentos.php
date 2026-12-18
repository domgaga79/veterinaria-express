<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario']);
$pdo = db();
$empresaId = current_empresa_id();
$q = trim($_GET['q'] ?? '');
$inicio = $_GET['inicio'] ?? date('Y-m-01');
$fim = $_GET['fim'] ?? date('Y-m-d');
$params = [$empresaId, $inicio . ' 00:00:00', $fim . ' 23:59:59'];
$where = 'a.empresa_id=? AND a.data_atendimento BETWEEN ? AND ?';
if ($q !== '') { $where .= ' AND (p.nome LIKE ? OR t.nome LIKE ? OR a.diagnostico LIKE ? OR a.queixa LIKE ?)'; $like="%$q%"; array_push($params,$like,$like,$like,$like); }
$stmt = $pdo->prepare("SELECT a.*, p.nome AS pet_nome, p.especie, t.nome AS tutor_nome, u.nome AS veterinario_nome FROM atendimentos a INNER JOIN pets p ON p.id=a.pet_id INNER JOIN tutores t ON t.id=a.tutor_id LEFT JOIN usuarios u ON u.id=a.veterinario_id WHERE $where ORDER BY a.data_atendimento DESC LIMIT 250");
$stmt->execute($params);
$atendimentos = $stmt->fetchAll();
render_header('Prontuário', 'atendimentos');
?>
<div class="card-soft table-card">
  <div class="card-header d-flex flex-wrap justify-content-between gap-2 align-items-center">
    <form class="searchbar" method="get"><input type="date" name="inicio" class="form-control" value="<?= h($inicio) ?>"><input type="date" name="fim" class="form-control" value="<?= h($fim) ?>"><input name="q" class="form-control" placeholder="Buscar pet, tutor, diagnóstico..." value="<?= h($q) ?>"><button class="btn btn-success">Filtrar</button></form>
    <a href="atendimento_form.php" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> Novo atendimento</a>
  </div>
  <div class="card-body p-0">
    <?php if(!$atendimentos): ?><div class="p-3"><div class="empty-state">Nenhum atendimento encontrado.</div></div><?php else: ?>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Data</th><th>Paciente</th><th>Resumo clínico</th><th>Valor</th><th class="text-end">Ações</th></tr></thead><tbody>
      <?php foreach($atendimentos as $a): ?>
      <tr>
        <td><strong><?= date_br($a['data_atendimento'], true) ?></strong><br><span class="small text-muted"><?= h($a['veterinario_nome'] ?: '-') ?></span></td>
        <td><?= h($a['pet_nome']) ?><br><span class="small text-muted"><?= h($a['tutor_nome']) ?> · <?= h($a['especie']) ?></span></td>
        <td><strong><?= h($a['queixa'] ?: 'Sem queixa registrada') ?></strong><br><span class="small text-muted"><?= h(strlen($a['diagnostico'] ?: $a['conduta'] ?: '') > 95 ? substr($a['diagnostico'] ?: $a['conduta'] ?: '',0,95).'...' : ($a['diagnostico'] ?: $a['conduta'] ?: '')) ?></span></td>
        <td><?= money_br((float)$a['valor']) ?></td>
        <td class="text-end"><div class="actions justify-content-end"><a class="btn btn-outline-primary" href="atendimento_form.php?id=<?= (int)$a['id'] ?>">Abrir</a><a class="btn btn-outline-secondary" target="_blank" href="imprimir_atendimento.php?id=<?= (int)$a['id'] ?>">PDF/Imprimir</a></div></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </div>
</div>
<?php render_footer('atendimentos'); ?>
