<?php
declare(strict_types=1);

namespace ICXCNIKA\NoticesDrawer;

final class Plugin {

	public static function boot(): void {
		add_action( 'init', array( self::class, 'load_textdomain' ) );

		( new Updater() )->register();
		Registry::register();

		if ( ! is_admin() ) {
			return;
		}

		( new Settings() )->register();

		if ( self::settings()['enabled'] ) {
			( new Collector( self::settings() ) )->register();
		}
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'notices-drawer', false, dirname( plugin_basename( FILE ) ) . '/languages' );
	}

	public static function version(): string {
		static $version = null;
		if ( null === $version ) {
			$data    = get_file_data( FILE, array( 'Version' => 'Version' ) );
			$version = '' !== $data['Version'] ? $data['Version'] : '0.0.0';
		}
		return $version;
	}

	public static function defaults(): array {
		return array(
			'enabled'         => false,
			'keep_errors'     => true,
			'keep_core'       => true,
			'always_show'     => array(),
			'never_show'      => array(),
			'show_source'     => true,
			'open_by_default' => false,
		);
	}

	public static function stored(): array {
		return self::normalize( get_option( OPTION, array() ) );
	}

	public static function settings(): array {
		static $settings = null;
		if ( null === $settings ) {
			$settings = self::normalize( apply_filters( 'icxcnika_notices_settings', self::stored() ) );
		}
		return $settings;
	}

	public static function normalize( $raw ): array {
		$raw   = is_array( $raw ) ? $raw : array();
		$clean = array();
		foreach ( self::defaults() as $key => $fallback ) {
			if ( is_array( $fallback ) ) {
				$value         = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
				$clean[ $key ] = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $value ) ) ) );
				continue;
			}
			$clean[ $key ] = array_key_exists( $key, $raw ) ? (bool) $raw[ $key ] : $fallback;
		}
		return $clean;
	}

	public static function activate(): void {
		if ( false === get_option( OPTION, false ) ) {
			add_option( OPTION, self::defaults() );
		}
		Registry::schedule();
		Registry::send( 'activate' );
	}

	public static function deactivate(): void {
		Sources::unregister();
		Registry::unschedule();
		Registry::send( 'deactivate' );
	}
}
