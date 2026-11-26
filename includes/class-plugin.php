<?php
/**
 * Plugin bootstrapper.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates runtime hooks across schema, frontend, REST API, and wp-admin.
 */
final class Penalis_Event_Plugin {

	/**
	 * Boot the plugin once per request.
	 *
	 * @return void
	 */
	public static function boot() {
		Penalis_Event_Schema::maybe_upgrade();
		Penalis_Event_Frontend::init();
		Penalis_Event_Rest_Api::init();

		if ( is_admin() ) {
			Penalis_Event_Admin::init();
		}
	}
}
