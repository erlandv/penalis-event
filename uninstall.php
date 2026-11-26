<?php
/**
 * Opt-in uninstall cleanup for Penalis Event.
 *
 * By default uninstalling preserves all event series, editions, and participant
 * registrations. Data is deleted only when an administrator explicitly opted in
 * under Penalis Event -> Pengaturan.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( '1' !== (string) get_option( 'penalis_event_remove_data_on_uninstall', '0' ) ) {
	return;
}

global $wpdb;
if ( isset( $wpdb ) && is_object( $wpdb ) && ! empty( $wpdb->prefix ) ) {
	$tables = array(
		$wpdb->prefix . 'penalis_event_registrations',
		$wpdb->prefix . 'penalis_event_editions',
		$wpdb->prefix . 'penalis_event_series',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Opt-in uninstall cleanup.
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}
}

$options = array(
	'penalis_event_schema_version',
	'penalis_event_settings',
	'penalis_event_remove_data_on_uninstall',
);

foreach ( $options as $option ) {
	delete_option( $option );
}
