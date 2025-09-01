<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';

$raw = file_get_contents('php://input');
$in = json_decode($raw, true) ?: [];
$nome = $in['nome'] ?? 'ERP Demo';

$tokenPlain = bin2hex(random_bytes(24)); // 48 hex chars
$tokenHash  = hash('sha256', $tokenPlain);
$escopos = json_encode(['read','read:nfe'], JSON_UNESCAPED_UNICODE);

$exp = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

$stmt = $pdo->prepare("INSERT INTO erps (nome, token_hash, escopos, ativo, expires_at) VALUES (?,?,?,?,?)");
$stmt->execute([$nome, $tokenHash, $escopos, 1, $exp]);

json_response(['success'=>true,'data'=>['token'=>$tokenPlain,'expires_at'=>$exp]]);
// em api/erp_tokens.php, após inserir:
audit($pdo, 'ERP_TOKEN_CREATE', 'erp', (int)$pdo->lastInsertId(), ['nome'=>$nome]);

