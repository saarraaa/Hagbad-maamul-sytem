<div class="login panel"><img src="assets/images/circle.svg" class="w-100 mb-3" alt="Wareegga hagbadda">
<h1><?=!empty($setup)?'Samee admin-ka koowaad':($member?'Gelitaanka xubinta':'Gelitaanka maamulka')?></h1>
<form method="post"><?=csrf()?>
<input class="form-control mb-2" name="username" placeholder="Username" required>
<input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
<button class="btn btn-main w-100"><i class="bi bi-lock"></i> <?=!empty($setup)?'Samee':'Soo gal'?></button></form>
<p class="mt-3 mb-0"><a href="<?=url($member?'login':'member_login')?>"><?=$member?'Ma tahay maamule?':'Ma tahay xubin?'?></a></p></div>
