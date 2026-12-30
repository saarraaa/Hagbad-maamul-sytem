<?php
class AdminController {
    static function hagbad(): void {
        $id = (int)input('id');
        $old = $id ? q('SELECT * FROM hagbads WHERE id=?', [$id])->fetch() : null;
        need(!$id || (bool)$old, 'Hagbad lama helin.');
        $locked = $id && q('SELECT COUNT(*) FROM hagbad_members WHERE hagbad_id=?', [$id])->fetchColumn();
        $amount = $locked ? $old['contribution_amount'] : round((float)input('amount'), 2);
        $freq = $locked ? $old['frequency'] : input('frequency');
        $start = $locked ? $old['start_date'] : input('start');
        $end = nul('end');
        need(input('name') !== '' && $amount > 0 && strtotime($start) && in_array($freq, ['weekly','biweekly','monthly'], true), 'Buuxi xogta hagbadda si sax ah.');
        need(!$end || $end >= $start, 'Taariikhda dhammaadku waa inay ka dambeyso bilowga.');
        $status = in_array(input('status'), ['active','paused','completed','cancelled'], true) ? input('status') : 'active';
        $data = [input('name'), nul('description'), $amount, $freq, $start, $end, round(max(0, (float)input('late_fee')), 2), $status];
        if ($id) q('UPDATE hagbads SET name=?,description=?,contribution_amount=?,frequency=?,start_date=?,expected_end_date=?,late_fee=?,status=? WHERE id=?', [...$data, $id]);
        else { q('INSERT INTO hagbads(name,description,contribution_amount,frequency,start_date,expected_end_date,late_fee,status,created_by) VALUES(?,?,?,?,?,?,?,?,?)', [...$data, $_SESSION['uid']]); }
        audit($id ? 'update' : 'create', 'hagbad', $id ?: (int)db()->lastInsertId());
        go('hagbad', 'Hagbadda waa la kaydiyay.');
    }

    static function hagbad_delete(): void {
        $id = (int)input('id');
        $used = q('SELECT COUNT(*) FROM hagbad_members WHERE hagbad_id=?', [$id])->fetchColumn();
        if ($used) q("UPDATE hagbads SET status='cancelled' WHERE id=?", [$id]);
        else q('DELETE FROM hagbads WHERE id=?', [$id]);
        audit($used ? 'cancel' : 'delete', 'hagbad', $id);
        go('hagbad', $used ? 'Hagbaddu xubno ayay leedahay, marka waa la joojiyay (cancelled).' : 'Hagbadda waa la tirtiray.');
    }

    static function member(): void {
        $id = (int)input('id');
        need(input('name') !== '' && input('phone') !== '', 'Magaca iyo telefoonka waa lagama maarmaan.');
        need(!nul('email') || filter_var(input('email'), FILTER_VALIDATE_EMAIL), 'Email-ku sax ma aha.');
        $data = [input('name'), input('phone'), nul('email'), nul('address'), nul('ec_name'), nul('ec_phone'), nul('notes')];
        db()->beginTransaction();
        if ($id) {
            $status = in_array(input('status'), ['active','inactive','blocked'], true) ? input('status') : 'active';
            q('UPDATE members SET full_name=?,phone=?,email=?,address=?,emergency_contact_name=?,emergency_contact_phone=?,notes=?,status=? WHERE id=?', [...$data, $status, $id]);
        } else {
            need(input('username') !== '' && strlen($_POST['password'] ?? '') >= 8, 'Username iyo password (8+ xaraf) qor.');
            q('INSERT INTO members(full_name,phone,email,address,emergency_contact_name,emergency_contact_phone,notes,member_code) VALUES(?,?,?,?,?,?,?,?)', [...$data, 'M-'.strtoupper(bin2hex(random_bytes(4)))]);
            $id = (int)db()->lastInsertId();
            q('INSERT INTO member_accounts(member_id,username,password_hash) VALUES(?,?,?)', [$id, input('username'), password_hash($_POST['password'], PASSWORD_DEFAULT)]);
        }
        audit('save', 'member', $id);
        db()->commit();
        go('member', 'Xubinta waa la kaydiyay.');
    }

