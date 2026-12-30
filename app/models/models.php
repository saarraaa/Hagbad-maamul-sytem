<?php
class MemberAccount {
    static function byUsername(string $u) { return q("SELECT a.*, m.full_name, m.status member_status FROM member_accounts a JOIN members m ON m.id=a.member_id WHERE a.username=?", [$u])->fetch(); }
}
class Member {
    static function find(int $id) { return q('SELECT * FROM members WHERE id=?', [$id])->fetch(); }
    static function all(): array { return q('SELECT * FROM members ORDER BY full_name')->fetchAll(); }
    static function groups(int $id): array { return q('SELECT hm.*, h.name, h.currency, (SELECT COUNT(*) FROM payment_periods p WHERE p.hagbad_id=h.id AND p.due_date<=CURDATE()) due_count, (SELECT COALESCE(SUM(c.amount),0) FROM contributions c WHERE c.hagbad_member_id=hm.id AND c.status="confirmed") paid FROM hagbad_members hm JOIN hagbads h ON h.id=hm.hagbad_id WHERE hm.member_id=?', [$id])->fetchAll(); }
}
class Contribution {
    static function forMember(int $id): array { return q('SELECT c.payment_date,h.name,p.period_number,c.amount,h.currency,c.payment_method,c.receipt_number FROM contributions c JOIN hagbad_members hm ON hm.id=c.hagbad_member_id JOIN hagbads h ON h.id=hm.hagbad_id JOIN payment_periods p ON p.id=c.payment_period_id WHERE hm.member_id=? AND c.status="confirmed" ORDER BY c.payment_date DESC', [$id])->fetchAll(); }
}
class Payout {
    static function schedule(int $id): array { return q('SELECT h.name,s.payout_turn,s.scheduled_date,s.expected_amount,h.currency,s.status FROM payout_schedules s JOIN hagbad_members hm ON hm.id=s.hagbad_member_id JOIN hagbads h ON h.id=s.hagbad_id WHERE hm.member_id=? ORDER BY s.scheduled_date', [$id])->fetchAll(); }
    static function history(int $id): array { return q('SELECT p.payout_date,h.name,p.amount,h.currency,p.payment_method,p.receipt_number FROM payouts p JOIN payout_schedules s ON s.id=p.payout_schedule_id JOIN hagbad_members hm ON hm.id=s.hagbad_member_id JOIN hagbads h ON h.id=s.hagbad_id WHERE hm.member_id=? AND p.status="confirmed" ORDER BY p.payout_date DESC', [$id])->fetchAll(); }
}
class Notification {
    static function add(int $member, string $title, string $msg): void { q('INSERT INTO notifications(member_id,title,message) VALUES(?,?,?)', [$member, $title, $msg]); }
    static function forMember(int $id): array { return q('SELECT created_at,title,message FROM notifications WHERE member_id=? ORDER BY id DESC LIMIT 50', [$id])->fetchAll(); }
}
class Admin {
    static function hagbads(): array { return q('SELECT * FROM hagbads ORDER BY name')->fetchAll(); }
    static function dues(): array { return q("SELECT hm.id hm, p.id pid, m.full_name, h.name, p.period_number, p.due_date, hm.agreed_contribution-COALESCE(SUM(c.amount),0) bal FROM hagbad_members hm JOIN members m ON m.id=hm.member_id JOIN hagbads h ON h.id=hm.hagbad_id JOIN payment_periods p ON p.hagbad_id=h.id LEFT JOIN contributions c ON c.hagbad_member_id=hm.id AND c.payment_period_id=p.id AND c.status='confirmed' WHERE h.status='active' GROUP BY hm.id,p.id,m.full_name,h.name,p.period_number,p.due_date,hm.agreed_contribution HAVING bal>0 ORDER BY p.due_date")->fetchAll(); }
    static function turns(): array { return q('SELECT hm.id, h.name, hm.turn_number, m.full_name, hm.agreed_contribution FROM hagbad_members hm JOIN hagbads h ON h.id=hm.hagbad_id JOIN members m ON m.id=hm.member_id ORDER BY h.name, hm.turn_number')->fetchAll(); }
    static function schedules(): array { return q('SELECT s.id, h.name, s.payout_turn, m.full_name, s.scheduled_date, s.expected_amount, s.status FROM payout_schedules s JOIN hagbad_members hm ON hm.id=s.hagbad_member_id JOIN members m ON m.id=hm.member_id JOIN hagbads h ON h.id=s.hagbad_id ORDER BY s.scheduled_date')->fetchAll(); }
    static function payments(): array { return q('SELECT c.payment_date, m.full_name, h.name, c.amount, c.payment_method, c.receipt_number FROM contributions c JOIN hagbad_members hm ON hm.id=c.hagbad_member_id JOIN members m ON m.id=hm.member_id JOIN hagbads h ON h.id=hm.hagbad_id ORDER BY c.id DESC LIMIT 100')->fetchAll(PDO::FETCH_NUM); }
}
