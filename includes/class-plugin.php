<?php
/**
 * Main Plugin Class.
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 */

namespace WCPPP;

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Plugin
 *
 * Main plugin controller. Initializes all sub-components.
 *
 * @since 1.0.0
 */
final class Plugin {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * Plugin settings array.
     *
     * @since 1.0.0
     * @var array
     */
    private $settings = array();

    /**
     * Get the singleton instance.
     *
     * @since 1.0.0
     * @return Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor for singleton.
     *
     * @since 1.0.0
     */
    private function __construct() {}

    /**
     * Prevent cloning.
     *
     * @since 1.0.0
     */
    private function __clone() {}

    /**
     * Prevent unserialization.
     *
     * @since 1.0.0
     */
    public function __wakeup() {
        throw new \Exception( __( 'Cannot unserialize singleton', 'wc-product-popup-pro' ) );
    }

    /**
     * Initialize the plugin.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        $this->settings = get_option( 'wcppp_settings', array() );

        // Load textdomain.
        add_action( 'init', array( $this, 'load_textdomain' ) );

        // Initialize sub-components.
        Assets::instance()->init();
        Shortcodes::instance()->init();
        Ajax::instance()->init();
        Cart::instance()->init();
        Popup::instance()->init();
        Admin::instance()->init();
        Settings::instance()->init();

        /**
         * Fires after all plugin components are initialized.
         *
         * @since 1.0.0
         * @param Plugin $this Plugin instance.
         */
        do_action( 'wcppp_initialized', $this );
    }

    /**
     * Load plugin textdomain.
     *
     * @since 1.0.0
     * @return void
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'wc-product-popup-pro',
            false,
            dirname( \WCPPP_PLUGIN_BASENAME ) . '/languages'
        );
    }

    /**
     * Get a plugin setting.
     *
     * @since 1.0.0
     * @param string $key     Setting key.
     * @param mixed  $default Default value.
     * @return mixed
     */
    public function get_setting( $key, $default = '' ) {
        return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
    }

    /**
     * Get all plugin settings.
     *
     * @since 1.0.0
     * @return array
     */
    public function get_settings() {
        return $this->settings;
    }
}
