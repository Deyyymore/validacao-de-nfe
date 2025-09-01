<?php
// inc/helpers.php
function json_response($data, int $code=200){
  http_response_code($code);
  header('Content-Type: application/json');
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
function get_input_file(string $key): ?array {
  if (!isset($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) return null;
  return $_FILES[$key];
}
function clean_digits(?string $s): ?string {
  if ($s===null) return null;
  return preg_replace('/\D/', '', $s);
}
function audit(PDO $pdo, string $acao, string $entidade, ?int $entidadeId, array $payload=[]){
  $stmt = $pdo->prepare("INSERT INTO audits (acao,entidade,entidade_id,payload,ip_address,user_agent) VALUES (?,?,?,?,?,?)");
  $stmt->execute([
    $acao, $entidade, $entidadeId,
    json_encode($payload, JSON_UNESCAPED_UNICODE),
    $_SERVER['REMOTE_ADDR'] ?? null,
    $_SERVER['HTTP_USER_AGENT'] ?? null
  ]);
}
