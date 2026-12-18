<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','gestor']);
$pdo=db(); $empresaId=current_empresa_id();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $acao=$_POST['acao']??'salvar'; $id=(int)($_POST['id']??0);
 if($acao==='toggle'){ $stmt=$pdo->prepare('UPDATE usuarios SET ativo=IF(ativo=1,0,1) WHERE id=? AND empresa_id=? AND id<>?'); $stmt->execute([$id,$empresaId,(int)current_user()['id']]); flash('success','Status do usuário alterado.'); redirect('usuarios.php'); }
 $nome=trim($_POST['nome']??''); $email=trim($_POST['email']??''); $role=$_POST['role']??'recepcao'; $senha=$_POST['senha']??'';
 if($nome===''||$email===''){ flash('danger','Informe nome e e-mail.'); }
 else{
  if($id>0){
   if($senha!==''){ $hash=password_hash($senha,PASSWORD_DEFAULT); $stmt=$pdo->prepare('UPDATE usuarios SET nome=?,email=?,role=?,senha_hash=? WHERE id=? AND empresa_id=?'); $stmt->execute([$nome,$email,$role,$hash,$id,$empresaId]); }
   else { $stmt=$pdo->prepare('UPDATE usuarios SET nome=?,email=?,role=? WHERE id=? AND empresa_id=?'); $stmt->execute([$nome,$email,$role,$id,$empresaId]); }
   flash('success','Usuário atualizado.');
  } else {
   if($senha==='') $senha='123456'; $hash=password_hash($senha,PASSWORD_DEFAULT); $stmt=$pdo->prepare('INSERT INTO usuarios (empresa_id,nome,email,senha_hash,role,ativo,created_at) VALUES (?,?,?,?,?,1,NOW())'); $stmt->execute([$empresaId,$nome,$email,$hash,$role]); flash('success','Usuário cadastrado.');
  }
  redirect('usuarios.php');
 }
}
$edit=null; if(!empty($_GET['edit'])){ $stmt=$pdo->prepare('SELECT * FROM usuarios WHERE id=? AND empresa_id=?'); $stmt->execute([(int)$_GET['edit'],$empresaId]); $edit=$stmt->fetch(); }
$stmt=$pdo->prepare('SELECT * FROM usuarios WHERE empresa_id=? ORDER BY ativo DESC,nome'); $stmt->execute([$empresaId]); $usuarios=$stmt->fetchAll();
render_header('Usuários','usuarios');
?>
<div class="row g-3"><div class="col-lg-4"><div class="card-soft"><div class="card-header"><?= $edit?'Editar usuário':'Novo usuário' ?></div><div class="card-body"><form method="post" class="vstack gap-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><div><label class="form-label">Nome *</label><input name="nome" class="form-control" value="<?= h($edit['nome']??'') ?>" required></div><div><label class="form-label">E-mail *</label><input type="email" name="email" class="form-control" value="<?= h($edit['email']??'') ?>" required></div><div><label class="form-label">Perfil</label><select name="role" class="form-select"><?php foreach(['admin'=>'Admin','gestor'=>'Gestor','veterinario'=>'Veterinário','recepcao'=>'Recepção','banho_tosa'=>'Banho e tosa','caixa'=>'Caixa'] as $r=>$label): ?><option value="<?= h($r) ?>" <?= (($edit['role']??'recepcao')===$r)?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></div><div><label class="form-label">Senha <?= $edit?'(preencha para alterar)':'*' ?></label><input type="password" name="senha" class="form-control" <?= $edit?'':'required' ?>></div><button class="btn btn-success w-100"><?= $edit?'Salvar alterações':'Criar usuário' ?></button><?php if($edit): ?><a href="usuarios.php" class="btn btn-light border w-100">Cancelar</a><?php endif; ?></form></div></div></div><div class="col-lg-8"><div class="card-soft table-card"><div class="card-header">Equipe e permissões</div><div class="card-body p-0"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Usuário</th><th>Perfil</th><th>Status</th><th class="text-end">Ações</th></tr></thead><tbody><?php foreach($usuarios as $u): ?><tr><td><strong><?= h($u['nome']) ?></strong><br><span class="small text-muted"><?= h($u['email']) ?></span></td><td><span class="badge text-bg-light border"><?= h($u['role']) ?></span></td><td><?= $u['ativo']?status_badge('ativo'):status_badge('inativo') ?></td><td class="text-end"><div class="actions justify-content-end"><a class="btn btn-outline-secondary" href="usuarios.php?edit=<?= (int)$u['id'] ?>">Editar</a><?php if((int)$u['id']!==(int)current_user()['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="acao" value="toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Alterar status deste usuário?">Ativar/Inativar</button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></div></div></div></div>
<?php render_footer('usuarios'); ?>
