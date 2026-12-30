<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__.'/app/helpers/app.php';
function ask(string $t): string { echo $t; return trim((string)fgets(STDIN)); }
try {
    $member = ask('1 = Admin, 2 = Xubin: ') === '2';
    $table = $member ? 'member_accounts' : 'users';
    foreach (q("SELECT username FROM $table") as $row) echo ' - '.$row['username'].PHP_EOL;
    $u = ask('Username: ');
    $p = ask('Password cusub (ugu yaraan 8 xaraf): ');
    if ($u === '' || strlen($p) < 8) exit("Username madhan ama password gaaban.\n");
    $hash = password_hash($p, PASSWORD_DEFAULT);
    $id = q("SELECT id FROM $table WHERE username=?", [$u])->fetchColumn();
    if ($id) {
        q("UPDATE $table SET password_hash=?, status='active' WHERE id=?", [$hash, $id]);
        if ($member) q("UPDATE members SET status='active' WHERE id=(SELECT member_id FROM member_accounts WHERE id=?)", [$id]);
    } elseif (!$member) {
        q("INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,'super_admin')", [$u, $u, $hash]);
    } else exit("Xubintaas lama helin. Admin-ka ha diiwaangeliyo.\n");
    echo "Waa la kaydiyay. Hadda soo gal.\n";
} catch (PDOException $e) {
    echo "Database-ka lama xiriiri karo: ".$e->getMessage().PHP_EOL;
}
