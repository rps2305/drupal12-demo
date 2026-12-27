<?php

/**
 * @file
 * Local development settings (DDEV). Production uses docker/php/settings.php,
 * which the image build copies over this file.
 */
$databases = [];
$settings['config_sync_directory'] = '../config/sync';
$settings['file_private_path'] = '../private';
$settings['update_free_access'] = FALSE;
$settings['container_yamls'][] = $app_root . '/' . $site_path . '/services.yml';

if (getenv('IS_DDEV_PROJECT') == 'true' && file_exists(__DIR__ . '/settings.ddev.php')) {
  include __DIR__ . '/settings.ddev.php';
}
if (file_exists(__DIR__ . '/settings.local.php')) {
  include __DIR__ . '/settings.local.php';
}
