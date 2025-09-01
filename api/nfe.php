<?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';

$chave = $_GET['chave'] ?? null;
if (!$chave) json_response(['success'=>false,'message'=>'chave ausente'], 422);

$stmt = $pdo->prepare("SELECT * FROM nfes WHERE chave=?");
$stmt->execute([$chave]);
$row = $stmt->fetch();
if (!$row) json_response(['success'=>false,'message'=>'NFe não encontrada'], 404);

json_response(['success'=>true,'data'=>$row]);
