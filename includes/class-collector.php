<?php
declare(strict_types=1);

namespace ICXCNIKA\NoticesDrawer;

final class Collector {

	private array $queue = array();

	public function __construct( private array $settings ) {}

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'styles' ) );
		add_action( 'in_admin_header', array( $this, 'capture' ), PHP_INT_MAX );
	}

	public function styles(): void {
		wp_add_inline_style(
			'common',
			'details.icxcnika-notices > summary{padding:.6em 0;cursor:pointer}'
			. 'details.icxcnika-notices[open]{padding-bottom:.6em}'
			. 'details.icxcnika-notices > .icxcnika-notices-item{margin:0 0 .6em}'
			. 'details.icxcnika-notices > .icxcnika-notices-item:last-child{margin-bottom:0}'
			. '.icxcnika-notices-source{margin:.2em 0}'
		);
	}

	public function capture(): void {
		global $wp_filter;

		foreach ( $this->hooks() as $hook ) {
			if ( ! isset( $wp_filter[ $hook ] ) ) {
				continue;
			}
			$callbacks = $wp_filter[ $hook ]->callbacks;
			ksort( $callbacks, SORT_NUMERIC );
			foreach ( $callbacks as $registered ) {
				foreach ( $registered as $entry ) {
					if ( isset( $entry['function'] ) ) {
						$this->queue[] = $entry['function'];
					}
				}
			}
			remove_all_actions( $hook );
		}

		add_action( 'all_admin_notices', array( $this, 'render' ) );
	}

	private function hooks(): array {
		if ( is_network_admin() ) {
			return array( 'network_admin_notices', 'all_admin_notices' );
		}
		if ( is_user_admin() ) {
			return array( 'user_admin_notices', 'all_admin_notices' );
		}
		return array( 'admin_notices', 'all_admin_notices' );
	}

	public function render(): void {
		$inline = '';
		$drawer = array();

		foreach ( $this->queue as $callback ) {
			$html = $this->run( $callback );
			if ( '' === trim( $html ) ) {
				continue;
			}

			$source = Sources::identify( $callback );
			Sources::remember( $source );

			if ( in_array( $source['id'], $this->settings['never_show'], true ) ) {
				continue;
			}

			if ( $this->keep_inline( $source, $html ) ) {
				$inline .= $html;
				continue;
			}

			$drawer[] = array(
				'source' => $source,
				'html'   => $html,
			);
		}

		echo $inline; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup produced by the original notice callbacks, passed through unchanged.

		if ( array() !== $drawer ) {
			$this->render_drawer( $drawer );
		}
	}

	private function run( $callback ): string {
		ob_start();
		try {
			if ( is_callable( $callback ) ) {
				call_user_func( $callback );
			}
		} catch ( \Throwable $error ) {
			unset( $error );
		}
		return (string) ob_get_clean();
	}

	private function keep_inline( array $source, string $html ): bool {
		if ( in_array( $source['id'], $this->settings['always_show'], true ) ) {
			return true;
		}
		if ( $this->settings['keep_core'] && 'core' === $source['id'] ) {
			return true;
		}
		if ( $this->settings['keep_errors'] && self::is_error( $html ) ) {
			return true;
		}
		return false;
	}

	public static function is_error( string $html ): bool {
		return 1 === preg_match( '/class\s*=\s*["\'][^"\']*\b(notice-error|error)\b/i', $html );
	}

	private function render_drawer( array $drawer ): void {
		$labels = array();
		foreach ( $drawer as $item ) {
			$labels[ $item['source']['id'] ] = $item['source']['label'];
		}
		$labels = array_values( $labels );
		$count  = count( $drawer );

		$summary = sprintf(
			/* translators: 1: number of notices, 2: comma separated list of plugin names. */
			_n( '%1$d notice from %2$s', '%1$d notices from %2$s', $count, 'notices-drawer' ),
			$count,
			implode( ', ', $labels )
		);

		printf(
			'<details class="notice notice-info icxcnika-notices"%s><summary>%s</summary>',
			$this->settings['open_by_default'] ? ' open' : '',
			esc_html( $summary )
		);

		foreach ( $drawer as $item ) {
			echo '<div class="icxcnika-notices-item">';
			if ( $this->settings['show_source'] ) {
				echo '<p class="description icxcnika-notices-source">' . esc_html( $item['source']['label'] ) . '</p>';
			}
			echo $item['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup produced by the original notice callbacks, passed through unchanged.
			echo '</div>';
		}

		echo '</details>';
	}
}
