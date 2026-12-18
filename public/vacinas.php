<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario','recepcao']);
$pdo = db();
$empresaId = current_empresa_id();
$user = current_user();

$stmt = $pdo->prepare('SELECT p.id,p.nome,p.tutor_id,t.nome AS tutor_nome,t.whatsapp FROM pets p INNER JOIN tutores t ON t.id=p.tutor_id WHERE p.empresa_id=? AND p.ativo=1 ORDER BY p.nome');
$stmt->execute([$empresaId]);
$pets = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT id,nome,fabricante,intervalo_dias FROM vacinas WHERE empresa_id=? AND ativo=1 ORDER BY nome');
$stmt->execute([$empresaId]);
$vacinasCatalogo = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'salvar_vacina') {
        $nome = trim($_POST['nome'] ?? '');
        if ($nome === '') { flash('danger', 'Informe o nome da vacina.'); }
        else {
            $stmt = $pdo->prepare('INSERT INTO vacinas (empresa_id,nome,fabricante,intervalo_dias,ativo,created_at) VALUES (?,?,?,?,1,NOW())');
            $stmt->execute([$empresaId, $nome, trim($_POST['fabricante'] ?? ''), ($_POST['intervalo_dias'] ?? '') !== '' ? (int)$_POST['intervalo_dias'] : null]);
            flash('success', 'Vacina cadastrada no catálogo.');
            redirect('vacinas.php');
        }
    }
    if ($acao === 'aplicar') {
        $petId = (int)($_POST['pet_id'] ?? 0);
        $vacinaId = (int)($_POST['vacina_id'] ?? 0);
        if ($petId <= 0 || $vacinaId <= 0) { flash('danger', 'Informe pet e vacina.'); }
        else {
            $stmt = $pdo->prepare('INSERT INTO vacina_aplicacoes (empresa_id,pet_id,vacina_id,data_aplicacao,lote,validade_lote,proxima_dose,veterinario_id,observacoes,created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())');
            $stmt->execute([$empresaId, $petId, $vacinaId, $_POST['data_aplicacao'] ?: date('Y-m-d'), trim($_POST['lote'] ?? ''), ($_POST['validade_lote'] ?? '') ?: null, ($_POST['proxima_dose'] ?? '') ?: null, (int)$user['id'], trim($_POST['observacoes'] ?? '')]);
            flash('success', 'Aplicação registrada com sucesso.');
            redirect('vacinas.php?pet_id=' . $petId);
        }
    }
    if ($acao === 'excluir_aplicacao') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM vacina_aplicacoes WHERE id=? AND empresa_id=?');
        $stmt->execute([$id, $empresaId]);
        flash('success', 'Aplicação removida.');
        redirect('vacinas.php');
    }
}

