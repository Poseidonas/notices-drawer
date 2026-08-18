<?php
declare(strict_types=1);

namespace ICXCNIKA\NoticesDrawer;

final class Sources {

	private const CAP = 100;

	private static bool $blocked = false;

	public static function unregister(): void {
		self::$blocked = true;
	}

	public static function identify( $callback ): array {
		$file = self::file_of( $callback );

		if ( '' === $file ) {
			return array(
				'id'    => 'unknown',
				'label' => __( 'Unknown', 'notices-drawer' ),
			);
		}

		$file = wp_normalize_path( $file );

		$plugin = self::match( $file, wp_normalize_path( WP_PLUGIN_DIR ) );
		if ( null !== $plugin ) {
			return self::plugin_source( $plugin );
		}

		if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
			$mu = self::match( $file, wp_normalize_path( WPMU_PLUGIN_DIR ) );
			if ( null !== $mu ) {
				return array(
					'id'    => 'mu:' . $mu,
					'label' => $mu,
				);
			}
		}

		$theme = self::match( $file, wp_normalize_path( get_theme_root() ) );
		if ( null !== $theme ) {
			$stylesheet = strtok( $theme, '/' );
			$object     = wp_get_theme( (string) $stylesheet );
			return array(
				'id'    => 'theme:' . $stylesheet,
				'label' => $object->exists() ? (string) $object->get( 'Name' ) : (string) $stylesheet,
			);
		}

		if ( str_starts_with( $file, wp_normalize_path( ABSPATH ) ) ) {
			return array(
				'id'    => 'core',
				'label' => __( 'WordPress', 'notices-drawer' ),
			);
		}

		return array(
			'id'    => 'unknown',
			'label' => __( 'Unknown', 'notices-drawer' ),
		);
	}

	private static function plugin_source( string $relative ): array {
		$folder  = strtok( $relative, '/' );
		$plugins = self::installed();

		foreach ( $plugins as $file => $data ) {
			if ( $file === $relative || dirname( $file ) === $folder ) {
				return array(
					'id'    => 'plugin:' . $file,
					'label' => (string) $data['Name'],
				);
			}
		}

		return array(
			'id'    => 'plugin:' . $relative,
			'label' => (string) $folder,
		);
	}

	private static function installed(): array {
		static $plugins = null;
		if ( null === $plugins ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugins = get_plugins();
		}
		return $plugins;
	}

	private static function match( string $file, string $directory ): ?string {
		$directory = trailingslashit( $directory );
		if ( '' === $directory || ! str_starts_with( $file, $directory ) ) {
			return null;
		}
		return substr( $file, strlen( $directory ) );
	}

	private static function file_of( $callback ): string {
		try {
			if ( is_string( $callback ) && str_contains( $callback, '::' ) ) {
				$parts      = explode( '::', $callback, 2 );
				$reflection = new \ReflectionMethod( $parts[0], $parts[1] );
			} elseif ( is_array( $callback ) && 2 === count( $callback ) ) {
				$reflection = new \ReflectionMethod( $callback[0], (string) $callback[1] );
			} elseif ( is_object( $callback ) && ! $callback instanceof \Closure ) {
				$reflection = new \ReflectionMethod( $callback, '__invoke' );
			} else {
				$reflection = new \ReflectionFunction( $callback );
			}
		} catch ( \Throwable $error ) {
			return '';
		}

		$file = $reflection->getFileName();
		return is_string( $file ) ? $file : '';
	}

	public static function remember( array $source ): void {
		if ( self::$blocked || defined( 'WP_UNINSTALL_PLUGIN' ) || 'unknown' === $source['id'] ) {
			return;
		}

		$known = self::all();
		if ( isset( $known[ $source['id'] ] ) && $known[ $source['id'] ] === $source['label'] ) {
			return;
		}
		if ( count( $known ) >= self::CAP && ! isset( $known[ $source['id'] ] ) ) {
			return;
		}

		$known[ $source['id'] ] = $source['label'];
		update_option( SOURCES, $known, false );
	}

	public static function all(): array {
		$known = get_option( SOURCES, array() );
		return is_array( $known ) ? $known : array();
	}
}
