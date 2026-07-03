<?php
/**
 * Cart Integration Class.
 *
 * Handles WooCommerce cart fragment refresh, Elementor Menu Cart,
 * and mini-cart updates.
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
 * Class Cart
 *
 * @since 1.0.0
 */
final class Cart {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Cart|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Cart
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
     * Check if Elementor Pro is active and provides menu cart widget.
     *
     * @since 1.1.2
     * @return bool
     */
    private function is_elementor_pro_active() {
        return did_action( 'elementor_pro/init' ) || class_exists( 'ElementorPro\\Plugin' );
    }

    /**
     * Initialize cart integration.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        $settings = Plugin::instance()->get_settings();

        // Cart fragments for AJAX add-to-cart.
        if ( 'yes' === ( $settings['enable_cart_fragments'] ?? 'yes' ) ) {
            add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'cart_fragments' ) );
        }

        // Refresh Elementor Menu Cart widget — only when Elementor Pro is active.
        if ( 'yes' === ( $settings['enable_menu_cart_refresh'] ?? 'yes' ) && $this->is_elementor_pro_active() ) {
            add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'elementor_menu_cart_fragment' ) );
        }

        // Add custom CSS class to body when popup is active.
        add_action( 'wp_footer', array( $this, 'cart_count_element' ) );
    }

    /**
     * Add custom cart fragments.
     *
     * Only adds fragments for plugin‑owned selectors (prefixed with
     * `.wcppp-`) and the standard WooCommerce mini‑cart wrapper.
     * Generic selectors like `.cart-count` are deliberately avoided
     * so that other plugins' / themes' fragments are not overwritten.
     *
     * @since 1.0.0
     * @param array $fragments Existing fragments.
     * @return array
     */
    public function cart_fragments( $fragments ) {
        $cart_count = WC()->cart->get_cart_contents_count();

        // Only plugin-owned selectors — avoid generic `.cart-count` etc.
        $fragments['.wcppp-cart-count'] = '<span class="wcppp-cart-count">' . esc_html( $cart_count ) . '</span>';
        $fragments['.wcppp-cart-total'] = '<span class="wcppp-cart-total">' . WC()->cart->get_cart_total() . '</span>';

        // Standard WooCommerce mini‑cart (used by many themes/plugins, safe to include).
        ob_start();
        woocommerce_mini_cart();
        $fragments['.widget_shopping_cart_content'] = '<div class="widget_shopping_cart_content">' . ob_get_clean() . '</div>';

        /**
         * Filter custom cart fragments.
         *
         * @since 1.0.0
         * @param array $fragments Cart fragments.
         */
        return apply_filters( 'wcppp_custom_cart_fragments', $fragments );
    }

    /**
     * Refresh Elementor Pro Menu Cart widget.
     *
     * Uses Elementor's native cart refresh mechanism rather than
     * hardcoding replacement HTML. Only the data-counter attribute
     * on the toggle button is updated; Elementor Pro's own fragment
     * handler manages the rest.
     *
     * @since 1.0.0
     * @param array $fragments Existing fragments.
     * @return array
     */
    public function elementor_menu_cart_fragment( $fragments ) {
        // Only proceed if Elementor Pro is truly active.
        if ( ! $this->is_elementor_pro_active() ) {
            return $fragments;
        }

        $cart_count = WC()->cart->get_cart_contents_count();

        // Update the data-counter attribute on the toggle button.
        // We target the existing element and only change its data-counter,
        // leaving all other attributes (including Elementor's own data-*
        // attributes) intact. The JS on the frontend will handle applying
        // just the attribute change, not a full HTML replacement.
        $fragments['wcppp_data_counter'] = array(
            'selector' => '.elementor-menu-cart__toggle .elementor-button-icon[data-counter]',
            'type'     => 'attribute',
            'name'     => 'data-counter',
            'value'    => $cart_count,
        );

        // Update subtotal text content only.
        $fragments['wcppp_data_subtotal'] = array(
            'selector' => '.elementor-menu-cart__subtotal',
            'type'     => 'text',
            'value'    => wp_strip_all_tags( WC()->cart->get_cart_subtotal() ),
        );

        return $fragments;
    }

    /**
     * Render hidden cart count elements for fragment targeting.
     *
     * @since 1.0.0
     * @return void
     */
    public function cart_count_element() {
        // Hidden span used for AJAX fragment update targeting.
        echo '<span class="wcppp-cart-count" style="display:none !important; visibility:hidden !important;">'
            . esc_html( WC()->cart->get_cart_contents_count() )
            . '</span>';
        echo '<span class="wcppp-cart-total" style="display:none !important; visibility:hidden !important;">'
            . wp_kses_post( WC()->cart->get_cart_total() )
            . '</span>';
    }
}
