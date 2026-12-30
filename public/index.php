<?php
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax', 'use_strict_mode'=>true]);
$base = __DIR__.'/../app/';
foreach (['helpers/app','models/models','controllers/AuthController','controllers/AdminController','controllers/MemberDashboardController'] as $f) require $base.$f.'.php';
$r = (string)($_GET['r'] ?? 'login');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
try {
    if ($post && !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) throw new DomainException('Foomka wuu dhacay, mar kale isku day.');
    $member = ['dashboard','profile','contributions','payout_schedule','payout_history','notifications','statements'];
    // action => doorarka loo oggol yahay
    $manage = ['super_admin','admin','manager'];
    $admin = ['hagbad_delete'=>$manage, 'member_delete'=>$manage, 'account'=>$manage, 'account_delete'=>$manage, 'unassign'=>$manage, 'hagbad'=>['super_admin','admin','manager'], 'member'=>['super_admin','admin','manager'], 'assign'=>['super_admin','admin','manager'], 'schedule'=>['super_admin','admin','manager'], 'pay'=>['super_admin','admin','accountant'], 'payout'=>['super_admin','admin','accountant']];
    if ($r === 'login' && !q('SELECT COUNT(*) FROM users')->fetchColumn()) go('setup');
    elseif ($r === 'login') AuthController::login(false);
    elseif ($r === 'member_login') AuthController::login(true);
    elseif ($r === 'setup') AuthController::setup();
    elseif ($r === 'logout' && $post) { $_SESSION = []; session_destroy(); header('Location: '.url('login')); }
    elseif (in_array($r, $member, true)) { if (empty($_SESSION['mid'])) go('member_login'); MemberDashboardController::show($r); }
    else {
        if (empty($_SESSION['uid'])) go('login');
        $role = q("SELECT role FROM users WHERE id=? AND status='active'", [$_SESSION['uid']])->fetchColumn();
        if (!$post && in_array($r, ['admin','hagbad','member','account','assign','schedule','pay','payout'], true)) view('admin/'.($r === 'admin' ? 'dashboard' : $r));
        elseif ($post && isset($admin[$r]) && in_array($role, $admin[$r], true)) AdminController::$r();
        else { http_response_code(403); echo 'Ma lihid ogolaansho.'; }
    }
} catch (Throwable $e) {
    if (isset($base) && class_exists('PDO')) { try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $x) {} }
    $known = $e instanceof DomainException;
    if (!$known) error_log((string)$e);
    $msg = $known ? $e->getMessage() : (($e instanceof PDOException && $e->getCode() === '23000') ? 'Xogtan hore ayaa loo diiwaangeliyay.' : 'Khalad ayaa dhacay. Hubi database-ka iyo config/database.php.');
    $_SESSION['flash'] = $msg;
    if ($post) { header('Location: '.url($r === 'member_login' || $r === 'setup' ? $r : (isset($_SESSION['uid']) && isset($admin[$r]) ? ($r === 'unassign' ? 'assign' : str_replace('_delete', '', $r)) : 'login'))); exit; }
    http_response_code($known ? 403 : 500);
    echo h($msg);
}
