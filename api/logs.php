<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';

$per  = max(1, min(100, (int)($_GET['per_page'] ?? 10)));
$page = max(1, (int)($_GET['page'] ?? 1));
$off  = ($page - 1) * $per;

$total = $pdo->query("SELECT COUNT(*) FROM audits")->fetchColumn();

$stmt = $pdo->prepare("
  SELECT id, acao, entidade, entidade_id, payload, ip_address, user_agent, created_at
  FROM audits
  ORDER BY id DESC
  LIMIT :per OFFSET :off
");
$stmt->bindValue(':per', $per, PDO::PARAM_INT);
$stmt->bindValue(':off', $off, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

json_response([
  'success' => true,
  'data' => [
    'items' => $rows,
    'pagination' => [
      'per_page' => $per, 'page' => $page, 'total' => (int)$total,
      'total_pages' => max(1, (int)ceil($total / $per))
    ]
  ]
]);
