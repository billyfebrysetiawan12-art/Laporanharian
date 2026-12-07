<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$pageTitle='Aktivitas Harian'; $active='activities'; verify_csrf(); $error='';
if (empty($_SESSION['activity_form_token'])) $_SESSION['activity_form_token']=bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $action=$_POST['action']??'create';
  if($action==='create') { $postedToken=$_POST['submission_token']??''; if(!hash_equals($_SESSION['activity_form_token']??'', $postedToken)) throw new RuntimeException('Form aktivitas sudah pernah diproses atau kedaluwarsa. Muat ulang halaman.'); }
  if($action==='delete'){
   $id=(int)($_POST['id']??0); if($id<1)throw new RuntimeException('ID aktivitas tidak valid.');
   $pdo->beginTransaction();
   $lock=$pdo->prepare('SELECT id FROM daily_activities WHERE id=? FOR UPDATE');$lock->execute([$id]);if(!$lock->fetch())throw new RuntimeException('Aktivitas tidak ditemukan.');
   restore_activity_materials($pdo,$id,(int)(current_user()['id']??0));
   $pdo->prepare('DELETE FROM daily_activities WHERE id=?')->execute([$id]);
   $pdo->commit();flash('success','Aktivitas dihapus dan stok material yang digunakan telah dikembalikan.');redirect('modules/activities/index.php');
  }
  $date=$_POST['activity_date']??'';$employee=trim($_POST['employee_name']??'');$type=trim($_POST['activity_type']??'');$status=$_POST['status']??'completed';
  if(!$date||!$employee||!$type||!in_array($status,['planned','in_progress','completed','blocked'],true))throw new RuntimeException('Tanggal, nama karyawan, jenis aktivitas, dan status wajib diisi.');
  $pdo->beginTransaction();
  $q=$pdo->prepare('INSERT INTO daily_activities(activity_date,shift,employee_name,activity_type,start_time,end_time,status,description,created_by,submission_token) VALUES(?,?,?,?,?,?,?,?,?,?)');
  $q->execute([$date,trim($_POST['shift']??''),$employee,$type,($_POST['start_time']??'')?:null,($_POST['end_time']??'')?:null,$status,trim($_POST['description']??''),current_user()['id']??null,$postedToken]);
  $activityId=(int)$pdo->lastInsertId();
  replace_activity_materials($pdo,$activityId,$_POST['material_id']??[],$_POST['material_qty']??[],(int)(current_user()['id']??0));
  $pdo->commit();unset($_SESSION['activity_form_token']);flash('success','Aktivitas berhasil disimpan beserta pemakaian material.');redirect('modules/activities/index.php');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$materials=$pdo->query("SELECT m.id,m.item_code,m.item_name,m.unit,s.stock_qty FROM materials m JOIN screen_material_stock s ON s.material_id=m.id WHERE s.stock_qty>0 ORDER BY m.item_name")->fetchAll();
