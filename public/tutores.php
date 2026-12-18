<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor','veterinario','recepcao','banho_tosa']);
$pdo = db();
$empresaId = current_empresa_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $acao = $_POST['acao'] ?? 'salvar';
    if ($acao === 'excluir') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE tutores SET ativo=0, updated_at=NOW() WHERE id=? AND empresa_id=?');
        $stmt->execute([$id, $empresaId]);
        flash('success', 'Tutor inativado com sucesso.');
        redirect('tutores.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        trim($_POST['nome'] ?? ''), trim($_POST['documento'] ?? ''), trim($_POST['whatsapp'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['endereco'] ?? ''), trim($_POST['observacoes'] ?? '')
    ];
    if ($data[0] === '') {
        flash('danger', 'Informe o nome do tutor.');
    } elseif ($id > 0) {
        $stmt = $pdo->prepare('UPDATE tutores SET nome=?, documento=?, whatsapp=?, email=?, endereco=?, observacoes=?, updated_at=NOW() WHERE id=? AND empresa_id=?');
        $stmt->execute([...$data, $id, $empresaId]);
        flash('success', 'Tutor atualizado com sucesso.');
        redirect('tutores.php');
    } else {
        $stmt = $pdo->prepare('INSERT INTO tutores (empresa_id,nome,documento,whatsapp,email,endereco,observacoes,ativo,created_at,updated_at) VALUES (?,?,?,?,?,?,?,1,NOW(),NOW())');
        $stmt->execute([$empresaId, ...$data]);
        flash('success', 'Tutor cadastrado com sucesso.');
        redirect('tutores.php');
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM tutores WHERE id=? AND empresa_id=? LIMIT 1');
    $stmt->execute([(int)$_GET['edit'], $empresaId]);
    $edit = $stmt->fetch();
}
$q = trim($_GET['q'] ?? '');
$params = [$empresaId];
$where = 'empresa_id=? AND ativo=1';
if ($q !== '') {
    $where .= ' AND (nome LIKE ? OR documento LIKE ? OR whatsapp LIKE ? OR email LIKE ?)';
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
}
$stmt = $pdo->prepare("SELECT *,(SELECT COUNT(*) FROM pets p WHERE p.tutor_id=tutores.id AND p.ativo=1) AS total_pets FROM tutores WHERE $where ORDER BY nome ASC LIMIT 200");
$stmt->execute($params);
$tutores = $stmt->fetchAll();
render_header('Tutores', 'tutores');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card-soft sticky-lg-top" style="top:18px">
      <div class="card-header"><?= $edit ? 'Editar tutor' : 'Novo tutor' ?></div>
      <div class="card-body">
        <form method="post" class="vstack gap-3">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
          <div><label class="form-label">Nome *</label><input name="nome" class="form-control" value="<?= h($edit['nome'] ?? '') ?>" required></div>
          <div><label class="form-label">CPF/CNPJ</label><input name="documento" class="form-control" value="<?= h($edit['documento'] ?? '') ?>"></div>
          <div><label class="form-label">WhatsApp</label><input name="whatsapp" class="form-control" value="<?= h($edit['whatsapp'] ?? '') ?>"></div>
          <div><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" value="<?= h($edit['email'] ?? '') ?>"></div>
          <div><label class="form-label">Endereço</label><textarea name="endereco" class="form-control" rows="2"><?= h($edit['endereco'] ?? '') ?></textarea></div>
          <div><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="3"><?= h($edit['observacoes'] ?? '') ?></textarea></div>
          <button class="btn btn-success w-100"><?= $edit ? 'Salvar alterações' : 'Cadastrar tutor' ?></button>
          <?php if ($edit): ?><a href="tutores.php" class="btn btn-light border w-100">Cancelar edição</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-soft table-card">
      <div class="card-header">
        <form class="searchbar" method="get"><input name="q" class="form-control" placeholder="Buscar por nome, CPF, WhatsApp..." value="<?= h($q) ?>"><button class="btn btn-success">Buscar</button><a href="tutores.php" class="btn btn-light border">Limpar</a></form>
      </div>
      <div class="card-body p-0">
        <?php if (!$tutores): ?><div class="p-3"><div class="empty-state">Nenhum tutor encontrado.</div></div><?php else: ?>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Nome</th><th>Contato</th><th>Pets</th><th class="text-end">Ações</th></tr></thead><tbody>
        <?php foreach ($tutores as $t): ?>
          <tr>
            <td><strong><?= h($t['nome']) ?></strong><br><span class="text-muted small"><?= h($t['documento']) ?></span></td>
            <td><?= h($t['whatsapp'] ?: '-') ?><br><span class="text-muted small"><?= h($t['email'] ?: '-') ?></span></td>
            <td><span class="badge text-bg-light border"><?= (int)$t['total_pets'] ?> pet(s)</span></td>
            <td class="text-end"><div class="actions justify-content-end">
              <?php if ($t['whatsapp']): ?><a class="btn btn-outline-success" target="_blank" href="<?= h(whatsapp_link($t['whatsapp'], 'Olá, '.$t['nome'].'!')) ?>"><i class="bi bi-whatsapp"></i></a><?php endif; ?>
              <a class="btn btn-outline-primary" href="pets.php?tutor_id=<?= (int)$t['id'] ?>">Pets</a>
              <a class="btn btn-outline-secondary" href="tutores.php?edit=<?= (int)$t['id'] ?>">Editar</a>
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Inativar este tutor?">Inativar</button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php render_footer('tutores'); ?>
