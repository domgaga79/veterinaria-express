<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario','recepcao','banho_tosa']);
$pdo = db();
$empresaId = current_empresa_id();

$stmt = $pdo->prepare('SELECT id,nome,whatsapp FROM tutores WHERE empresa_id=? AND ativo=1 ORDER BY nome');
$stmt->execute([$empresaId]);
$tutores = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $acao = $_POST['acao'] ?? 'salvar';
    if ($acao === 'excluir') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE pets SET ativo=0, updated_at=NOW() WHERE id=? AND empresa_id=?');
        $stmt->execute([$id, $empresaId]);
        flash('success', 'Pet inativado com sucesso.');
        redirect('pets.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $tutorId = (int)($_POST['tutor_id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    if ($nome === '' || $tutorId <= 0) {
        flash('danger', 'Informe tutor e nome do pet.');
    } else {
        $data = [
            $tutorId,
            $nome,
            trim($_POST['especie'] ?? ''), trim($_POST['raca'] ?? ''), trim($_POST['sexo'] ?? ''),
            ($_POST['nascimento'] ?? '') ?: null,
            ($_POST['peso'] ?? '') !== '' ? (float)str_replace(',', '.', $_POST['peso']) : null,
            trim($_POST['cor'] ?? ''), isset($_POST['castrado']) ? 1 : 0, trim($_POST['microchip'] ?? ''),
            trim($_POST['alergias'] ?? ''), trim($_POST['observacoes'] ?? '')
        ];
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE pets SET tutor_id=?, nome=?, especie=?, raca=?, sexo=?, nascimento=?, peso=?, cor=?, castrado=?, microchip=?, alergias=?, observacoes=?, updated_at=NOW() WHERE id=? AND empresa_id=?');
            $stmt->execute([...$data, $id, $empresaId]);
            flash('success', 'Pet atualizado com sucesso.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO pets (empresa_id,tutor_id,nome,especie,raca,sexo,nascimento,peso,cor,castrado,microchip,alergias,observacoes,ativo,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW(),NOW())');
            $stmt->execute([$empresaId, ...$data]);
            flash('success', 'Pet cadastrado com sucesso.');
        }
        redirect('pets.php');
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM pets WHERE id=? AND empresa_id=? LIMIT 1');
    $stmt->execute([(int)$_GET['edit'], $empresaId]);
    $edit = $stmt->fetch();
}
$q = trim($_GET['q'] ?? '');
$tutorFilter = (int)($_GET['tutor_id'] ?? 0);
$params = [$empresaId];
$where = 'p.empresa_id=? AND p.ativo=1';
if ($q !== '') { $where .= ' AND (p.nome LIKE ? OR p.especie LIKE ? OR p.raca LIKE ? OR t.nome LIKE ?)'; $like="%$q%"; array_push($params,$like,$like,$like,$like); }
if ($tutorFilter > 0) { $where .= ' AND p.tutor_id=?'; $params[] = $tutorFilter; }
$stmt = $pdo->prepare("SELECT p.*, t.nome AS tutor_nome, t.whatsapp FROM pets p INNER JOIN tutores t ON t.id=p.tutor_id WHERE $where ORDER BY p.nome ASC LIMIT 200");
$stmt->execute($params);
$pets = $stmt->fetchAll();
render_header('Pets', 'pets');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card-soft sticky-lg-top" style="top:18px">
      <div class="card-header"><?= $edit ? 'Editar pet' : 'Novo pet' ?></div>
      <div class="card-body">
        <form method="post" class="vstack gap-3">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
          <div><label class="form-label">Tutor *</label><select name="tutor_id" class="form-select" required><option value="">Selecione</option><?php foreach($tutores as $t): ?><option value="<?= (int)$t['id'] ?>" <?= ((int)($edit['tutor_id'] ?? $_GET['tutor_id'] ?? 0)===(int)$t['id'])?'selected':'' ?>><?= h($t['nome']) ?></option><?php endforeach; ?></select></div>
          <div><label class="form-label">Nome do pet *</label><input name="nome" class="form-control" value="<?= h($edit['nome'] ?? '') ?>" required></div>
          <div class="row g-2"><div class="col-6"><label class="form-label">Espécie</label><input name="especie" class="form-control" value="<?= h($edit['especie'] ?? '') ?>" placeholder="Cão, gato..."></div><div class="col-6"><label class="form-label">Raça</label><input name="raca" class="form-control" value="<?= h($edit['raca'] ?? '') ?>"></div></div>
          <div class="row g-2"><div class="col-6"><label class="form-label">Sexo</label><select name="sexo" class="form-select"><option value="">-</option><?php foreach(['Macho','Fêmea'] as $s): ?><option <?= (($edit['sexo'] ?? '')===$s)?'selected':'' ?>><?= h($s) ?></option><?php endforeach; ?></select></div><div class="col-6"><label class="form-label">Nascimento</label><input type="date" name="nascimento" class="form-control" value="<?= h(input_date($edit['nascimento'] ?? '')) ?>"></div></div>
          <div class="row g-2"><div class="col-6"><label class="form-label">Peso kg</label><input name="peso" class="form-control" value="<?= h(isset($edit['peso']) ? (string)$edit['peso'] : '') ?>"></div><div class="col-6"><label class="form-label">Cor</label><input name="cor" class="form-control" value="<?= h($edit['cor'] ?? '') ?>"></div></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="castrado" id="castrado" <?= !empty($edit['castrado'])?'checked':'' ?>><label class="form-check-label" for="castrado">Castrado</label></div>
          <div><label class="form-label">Microchip</label><input name="microchip" class="form-control" value="<?= h($edit['microchip'] ?? '') ?>"></div>
          <div><label class="form-label">Alergias</label><textarea name="alergias" class="form-control" rows="2"><?= h($edit['alergias'] ?? '') ?></textarea></div>
          <div><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="2"><?= h($edit['observacoes'] ?? '') ?></textarea></div>
          <button class="btn btn-success w-100"><?= $edit ? 'Salvar alterações' : 'Cadastrar pet' ?></button>
          <?php if ($edit): ?><a href="pets.php" class="btn btn-light border w-100">Cancelar edição</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-soft table-card">
      <div class="card-header"><form class="searchbar" method="get"><input name="q" class="form-control" placeholder="Buscar pet, espécie, raça ou tutor" value="<?= h($q) ?>"><select name="tutor_id" class="form-select"><option value="0">Todos os tutores</option><?php foreach($tutores as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tutorFilter===(int)$t['id']?'selected':'' ?>><?= h($t['nome']) ?></option><?php endforeach; ?></select><button class="btn btn-success">Buscar</button><a href="pets.php" class="btn btn-light border">Limpar</a></form></div>
      <div class="card-body p-0">
        <?php if (!$pets): ?><div class="p-3"><div class="empty-state">Nenhum pet encontrado.</div></div><?php else: ?>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Pet</th><th>Tutor</th><th>Dados</th><th class="text-end">Ações</th></tr></thead><tbody>
        <?php foreach ($pets as $p): ?>
          <tr>
            <td><div class="d-flex align-items-center gap-2"><div class="pet-avatar"><?= h(substr($p['nome'],0,1)) ?></div><div><strong><?= h($p['nome']) ?></strong><br><span class="text-muted small"><?= h($p['especie'] ?: '-') ?> · <?= h($p['raca'] ?: '-') ?></span></div></div></td>
            <td><?= h($p['tutor_nome']) ?><br><span class="text-muted small"><?= h($p['whatsapp'] ?: '-') ?></span></td>
            <td><span class="small">Peso: <?= h($p['peso'] ? $p['peso'].' kg' : '-') ?></span><br><span class="small text-muted">Nascimento: <?= date_br($p['nascimento']) ?></span></td>
            <td class="text-end"><div class="actions justify-content-end"><a class="btn btn-outline-success" href="atendimento_form.php?pet_id=<?= (int)$p['id'] ?>">Atender</a><a class="btn btn-outline-primary" href="vacinas.php?pet_id=<?= (int)$p['id'] ?>">Vacinas</a><a class="btn btn-outline-secondary" href="pets.php?edit=<?= (int)$p['id'] ?>">Editar</a><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Inativar este pet?">Inativar</button></form></div></td>
          </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php render_footer('pets'); ?>
