<?php
/**
 * Shortcodes Class.
 *
 * Registers and handles the [wc_product_popup] shortcode.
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
 * Class Shortcodes
 *
 * @since 1.0.0
 */
final class Shortcodes {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Shortcodes|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Shortcodes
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
     * Initialize shortcodes.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        add_shortcode( 'wc_product_popup', array( $this, 'render_shortcode' ) );
    }

    /**
     * Render the [wc_product_popup] shortcode.
     *
     * @since 1.0.0
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_shortcode( $atts ) {
        $settings = Plugin::instance()->get_settings();

        $atts = shortcode_atts(
            array(
                'id'     => 0,
                'button' => $settings['button_text'] ?? __( 'Quick View', 'wc-product-popup-pro' ),
                'style'  => 'default',
                'class'  => '',
            ),
            $atts,
            'wc_product_popup'
        );

        $product_id = absint( $atts['id'] );

        // If no ID provided, try to get from the loop.
        if ( ! $product_id ) {
            global $product;
            if ( $product instanceof \WC_Product ) {
                $product_id = $product->get_id();
            }
        }

        if ( ! $product_id ) {
            return '';
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return '';
        }

        /**
         * Filter the shortcode button text.
         *
         * @since 1.0.0
         * @param string     $button_text Button text.
         * @param int        $product_id  Product ID.
         * @param \WC_Product $product    Product object.
         */
        $button_text = apply_filters(
            'wcppp_button_text',
            esc_html( $atts['button'] ),
            $product_id,
            $product
        );

        /**
         * Filter the shortcode CSS classes.
         *
         * @since 1.0.0
         * @param string     $css_classes CSS classes.
         * @param int        $product_id  Product ID.
         * @param \WC_Product $product    Product object.
         */
        $css_classes = apply_filters(
            'wcppp_button_classes',
            'wcppp-trigger wcppp-style-' . esc_attr( $atts['style'] ) . ' ' . esc_attr( $atts['class'] ),
            $product_id,
            $product
        );

        /**
         * Filter the shortcode HTML output.
         *
         * @since 1.0.0
         * @param string     $html       Generated HTML.
         * @param int        $product_id Product ID.
         * @param \WC_Product $product   Product object.
         * @param array      $atts       Shortcode attributes.
         */
        $html = sprintf(
            '<button
                class="%1$s"
                data-product-id="%2$d"
                data-nonce="%3$s"
                aria-label="%4$s"
                type="button"
            >%5$s</button>',
            esc_attr( $css_classes ),
            absint( $product_id ),
            esc_attr( wp_create_nonce( 'wcppp_ajax_nonce' ) ),
            esc_attr( $button_text ),
            $button_text
        );

        return apply_filters( 'wcppp_shortcode_html', $html, $product_id, $product, $atts );
    }
}
