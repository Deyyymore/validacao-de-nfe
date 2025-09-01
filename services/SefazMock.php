<?php
// services/SefazMock.php
class SefazMock {
  public static function validate(array $nfe, array $cfg): string {
    // latency
    $ms = (int)($cfg['sefaz_mock_latency_ms'] ?? 1200);
    usleep($ms * 1000);
    // success rate
    $rate = (float)($cfg['sefaz_mock_success_rate'] ?? 0.85);
    $r = mt_rand() / mt_getrandmax();
    return $r <= $rate ? 'autorizada' : 'rejeitada';
  }
}