    static function member_delete(): void {
        $id = (int)input('id');
        db()->beginTransaction();
        $used = q('SELECT COUNT(*) FROM hagbad_members WHERE member_id=?', [$id])->fetchColumn();
        if ($used) q("UPDATE members SET status='inactive' WHERE id=?", [$id]);
        else { q('DELETE FROM notifications WHERE member_id=?', [$id]); q('DELETE FROM members WHERE id=?', [$id]); }
        audit($used ? 'deactivate' : 'delete', 'member', $id);
        db()->commit();
        go('member', $used ? 'Xubintu taariikh ayay leedahay, marka waa la demiyay (inactive).' : 'Xubinta waa la tirtiray.');
    }

    static function account(): void {
        $id = (int)input('id'); $pass = (string)($_POST['password'] ?? '');
        $status = in_array(input('status'), ['active','inactive','locked'], true) ? input('status') : 'active';
        need(input('username') !== '' && ($pass === '' ? $id > 0 : strlen($pass) >= 8), 'Qor username iyo password (8+ xaraf).');
        if ($id) {
            q('UPDATE member_accounts SET username=?,email=?,status=? WHERE id=?', [input('username'), nul('email'), $status, $id]);
            if ($pass !== '') q('UPDATE member_accounts SET password_hash=?, password_changed_at=NOW() WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
        } else q('INSERT INTO member_accounts(member_id,username,email,status,password_hash) VALUES(?,?,?,?,?)', [(int)input('member'), input('username'), nul('email'), $status, password_hash($pass, PASSWORD_DEFAULT)]);
        go('account', 'Akoonka waa la kaydiyay.');
    }

    static function account_delete(): void {
        q('DELETE FROM member_accounts WHERE id=?', [(int)input('id')]);
        audit('delete', 'member_account', (int)input('id'));
        go('account', 'Akoonka waa la tirtiray.');
    }

    static function unassign(): void {
        $hm = q('SELECT * FROM hagbad_members WHERE id=?', [(int)input('id')])->fetch();
        need($hm && !q('SELECT COUNT(*) FROM payment_periods WHERE hagbad_id=?', [$hm['hagbad_id']])->fetchColumn(), 'Jadwalka kadib xubin lagama saari karo.');
        q('DELETE FROM hagbad_members WHERE id=?', [$hm['id']]);
        go('assign', 'Xubinta hagbadda waa laga saaray.');
    }

    static function assign(): void {
        db()->beginTransaction();
        $h = q('SELECT * FROM hagbads WHERE id=? FOR UPDATE', [(int)input('hagbad')])->fetch();
        need($h && $h['status']==='active' && Member::find((int)input('member')), 'Dooro hagbad shaqaynaya iyo xubin.');
        need(!q('SELECT COUNT(*) FROM payment_periods WHERE hagbad_id=?', [$h['id']])->fetchColumn(), 'Jadwalka waa la sameeyay, xubin laguma dari karo.');
        $turn = q('SELECT COALESCE(MAX(turn_number),0)+1 FROM hagbad_members WHERE hagbad_id=?', [$h['id']])->fetchColumn();
        q('INSERT INTO hagbad_members(hagbad_id,member_id,turn_number,joined_at,agreed_contribution) VALUES(?,?,?,CURDATE(),?)', [$h['id'], (int)input('member'), $turn, $h['contribution_amount']]);
        db()->commit();
        go('assign', "Xubinta waxaa la siiyay safka $turn.");
    }

    private static function periodStart(string $start, string $freq, int $i): DateTimeImmutable {
        $d = new DateTimeImmutable($start);
        if ($freq !== 'monthly') return $d->modify('+'.($i * ($freq === 'weekly' ? 7 : 14)).' days');
        $month = $d->modify('first day of this month')->modify("+$i months");
        return $month->setDate((int)$month->format('Y'), (int)$month->format('n'), min((int)$d->format('j'), (int)$month->format('t')));
    }

    static function schedule(): void {
        db()->beginTransaction();
        $h = q('SELECT * FROM hagbads WHERE id=? FOR UPDATE', [(int)input('hagbad')])->fetch();
        need($h && $h['status']==='active', 'Hagbaddu ma shaqaynayso.');
        $rows = q("SELECT * FROM hagbad_members WHERE hagbad_id=? AND status='active' ORDER BY turn_number", [$h['id']])->fetchAll();
        need(count($rows) >= 2, 'Ugu yaraan 2 xubnood ayaa loo baahan yahay.');
        need(!q('SELECT COUNT(*) FROM payment_periods WHERE hagbad_id=?', [$h['id']])->fetchColumn(), 'Jadwalka hore ayaa loo sameeyay.');
        $total = array_sum(array_column($rows, 'agreed_contribution'));
        foreach ($rows as $i => $r) {
            $s = self::periodStart($h['start_date'], $h['frequency'], $i)->format('Y-m-d');
            q("INSERT INTO payment_periods(hagbad_id,period_number,start_date,due_date,status) VALUES(?,?,?,?,'open')", [$h['id'], $i+1, $s, $s]);
            $p = db()->lastInsertId();
            q('INSERT INTO payout_schedules(hagbad_id,payment_period_id,hagbad_member_id,payout_turn,scheduled_date,expected_amount) VALUES(?,?,?,?,?,?)', [$h['id'], $p, $r['id'], $r['turn_number'], $s, $total]);
            Notification::add((int)$r['member_id'], 'Safkaaga', "{$h['name']}: waxaad qaadanaysaa $s.");
        }
        q('UPDATE hagbads SET expected_end_date=? WHERE id=?', [$s, $h['id']]);
        db()->commit();
        go('schedule', 'Jadwalka waa la sameeyay.');
    }

    static function pay(): void {
        [$hm, $period] = array_pad(array_map('intval', explode(':', input('due'))), 2, 0);
        $amount = round((float)input('amount'), 2);
        db()->beginTransaction();
        $r = q('SELECT hm.* FROM hagbad_members hm JOIN payment_periods p ON p.hagbad_id=hm.hagbad_id WHERE hm.id=? AND p.id=? FOR UPDATE', [$hm, $period])->fetch();
        need($r && $amount > 0, 'Xogta lacag-bixinta waa khaldan tahay.');
        $paid = q("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE hagbad_member_id=? AND payment_period_id=? AND status='confirmed'", [$hm, $period])->fetchColumn();
        need(round($amount * 100) <= round(($r['agreed_contribution'] - $paid) * 100), 'Lacagtu way ka badan tahay inta hartay.');
        $receipt = 'HGB-'.strtoupper(bin2hex(random_bytes(6)));
        q('INSERT INTO contributions(hagbad_member_id,payment_period_id,amount,payment_date,payment_method,receipt_number,received_by) VALUES(?,?,?,NOW(),?,?,?)', [$hm, $period, $amount, input('method') === 'mobile_money' ? 'mobile_money' : 'cash', $receipt, $_SESSION['uid']]);
        audit('payment', 'contribution', (int)db()->lastInsertId());
        Notification::add((int)$r['member_id'], 'Lacag waa la helay', "$amount, rasiid $receipt");
        db()->commit();
        go('pay', "Lacagta waa la diiwaangeliyay: $receipt");
    }

    static function payout(): void {
        need(input('sure') === '1', 'Fadlan xaqiiji in aad hubto.');
        db()->beginTransaction();
        $s = q('SELECT s.*, hm.member_id FROM payout_schedules s JOIN hagbad_members hm ON hm.id=s.hagbad_member_id WHERE s.id=? FOR UPDATE', [(int)input('schedule')])->fetch();
        need($s && $s['status'] !== 'paid' && q('SELECT status FROM hagbads WHERE id=?', [$s['hagbad_id']])->fetchColumn() === 'active', 'Payout lama heli karo.');
        $got = q("SELECT COALESCE(SUM(amount),0) FROM contributions WHERE payment_period_id=? AND status='confirmed'", [$s['payment_period_id']])->fetchColumn();
        need(round($got * 100) >= round($s['expected_amount'] * 100), 'Lacagta wareeggan weli ma dhammaystirna.');
        q('INSERT INTO payouts(payout_schedule_id,amount,payout_date,receipt_number,paid_by,confirmed_by) VALUES(?,?,NOW(),?,?,?)', [$s['id'], $s['expected_amount'], 'PAY-'.strtoupper(bin2hex(random_bytes(6))), $_SESSION['uid'], $_SESSION['uid']]);
        q("UPDATE payout_schedules SET status='paid' WHERE id=?", [$s['id']]);
        q("UPDATE payment_periods SET status='closed' WHERE id=?", [$s['payment_period_id']]);
        audit('payout', 'payout_schedule', (int)$s['id']);
        Notification::add((int)$s['member_id'], 'Payout', "Waxaad qaadatay {$s['expected_amount']}.");
        db()->commit();
        go('payout', 'Payout waa la xaqiijiyay.');
    }
}
