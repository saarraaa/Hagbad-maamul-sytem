<?php $e = q('SELECT * FROM member_accounts WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch() ?: [];
$free = q('SELECT id, full_name FROM members WHERE id NOT IN (SELECT member_id FROM member_accounts) ORDER BY full_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$list = q('SELECT a.*, m.full_name FROM member_accounts a JOIN members m ON m.id=a.member_id ORDER BY m.full_name')->fetchAll(); ?>
<h1>Akoonnada xubnaha</h1>
<form method="post" action="<?=url('account')?>" class="panel entry"><?=csrf()?><input type="hidden" name="id" value="<?=h($e['id'] ?? '')?>">
<?php if (!$e) choose('member','Xubin aan akoon lahayn',$free,'','required');
field('username','Username',$e['username'] ?? '','text','required'); field('email','Email',$e['email'] ?? '','email');
field('password',$e?'Password cusub (ka tag haddii aadan beddelayn)':'Password','','password','minlength="8" autocomplete="new-password"');
choose('status','Xaalad',['active'=>'Shaqaynaya','inactive'=>'Aan shaqayn','locked'=>'Xiran'],$e['status'] ?? 'active'); ?>
<button class="btn btn-main"><i class="bi bi-floppy"></i> Kaydi akoonka</button></form>
<?php table(['Xubin','Username','Xaalad','Ficil'], array_map(fn($x)=>[$x['full_name'],$x['username'],$x['status'],actions('account',$x['id'],'account_delete','Ma hubtaa inaad tirtirto akoonkan?')], $list)) ?>
