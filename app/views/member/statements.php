<h1>Warbixinta lacagaha: <?=h($m['full_name'])?></h1>
<button class="btn btn-main mb-3 no-print" onclick="window.print()"><i class="bi bi-printer"></i> Daabac ama kaydi PDF</button>
<h2>Bixin</h2><?php table(['Taariikh','Hagbad','Wareeg','Lacag','Nooc','Habka','Rasiid'], Contribution::forMember($id)) ?>
<h2>Qaadasho</h2><?php table(['Taariikh','Hagbad','Lacag','Nooc','Habka','Rasiid'], Payout::history($id)) ?>
