<h1>Jadwalka</h1>
<form method="post" action="<?=url('schedule')?>" class="panel entry"><?=csrf()?><label class="form-label w-100">Hagbadda<select class="form-select" name="hagbad" required><?php options(Admin::hagbads(), 'id', fn($x)=>$x['name']) ?></select></label><button class="btn btn-main"><i class="bi bi-floppy"></i> Samee jadwal</button></form>
<?php table(['Hagbad','Saf','Xubin','Taariikh','Lacag','Xaalad'], array_map(fn($x)=>[$x['name'],$x['payout_turn'],$x['full_name'],$x['scheduled_date'],$x['expected_amount'],$x['status']], Admin::schedules())) ?>
