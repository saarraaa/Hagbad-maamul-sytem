<h1>Dashboard</h1>
<?php $dues = Admin::dues(); ?>
<div class="stats"><?php foreach (['Hagbado'=>[count(Admin::hagbads()),'collection'], 'Xubno'=>[count(Member::all()),'people'], 'Lacag la ururiyay'=>[q("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE status='confirmed'")->fetchColumn(),'cash-stack'], 'Lacag maqan'=>[number_format(array_sum(array_column(array_filter($dues, fn($d)=>$d['due_date']<=date('Y-m-d')),'bal')),2),'exclamation-circle']] as $t=>[$v,$i]): ?><div class="panel"><i class="bi bi-<?=$i?>"></i><b><?=h($v)?></b><?=$t?></div><?php endforeach ?></div>
<h2 class="mt-3">Aan weli bixin</h2>
<?php table(['Xubin','Hagbad','Wareeg','Taariikh','Haraa'], array_map(fn($d)=>[$d['full_name'],$d['name'],$d['period_number'],$d['due_date'],$d['bal']], $dues)) ?>
