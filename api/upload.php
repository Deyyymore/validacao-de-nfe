 <?php
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../services/NfeParser.php';

$config = require __DIR__ . '/../inc/config.php';
$storageDir = $config['app']['nfe_storage'];
if (!is_dir($storageDir)) @mkdir($storageDir, 0777, true);

/**
 * Normaliza entrada:
 * - múltiplos: xml_files[] (FileList)
 * - simples:   xml_file    (um arquivo)
 * Também aceita 'xml' (compatibilidade).
 */
function normalize_files(): array {
  $out = [];

  // múltiplos: xml_files[]
  if (isset($_FILES['xml_files'])) {
    $f = $_FILES['xml_files'];
    if (is_array($f['name'])) {
      $count = count($f['name']);
      for ($i=0; $i<$count; $i++) {
        if ($f['error'][$i] === UPLOAD_ERR_OK) {
          $out[] = [
            'name' => $f['name'][$i],
            'type' => $f['type'][$i],
            'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i],
            'size' => $f['size'][$i],
          ];
        } else {
          $out[] = ['name'=>$f['name'][$i], 'error'=>$f['error'][$i]];
        }
      }
    }
  }

  // simples: xml_file
  if (isset($_FILES['xml_file']) && $_FILES['xml_file']['error'] === UPLOAD_ERR_OK) {
    $out[] = $_FILES['xml_file'];
  }

  // compat: xml
  if (isset($_FILES['xml']) && $_FILES['xml']['error'] === UPLOAD_ERR_OK) {
    $out[] = $_FILES['xml'];
  }

  return $out;
}

$files = normalize_files();
if (!$files) {
  json_response(['success'=>false,'message'=>'Nenhum arquivo recebido (use xml_files[] para múltiplos, ou xml_file/xml para simples)'], 422);
}

$total = count($files);
$processed = 0;
$autorizadas = 0;
$rejeitadas  = 0;
$pendentes   = 0;
$results = [];

foreach ($files as $file) {
  $name = $file['name'] ?? 'desconhecido.xml';

  if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
    $results[] = ['name'=>$name, 'ok'=>false, 'error'=>'Upload inválido'];
    continue;
  }

  // salva arquivo
  $dest = $storageDir . '/' . uniqid('nfe_', true) . '_' . basename($name);
  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    $results[] = ['name'=>$name, 'ok'=>false, 'error'=>'Falha ao salvar arquivo'];
    continue;
  }

  // parse e persistência
  try {
    $meta = NfeParser::parse($dest);
    $hash = hash_file('sha256', $dest);

    // upsert por chave
    $stmt = $pdo->prepare("SELECT id, status FROM nfes WHERE chave=?");
    $stmt->execute([$meta['chave']]);
    $row = $stmt->fetch();

    if ($row) {
      // Atualiza
      $upd = $pdo->prepare("UPDATE nfes
        SET cnpj_emitente=?, cnpj_destinatario=?, valor_total=?, data_emissao=?,
            status='pendente', xml_path=?, hash_integridade=?, updated_at=NOW()
        WHERE id=?");
      $upd->execute([
        $meta['cnpj_emitente'], $meta['cnpj_destinatario'], $meta['valor_total'], $meta['data_emissao'],
        $dest, $hash, (int)$row['id']
      ]);
      $nfeId = (int)$row['id'];
      $status = 'pendente';
    } else {
      // Insere
      $ins = $pdo->prepare("INSERT INTO nfes
        (chave, cnpj_emitente, cnpj_destinatario, valor_total, data_emissao, status, xml_path, hash_integridade)
        VALUES (?,?,?,?,?,'pendente',?,?)");
      $ins->execute([
        $meta['chave'], $meta['cnpj_emitente'], $meta['cnpj_destinatario'],
        $meta['valor_total'], $meta['data_emissao'], $dest, $hash
      ]);
      $nfeId = (int)$pdo->lastInsertId();
      $status = 'pendente';
    }

    audit($pdo, 'NFE_UPLOAD', 'nfe', $nfeId, ['chave'=>$meta['chave'], 'file'=>$name]);

    $processed++;
    $pendentes++; // sempre entra como pendente
    $results[] = [
      'name' => $name,
      'ok'   => true,
      'id'   => $nfeId,
      'chave'=> $meta['chave'],
      'status'=> $status
    ];
  } catch (Throwable $e) {
    $results[] = ['name'=>$name, 'ok'=>false, 'error'=>'Falha no parse: '.$e->getMessage()];
    continue;
  }
}

json_response([
  'success'=> true,
  'data' => [
    'total'       => $total,
    'processed'   => $processed,
    'autorizadas' => $autorizadas, // 0 aqui; só muda depois que validar
    'rejeitadas'  => $rejeitadas,  // idem
    'pendentes'   => $pendentes,
    'results'     => $results
  ]
], 201);
