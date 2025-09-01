<?php
// inc/config.php
return [
  'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'nfe_hub',
    'user' => 'root',
    'pass' => '', // padrão XAMPP
    'charset' => 'utf8mb4'
  ],
  'app' => [
    'base_path' => dirname(__DIR__),
    'storage_path' => dirname(__DIR__) . '/storage',
    'nfe_storage' => dirname(__DIR__) . '/storage/nfes',
    'sefaz_mock_latency_ms' => 1200,
    'sefaz_mock_success_rate' => 0.85
  ]
];
