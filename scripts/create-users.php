<?php

/**
 * @file
 * Creates the demonstration accounts and sets a random password on new ones.
 *
 * Passwords are written once to private/credentials.txt (mode 0600, outside
 * the webroot and outside Git). Existing accounts are never touched.
 */

use Drupal\user\Entity\User;

$file = dirname(DRUPAL_ROOT) . '/private/credentials.txt';
$lines = [];
foreach (['editor' => 'content_editor', 'designer' => 'site_builder', 'demo' => 'demo_user', 'admin' => 'administrator'] as $name => $role) {
  $account = user_load_by_name($name);
  // The installer's admin has a throwaway password until this first run.
  if ($account && !($name === 'admin' && !is_file($file))) {
    echo "$name exists\n";
    continue;
  }
  $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
  $account = $account ?: User::create(['name' => $name, 'mail' => "$name@drupal12.thuis.ronaldpunt.nl", 'status' => 1]);
  $account->setPassword($password);
  if ($role !== 'administrator') {
    $account->addRole($role);
  }
  $account->save();
  $lines[] = "$name\t$password";
  echo "$name ($role) password set\n";
}
if ($lines) {
  umask(0077);
  file_put_contents($file, implode("\n", $lines) . "\n", FILE_APPEND);
}
