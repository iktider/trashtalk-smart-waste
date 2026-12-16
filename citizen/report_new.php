<?php
require_once __DIR__.'/../includes/auth.php'; require_login(ROLE_USER);
require_once __DIR__.'/../includes/report_helper.php'; require_once __DIR__.'/../includes/notification_helper.php'; require_once __DIR__.'/../includes/dispatch_helper.php';
$db=db_main();
 $areas=$db->query('SELECT area_id,area_name FROM areas ORDER BY area_name')->fetchAll();
$types=$db->query('SELECT type_id,type_name FROM waste_types ORDER BY type_name')->fetchAll();
 $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_verify();
$a=(int)post('area_id');
$t=(int)post('type_id');
$loc=post('location');
$mob=post('mobile');
$s=$db->prepare('SELECT COUNT(*) FROM areas WHERE area_id=?');
$s->execute([$a]);
if(!$a||!(int)$s->fetchColumn())$errors[]='Choose a valid area.';
$s=$db->prepare('SELECT COUNT(*) FROM waste_types WHERE type_id=?');
$s->execute([$t]);
if(!$t||!(int)$s->fetchColumn())$errors[]='Choose a valid waste type.';
if($loc===''||mb_strlen($loc)>255)$errors[]='Location is required (maximum 255 characters).';
if(!preg_match('/^[0-9+()\s-]{7,20}$/',$mob))$errors[]='Enter a valid mobile number.';
if(!$errors){$photo=null;try{$photo=upload_image($_FILES['photo']??[],UPLOAD_REPORTS_DIR,'report');
$db->beginTransaction();$s=$db->prepare("INSERT INTO waste_reports(user_id,area_id,type_id,location,mobile,photo,status) VALUES(?,?,?,?,?,?,'Pending')");$s->execute([current_id(),$a,$t,$loc,$mob,$photo]);$id=(int)$db->lastInsertId();log_new_report($id,current_id());$db->commit();
notify(current_id(),'user',"Your waste report #$id was submitted.");
try{$assigned=dispatch_report($id,'auto');}
catch(Throwable $x){error_log('Dispatch: '.$x->getMessage());$assigned=false;}
foreach($db->query('SELECT admin_id FROM admins')->fetchAll(PDO::FETCH_COLUMN) as $admin)notify((int)$admin,'admin',"New waste report #$id submitted.");flash_set('success',$assigned?'Report submitted and assigned.':'Report submitted; it is pending collector assignment.');redirect('citizen/report_view.php?id='.$id);
}catch(Throwable $x){if($db->inTransaction())$db->rollBack();if($photo&&is_file(UPLOAD_REPORTS_DIR.$photo))@unlink(UPLOAD_REPORTS_DIR.$photo);error_log($x->getMessage());$errors[]=$x instanceof RuntimeException&&!$x instanceof PDOException?$x->getMessage():'Could not save the report. Please try again.';}}}
$pageTitle='Report Waste';
$extraCss=['reports.css'];
$extraJs=['report_form.js'];
require_once __DIR__.'/../includes/header.php';?>
<section class="report-page"><div class="page-heading"><div><h1>Report Waste</h1><p class="muted">Tell us where waste needs to be collected.</p></div><a class="btn btn-secondary" href="<?=e(url('citizen/report_list.php'))?>">My reports</a></div>
<?php foreach($errors as $error):?>
    <div class="alert alert-error"><?=e($error)?></div><?php endforeach;?>
<form class="card report-form" method="post" enctype="multipart/form-data"><?=csrf_field()?><div class="form-grid">
<label>Area<select name="area_id" required><option value="">Choose area</option><?php foreach($areas as $x):?><option value="<?=$x['area_id']?>" <?=post('area_id')==(string)$x['area_id']?'selected':''?>><?=e($x['area_name'])?></option><?php endforeach;?></select></label>
<label>Waste type<select name="type_id" required><option value="">Choose type</option><?php foreach($types as $x):?><option value="<?=$x['type_id']?>" <?=post('type_id')==(string)$x['type_id']?'selected':''?>><?=e($x['type_name'])?></option><?php endforeach;?></select></label>
<label class="full">Exact location<input name="location" maxlength="255" required value="<?=e(post('location'))?>" placeholder="Road, landmark, block"></label><label>Mobile<input name="mobile" maxlength="20" required value="<?=e(post('mobile'))?>" placeholder="01XXXXXXXXX"></label>
<label class="full">Photo (optional)<input id="report-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WEBP; maximum 2 MB.</small><img id="photo-preview" class="photo-preview" alt="Photo preview" hidden></label></div><div class="form-actions"><a class="btn btn-secondary" href="<?=e(url('citizen/dashboard.php'))?>">Cancel</a><button class="btn" type="submit">Submit report</button></div></form></section>
<?php require_once __DIR__.'/../includes/footer.php';?>
