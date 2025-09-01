<?php
// services/NfeParser.php
class NfeParser {
  public static function parse(string $xmlPath): array {
    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($xmlPath);
    if (!$xml) throw new RuntimeException('XML inválido');
    $ns = 'http://www.portalfiscal.inf.br/nfe';
    $xml->registerXPathNamespace('nfe', $ns);

    $inf = $xml->xpath('//nfe:infNFe');
    if (!$inf || !isset($inf[0])) throw new RuntimeException('infNFe não encontrado');
    $inf = $inf[0];
    $id  = (string) $inf['Id'];
    if (!$id) throw new RuntimeException('Id ausente');
    if (!preg_match('/(\d{44})$/', $id, $m)) throw new RuntimeException('Chave não encontrada');
    $chave = $m[1];

    $emit = $xml->xpath('//nfe:emit/nfe:CNPJ');
    $dest = $xml->xpath('//nfe:dest/nfe:CNPJ');
    $cnpjEmit = $emit && isset($emit[0]) ? preg_replace('/\D/','', (string)$emit[0]) : null;
    $cnpjDest = $dest && isset($dest[0]) ? preg_replace('/\D/','', (string)$dest[0]) : null;

    $vNF = $xml->xpath('//nfe:total/nfe:ICMSTot/nfe:vNF');
    $valor = $vNF && isset($vNF[0]) ? (float) (string) $vNF[0] : 0.0;

    $dhEmi = $xml->xpath('//nfe:ide/nfe:dhEmi');
    $emissao = $dhEmi && isset($dhEmi[0]) ? (string) $dhEmi[0] : date('Y-m-d H:i:s');

    return [
      'chave'=>$chave,
      'cnpj_emitente'=>$cnpjEmit,
      'cnpj_destinatario'=>$cnpjDest,
      'valor_total'=>$valor,
      'data_emissao'=>date('Y-m-d H:i:s', strtotime($emissao)),
    ];
  }
}
