<?php
/**
 * Hot Price uninstall handler.
 *
 * Only removes data when the operator opted-in via the "delete data on uninstall" setting.
 *
 * @package HotPrice
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$settings    = get_option( 'hot_price_settings', [] );
$delete_data = is_array( $settings ) && ! empty( $settings['security']['delete_data_on_uninstall'] );

if ( ! $delete_data ) {
	return;
}

$tables = [
	$wpdb->prefix . 'hp_suggestions',
	$wpdb->prefix . 'hp_price_snapshots',
	$wpdb->prefix . 'hp_scan_logs',
];

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery
}

$options = [
	'hot_price_settings',
	'hot_price_db_version',
	'hot_price_ebay_credentials',
	'hot_price_ebay_token',
	'hot_price_last_dispatch',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

foreach ( wp_roles()->roles as $role_name => $details ) {
	$role = get_role( $role_name );
	if ( $role ) {
		$role->remove_cap( 'hot_price_manage' );
		$role->remove_cap( 'hot_price_review' );
	}
}
