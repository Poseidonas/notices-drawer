<?php
declare(strict_types=1);

namespace ICXCNIKA\NoticesDrawer;

final class Settings {

	private const GROUP = 'icxcnika_notices';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FILE ), array( $this, 'action_links' ) );
	}

	public function add_menu(): void {
		add_options_page(
			__( 'Notices Drawer', 'notices-drawer' ),
			__( 'Notices', 'notices-drawer' ),
			'manage_options',
			SLUG,
			array( $this, 'render' )
		);
	}

	public function action_links( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'notices-drawer' ) . '</a>' );
		return $links;
	}

	public function register_settings(): void {
		register_setting(
			self::GROUP,
			OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => Plugin::defaults(),
			)
		);
		foreach ( $this->sections() as $section => $title ) {
			add_settings_section( 'icxcnika_notices_' . $section, $title, null, SLUG );
		}
		foreach ( $this->fields() as $key => $field ) {
			add_settings_field(
				$key,
				$field['label'],
				array( $this, 'render_field' ),
				SLUG,
				'icxcnika_notices_' . $field['section'],
				array(
					'key'       => $key,
					'field'     => $field,
					'label_for' => OPTION . '-' . $key,
				)
			);
		}
	}

	public function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = array();
		foreach ( Plugin::defaults() as $key => $fallback ) {
			if ( is_array( $fallback ) ) {
				$clean[ $key ] = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();
				continue;
			}
			$clean[ $key ] = ! empty( $input[ $key ] );
		}
		return Plugin::normalize( $clean );
	}

	public function render_field( array $args ): void {
		$key    = $args['key'];
		$field  = $args['field'];
		$stored = Plugin::stored();
		$id     = OPTION . '-' . $key;
		$name   = OPTION . '[' . $key . ']';
		$value  = $stored[ $key ];

		if ( 'sources' === $field['type'] ) {
			$this->render_sources( $name, is_array( $value ) ? $value : array() );
		} else {
			printf(
				'<input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s />',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( ! empty( $value ), true, false )
			);
		}

		echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
	}

	private function render_sources( string $name, array $selected ): void {
		$sources = Sources::all();
		unset( $sources['core'] );

		if ( array() === $sources ) {
			echo '<p class="description">' . esc_html__( 'No source has printed a notice yet. Browse the dashboard once and come back.', 'notices-drawer' ) . '</p>';
			return;
		}

		asort( $sources );
		echo '<fieldset>';
		foreach ( $sources as $source_id => $label ) {
			printf(
				'<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label><br />',
				esc_attr( $name ),
				esc_attr( (string) $source_id ),
				checked( in_array( (string) $source_id, $selected, true ), true, false ),
				esc_html( (string) $label )
			);
		}
		echo '</fieldset>';
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		echo '<p>' . esc_html__( 'Admin notices are gathered into one collapsible drawer at the top of every screen, with the name of the plugin that printed each of them. Nothing changes until collecting is switched on.', 'notices-drawer' ) . '</p>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::GROUP );
		do_settings_sections( SLUG );
		submit_button();
		echo '</form>';
		$this->render_footer();
		echo '</div>';
	}

	private function render_footer(): void {
		$parts   = array();
		$parts[] = esc_html( sprintf( __( 'Version %s', 'notices-drawer' ), Plugin::version() ) );

		if ( Registry::active() ) {
			$parts[] = esc_html( sprintf( __( 'Registered site: %s', 'notices-drawer' ), home_url() ) );
			$parts[] = esc_html__( 'This plugin reports its installation URL to the author for support and update purposes.', 'notices-drawer' );
		} else {
			$parts[] = esc_html( sprintf( __( 'Installed on: %s', 'notices-drawer' ), home_url() ) );
		}

		$parts[] = '<a href="' . esc_url( 'https://github.com/' . REPO . '#readme' ) . '">' . esc_html__( 'Documentation', 'notices-drawer' ) . '</a>';

		echo '<hr /><p class="description">' . wp_kses( implode( ' &middot; ', $parts ), array( 'a' => array( 'href' => array() ) ) ) . '</p>';
	}

	private function sections(): array {
		return array(
			'general'    => __( 'Collecting', 'notices-drawer' ),
			'keep'       => __( 'Always visible', 'notices-drawer' ),
			'hide'       => __( 'Never shown', 'notices-drawer' ),
			'appearance' => __( 'Drawer', 'notices-drawer' ),
		);
	}

	private function fields(): array {
		return array(
			'enabled'         => array(
				'section'     => 'general',
				'type'        => 'checkbox',
				'label'       => __( 'Collect notices into a drawer', 'notices-drawer' ),
				'description' => __( 'While this is off the plugin changes nothing at all, and notices appear exactly as WordPress prints them.', 'notices-drawer' ),
			),
			'keep_errors'     => array(
				'section'     => 'keep',
				'type'        => 'checkbox',
				'label'       => __( 'Keep error notices in place', 'notices-drawer' ),
				'description' => __( 'Notices marked as errors stay at the top of the screen instead of going into the drawer.', 'notices-drawer' ),
			),
			'keep_core'       => array(
				'section'     => 'keep',
				'type'        => 'checkbox',
				'label'       => __( 'Keep notices from WordPress in place', 'notices-drawer' ),
				'description' => __( 'Update reminders, Site Health and anything else printed by WordPress itself stay at the top of the screen.', 'notices-drawer' ),
			),
			'always_show'     => array(
				'section'     => 'keep',
				'type'        => 'sources',
				'label'       => __( 'Sources to keep in place', 'notices-drawer' ),
				'description' => __( 'The list fills up with every plugin, theme or must-use plugin that has printed a notice on this site.', 'notices-drawer' ),
			),
			'never_show'      => array(
				'section'     => 'hide',
				'type'        => 'sources',
				'label'       => __( 'Sources to hide completely', 'notices-drawer' ),
				'description' => __( 'Notices from these sources are removed and do not appear in the drawer either. This hides every notice they print, including ones that matter, so use it only for sources you are sure about.', 'notices-drawer' ),
			),
			'show_source'     => array(
				'section'     => 'appearance',
				'type'        => 'checkbox',
				'label'       => __( 'Name the source of each notice', 'notices-drawer' ),
				'description' => __( 'Prints the plugin or theme name above each notice inside the drawer.', 'notices-drawer' ),
			),
			'open_by_default' => array(
				'section'     => 'appearance',
				'type'        => 'checkbox',
				'label'       => __( 'Open the drawer by default', 'notices-drawer' ),
				'description' => __( 'The drawer starts expanded on every screen instead of collapsed.', 'notices-drawer' ),
			),
		);
	}
}
