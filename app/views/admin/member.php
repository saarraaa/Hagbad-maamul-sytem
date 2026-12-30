<?php $e = Member::find((int)($_GET['id'] ?? 0)) ?: []; $all = Member::all(); ?>
<h1>Xubnaha (<?=count($all)?>)</h1>
<form method="post" action="<?=url('member')?>" class="panel entry"><?=csrf()?><input type="hidden" name="id" value="<?=h($e['id'] ?? '')?>">
<?php field('name','Magaca oo buuxa',$e['full_name'] ?? '','text','required'); field('phone','Telefoon',$e['phone'] ?? '','tel','required');
field('email','Email',$e['email'] ?? '','email'); field('address','Cinwaanka',$e['address'] ?? '');
field('ec_name','Qofka xiriirka degdegga',$e['emergency_contact_name'] ?? ''); field('ec_phone','Telefoonkiisa',$e['emergency_contact_phone'] ?? '','tel');
field('notes','Qoraal',$e['notes'] ?? '');
if ($e) choose('status','Xaalad',['active'=>'Shaqaynaya','inactive'=>'Aan shaqayn','blocked'=>'La xannibay'],$e['status']);
else { field('username','Username','','text','required'); field('password','Password','','password','minlength="8" required'); } ?>
<button class="btn btn-main"><i class="bi bi-floppy"></i> <?=$e?'Kaydi isbeddelka':'Diiwaangeli xubin'?></button></form>
<?php table(['Lambarka','Magaca','Telefoon','Cinwaan','Xaalad','Ficil'], array_map(fn($x)=>[$x['member_code'],$x['full_name'],$x['phone'],$x['address'],$x['status'],actions('member',$x['id'],'member_delete','Ma hubtaa inaad tirtirto ama demiso xubintan?')], $all)) ?>
