<!doctype html><html lang="so"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hagbad-Maamul</title><link rel="icon" href="assets/images/logo.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet"></head><body>
<?php
$menu = !empty($_SESSION['uid']) ? ['admin'=>['grid','Dashboard'],'hagbad'=>['collection','Hagbadaha'],'member'=>['people','Xubnaha'],'account'=>['key','Akoonnada'],'assign'=>['person-plus','Ku dar hagbad'],'schedule'=>['calendar3','Jadwalka'],'pay'=>['cash-coin','Lacag-bixinta'],'payout'=>['wallet2','Payout']]
 : (!empty($_SESSION['mid']) ? ['dashboard'=>['grid','Dashboard'],'profile'=>['person','Xogtayda'],'contributions'=>['cash-coin','Lacag-bixin'],'payout_schedule'=>['calendar3','Safka'],'payout_history'=>['clock-history','Qaadasho'],'notifications'=>['bell','Ogeysiisyo'],'statements'=>['file-earmark-text','Warbixin']] : []);
if ($menu): ?>
<button class="toggle no-print" aria-label="Menu" onclick="document.body.classList.toggle('mini')"><i class="bi bi-list"></i></button>
<aside class="side no-print"><div class="brand"><img src="assets/images/logo.svg" width="34" alt=""><span>Hagbad-Maamul</span></div>
<div class="who"><i class="bi bi-person-circle"></i><span><?=h($_SESSION['name'])?></span></div>
<nav><?php foreach ($menu as $k=>[$i,$t]): ?><a href="<?=url($k)?>" title="<?=$t?>" class="<?=($_GET['r']??'')===$k?'on':''?>"><i class="bi bi-<?=$i?>"></i><span><?=$t?></span></a><?php endforeach ?></nav>
<form method="post" action="<?=url('logout')?>"><?=csrf()?><button title="Ka bax"><i class="bi bi-box-arrow-right"></i><span>Ka bax</span></button></form></aside>
<?php endif ?>
<main class="<?=$menu?'page':'container'?> py-4">
<?php if (!empty($_SESSION['flash'])): ?><div class="alert alert-warning"><?=h($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif ?>
