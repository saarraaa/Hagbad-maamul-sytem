<?php
class AuthController {
    static function login(bool $member): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $u = $member ? MemberAccount::byUsername(input('username')) : q('SELECT * FROM users WHERE username=?', [input('username')])->fetch();
            need($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash']) && $u['status']==='active' && (!$member || $u['member_status']==='active'), 'Username ama password khaldan.');
            session_regenerate_id(true);
            $_SESSION = $member ? ['mid'=>(int)$u['member_id'], 'name'=>$u['full_name']] : ['uid'=>(int)$u['id'], 'name'=>$u['full_name'], 'role'=>$u['role']];
            go($member ? 'dashboard' : 'admin');
        }
        view('auth/login', ['member'=>$member]);
    }
    static function setup(): void {
        need(!q('SELECT COUNT(*) FROM users')->fetchColumn() && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1'], true), 'Setup waa xiran yahay.');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            need(input('username') !== '' && strlen($_POST['password'] ?? '') >= 8, 'Password-ku ugu yaraan 8 xaraf.');
            q("INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,'super_admin')", [input('username'), input('username'), password_hash($_POST['password'], PASSWORD_DEFAULT)]);
            go('login', 'Admin waa la sameeyay. Hadda soo gal.');
        }
        view('auth/login', ['member'=>false, 'setup'=>true]);
    }
}
