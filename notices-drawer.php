<?php
/**
 * Plugin Name:       Notices Drawer
 * Plugin URI:        https://github.com/Poseidonas/notices-drawer
 * Description:       Collects admin notices into one collapsible drawer and names the plugin each notice came from. Error notices and WordPress notices stay in place. No JavaScript.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.0
 * Author:            George Vasiliades
 * Author URI:        https://github.com/Poseidonas
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       notices-drawer
 * Domain Path:       /languages
 * Update URI:        https://github.com/Poseidonas/notices-drawer
 */

declare(strict_types=1);

namespace ICXCNIKA\NoticesDrawer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FILE    = __FILE__;
const SLUG    = 'notices-drawer';
const OPTION  = 'icxcnika_notices_settings';
const SOURCES = 'icxcnika_notices_sources';
const REPO    = 'Poseidonas/notices-drawer';

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$name = strtolower( str_replace( '_', '-', substr( $class_name, strlen( $prefix ) ) ) );
		$file = __DIR__ . '/includes/class-' . $name . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( FILE, array( Plugin::class, 'activate' ) );
register_deactivation_hook( FILE, array( Plugin::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
