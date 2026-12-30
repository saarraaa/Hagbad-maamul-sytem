<?php
class MemberDashboardController {
    static function show(string $page): void {
        $id = $_SESSION['mid'];
        $m = Member::find($id);
        need($m && $m['status']==='active' && q("SELECT COUNT(*) FROM member_accounts WHERE member_id=? AND status='active'", [$id])->fetchColumn(), 'Akoonkaagu ma shaqaynayo.');
        view("member/$page", ['m'=>$m, 'id'=>$id]);
    }
}
