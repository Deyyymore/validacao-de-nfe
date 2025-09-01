<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';

$status = $_GET['status'] ?? null;
$per    = max(1, min(100, (int)($_GET['per_page'] ?? 10)));
$page   = max(1, (int)($_GET['page'] ?? 1));
$off    = ($page-1)*$per;

$where = []; $params = [];
if ($status) { $where[] = 'status = ?'; $params[] = $status; }
$sqlWhere = $where ? ('WHERE ' + implode(' AND ', $where)) : '';
// PHP uses '.' for concat; fix:
$sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$total = $pdo->prepare("SELECT COUNT(*) FROM nfes $sqlWhere");
$total->execute($params);
$count = (int) $total->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM nfes $sqlWhere ORDER BY id DESC LIMIT $per OFFSET $off");
$stmt->execute($params);
$rows = $stmt->fetchAll();

json_response([
  'success'=>true,
  'data'=>[
    'items'=>$rows,
    'pagination'=>[
      'per_page'=>$per, 'page'=>$page, 'total'=>$count,
      'total_pages'=> max(1, (int) ceil($count / $per))
    ]
  ]
]);
