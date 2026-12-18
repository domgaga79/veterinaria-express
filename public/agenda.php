<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario','recepcao','banho_tosa']);
$pdo = db();
$empresaId = current_empresa_id();

$stmt = $pdo->prepare('SELECT id,nome,whatsapp FROM tutores WHERE empresa_id=? AND ativo=1 ORDER BY nome');
$stmt->execute([$empresaId]);
$tutores = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT p.id,p.nome,p.tutor_id,t.nome AS tutor_nome FROM pets p INNER JOIN tutores t ON t.id=p.tutor_id WHERE p.empresa_id=? AND p.ativo=1 ORDER BY p.nome');
$stmt->execute([$empresaId]);
$pets = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT id,nome FROM usuarios WHERE empresa_id=? AND ativo=1 AND role IN ("admin","gestor","veterinario","banho_tosa") ORDER BY nome');
$stmt->execute([$empresaId]);
$profissionais = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $acao = $_POST['acao'] ?? 'salvar';
    $id = (int)($_POST['id'] ?? 0);
    if ($acao === 'status') {
        $status = $_POST['status'] ?? 'agendado';
        $stmt = $pdo->prepare('UPDATE agenda SET status=?, updated_at=NOW() WHERE id=? AND empresa_id=?');
        $stmt->execute([$status, $id, $empresaId]);
        flash('success', 'Status atualizado.');
        redirect('agenda.php');
    }
    if ($acao === 'excluir') {
        $stmt = $pdo->prepare('UPDATE agenda SET status="cancelado", updated_at=NOW() WHERE id=? AND empresa_id=?');
        $stmt->execute([$id, $empresaId]);
        flash('success', 'Agendamento cancelado.');
        redirect('agenda.php');
    }
    $tutorId = (int)($_POST['tutor_id'] ?? 0);
    $petId = (int)($_POST['pet_id'] ?? 0);
    $dataHora = str_replace('T', ' ', $_POST['data_hora'] ?? '');
    if ($tutorId <= 0 || $petId <= 0 || !$dataHora) {
        flash('danger', 'Informe tutor, pet e data/hora.');
    } else {
        $data = [$tutorId, $petId, ($_POST['profissional_id'] ?? '') ?: null, $_POST['tipo'] ?? 'consulta', $dataHora, (int)($_POST['duracao_min'] ?? 30), $_POST['status'] ?? 'agendado', trim($_POST['observacoes'] ?? '')];
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE agenda SET tutor_id=?, pet_id=?, profissional_id=?, tipo=?, data_hora=?, duracao_min=?, status=?, observacoes=?, updated_at=NOW() WHERE id=? AND empresa_id=?');
            $stmt->execute([...$data, $id, $empresaId]);
            flash('success', 'Agendamento atualizado.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO agenda (empresa_id,tutor_id,pet_id,profissional_id,tipo,data_hora,duracao_min,status,observacoes,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())');
            $stmt->execute([$empresaId, ...$data]);
            flash('success', 'Agendamento cadastrado.');
        }
        redirect('agenda.php');
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM agenda WHERE id=? AND empresa_id=? LIMIT 1');
    $stmt->execute([(int)$_GET['edit'], $empresaId]);
    $edit = $stmt->fetch();
}
$dataInicio = $_GET['inicio'] ?? date('Y-m-d');
$dataFim = $_GET['fim'] ?? date('Y-m-d', strtotime('+7 days'));
$statusFiltro = $_GET['status'] ?? '';
$params = [$empresaId, $dataInicio . ' 00:00:00', $dataFim . ' 23:59:59'];
$where = 'a.empresa_id=? AND a.data_hora BETWEEN ? AND ?';
if ($statusFiltro !== '') { $where .= ' AND a.status=?'; $params[] = $statusFiltro; }
$stmt = $pdo->prepare("SELECT a.*, t.nome AS tutor_nome, t.whatsapp, p.nome AS pet_nome, u.nome AS profissional_nome FROM agenda a INNER JOIN tutores t ON t.id=a.tutor_id INNER JOIN pets p ON p.id=a.pet_id LEFT JOIN usuarios u ON u.id=a.profissional_id WHERE $where ORDER BY a.data_hora ASC LIMIT 300");
$stmt->execute($params);
$agenda = $stmt->fetchAll();
render_header('Agenda', 'agenda');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card-soft sticky-lg-top" style="top:18px">
      <div class="card-header"><?= $edit ? 'Editar agendamento' : 'Novo agendamento' ?></div>
      <div class="card-body">
        <form method="post" class="vstack gap-3">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
          <div><label class="form-label">Tutor *</label><select name="tutor_id" class="form-select" data-filter-pets required><option value="">Selecione</option><?php foreach($tutores as $t): ?><option value="<?= (int)$t['id'] ?>" <?= ((int)($edit['tutor_id'] ?? 0)===(int)$t['id'])?'selected':'' ?>><?= h($t['nome']) ?></option><?php endforeach; ?></select></div>
          <div><label class="form-label">Pet *</label><select name="pet_id" class="form-select" data-pet-select required><option value="">Selecione</option><?php foreach($pets as $p): ?><option data-tutor-id="<?= (int)$p['tutor_id'] ?>" value="<?= (int)$p['id'] ?>" <?= ((int)($edit['pet_id'] ?? 0)===(int)$p['id'])?'selected':'' ?>><?= h($p['nome']) ?> · <?= h($p['tutor_nome']) ?></option><?php endforeach; ?></select></div>
          <div><label class="form-label">Profissional</label><select name="profissional_id" class="form-select"><option value="">Não definido</option><?php foreach($profissionais as $u): ?><option value="<?= (int)$u['id'] ?>" <?= ((int)($edit['profissional_id'] ?? 0)===(int)$u['id'])?'selected':'' ?>><?= h($u['nome']) ?></option><?php endforeach; ?></select></div>
          <div class="row g-2"><div class="col-7"><label class="form-label">Data/hora *</label><input type="datetime-local" name="data_hora" class="form-control" value="<?= h(input_datetime($edit['data_hora'] ?? date('Y-m-d H:i', strtotime('+1 hour')))) ?>" required></div><div class="col-5"><label class="form-label">Duração</label><input type="number" name="duracao_min" class="form-control" value="<?= h($edit['duracao_min'] ?? 30) ?>"></div></div>
          <div class="row g-2"><div class="col-6"><label class="form-label">Tipo</label><select name="tipo" class="form-select"><?php foreach(['consulta','retorno','vacina','exame','banho_tosa','cirurgia','internacao','coleta'] as $tipo): ?><option value="<?= h($tipo) ?>" <?= (($edit['tipo'] ?? '')===$tipo)?'selected':'' ?>><?= h(ucfirst(str_replace('_',' ', $tipo))) ?></option><?php endforeach; ?></select></div><div class="col-6"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['agendado','confirmado','em_atendimento','concluido','cancelado'] as $st): ?><option value="<?= h($st) ?>" <?= (($edit['status'] ?? 'agendado')===$st)?'selected':'' ?>><?= h(ucfirst(str_replace('_',' ', $st))) ?></option><?php endforeach; ?></select></div></div>
          <div><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="3"><?= h($edit['observacoes'] ?? '') ?></textarea></div>
          <button class="btn btn-success w-100"><?= $edit ? 'Salvar alterações' : 'Agendar' ?></button><?php if($edit): ?><a class="btn btn-light border w-100" href="agenda.php">Cancelar edição</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-soft table-card">
      <div class="card-header"><form class="searchbar" method="get"><input type="date" name="inicio" class="form-control" value="<?= h($dataInicio) ?>"><input type="date" name="fim" class="form-control" value="<?= h($dataFim) ?>"><select name="status" class="form-select"><option value="">Todos status</option><?php foreach(['agendado','confirmado','em_atendimento','concluido','cancelado'] as $st): ?><option value="<?= h($st) ?>" <?= $statusFiltro===$st?'selected':'' ?>><?= h(ucfirst(str_replace('_',' ', $st))) ?></option><?php endforeach; ?></select><button class="btn btn-success">Filtrar</button></form></div>
      <div class="card-body p-0">
        <?php if(!$agenda): ?><div class="p-3"><div class="empty-state">Nenhum agendamento no período.</div></div><?php else: ?><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Data</th><th>Paciente</th><th>Tipo</th><th>Status</th><th class="text-end">Ações</th></tr></thead><tbody>
        <?php foreach($agenda as $a): $msg='Olá, '.$a['tutor_nome'].'! Confirmando o atendimento de '.$a['pet_nome'].' em '.date_br($a['data_hora'], true).'.'; ?>
          <tr><td><strong><?= date_br($a['data_hora'], true) ?></strong><br><span class="small text-muted"><?= (int)$a['duracao_min'] ?> min · <?= h($a['profissional_nome'] ?: 'sem profissional') ?></span></td><td><?= h($a['pet_nome']) ?><br><span class="small text-muted"><?= h($a['tutor_nome']) ?></span></td><td><?= h(ucfirst(str_replace('_',' ', $a['tipo']))) ?></td><td><?= status_badge($a['status']) ?></td><td class="text-end"><div class="actions justify-content-end"><?php if($a['whatsapp']): ?><a target="_blank" class="btn btn-outline-success" href="<?= h(whatsapp_link($a['whatsapp'], $msg)) ?>"><i class="bi bi-whatsapp"></i></a><?php endif; ?><a class="btn btn-outline-primary" href="atendimento_form.php?agenda_id=<?= (int)$a['id'] ?>">Atender</a><a class="btn btn-outline-secondary" href="agenda.php?edit=<?= (int)$a['id'] ?>">Editar</a><form method="post"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Cancelar este agendamento?">Cancelar</button></form></div></td></tr>
        <?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php render_footer('agenda'); ?>
