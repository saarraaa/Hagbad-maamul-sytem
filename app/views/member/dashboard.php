<h1>Soo dhawoow, <?=h($m['full_name'])?></h1>
<?php foreach (Member::groups($id) as $g): $bal = max(0, $g['due_count']*$g['agreed_contribution']-$g['paid']); ?>
<div class="panel"><h2><?=h($g['name'])?></h2><span class="turn"><?=h($g['turn_number'])?></span> Lambarkaaga safka
<p class="mb-0 mt-2">Waxaad bixisay <b><?=h($g['paid'].' '.$g['currency'])?></b>. Kaa maqan <b><?=h(number_format($bal,2).' '.$g['currency'])?></b>.</p></div>
<?php endforeach ?>
