<?php
function db(): PDO {
    static $p;
    if (!$p) {
        $c = require __DIR__.'/../../config/database.php';
        $p = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    }
    return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $r): string { return 'index.php?r='.$r; }
function go(string $r, string $msg = ''): void { if ($msg) $_SESSION['flash'] = $msg; header('Location: '.url($r)); exit; }
function csrf(): string { $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
function input(string $k): string { return trim((string)($_POST[$k] ?? '')); }
function need(bool $ok, string $msg): void { if (!$ok) throw new DomainException($msg); }
function view(string $v, array $d = []): void {
    extract($d);
    require __DIR__.'/../views/layouts/header.php';
    require __DIR__."/../views/$v.php";
    require __DIR__.'/../views/layouts/footer.php';
}
function table(array $heads, array $rows): void {
    $title = ['hagbad'=>'Liiska hagbadaha','member'=>'Liiska xubnaha','account'=>'Liiska akoonnada','assign'=>'Liiska safka','schedule'=>'Liiska jadwalka','pay'=>'Liiska lacag-bixinta','payout'=>'Liiska payout-ka'][$_GET['r'] ?? ''] ?? '';
    echo '<div class="table-responsive panel">'.($title ? '<h2 class="list-title"><i class="bi bi-clipboard-data"></i> '.h($title).'</h2>' : '').'<table class="table mb-0"><thead><tr>';
    foreach ($heads as $t) echo '<th>'.h($t).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $c) echo '<td>'.($c instanceof Html ? $c->s : h($c)).'</td>'; echo '</tr>'; }
    if (!$rows) echo '<tr><td colspan="'.count($heads).'">Weli xog ma jirto.</td></tr>';
    echo '</tbody></table></div>';
}
function audit(string $action, string $type, int $id): void {
    q('INSERT INTO audit_logs(user_id,action,entity_type,entity_id,ip_address) VALUES(?,?,?,?,?)', [$_SESSION['uid'] ?? null, $action, $type, $id, $_SERVER['REMOTE_ADDR'] ?? null]);
}
function options(array $rows, string $key, callable $label): void { foreach ($rows as $x) echo '<option value="'.h($x[$key]).'">'.h($label($x)).'</option>'; }
class Html { function __construct(public string $s) {} }
function nul(string $k): ?string { return input($k) === '' ? null : input($k); }
function field(string $name, string $label, $value = '', string $type = 'text', string $extra = ''): void { $hint = ['name'=>'Tusaale: Axmed Cali Xasan','phone'=>'61xxxxxxx','ec_phone'=>'61xxxxxxx','ec_name'=>'Magaca qofka','email'=>'tusaale@mail.com','address'=>'Mogadishu, Somalia','username'=>'Username','password'=>'********','amount'=>'50.00','late_fee'=>'0.00','notes'=>'Qoraal dheeraad ah','description'=>'Faahfaahin kooban'][$name] ?? '';
    echo '<label class="form-label w-100">'.h($label).'<input placeholder="'.h($hint).'" class="form-control" type="'.$type.'" name="'.$name.'" value="'.h($value).'" '.$extra.'></label>'; }
function choose(string $name, string $label, array $opts, $value = '', string $extra = ''): void { echo '<label class="form-label w-100">'.h($label).'<select class="form-select" name="'.$name.'" '.$extra.'>'; foreach ($opts as $k=>$t) echo '<option value="'.h($k).'"'.((string)$k === (string)$value ? ' selected' : '').'>'.h($t).'</option>'; echo '</select></label>'; }
function actions(string $page, int $id, string $delete, string $ask): Html { return new Html('<a class="btn btn-sm btn-outline-primary" title="Tafatir" href="'.url($page).'&id='.$id.'"><i class="bi bi-pencil"></i></a> <form class="d-inline" method="post" action="'.url($delete).'" onsubmit="return confirm(\''.h($ask).'\')">'.csrf().'<input type="hidden" name="id" value="'.$id.'"><button class="btn btn-sm btn-outline-danger" title="Tirtir"><i class="bi bi-trash"></i></button></form>'); }
