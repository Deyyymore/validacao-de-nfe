<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../services/SefazMock.php';

$config = require __DIR__ . '/../inc/config.php';

$chave = $_GET['chave'] ?? null;
if (!$chave) json_response(['success'=>false,'message'=>'chave ausente'], 422);

$stmt = $pdo->prepare("SELECT * FROM nfes WHERE chave=?");
$stmt->execute([$chave]);
$nfe = $stmt->fetch();
if (!$nfe) json_response(['success'=>false,'message'=>'NFe não encontrada'], 404);

$status = SefazMock::validate($nfe, $config['app']);

$upd = $pdo->prepare("UPDATE nfes SET status=?, updated_at=NOW() WHERE id=?");
$upd->execute([$status, $nfe['id']]);

audit($pdo, 'NFE_VALIDATE', 'nfe', (int)$nfe['id'], ['from'=>$nfe['status'], 'to'=>$status, 'chave'=>$chave]);

json_response(['success'=>true,'data'=>['chave'=>$chave, 'status'=>$status]]);
