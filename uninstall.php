<?php
declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$icxcnika_notices_cleanup = static function (): void {
	delete_option( 'icxcnika_notices_settings' );
	delete_option( 'icxcnika_notices_sources' );
	delete_option( 'icxcnika_notices_registry_key' );
	delete_transient( 'icxcnika_notices_release' );
	wp_clear_scheduled_hook( 'icxcnika_notices_registry_ping' );
};

if ( is_multisite() ) {
	$icxcnika_notices_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $icxcnika_notices_sites as $icxcnika_notices_site_id ) {
		switch_to_blog( (int) $icxcnika_notices_site_id );
		$icxcnika_notices_cleanup();
		restore_current_blog();
	}
} else {
	$icxcnika_notices_cleanup();
}
