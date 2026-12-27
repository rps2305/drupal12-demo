<?php

/**
 * @file
 * Installs Drupal non-interactively with the database from settings.php.
 *
 * Core's "dr install" treats a site with a pre-written settings.php as already
 * installed, so the installer API is called directly. Run from the project
 * root: php scripts/install-site.php
 */

$root = dirname(__DIR__) . '/web';
chdir($root);
$autoloader = require $root . '/autoload.php';
require_once $root . '/core/includes/install.core.inc';

$_SERVER += ['HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'GET'];
$databases = [];
$app_root = $root;
$site_path = 'sites/default';
require $root . '/sites/default/settings.php';
$db = $databases['default']['default'];

$pdo = new PDO('mysql:host=' . $db['host'] . ';dbname=' . $db['database'], $db['username'], $db['password']);
$done = $pdo->query("SHOW TABLES LIKE 'key_value'")->fetch()
  && $pdo->query("SELECT 1 FROM key_value WHERE collection = 'state' AND name = 'install_task' AND value LIKE '%\"done\"%'")->fetch();
if ($done) {
  echo "Drupal is already installed; nothing to do.\n";
  exit(0);
}

install_drupal($autoloader, [
  'interactive' => FALSE,
  'site_path' => 'sites/default',
  'parameters' => ['profile' => 'minimal', 'langcode' => 'en'],
  'forms' => [
    'install_settings_form' => ['driver' => 'mysql', 'mysql' => $db],
    'install_configure_form' => [
      'site_name' => 'Drupal 12 Demo Site',
      'site_mail' => 'admin@drupal12.thuis.ronaldpunt.nl',
      'account' => [
        'name' => 'admin',
        'mail' => 'admin@drupal12.thuis.ronaldpunt.nl',
        'pass' => ['pass1' => $pass = getenv('ADMIN_PASSWORD') ?: bin2hex(random_bytes(16)), 'pass2' => $pass],
      ],
      'enable_update_status_module' => FALSE,
      'date_default_timezone' => 'Europe/Amsterdam',
    ],
  ],
]);
echo "Installed.\n";
