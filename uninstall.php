<?php
/**
 * Removes the settings when the plugin is deleted.
 *
 * @package EzzContactButtons
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ezzcb_settings' );
