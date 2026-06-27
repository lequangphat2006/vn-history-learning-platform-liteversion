<?php
require 'backend/bootstrap.php';
$pdo = Database::connection();

$stats = $pdo->query(
    'SELECT grade, level, COUNT(*) as cnt FROM questions GROUP BY grade, level ORDER BY grade, level'
)->fetchAll();

echo "=== PHAN BO CAU HOI TRONG DB ===\n";
foreach ($stats as $r) {
    echo "Lop {$r['grade']} | {$r['level']}: {$r['cnt']} cau\n";
}

$total = $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
echo "\nTong: $total cau\n";

// Thu lay 30 cau lop 12 Nhan biet xem duoc bao nhieu
$stmt = $pdo->prepare('SELECT id FROM questions WHERE grade = ? AND level = ? ORDER BY RAND() LIMIT ?');
$stmt->execute([12, 'Nhận biết', 30]);
$ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "\nThu lay 30 cau Lop 12 | Nhan biet: lay duoc " . count($ids) . " cau\n";

$stmt2 = $pdo->prepare('SELECT id FROM questions WHERE grade = ? AND level = ? ORDER BY RAND() LIMIT ?');
$stmt2->execute([10, 'Nhận biết', 30]);
$ids2 = $stmt2->fetchAll(PDO::FETCH_COLUMN);
echo "Thu lay 30 cau Lop 10 | Nhan biet: lay duoc " . count($ids2) . " cau\n";