$rows=$pdo->query("SELECT a.*,COALESCE(GROUP_CONCAT(CONCAT(m.item_name, ' (', FORMAT(u.quantity,2), ' ', m.unit, ')') ORDER BY m.item_name SEPARATOR ', '),'—') material_summary FROM daily_activities a LEFT JOIN activity_material_usages u ON u.activity_id=a.id LEFT JOIN materials m ON m.id=u.material_id GROUP BY a.id ORDER BY a.activity_date DESC,a.id DESC LIMIT 200")->fetchAll();
$statusLabels=['planned'=>'Rencana','in_progress'=>'Sedang proses','completed'=>'Selesai','blocked'=>'Terkendala'];
require __DIR__.'/../../includes/header.php';
?>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="panel"><h3 class="panel-title mb-1">Tambah aktivitas harian</h3><div class="panel-subtitle mb-3">Catat pekerjaan produksi, persiapan, pembersihan, perawatan, dan perbaikan screen.</div>
<form method="post" id="activityForm"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><input type="hidden" name="submission_token" value="<?=e($_SESSION['activity_form_token'])?>">
<div class="row g-2"><div class="col-md-2"><label class="form-label">Tanggal *</label><input type="date" name="activity_date" class="form-control" value="<?=date('Y-m-d')?>" required></div><div class="col-md-2"><label class="form-label">Shift</label><select name="shift" class="form-select"><option>Shift 1</option><option>Shift 2</option><option>Shift 3</option><option>Non-shift</option></select></div><div class="col-md-3"><label class="form-label">Nama karyawan *</label><input name="employee_name" class="form-control" required></div><div class="col-md-3"><label class="form-label">Jenis aktivitas *</label><select name="activity_type" class="form-select"><?php foreach(['Persiapan screen','Pembuatan screen','Pemasangan screen','Pembersihan screen','Perawatan screen','Perbaikan screen','Setup produksi','Lainnya'] as $t):?><option><?=e($t)?></option><?php endforeach;?></select></div><div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="completed">Selesai</option><option value="in_progress">Proses</option><option value="blocked">Terkendala</option><option value="planned">Rencana</option></select></div><div class="col-md-2"><label class="form-label">Mulai</label><input type="time" name="start_time" class="form-control"></div><div class="col-md-2"><label class="form-label">Selesai</label><input type="time" name="end_time" class="form-control"></div><div class="col-md-8"><label class="form-label">Deskripsi pekerjaan / kendala</label><input name="description" class="form-control"></div></div>
<hr class="my-4"><div class="d-flex justify-content-between align-items-center mb-2"><div><h3 class="panel-title">Pemakaian Material</h3><div class="panel-subtitle">Pilih dari stok yang tersedia di ruangan Screen. Stok berkurang saat aktivitas disimpan.</div></div><button type="button" class="btn btn-outline-primary btn-sm" id="addMaterial"><i class="bi bi-plus-lg"></i> Tambah material</button></div>
<div id="materialRows"></div><div class="small text-secondary mt-2" id="materialTotal">Total baris pemakaian: 0</div>
<button class="btn btn-primary mt-3"><i class="bi bi-save me-1"></i> Simpan aktivitas</button></form></div>
<div class="panel"><div class="d-flex justify-content-between align-items-center mb-3"><div><h3 class="panel-title">Riwayat aktivitas</h3><div class="panel-subtitle">Edit atau hapus aktivitas; stok material akan disesuaikan otomatis.</div></div><span class="badge-soft"><?=count($rows)?> catatan terbaru</span></div><div class="table-responsive"><table class="table"><thead><tr><th>Tanggal</th><th>Shift</th><th>Karyawan</th><th>Aktivitas</th><th>Waktu</th><th>Status</th><th>Material digunakan</th><th>Aksi</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="8" class="empty-state">Belum ada riwayat aktivitas.</td></tr><?php else:foreach($rows as $r):?><tr><td><?=e($r['activity_date'])?></td><td><?=e($r['shift'])?></td><td><?=e($r['employee_name'])?></td><td><?=e($r['activity_type'])?></td><td><?=e($r['start_time']?substr($r['start_time'],0,5):'-')?>–<?=e($r['end_time']?substr($r['end_time'],0,5):'-')?></td><td><?=e($statusLabels[$r['status']]??$r['status'])?></td><td><?=e($r['material_summary'])?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?=(int)$r['id']?>"><i class="bi bi-pencil"></i></a> <form method="post" class="d-inline" onsubmit="return confirm('Hapus aktivitas ini? Stok material yang digunakan akan dikembalikan ke ruangan.')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach;endif;?></tbody></table></div></div>
<script>
const materialOptions = <?=json_encode($materials,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
const rows = document.getElementById('materialRows');
function escapeHtml(v){return String(v).replace(/[&<>\"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c]));}
function updateMaterialTotal(){const totals={};rows.querySelectorAll('.material-row').forEach(r=>{const sel=r.querySelector('select');const qty=Number(r.querySelector('input[name="material_qty[]"]').value||0);const unit=sel.selectedOptions[0]?.dataset.unit||'';if(unit&&qty>0)totals[unit]=(totals[unit]||0)+qty;});const parts=Object.entries(totals).map(([u,q])=>q.toFixed(2)+' '+u);document.getElementById('materialTotal').textContent='Total pemakaian: '+(parts.length?parts.join(', '):'belum ada')+' · '+rows.querySelectorAll('.material-row').length+' jenis/baris';}
function addMaterialRow(){
 const wrap=document.createElement('div');wrap.className='row g-2 align-items-end material-row mb-2';
 const opts=materialOptions.map(m=>`<option value="${m.id}" data-unit="${escapeHtml(m.unit)}" data-stock="${m.stock_qty}">${escapeHtml(m.item_code)} — ${escapeHtml(m.item_name)} (tersedia ${Number(m.stock_qty).toFixed(2)} ${escapeHtml(m.unit)})</option>`).join('');
 wrap.innerHTML=`<div class="col-md-7"><label class="form-label">Material</label><select name="material_id[]" class="form-select" required><option value="">Pilih material</option>${opts}</select></div><div class="col-md-3"><label class="form-label">Jumlah</label><input type="number" name="material_qty[]" class="form-control" min="0.01" step="0.01" required></div><div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 remove-material"><i class="bi bi-trash"></i> Hapus</button></div>`;
 wrap.querySelector('.remove-material').addEventListener('click',()=>{wrap.remove();updateMaterialTotal();});wrap.querySelector('select').addEventListener('change',updateMaterialTotal);wrap.querySelector('input').addEventListener('input',updateMaterialTotal);rows.appendChild(wrap);updateMaterialTotal();
}
document.getElementById('addMaterial').addEventListener('click',addMaterialRow);
<?php if($materials):?>addMaterialRow();<?php else:?>document.getElementById('materialRows').innerHTML='<div class="alert alert-light small">Belum ada stok material tersedia. Tambahkan stok terlebih dahulu melalui menu Stok Material Ruangan.</div>';<?php endif;?>
</script>
<?php require __DIR__.'/../../includes/footer.php'; ?>
