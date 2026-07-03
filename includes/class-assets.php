<?php
/**
 * Assets Class.
 *
 * Handles enqueuing CSS, JS, and inline scripts.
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
 * Class Assets
 *
 * @since 1.0.0
 */
final class Assets {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Assets|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Assets
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    private function __construct() {}

    /**
     * Initialize assets.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
        add_action( 'wp_head', array( $this, 'print_custom_css' ) );
    }

    /**
     * Enqueue frontend assets.
     *
     * @since 1.0.0
     * @return void
     */
    public function enqueue_frontend() {
        $settings = Plugin::instance()->get_settings();

        // CSS.
        wp_enqueue_style(
            'wcppp-popup',
            \WCPPP_PLUGIN_URL . 'assets/css/popup.css',
            array(),
            \WCPPP_VERSION
        );

        // JS.
        wp_enqueue_script(
            'wcppp-popup',
            \WCPPP_PLUGIN_URL . 'assets/js/popup.js',
            array(), // No jQuery dependency.
            \WCPPP_VERSION,
            true
        );

        // Localize script.
        wp_localize_script(
            'wcppp-popup',
            'wcppp_params',
            array(
                'ajax_url'            => admin_url( 'admin-ajax.php' ),
                'nonce'               => wp_create_nonce( 'wcppp_ajax_nonce' ),
                'cart_url'            => wc_get_cart_url(),
                'checkout_url'        => wc_get_checkout_url(),
                'is_cart'             => is_cart(),
                'is_checkout'         => is_checkout(),
                'i18n'                => array(
                    'add_to_cart'     => esc_html__( 'Add to Cart', 'wc-product-popup-pro' ),
                    'adding'           => esc_html__( 'Adding...', 'wc-product-popup-pro' ),
                    'added'            => esc_html__( 'Added!', 'wc-product-popup-pro' ),
                    'view_cart'        => esc_html__( 'View Cart', 'wc-product-popup-pro' ),
                    'checkout'         => esc_html__( 'Checkout', 'wc-product-popup-pro' ),
                    'select_options'   => esc_html__( 'Please select product options.', 'wc-product-popup-pro' ),
                    'loading'          => esc_html__( 'Loading...', 'wc-product-popup-pro' ),
                    'error'            => esc_html__( 'Something went wrong. Please try again.', 'wc-product-popup-pro' ),
                    'out_of_stock'     => esc_html__( 'Out of stock', 'wc-product-popup-pro' ),
                    'close'            => esc_html__( 'Close', 'wc-product-popup-pro' ),
                ),
                'settings'            => array(
                    'animation'            => esc_attr( $settings['animation'] ?? 'fade' ),
                    'close_on_overlay'     => esc_attr( $settings['close_on_overlay'] ?? 'yes' ),
                    'close_on_esc'         => esc_attr( $settings['close_on_esc'] ?? 'yes' ),
                    'redirect_after_cart'  => esc_attr( $settings['redirect_after_cart'] ?? 'no' ),
                    'enable_menu_cart_refresh' => esc_attr( $settings['enable_menu_cart_refresh'] ?? 'yes' ),
                    'enable_cart_fragments'    => esc_attr( $settings['enable_cart_fragments'] ?? 'yes' ),
                ),
            )
        );

        // WooCommerce styles (in case theme doesn't include them).
        if ( wp_style_is( 'woocommerce-general', 'registered' ) ) {
            wp_enqueue_style( 'woocommerce-general' );
        }
    }

    /**
     * Enqueue admin assets.
     *
     * @since 1.0.0
     * @param string $hook Current admin page.
     * @return void
     */
    public function enqueue_admin( $hook ) {
        // Only on plugin settings page.
        if ( 'woocommerce_page_wcppp-settings' !== $hook && 'toplevel_page_wcppp-settings' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'wcppp-admin',
            \WCPPP_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            \WCPPP_VERSION
        );

        wp_enqueue_script(
            'wcppp-admin',
            \WCPPP_PLUGIN_URL . 'assets/js/admin.js',
            array(),
            \WCPPP_VERSION,
            true
        );

        // Color picker.
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        wp_localize_script(
            'wcppp-admin',
            'wcppp_admin_params',
            array(
                'nonce' => wp_create_nonce( 'wcppp_admin_nonce' ),
            )
        );
    }

    /**
     * Print custom CSS from settings in wp_head.
     *
     * @since 1.0.0
     * @return void
     */
    public function print_custom_css() {
        $settings  = Plugin::instance()->get_settings();
        $custom_css = $settings['custom_css'] ?? '';

        if ( ! empty( $custom_css ) ) {
            echo '<style id="wcppp-custom-css">' . wp_strip_all_tags( $custom_css ) . '</style>' . "\n";
        }
    }
}
