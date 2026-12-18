<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario']);
$pdo = db();
$empresaId = current_empresa_id();
$user = current_user();

$stmt = $pdo->prepare('SELECT id,nome FROM tutores WHERE empresa_id=? AND ativo=1 ORDER BY nome');
$stmt->execute([$empresaId]);
$tutores = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT p.id,p.nome,p.tutor_id,t.nome AS tutor_nome FROM pets p INNER JOIN tutores t ON t.id=p.tutor_id WHERE p.empresa_id=? AND p.ativo=1 ORDER BY p.nome');
$stmt->execute([$empresaId]);
$pets = $stmt->fetchAll();

$edit = null;
$agenda = null;
if (!empty($_GET['id'])) {
    $stmt = $pdo->prepare('SELECT * FROM atendimentos WHERE id=? AND empresa_id=? LIMIT 1');
    $stmt->execute([(int)$_GET['id'], $empresaId]);
    $edit = $stmt->fetch();
}
if (!$edit && !empty($_GET['agenda_id'])) {
    $stmt = $pdo->prepare('SELECT * FROM agenda WHERE id=? AND empresa_id=? LIMIT 1');
    $stmt->execute([(int)$_GET['agenda_id'], $empresaId]);
    $agenda = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $tutorId = (int)($_POST['tutor_id'] ?? 0);
    $petId = (int)($_POST['pet_id'] ?? 0);
    $dataAt = str_replace('T', ' ', $_POST['data_atendimento'] ?? date('Y-m-d H:i:s'));
    if ($tutorId <= 0 || $petId <= 0) {
        flash('danger', 'Informe tutor e pet.');
    } else {
        $data = [
            ($_POST['agenda_id'] ?? '') ?: null, $tutorId, $petId, (int)$user['id'], $dataAt,
            ($_POST['peso'] ?? '') !== '' ? (float)str_replace(',', '.', $_POST['peso']) : null,
            ($_POST['temperatura'] ?? '') !== '' ? (float)str_replace(',', '.', $_POST['temperatura']) : null,
            trim($_POST['fc'] ?? ''), trim($_POST['fr'] ?? ''), trim($_POST['queixa'] ?? ''), trim($_POST['anamnese'] ?? ''), trim($_POST['exame_fisico'] ?? ''), trim($_POST['diagnostico'] ?? ''), trim($_POST['conduta'] ?? ''), trim($_POST['receita'] ?? ''), ($_POST['retorno_em'] ?? '') ?: null, (float)str_replace(',', '.', $_POST['valor'] ?? '0'), $_POST['status'] ?? 'concluido'
        ];
        $pdo->beginTransaction();
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE atendimentos SET agenda_id=?, tutor_id=?, pet_id=?, veterinario_id=?, data_atendimento=?, peso=?, temperatura=?, fc=?, fr=?, queixa=?, anamnese=?, exame_fisico=?, diagnostico=?, conduta=?, receita=?, retorno_em=?, valor=?, status=?, updated_at=NOW() WHERE id=? AND empresa_id=?');
            $stmt->execute([...$data, $id, $empresaId]);
            $atendimentoId = $id;
        } else {
            $stmt = $pdo->prepare('INSERT INTO atendimentos (empresa_id,agenda_id,tutor_id,pet_id,veterinario_id,data_atendimento,peso,temperatura,fc,fr,queixa,anamnese,exame_fisico,diagnostico,conduta,receita,retorno_em,valor,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
            $stmt->execute([$empresaId, ...$data]);
            $atendimentoId = (int)$pdo->lastInsertId();
        }
        if (!empty($_POST['agenda_id'])) {
            $stmt = $pdo->prepare('UPDATE agenda SET status="concluido", updated_at=NOW() WHERE id=? AND empresa_id=?');
            $stmt->execute([(int)$_POST['agenda_id'], $empresaId]);
        }
        $pdo->commit();
        flash('success', 'Atendimento salvo com sucesso.');
        redirect('atendimento_form.php?id=' . $atendimentoId);
    }
}

