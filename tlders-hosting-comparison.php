<?php
/**
 * Plugin Name:       TLDers Hosting Comparison
 * Plugin URI:        https://tlders.com/
 * Description:       Compare hosting providers side by side with best-value highlights, an interactive picker and "X vs Y" verdicts. Uses providers from TLDers Hosting Affiliates. Shortcodes: [tlders_compare] [tlders_compare_tool] [tlders_versus]
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core, tlders-hosting-affiliates
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-hosting-comparison
 */

defined( 'ABSPATH' ) || exit;

// Priority 20: TLDers Hosting Affiliates must load its Provider class first.
add_action(
	'tlders_core_loaded',
	static function (): void {
		if ( ! class_exists( 'TLDers\Hosting\Provider' ) || version_compare( TLDERS_CORE_VERSION, '0.2.0', '<' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Hosting Comparison needs TLDers Core 0.2.0+ and TLDers Hosting Affiliates.', 'tlders-hosting-comparison' ) . '</p></div>';
				}
			);
			return;
		}
		require_once __DIR__ . '/src/Comparison.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\HostingCompare\Module( __FILE__ ) )->boot();
	},
	20
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Hosting Comparison requires the TLDers Core plugin.', 'tlders-hosting-comparison' ) . '</p></div>';
		}
	}
);
