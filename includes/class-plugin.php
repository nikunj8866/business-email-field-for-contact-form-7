<?php
/**
 * Plugin bootstrap.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks dependencies, loads classes on demand and registers hooks.
 *
 * On ordinary requests this class only registers hooks. Validation classes and
 * the blocked-domain list load only when a business email value is validated.
 * The shared code in includes/core/ is a copy of business-email-core.
 */
final class Plugin {

	/**
	 * Page about Business Email Pro, linked from the Plugins screen.
	 */
	const PRO_URL = 'https://nikunj8866.github.io/business-email/';

	/**
	 * Starts the plugin.
	 *
	 * @return void
	 */
	public static function init() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );

		add_action( 'plugins_loaded', array( __CLASS__, 'register' ) );
	}

	/**
	 * Loads a plugin class file when the class is first used.
	 *
	 * `Form_Tag` loads includes/class-form-tag.php and `Core\Email_Checker`
	 * loads includes/core/class-email-checker.php.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class = array_pop( $parts );

		$is_core = ( array( 'Core' ) === $parts );

		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $class ) || ( array() !== $parts && ! $is_core ) ) {
			return;
		}

		$dir  = $is_core ? '/core/' : '/';
		$file = __DIR__ . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Registers the CF7 integration when a compatible CF7 version is active.
	 *
	 * Runs on `plugins_loaded`, after Contact Form 7 has defined its constants.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'plugin_action_links_' . plugin_basename( BEFCF7_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );

		if ( ! self::is_cf7_compatible() ) {
			add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
			return;
		}

		add_action( 'wpcf7_init', array( Form_Tag::class, 'register' ) );
		add_action( 'wpcf7_admin_init', array( Form_Tag::class, 'register_tag_generator' ), 20 );

		add_filter( 'wpcf7_messages', array( Message_Manager::class, 'register_cf7_messages' ) );

		add_action( 'wpcf7_swv_create_schema', array( Schema::class, 'add_rules' ), 10, 2 );

		add_filter( 'wpcf7_validate_business_email', array( Validation::class, 'validate' ), 10, 2 );
		add_filter( 'wpcf7_validate_business_email*', array( Validation::class, 'validate' ), 10, 2 );
	}

	/**
	 * Adds a "Go Pro" link to the plugin's row on the Plugins screen, unless
	 * Business Email Pro is already installed.
	 *
	 * @param mixed $links Action links.
	 * @return mixed
	 */
	public static function action_links( $links ) {
		if ( ! is_array( $links ) || defined( 'BEPRO_VERSION' ) ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( self::PRO_URL ),
			esc_html__( 'Go Pro', 'business-email-field-for-contact-form-7' ),
			/* translators: Accessibility text. */
			esc_html__( '(opens in a new tab)', 'business-email-field-for-contact-form-7' )
		);

		return $links;
	}

	/**
	 * Whether a compatible version of Contact Form 7 is active.
	 *
	 * @return bool
	 */
	public static function is_cf7_compatible() {
		return defined( 'WPCF7_VERSION' )
			&& version_compare( WPCF7_VERSION, BEFCF7_MIN_CF7_VERSION, '>=' );
	}

	/**
	 * Shows an admin notice when Contact Form 7 is missing or too old.
	 *
	 * @return void
	 */
	public static function dependency_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( defined( 'WPCF7_VERSION' ) ) {
			$message = sprintf(
				/* translators: 1: Required Contact Form 7 version. 2: Installed Contact Form 7 version. */
				__( 'Business Email Field for Contact Form 7 requires Contact Form 7 version %1$s or later. You have version %2$s.', 'business-email-field-for-contact-form-7' ),
				BEFCF7_MIN_CF7_VERSION,
				WPCF7_VERSION
			);
		} else {
			$message = __( 'Business Email Field for Contact Form 7 requires the Contact Form 7 plugin to be installed and active.', 'business-email-field-for-contact-form-7' );
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}
}
