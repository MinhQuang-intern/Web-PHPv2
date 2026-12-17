<?php
require __DIR__.'/../includes/bootstrap.php';require_login();$title='Nhóm cung cấp';$errors=[];
$editId=isset($_GET['id'])?positive_id('id',$_GET):0;
$values=['name'=>'','description'=>''];
if($editId) {$record=one($pdo,'SELECT * FROM categories WHERE id=?',[$editId]);if(!$record) not_found();$values=$record;}
if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();$action=input('action',$_POST);
 if($action==='delete') {
  $id=positive_id('id',$_POST);
  if(!one($pdo,'SELECT id FROM categories WHERE id=?',[$id])) not_found();
  if(input('confirm',$_POST)!=='1') { confirm_delete('Xóa nhóm cung cấp','categories.php',['action'=>'delete','id'=>$id],'categories.php');return; }
  try {execute($pdo,'DELETE FROM categories WHERE id=?',[$id]);flash('Đã xóa nhóm.');}
  catch(PDOException $ex) {if($ex->getCode()==='23000') flash('Nhóm đã được sử dụng bởi nhà cung cấp hoặc yêu cầu khách hàng, không thể xóa.','error');else throw $ex;}
  redirect('categories.php');
 }
 if($action!=='save') {http_response_code(400);exit('Thao tác không hợp lệ.');}
 $values['name']=input('name',$_POST);$values['description']=input('description',$_POST);
 if(text_length($values['name'])<2 || text_length($values['name'])>100) $errors[]='Tên nhóm phải dài 2–100 ký tự.';
 if(text_length($values['description'])>255) $errors[]='Mô tả tối đa 255 ký tự.';
 if(!$errors) {
  try {
   if($editId) execute($pdo,'UPDATE categories SET name=?,description=? WHERE id=?',[$values['name'],$values['description'],$editId]);
   else execute($pdo,'INSERT INTO categories(name,description) VALUES (?,?)',[$values['name'],$values['description']]);
   flash('Đã lưu nhóm cung cấp.');redirect('categories.php');
  } catch(PDOException $ex) {if($ex->getCode()==='23000') $errors[]='Tên nhóm đã tồn tại.';else throw $ex;}
 }
}
$rows=all_rows($pdo,'SELECT c.*,COUNT(s.id) total FROM categories c LEFT JOIN suppliers s ON s.category_id=c.id GROUP BY c.id,c.name,c.description ORDER BY c.id');
page_header($title); ?>
<div class="two-columns"><section class="panel"><h2><?= $editId?'Sửa nhóm':'Thêm nhóm' ?></h2><?php show_errors($errors); ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="action" value="save">
<label>Tên nhóm *<input name="name" value="<?= e($values['name']) ?>" maxlength="100" required></label><label>Mô tả<textarea name="description" maxlength="255" rows="4"><?= e($values['description']) ?></textarea></label><button class="btn primary">Lưu nhóm</button> <?php if($editId): ?><a class="btn" href="categories.php">Hủy sửa</a><?php endif; ?></form></section>
<section class="panel"><h2>Danh sách nhóm</h2><div class="table-wrap"><table><thead><tr><th>Nhóm</th><th>Số NCC</th></tr></thead><tbody><?php if(!$rows): ?><tr><td colspan="2">Chưa có nhóm.</td></tr><?php endif; ?>
<?php foreach($rows as $c): ?><tr><td><strong><?= e($c['name']) ?></strong><small><?= e($c['description']) ?></small><div class="row-actions supplier-actions"><a class="btn compact" href="categories.php?id=<?= (int)$c['id'] ?>" aria-label="Sửa nhóm <?= e($c['name']) ?>">Sửa</a><form method="post"><?php csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="link danger">Xóa</button></form></div></td><td><?= (int)$c['total'] ?></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<?php page_footer(); ?>
