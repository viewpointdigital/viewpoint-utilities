<?php
/**
 * Settings.
 *
 * @package Viewpoint\Utilities;
 */

namespace Viewpoint\Utilities;

/**
 * Custom Settings
 */
class Settings {
	/**
	 * Initialize settings.
	 *
	 * @param string      $slug        Settings page slug.
	 * @param string      $name        Settings page title. Name field group with same name to auto load and save.
	 * @param string|null $acfJsonPath Path to acf-json save and load point.
	 * @param string      $parentSlug  Slug of parent dashboard page.
	 * @param string|null $capability  Slug of capability required to access settings page.
	 */
	public function __construct(
		public string $slug,
		public string $name,
		public string|null $acfJsonPath = null,
		public string $parentSlug = 'options-general.php',
		public string|null $capability = null,
	) {
		if ( null === $acfJsonPath ) {
			$basename          = basename( __FILE__ );
			$pluginBasename    = plugin_basename( __FILE__ );
			$pluginDirectories = explode( '/', $pluginBasename );
			$pluginDir         = plugin_dir_path( __FILE__ );
			$this->acfJsonPath = str_replace( str_replace( $basename, '', $pluginBasename ), $pluginDirectories[0], $pluginDir ) . '/acf-json';
		}

		if ( $this->acfJsonPath ) {
			add_filter( 'acf/settings/load_json', [ $this, 'loadAcfJson' ] );
			add_filter( 'acf/json/save_paths', [ $this, 'saveAcfJson' ], 10, 2 );
		}
		add_action( 'acf/init', [ $this, 'initSettingsPage' ] );
	}

	/**
	 * Add plugin directory to ACF Local JSON load path. See https://www.advancedcustomfields.com/resources/local-json/
	 *
	 * @param array $paths Local JSON load paths.
	 * @return array
	 */
	public function loadAcfJson( $paths ) {
		$paths[] = $this->acfJsonPath;
		return $paths;
	}

	/**
	 * Add plugin directory to ACF Local JSON save path. See https://www.advancedcustomfields.com/resources/local-json/
	 *
	 * @param array $paths Local JSON load paths.
	 * @param array $fieldGroupSettings Field group settings.
	 * @return array
	 */
	public function saveAcfJson( $paths, $fieldGroupSettings ) {
		if ( isset( $fieldGroupSettings['title'] ) && $fieldGroupSettings['title'] === $this->name ) {
			$paths = [ $this->acfJsonPath ];
		}
		return $paths;
	}

	/**
	 * Initialize ACF settings page.
	 */
	public function initSettingsPage() {
		if ( function_exists( 'acf_add_options_page' ) ) {
			acf_add_options_page(
				[
					'page_title'  => $this->name,
					'menu_title'  => $this->name,
					'menu_slug'   => $this->slug,
					'parent_slug' => $this->parentSlug,
					'capability'  => $this->capability,
				]
			);
		}
	}

	/**
	 * Add metabox to settings page.
	 *
	 * @param string   $slug   Metabox slug.
	 * @param string   $title  Metabox title.
	 * @param callable $render Render metabox content.
	 * @return void
	 */
	public function addMetabox( string $slug, string $title, callable $render ) {
		// Add sync metabox to settings page.
		add_action(
			'acf/input/admin_head',
			function () use ( $slug, $title, $render ) {
				$current_screen = get_current_screen();
				if ( $current_screen && 'settings_page_' . $this->slug === $current_screen->id ) {
					add_meta_box( $slug, $title, $render, 'acf_options_page', 'normal' );
				}
			},
			9999
		);
	}

	/**
	 * Render an admin notice.
	 *
	 * @param string                             $text Message to display. Wrap in `<p>` tag for nice formatting.
	 * @param string{success|warning|error|info} $type Type of notice.
	 * @return void
	 */
	public function renderNotice( $text, $type = 'success' ) {
		ob_start();
		?>
		<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
			<?php echo wp_kses_post( $text ); ?>
		</div>
		<?php
		$html = ob_get_clean();

		add_action(
			'admin_notices',
			function () use ( $html ) {
				echo wp_kses_post( $html );
			},
		);
	}
}
