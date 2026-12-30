<?php $open = array_filter(Admin::schedules(), fn($s)=>$s['status']!=='paid');
$c = q('SELECT s.*, m.full_name, m.phone, h.name, h.currency, (SELECT COALESCE(SUM(amount),0) FROM contributions c WHERE c.payment_period_id=s.payment_period_id AND c.status="confirmed") got FROM payout_schedules s JOIN hagbad_members hm ON hm.id=s.hagbad_member_id JOIN members m ON m.id=hm.member_id JOIN hagbads h ON h.id=s.hagbad_id WHERE s.id=? AND s.status<>"paid"', [(int)($_GET['check'] ?? 0)])->fetch(); ?>
<h1>Payout</h1>
<form method="get" action="index.php" class="panel entry"><input type="hidden" name="r" value="payout"><label class="form-label w-100">Qofka lacagta qaadanaya<select class="form-select" name="check" required><?php options($open, 'id', fn($x)=>"{$x['full_name']}, {$x['name']}, {$x['scheduled_date']}") ?></select></label><button class="btn btn-main"><i class="bi bi-floppy"></i> Hubi lacagta</button></form>
<?php if ($c): $ready = round($c['got']*100) >= round($c['expected_amount']*100); ?>
<div class="panel entry"><h2>Hubi ka hor inta aan la dirin</h2>
<p>Qofka: <b><?=h($c['full_name'])?></b><br>Telefoon: <b><?=h($c['phone'])?></b><br>Hagbad: <?=h($c['name'])?><br>Lacagta la dirayo: <b><?=h($c['expected_amount'].' '.$c['currency'])?></b><br>La ururiyay: <?=h($c['got'].' '.$c['currency'])?></p>
<?php if ($ready): ?><form method="post" action="<?=url('payout')?>" onsubmit="return confirm(<?=h(json_encode("Ma hubtaa? {$c['expected_amount']} {$c['currency']} waxaa la siinayaa {$c['full_name']}."))?>)"><?=csrf()?><input type="hidden" name="schedule" value="<?=(int)$c['id']?>"><label class="d-block mb-2"><input type="checkbox" name="sure" value="1" required> Waan hubiyay qofka iyo lacagta</label><button class="btn btn-main"><i class="bi bi-floppy"></i> Xaqiiji payout</button></form>
<?php else: ?><div class="alert alert-danger mb-0">Lacagta weli ma dhammaystirna, lama diri karo.</div><?php endif ?></div>
<?php endif ?>
<?php table(['Hagbad','Xubin','Taariikh','Lacag','Xaalad'], array_map(fn($x)=>[$x['name'],$x['full_name'],$x['scheduled_date'],$x['expected_amount'],$x['status']], Admin::schedules())) ?>
