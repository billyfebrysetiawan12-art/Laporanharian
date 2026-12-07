<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$pageTitle='Edit Aktivitas Harian';$active='activities';verify_csrf();
if (empty($_SESSION['activity_edit_tokens'][$_GET['id']??$_POST['id']??0])) $_SESSION['activity_edit_tokens'][$_GET['id']??$_POST['id']??0]=bin2hex(random_bytes(32));
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if($_SERVER['REQUEST_METHOD']==='POST')$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
if(!$id||$id<1){flash('danger','ID aktivitas tidak valid.');redirect('modules/activities/index.php');}
$q=$pdo->prepare('SELECT * FROM daily_activities WHERE id=?');$q->execute([$id]);$activity=$q->fetch();if(!$activity){flash('danger','Data aktivitas tidak ditemukan.');redirect('modules/activities/index.php');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $postedToken=$_POST['submission_token']??''; if(!hash_equals($_SESSION['activity_edit_tokens'][$id]??'', $postedToken)) throw new RuntimeException('Form edit sudah pernah diproses atau kedaluwarsa. Muat ulang halaman.');
  $date=$_POST['activity_date']??'';$employee=trim($_POST['employee_name']??'');$type=trim($_POST['activity_type']??'');$status=$_POST['status']??'completed';
  if(!$date||!$employee||!$type||!in_array($status,['planned','in_progress','completed','blocked'],true))throw new RuntimeException('Tanggal, nama karyawan, jenis aktivitas, dan status wajib diisi dengan benar.');
  $pdo->beginTransaction();
  $lock=$pdo->prepare('SELECT id FROM daily_activities WHERE id=? FOR UPDATE');$lock->execute([$id]);if(!$lock->fetch())throw new RuntimeException('Aktivitas tidak ditemukan.');
  $up=$pdo->prepare('UPDATE daily_activities SET activity_date=?,shift=?,employee_name=?,activity_type=?,start_time=?,end_time=?,status=?,description=? WHERE id=?');
  $up->execute([$date,trim($_POST['shift']??''),$employee,$type,($_POST['start_time']??'')?:null,($_POST['end_time']??'')?:null,$status,trim($_POST['description']??''),$id]);
  replace_activity_materials($pdo,$id,$_POST['material_id']??[],$_POST['material_qty']??[],(int)(current_user()['id']??0));
  $pdo->commit();unset($_SESSION['activity_edit_tokens'][$id]);flash('success','Aktivitas dan pemakaian material berhasil diperbarui. Saldo stok sudah dikoreksi.');redirect('modules/activities/index.php');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
 $activity=array_merge($activity,['activity_date'=>$_POST['activity_date']??$activity['activity_date'],'shift'=>$_POST['shift']??$activity['shift'],'employee_name'=>$_POST['employee_name']??$activity['employee_name'],'activity_type'=>$_POST['activity_type']??$activity['activity_type'],'start_time'=>$_POST['start_time']??$activity['start_time'],'end_time'=>$_POST['end_time']??$activity['end_time'],'status'=>$_POST['status']??$activity['status'],'description'=>$_POST['description']??$activity['description']]);
}
$oldQ=$pdo->prepare('SELECT u.material_id,u.quantity,m.item_code,m.item_name,m.unit,s.stock_qty FROM activity_material_usages u JOIN materials m ON m.id=u.material_id JOIN screen_material_stock s ON s.material_id=m.id WHERE u.activity_id=? ORDER BY m.item_name');$oldQ->execute([$id]);$oldUsage=$oldQ->fetchAll();
$materials=$pdo->query('SELECT m.id,m.item_code,m.item_name,m.unit,s.stock_qty FROM materials m JOIN screen_material_stock s ON s.material_id=m.id ORDER BY m.item_name')->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<div class="panel"><div class="d-flex justify-content-between align-items-start mb-3"><div><h3 class="panel-title">Edit riwayat aktivitas</h3><div class="panel-subtitle">Perubahan pemakaian akan mengembalikan saldo lama sebelum menghitung pemakaian baru.</div></div><span class="badge-soft">ID #<?=(int)$activity['id']?></span></div>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$activity['id']?>"><input type="hidden" name="submission_token" value="<?=e($_SESSION['activity_edit_tokens'][$id])?>">
<div class="row g-3"><div class="col-md-3"><label class="form-label">Tanggal *</label><input type="date" name="activity_date" class="form-control" value="<?=e($activity['activity_date'])?>" required></div><div class="col-md-3"><label class="form-label">Shift</label><select name="shift" class="form-select"><?php foreach(['Shift 1','Shift 2','Shift 3','Non-shift'] as $s):?><option value="<?=e($s)?>" <?=$activity['shift']===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></div><div class="col-md-3"><label class="form-label">Nama karyawan *</label><input name="employee_name" class="form-control" value="<?=e($activity['employee_name'])?>" required></div><div class="col-md-3"><label class="form-label">Jenis aktivitas *</label><select name="activity_type" class="form-select"><?php foreach(['Persiapan screen','Pembuatan screen','Pemasangan screen','Pembersihan screen','Perawatan screen','Perbaikan screen','Setup produksi','Lainnya'] as $t):?><option value="<?=e($t)?>" <?=$activity['activity_type']===$t?'selected':''?>><?=e($t)?></option><?php endforeach;?></select></div><div class="col-md-3"><label class="form-label">Waktu mulai</label><input type="time" name="start_time" class="form-control" value="<?=e($activity['start_time']?substr($activity['start_time'],0,5):'')?>"></div><div class="col-md-3"><label class="form-label">Waktu selesai</label><input type="time" name="end_time" class="form-control" value="<?=e($activity['end_time']?substr($activity['end_time'],0,5):'')?>"></div><div class="col-md-3"><label class="form-label">Status *</label><select name="status" class="form-select"><?php foreach(['planned'=>'Rencana','in_progress'=>'Sedang proses','completed'=>'Selesai','blocked'=>'Terkendala'] as $k=>$v):?><option value="<?=e($k)?>" <?=$activity['status']===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></div><div class="col-12"><label class="form-label">Deskripsi pekerjaan / kendala</label><textarea name="description" class="form-control" rows="3"><?=e($activity['description'])?></textarea></div></div>
<hr class="my-4"><div class="d-flex justify-content-between align-items-center mb-2"><div><h3 class="panel-title">Pemakaian Material</h3><div class="panel-subtitle">Stok tersedia memperhitungkan material yang sebelumnya dipakai aktivitas ini.</div></div><button type="button" class="btn btn-outline-primary btn-sm" id="addMaterial"><i class="bi bi-plus-lg"></i> Tambah material</button></div><div id="materialRows"></div><div class="small text-secondary" id="materialTotal"></div>
<div class="d-flex gap-2 mt-4"><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Simpan perubahan</button><a class="btn btn-light" href="index.php">Batal</a></div></form></div>
<script>
const materials=<?=json_encode($materials,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
const previous=<?=json_encode($oldUsage,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
const rows=document.getElementById('materialRows');
function escapeHtml(v){return String(v).replace(/[&<>\"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c]));}
function total(){const totals={};rows.querySelectorAll('.material-row').forEach(r=>{const sel=r.querySelector('select');const qty=Number(r.querySelector('input[name="material_qty[]"]').value||0);const unit=sel.selectedOptions[0]?.dataset.unit||'';if(unit&&qty>0)totals[unit]=(totals[unit]||0)+qty;});const parts=Object.entries(totals).map(([u,q])=>q.toFixed(2)+' '+u);document.getElementById('materialTotal').textContent='Total pemakaian: '+(parts.length?parts.join(', '):'belum ada')+' · '+rows.querySelectorAll('.material-row').length+' jenis/baris';}
function addRow(selected='',qty=''){
 const el=document.createElement('div');el.className='row g-2 align-items-end material-row mb-2';
 const options=materials.map(m=>{const effective=Number(m.stock_qty)+(previous.find(p=>Number(p.material_id)===Number(m.id))?Number(previous.find(p=>Number(p.material_id)===Number(m.id)).quantity):0);return `<option value="${m.id}" data-unit="${escapeHtml(m.unit)}" ${Number(selected)===Number(m.id)?'selected':''}>${escapeHtml(m.item_code)} — ${escapeHtml(m.item_name)} (saldo tersedia setelah koreksi ${effective.toFixed(2)} ${escapeHtml(m.unit)})</option>`}).join('');
 el.innerHTML=`<div class="col-md-7"><label class="form-label">Material</label><select name="material_id[]" class="form-select" required><option value="">Pilih material</option>${options}</select></div><div class="col-md-3"><label class="form-label">Jumlah</label><input type="number" name="material_qty[]" class="form-control" min="0.01" step="0.01" value="${qty}" required></div><div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 remove"><i class="bi bi-trash"></i> Hapus</button></div>`;
 el.querySelector('.remove').addEventListener('click',()=>{el.remove();total();});el.querySelector('select').addEventListener('change',total);el.querySelector('input').addEventListener('input',total);rows.appendChild(el);total();
}
document.getElementById('addMaterial').addEventListener('click',()=>addRow());
previous.forEach(p=>addRow(p.material_id,p.quantity));
</script>
<?php require __DIR__.'/../../includes/footer.php'; ?>