$selectedTutor = (int)($edit['tutor_id'] ?? $agenda['tutor_id'] ?? 0);
$selectedPet = (int)($edit['pet_id'] ?? $agenda['pet_id'] ?? $_GET['pet_id'] ?? 0);
if (!$selectedTutor && $selectedPet) {
    foreach ($pets as $p) if ((int)$p['id'] === $selectedPet) $selectedTutor = (int)$p['tutor_id'];
}
render_header($edit ? 'Editar atendimento' : 'Novo atendimento', 'atendimentos');
?>
<form method="post" class="card-soft">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <input type="hidden" name="agenda_id" value="<?= (int)($edit['agenda_id'] ?? $agenda['id'] ?? 0) ?>">
  <div class="card-header d-flex justify-content-between align-items-center"><span>Prontuário clínico</span><div class="actions"><a href="atendimentos.php" class="btn btn-light border">Voltar</a><?php if($edit): ?><a target="_blank" href="imprimir_atendimento.php?id=<?= (int)$edit['id'] ?>" class="btn btn-outline-secondary">Imprimir</a><?php endif; ?></div></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Tutor *</label><select name="tutor_id" class="form-select" data-filter-pets required><option value="">Selecione</option><?php foreach($tutores as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $selectedTutor===(int)$t['id']?'selected':'' ?>><?= h($t['nome']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label">Pet *</label><select name="pet_id" class="form-select" data-pet-select required><option value="">Selecione</option><?php foreach($pets as $p): ?><option data-tutor-id="<?= (int)$p['tutor_id'] ?>" value="<?= (int)$p['id'] ?>" <?= $selectedPet===(int)$p['id']?'selected':'' ?>><?= h($p['nome']) ?> · <?= h($p['tutor_nome']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label">Data/hora</label><input type="datetime-local" name="data_atendimento" class="form-control" value="<?= h(input_datetime($edit['data_atendimento'] ?? date('Y-m-d H:i'))) ?>"></div>
      <div class="col-md-2"><label class="form-label">Peso kg</label><input name="peso" class="form-control" value="<?= h($edit['peso'] ?? '') ?>"></div>
      <div class="col-md-2"><label class="form-label">Temp. °C</label><input name="temperatura" class="form-control" value="<?= h($edit['temperatura'] ?? '') ?>"></div>
      <div class="col-md-2"><label class="form-label">FC</label><input name="fc" class="form-control" value="<?= h($edit['fc'] ?? '') ?>"></div>
      <div class="col-md-2"><label class="form-label">FR</label><input name="fr" class="form-control" value="<?= h($edit['fr'] ?? '') ?>"></div>
      <div class="col-md-2"><label class="form-label">Valor</label><input name="valor" class="form-control" value="<?= h($edit['valor'] ?? '0.00') ?>"></div>
      <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="concluido" <?= (($edit['status'] ?? 'concluido')==='concluido')?'selected':'' ?>>Concluído</option><option value="em_atendimento" <?= (($edit['status'] ?? '')==='em_atendimento')?'selected':'' ?>>Em atendimento</option></select></div>
      <div class="col-12"><label class="form-label">Queixa principal</label><textarea name="queixa" class="form-control" rows="2"><?= h($edit['queixa'] ?? '') ?></textarea></div>
      <div class="col-md-6"><label class="form-label">Anamnese</label><textarea name="anamnese" class="form-control" rows="5"><?= h($edit['anamnese'] ?? '') ?></textarea></div>
      <div class="col-md-6"><label class="form-label">Exame físico</label><textarea name="exame_fisico" class="form-control" rows="5"><?= h($edit['exame_fisico'] ?? '') ?></textarea></div>
      <div class="col-md-6"><label class="form-label">Diagnóstico / suspeita</label><textarea name="diagnostico" class="form-control" rows="4"><?= h($edit['diagnostico'] ?? '') ?></textarea></div>
      <div class="col-md-6"><label class="form-label">Conduta</label><textarea name="conduta" class="form-control" rows="4"><?= h($edit['conduta'] ?? '') ?></textarea></div>
      <div class="col-md-8"><label class="form-label">Receita / prescrição</label><textarea name="receita" class="form-control" rows="5"><?= h($edit['receita'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Retorno em</label><input type="date" name="retorno_em" class="form-control" value="<?= h(input_date($edit['retorno_em'] ?? '')) ?>"><div class="form-text">Usado para acompanhamento e relatórios.</div></div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-4"><button class="btn btn-success px-4">Salvar prontuário</button><a href="agenda.php" class="btn btn-light border">Agenda</a><a href="pets.php" class="btn btn-light border">Pets</a></div>
  </div>
</form>
<?php render_footer('atendimentos'); ?>
