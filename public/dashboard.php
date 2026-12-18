<?php
require_once __DIR__ . '/../app/layout.php';
require_auth();
$pdo = db();
$empresaId = current_empresa_id();
$hoje = date('Y-m-d');

function scalar_count(PDO $pdo, string $sql, array $params): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

$totalTutores = scalar_count($pdo, 'SELECT COUNT(*) FROM tutores WHERE empresa_id = ? AND ativo = 1', [$empresaId]);
$totalPets = scalar_count($pdo, 'SELECT COUNT(*) FROM pets WHERE empresa_id = ? AND ativo = 1', [$empresaId]);
$agendaHoje = scalar_count($pdo, 'SELECT COUNT(*) FROM agenda WHERE empresa_id = ? AND DATE(data_hora) = ? AND status NOT IN ("cancelado")', [$empresaId, $hoje]);
$vacinasPendentes = scalar_count($pdo, 'SELECT COUNT(*) FROM vacina_aplicacoes WHERE empresa_id = ? AND proxima_dose IS NOT NULL AND proxima_dose <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)', [$empresaId]);
$estoqueBaixo = scalar_count($pdo, 'SELECT COUNT(*) FROM produtos WHERE empresa_id = ? AND ativo = 1 AND estoque_atual <= estoque_minimo', [$empresaId]);
$stmt = $pdo->prepare('SELECT COALESCE(SUM(total),0) FROM vendas WHERE empresa_id = ? AND DATE(data_venda) = ? AND status = "pago"');
$stmt->execute([$empresaId, $hoje]);
$faturamentoHoje = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT a.*, t.nome AS tutor_nome, t.whatsapp, p.nome AS pet_nome FROM agenda a LEFT JOIN tutores t ON t.id=a.tutor_id LEFT JOIN pets p ON p.id=a.pet_id WHERE a.empresa_id=? AND a.data_hora >= NOW() AND a.status NOT IN ("cancelado","concluido") ORDER BY a.data_hora ASC LIMIT 8');
$stmt->execute([$empresaId]);
$proximos = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT va.*, v.nome AS vacina_nome, p.nome AS pet_nome, t.nome AS tutor_nome, t.whatsapp FROM vacina_aplicacoes va INNER JOIN vacinas v ON v.id=va.vacina_id INNER JOIN pets p ON p.id=va.pet_id INNER JOIN tutores t ON t.id=p.tutor_id WHERE va.empresa_id=? AND va.proxima_dose IS NOT NULL AND va.proxima_dose <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY va.proxima_dose ASC LIMIT 8');
$stmt->execute([$empresaId]);
$vacinas = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM caixas WHERE empresa_id=? AND status="aberto" ORDER BY id DESC LIMIT 1');
$stmt->execute([$empresaId]);
$caixaAberto = $stmt->fetch();

