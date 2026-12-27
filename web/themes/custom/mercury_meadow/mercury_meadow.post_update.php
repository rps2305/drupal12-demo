<?php

/**
 * @file
 * Post-update functions for MercuryMeadow.
 */

use Drupal\Core\Extension\ModuleInstallerInterface;

/**
 * Uninstalls the CVA module, which is no longer needed.
 */
function mercury_meadow_post_update_uninstall_cva(): void {
  \Drupal::service(ModuleInstallerInterface::class)->uninstall(['cva']);
}