$petFiltro = (int)($_GET['pet_id'] ?? 0);
$params = [$empresaId];
$where = 'va.empresa_id=?';
if ($petFiltro > 0) { $where .= ' AND va.pet_id=?'; $params[] = $petFiltro; }
$stmt = $pdo->prepare("SELECT va.*, v.nome AS vacina_nome, v.fabricante, p.nome AS pet_nome, t.nome AS tutor_nome, t.whatsapp, u.nome AS veterinario_nome FROM vacina_aplicacoes va INNER JOIN vacinas v ON v.id=va.vacina_id INNER JOIN pets p ON p.id=va.pet_id INNER JOIN tutores t ON t.id=p.tutor_id LEFT JOIN usuarios u ON u.id=va.veterinario_id WHERE $where ORDER BY COALESCE(va.proxima_dose, va.data_aplicacao) DESC LIMIT 250");
$stmt->execute($params);
$aplicacoes = $stmt->fetchAll();
render_header('Vacinas', 'vacinas');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card-soft mb-3">
      <div class="card-header">Aplicar vacina</div>
      <div class="card-body"><form method="post" class="vstack gap-3"><?= csrf_field() ?><input type="hidden" name="acao" value="aplicar">
        <div><label class="form-label">Pet *</label><select name="pet_id" class="form-select" required><option value="">Selecione</option><?php foreach($pets as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $petFiltro===(int)$p['id']?'selected':'' ?>><?= h($p['nome']) ?> · <?= h($p['tutor_nome']) ?></option><?php endforeach; ?></select></div>
        <div><label class="form-label">Vacina *</label><select name="vacina_id" class="form-select" required><option value="">Selecione</option><?php foreach($vacinasCatalogo as $v): ?><option value="<?= (int)$v['id'] ?>"><?= h($v['nome']) ?> <?= $v['fabricante']?'· '.h($v['fabricante']):'' ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6"><label class="form-label">Aplicação</label><input type="date" name="data_aplicacao" class="form-control" value="<?= date('Y-m-d') ?>"></div><div class="col-6"><label class="form-label">Próxima dose</label><input type="date" name="proxima_dose" class="form-control"></div></div>
        <div class="row g-2"><div class="col-6"><label class="form-label">Lote</label><input name="lote" class="form-control"></div><div class="col-6"><label class="form-label">Validade lote</label><input type="date" name="validade_lote" class="form-control"></div></div>
        <div><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="2"></textarea></div>
        <button class="btn btn-success w-100">Registrar aplicação</button></form></div>
    </div>
    <div class="card-soft">
      <div class="card-header">Cadastrar vacina</div>
      <div class="card-body"><form method="post" class="vstack gap-3"><?= csrf_field() ?><input type="hidden" name="acao" value="salvar_vacina"><div><label class="form-label">Nome *</label><input name="nome" class="form-control" placeholder="V10, Antirrábica..." required></div><div><label class="form-label">Fabricante</label><input name="fabricante" class="form-control"></div><div><label class="form-label">Intervalo padrão em dias</label><input type="number" name="intervalo_dias" class="form-control" placeholder="365"></div><button class="btn btn-light border w-100">Adicionar ao catálogo</button></form></div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-soft table-card">
      <div class="card-header"><form class="searchbar" method="get"><select name="pet_id" class="form-select"><option value="0">Todos os pets</option><?php foreach($pets as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $petFiltro===(int)$p['id']?'selected':'' ?>><?= h($p['nome']) ?> · <?= h($p['tutor_nome']) ?></option><?php endforeach; ?></select><button class="btn btn-success">Filtrar</button><a class="btn btn-light border" href="vacinas.php">Limpar</a><?php if($petFiltro): ?><a target="_blank" class="btn btn-outline-secondary" href="imprimir_carteira.php?pet_id=<?= $petFiltro ?>">Imprimir carteira</a><?php endif; ?></form></div>
      <div class="card-body p-0"><?php if(!$aplicacoes): ?><div class="p-3"><div class="empty-state">Nenhuma vacina registrada.</div></div><?php else: ?><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Pet</th><th>Vacina</th><th>Aplicação</th><th>Próxima</th><th class="text-end">Ações</th></tr></thead><tbody><?php foreach($aplicacoes as $a): $late=$a['proxima_dose'] && strtotime($a['proxima_dose']) < strtotime(date('Y-m-d')); $msg='Olá, '.$a['tutor_nome'].'! Lembrete da vacina '.$a['vacina_nome'].' do pet '.$a['pet_nome'].' prevista para '.date_br($a['proxima_dose']).'.'; ?><tr><td><strong><?= h($a['pet_nome']) ?></strong><br><span class="small text-muted"><?= h($a['tutor_nome']) ?></span></td><td><?= h($a['vacina_nome']) ?><br><span class="small text-muted">Lote: <?= h($a['lote'] ?: '-') ?></span></td><td><?= date_br($a['data_aplicacao']) ?><br><span class="small text-muted"><?= h($a['veterinario_nome'] ?: '-') ?></span></td><td><span class="badge <?= $late?'text-bg-danger':'text-bg-warning' ?>"><?= date_br($a['proxima_dose']) ?></span></td><td class="text-end"><div class="actions justify-content-end"><?php if($a['whatsapp'] && $a['proxima_dose']): ?><a class="btn btn-outline-success" target="_blank" href="<?= h(whatsapp_link($a['whatsapp'],$msg)) ?>"><i class="bi bi-whatsapp"></i></a><?php endif; ?><a class="btn btn-outline-secondary" target="_blank" href="imprimir_carteira.php?pet_id=<?= (int)$a['pet_id'] ?>">Carteira</a><form method="post"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir_aplicacao"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Remover esta aplicação?">Remover</button></form></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
    </div>
  </div>
</div>
<?php render_footer('vacinas'); ?>