render_header('Dashboard', 'dashboard');
?>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-2"><div class="metric-card"><div class="d-flex justify-content-between"><span class="label">Tutores</span><span class="icon"><i class="bi bi-people"></i></span></div><div class="value"><?= $totalTutores ?></div><div class="hint">clientes ativos</div></div></div>
  <div class="col-6 col-xl-2"><div class="metric-card"><div class="d-flex justify-content-between"><span class="label">Pets</span><span class="icon"><i class="bi bi-heart-pulse"></i></span></div><div class="value"><?= $totalPets ?></div><div class="hint">pacientes</div></div></div>
  <div class="col-6 col-xl-2"><div class="metric-card"><div class="d-flex justify-content-between"><span class="label">Agenda</span><span class="icon"><i class="bi bi-calendar2-check"></i></span></div><div class="value"><?= $agendaHoje ?></div><div class="hint">hoje</div></div></div>
  <div class="col-6 col-xl-2"><div class="metric-card"><div class="d-flex justify-content-between"><span class="label">Vacinas</span><span class="icon"><i class="bi bi-shield-plus"></i></span></div><div class="value"><?= $vacinasPendentes ?></div><div class="hint">até 7 dias</div></div></div>
  <div class="col-6 col-xl-2"><div class="metric-card"><div class="d-flex justify-content-between"><span class="label">Estoque</span><span class="icon"><i class="bi bi-box-seam"></i></span></div><div class="value"><?= $estoqueBaixo ?></div><div class="hint">baixo</div></div></div>
  <div class="col-6 col-xl-2"><div class="metric-card"><div class="d-flex justify-content-between"><span class="label">Faturado</span><span class="icon"><i class="bi bi-cash"></i></span></div><div class="value fs-4"><?= money_br($faturamentoHoje) ?></div><div class="hint">hoje</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card-soft h-100">
      <div class="card-header d-flex justify-content-between align-items-center"><span>Próximos atendimentos</span><a class="btn btn-sm btn-success" href="agenda.php">Abrir agenda</a></div>
      <div class="card-body">
        <?php if (!$proximos): ?><div class="empty-state">Nenhum atendimento futuro encontrado.</div><?php else: ?>
          <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Horário</th><th>Paciente</th><th>Tipo</th><th>Status</th><th></th></tr></thead><tbody>
          <?php foreach ($proximos as $a): ?>
            <tr>
              <td><strong><?= date_br($a['data_hora'], true) ?></strong></td>
              <td><?= h($a['pet_nome'] ?: '-') ?><br><span class="text-muted small"><?= h($a['tutor_nome'] ?: '-') ?></span></td>
              <td><?= h(ucfirst(str_replace('_',' ', $a['tipo']))) ?></td>
              <td><?= status_badge($a['status']) ?></td>
              <td><a class="btn btn-sm btn-outline-success" href="atendimento_form.php?agenda_id=<?= (int)$a['id'] ?>">Atender</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody></table></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-soft mb-3">
      <div class="card-header">Status do caixa</div>
      <div class="card-body">
        <?php if ($caixaAberto): ?>
          <div class="d-flex align-items-center justify-content-between gap-3"><div><span class="badge text-bg-success rounded-pill">Caixa aberto</span><div class="mt-2"><strong>Desde:</strong> <?= date_br($caixaAberto['data_abertura'], true) ?></div><div class="text-muted small">Abertura: <?= money_br((float)$caixaAberto['valor_abertura']) ?></div></div><a class="btn btn-success" href="caixa.php">Vender</a></div>
        <?php else: ?>
          <div class="d-flex align-items-center justify-content-between gap-3"><div><span class="badge text-bg-secondary rounded-pill">Caixa fechado</span><div class="text-muted mt-2">Abra o caixa para registrar vendas.</div></div><a class="btn btn-outline-success" href="caixa.php">Abrir caixa</a></div>
        <?php endif; ?>
      </div>
    </div>
    <div class="card-soft">
      <div class="card-header">Vacinas próximas</div>
      <div class="card-body">
        <?php if (!$vacinas): ?><div class="empty-state">Sem vacinas pendentes nos próximos 30 dias.</div><?php else: ?>
          <div class="vstack gap-2">
          <?php foreach ($vacinas as $v): $msg='Olá! Lembrete da vacina '.$v['vacina_nome'].' do pet '.$v['pet_nome'].' em '.date_br($v['proxima_dose']).'.'; ?>
            <div class="border rounded-4 p-3 bg-white">
              <div class="d-flex justify-content-between gap-2"><strong><?= h($v['pet_nome']) ?></strong><span class="badge text-bg-warning"><?= date_br($v['proxima_dose']) ?></span></div>
              <div class="text-muted small"><?= h($v['vacina_nome']) ?> · <?= h($v['tutor_nome']) ?></div>
              <?php if ($v['whatsapp']): ?><a class="small" target="_blank" href="<?= h(whatsapp_link($v['whatsapp'], $msg)) ?>">Enviar WhatsApp</a><?php endif; ?>
            </div>
          <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php render_footer('dashboard'); ?>
