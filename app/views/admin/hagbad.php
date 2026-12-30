<?php $e = q('SELECT * FROM hagbads WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch() ?: []; ?>
<h1>Hagbadaha</h1>
<form method="post" action="<?=url('hagbad')?>" class="panel entry"><?=csrf()?><input type="hidden" name="id" value="<?=h($e['id'] ?? '')?>">
<?php field('name','Magaca',$e['name'] ?? '','text','required'); field('description','Faahfaahin',$e['description'] ?? '');
field('amount','Qaaraanka (USD)',$e['contribution_amount'] ?? '','number','step="0.01" min="0.01" required');
choose('frequency','Muddada',['weekly'=>'Toddobaadle','biweekly'=>'Labadii toddobaad','monthly'=>'Bille'],$e['frequency'] ?? 'monthly');
field('start','Waqtiga bilowga',$e['start_date'] ?? '','date','required'); field('end','Waqtiga dhammaadka',$e['expected_end_date'] ?? '','date');
field('late_fee','Ganaaxa dib-u-dhaca (diiwaan keliya)',$e['late_fee'] ?? '0','number','step="0.01" min="0"');
choose('status','Xaalad',['active'=>'Shaqaynaya','paused'=>'Hakad','completed'=>'Dhammaaday','cancelled'=>'La joojiyay'],$e['status'] ?? 'active'); ?>
<p class="small">Marka xubno ku jiraan, qaaraanka, muddada iyo bilowga lama beddelo.</p><button class="btn btn-main"><i class="bi bi-floppy"></i> <?=$e?'Kaydi isbeddelka':'Samee hagbad'?></button></form>
<?php table(['Magaca','Qaaraan','Bilow','Dhammaad','Xaalad','Ficil'], array_map(fn($x)=>[$x['name'],$x['contribution_amount'].' '.$x['currency'],$x['start_date'],$x['expected_end_date'],$x['status'],actions('hagbad',$x['id'],'hagbad_delete','Ma hubtaa inaad tirtirto ama joojiso hagbaddan?')], Admin::hagbads())) ?>
