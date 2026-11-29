<?php
/**
 * Plugin Name:       TLDers Theme Core
 * Plugin URI:        https://tlders.com/
 * Description:       Setup wizard for the TLDers suite: brand colours and fonts for every TLDers tool, a plugin checklist, one-click starter pages and menu, and removable demo content.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-theme-core
 */

defined( 'ABSPATH' ) || exit;

// Priority 30: after the other TLDers plugins have registered their post types' modules.
add_action(
	'tlders_core_loaded',
	static function (): void {
		require_once __DIR__ . '/src/Suite.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\ThemeCore\Module( __FILE__ ) )->boot();
	},
	30
);

register_activation_hook(
	__FILE__,
	static function (): void {
		set_transient( 'tlders_setup_redirect', 1, 60 );
	}
);

// Send the admin to the setup page right after activation (not on bulk activation).
add_action(
	'admin_init',
	static function (): void {
		if ( get_transient( 'tlders_setup_redirect' ) && ! isset( $_GET['activate-multi'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_transient( 'tlders_setup_redirect' );
			wp_safe_redirect( admin_url( 'admin.php?page=tlders-setup' ) );
			exit;
		}
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Theme Core requires the TLDers Core plugin.', 'tlders-theme-core' ) . '</p></div>';
		}
	}
);
