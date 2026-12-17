<?php
/**
 * Remove plugin settings. Orders keep their sheet meta so old jobs stay readable.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gangsheet_fijnhorst_settings' );
delete_option( 'fijnhorst_gsb_site' );
delete_transient( 'fijnhorst_gsb_challenge' );
