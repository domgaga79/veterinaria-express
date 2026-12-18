<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor']);
$pdo=db(); $empresaId=current_empresa_id();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $stmt=$pdo->prepare('UPDATE empresas SET nome=?, telefone=?, whatsapp=?, email=?, endereco=?, updated_at=NOW() WHERE id=?');
 $stmt->execute([trim($_POST['nome']??''),trim($_POST['telefone']??''),trim($_POST['whatsapp']??''),trim($_POST['email']??''),trim($_POST['endereco']??''),$empresaId]);
 if(!empty($_SESSION['usuario'])) $_SESSION['usuario']['empresa_nome']=trim($_POST['nome']??APP_NAME);
 flash('success','Configurações salvas.'); redirect('configuracoes.php');
}
$empresa=empresa_atual($pdo);
render_header('Configurações','configuracoes');
?>
<div class="row g-3"><div class="col-lg-7"><div class="card-soft"><div class="card-header">Dados da clínica</div><div class="card-body"><form method="post" class="vstack gap-3"><?= csrf_field() ?><div><label class="form-label">Nome da empresa</label><input name="nome" class="form-control" value="<?= h($empresa['nome']??'') ?>" required></div><div class="row g-2"><div class="col-md-6"><label class="form-label">Telefone</label><input name="telefone" class="form-control" value="<?= h($empresa['telefone']??'') ?>"></div><div class="col-md-6"><label class="form-label">WhatsApp</label><input name="whatsapp" class="form-control" value="<?= h($empresa['whatsapp']??'') ?>"></div></div><div><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" value="<?= h($empresa['email']??'') ?>"></div><div><label class="form-label">Endereço</label><textarea name="endereco" rows="3" class="form-control"><?= h($empresa['endereco']??'') ?></textarea></div><button class="btn btn-success">Salvar configurações</button></form></div></div></div><div class="col-lg-5"><div class="card-soft"><div class="card-header">Resumo técnico</div><div class="card-body"><p><strong><?= h(APP_NAME) ?></strong> versão <?= h(APP_VERSION) ?></p><p class="text-muted">Sistema PHP/MySQL mobile-first para veterinária, pronto para hospedagem compartilhada e evolução para SaaS multitenant.</p><ul class="mb-0"><li>Prontuário clínico</li><li>Agenda e vacinas</li><li>Estoque com lote e validade</li><li>Caixa e impressão</li><li>Relatórios essenciais</li></ul></div></div></div></div>
<?php render_footer('configuracoes'); ?>
