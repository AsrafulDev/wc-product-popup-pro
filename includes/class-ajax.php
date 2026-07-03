<?php
/**
 * AJAX Handlers Class.
 *
 * Processes all AJAX requests for the popup and cart operations.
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
 * Class Ajax
 *
 * @since 1.0.0
 */
final class Ajax {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Ajax|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Ajax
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
     * Initialize AJAX handlers.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        add_action( 'wp_ajax_wcppp_get_product', array( $this, 'get_product' ) );
        add_action( 'wp_ajax_nopriv_wcppp_get_product', array( $this, 'get_product' ) );

        add_action( 'wp_ajax_wcppp_add_to_cart', array( $this, 'add_to_cart' ) );
        add_action( 'wp_ajax_nopriv_wcppp_add_to_cart', array( $this, 'add_to_cart' ) );

        add_action( 'wp_ajax_wcppp_get_upsells', array( $this, 'get_upsells' ) );
        add_action( 'wp_ajax_nopriv_wcppp_get_upsells', array( $this, 'get_upsells' ) );

        add_action( 'wp_ajax_wcppp_get_fbt', array( $this, 'get_fbt' ) );
        add_action( 'wp_ajax_nopriv_wcppp_get_fbt', array( $this, 'get_fbt' ) );

        add_action( 'wp_ajax_wcppp_get_related', array( $this, 'get_related' ) );
        add_action( 'wp_ajax_nopriv_wcppp_get_related', array( $this, 'get_related' ) );
    }

    /**
     * Verify AJAX nonce.
     *
     * @since 1.0.0
     * @return void
     */
    private function verify_nonce() {
        if ( ! check_ajax_referer( 'wcppp_ajax_nonce', 'nonce', false ) ) {
            wp_send_json_error(
                array(
                    'message' => __( 'Security check failed. Please refresh the page and try again.', 'wc-product-popup-pro' ),
                ),
                403
            );
        }
    }

    /**
     * Get product data for popup.
     *
     * @since 1.0.0
     * @return void
     */
    public function get_product() {
        $this->verify_nonce();

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        if ( ! $product_id ) {
            wp_send_json_error(
                array( 'message' => __( 'Invalid product ID.', 'wc-product-popup-pro' ) ),
                400
            );
        }

        $product = wc_get_product( $product_id );

        if ( ! $product ) {
            wp_send_json_error(
                array( 'message' => __( 'Product not found.', 'wc-product-popup-pro' ) ),
                404
            );
        }

        // Get the popup HTML.
        ob_start();
        wcppp_get_template_part( 'product', array( 'product' => $product ) );
        $product_html = ob_get_clean();

        // Get upsells HTML if enabled.
        $upsells_html = '';
        $settings     = Plugin::instance()->get_settings();

        if ( 'yes' === ( $settings['enable_upsells'] ?? 'yes' ) ) {
            $upsell_ids = $product->get_upsell_ids();
            if ( ! empty( $upsell_ids ) ) {
                $upsell_products = array_filter(
                    array_map( 'wc_get_product', $upsell_ids ),
                    function ( $p ) {
                        return $p && $p->is_visible();
                    }
                );

                if ( ! empty( $upsell_products ) ) {
                    ob_start();
                    wcppp_get_template_part(
                        'upsells',
                        array(
                            'products' => $upsell_products,
                            'title'    => __( 'You May Also Like', 'wc-product-popup-pro' ),
                        )
                    );
                    $upsells_html = ob_get_clean();
                }
            }
        }

        // Get frequently bought together HTML.
        $fbt_html = '';
        if ( 'yes' === ( $settings['enable_fbt'] ?? 'yes' ) ) {
            $fbt_ids = $this->get_fbt_products( $product_id );
            if ( ! empty( $fbt_ids ) ) {
                $fbt_products = array_filter(
                    array_map( 'wc_get_product', $fbt_ids ),
                    function ( $p ) {
                        return $p && $p->is_visible();
                    }
                );

                if ( ! empty( $fbt_products ) ) {
                    ob_start();
                    wcppp_get_template_part(
                        'upsells',
                        array(
                            'products' => $fbt_products,
                            'title'    => __( 'Frequently Bought Together', 'wc-product-popup-pro' ),
                        )
                    );
                    $fbt_html = ob_get_clean();
                }
            }
        }

        // Get related products as fallback.
        $related_html = '';
        if ( 'yes' === ( $settings['enable_related'] ?? 'yes' )
            && empty( $upsells_html )
            && empty( $fbt_html )
        ) {
            $related_ids = wc_get_related_products( $product_id, absint( $settings['related_count'] ?? 4 ), $product->get_upsell_ids() );

            if ( ! empty( $related_ids ) ) {
                $related_products = array_filter(
                    array_map( 'wc_get_product', $related_ids ),
                    function ( $p ) {
                        return $p && $p->is_visible();
                    }
                );

                if ( ! empty( $related_products ) ) {
                    ob_start();
                    wcppp_get_template_part(
                        'upsells',
                        array(
                            'products' => $related_products,
                            'title'    => __( 'Related Products', 'wc-product-popup-pro' ),
                        )
                    );
                    $related_html = ob_get_clean();
                }
            }
        }

        /**
         * Filter the popup response data.
         *
         * @since 1.0.0
         * @param array $data Response data.
         * @param \WC_Product $product Product object.
         */
        $data = apply_filters(
            'wcppp_popup_response',
            array(
                'product_id'    => $product_id,
                'product_html'  => $product_html,
                'upsells_html'  => $upsells_html,
                'fbt_html'      => $fbt_html,
                'related_html'  => $related_html,
                'product_type'  => $product->get_type(),
                'is_purchasable' => $product->is_purchasable(),
                'is_in_stock'   => $product->is_in_stock(),
            ),
            $product
        );

        wp_send_json_success( $data );
    }

    /**
     * Add product to cart via AJAX.
     *
     * @since 1.0.0
     * @return void
     */
    public function add_to_cart() {
        $this->verify_nonce();

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $quantity   = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
        $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
        $variation    = isset( $_POST['variation'] ) ? (array) wc_clean( wp_unslash( $_POST['variation'] ) ) : array();

        if ( ! $product_id ) {
            wp_send_json_error(
                array( 'message' => __( 'Invalid product.', 'wc-product-popup-pro' ) ),
                400
            );
        }

        $product = wc_get_product( $product_id );

        if ( ! $product ) {
            wp_send_json_error(
                array( 'message' => __( 'Product not found.', 'wc-product-popup-pro' ) ),
                404
            );
        }

        // Validate variable product selections.
        if ( $product->is_type( 'variable' ) ) {
            if ( ! $variation_id ) {
                wp_send_json_error(
                    array( 'message' => __( 'Please select product options.', 'wc-product-popup-pro' ) ),
                    400
                );
            }

            $variation_obj = wc_get_product( $variation_id );
            if ( ! $variation_obj || ! $variation_obj->is_in_stock() ) {
                wp_send_json_error(
                    array( 'message' => __( 'Selected variation is not available.', 'wc-product-popup-pro' ) ),
                    400
                );
            }
        }

        $cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );

        if ( ! $cart_item_key ) {
            wp_send_json_error(
                array( 'message' => __( 'Could not add product to cart. Please try again.', 'wc-product-popup-pro' ) ),
                400
            );
        }

        /**
         * Fires after a product is added to cart via popup AJAX.
         *
         * @since 1.0.0
         * @param string $cart_item_key Cart item key.
         * @param int    $product_id    Product ID.
         * @param int    $quantity      Quantity.
         */
        do_action( 'wcppp_added_to_cart', $cart_item_key, $product_id, $quantity );

        // Get updated cart fragments.
        ob_start();
        woocommerce_mini_cart();
        $mini_cart = ob_get_clean();

        $cart_count = WC()->cart->get_cart_contents_count();
        $cart_total = WC()->cart->get_cart_total();

        /**
         * Filter the add-to-cart response.
         *
         * @since 1.0.0
         * @param array $data Response data.
         */
        $data = apply_filters(
            'wcppp_add_to_cart_response',
            array(
                'cart_item_key' => $cart_item_key,
                'cart_count'    => $cart_count,
                'cart_total'    => $cart_total,
                'product_name'  => $product->get_name(),
                'mini_cart'     => $mini_cart,
                'fragments'     => $this->get_cart_fragments(),
            )
        );

        wp_send_json_success( $data );
    }

    /**
     * Get upsell products HTML.
     *
     * @since 1.0.0
     * @return void
     */
    public function get_upsells() {
        $this->verify_nonce();

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array(), 404 );
        }

        $upsell_ids = $product->get_upsell_ids();
        $products   = array_filter(
            array_map( 'wc_get_product', $upsell_ids ),
            function ( $p ) {
                return $p && $p->is_visible();
            }
        );

        ob_start();
        wcppp_get_template_part(
            'upsells',
            array(
                'products' => $products,
                'title'    => __( 'You May Also Like', 'wc-product-popup-pro' ),
            )
        );
        $html = ob_get_clean();

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Get frequently bought together products HTML.
     *
     * @since 1.0.0
     * @return void
     */
    public function get_fbt() {
        $this->verify_nonce();

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        $fbt_ids   = $this->get_fbt_products( $product_id );
        $products  = array_filter(
            array_map( 'wc_get_product', $fbt_ids ),
            function ( $p ) {
                return $p && $p->is_visible();
            }
        );

        ob_start();
        wcppp_get_template_part(
            'upsells',
            array(
                'products' => $products,
                'title'    => __( 'Frequently Bought Together', 'wc-product-popup-pro' ),
            )
        );
        $html = ob_get_clean();

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Get related products HTML.
     *
     * @since 1.0.0
     * @return void
     */
    public function get_related() {
        $this->verify_nonce();

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $settings   = Plugin::instance()->get_settings();

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array(), 404 );
        }

        $related_ids = wc_get_related_products(
            $product_id,
            absint( $settings['related_count'] ?? 4 ),
            $product->get_upsell_ids()
        );

        $products = array_filter(
            array_map( 'wc_get_product', $related_ids ),
            function ( $p ) {
                return $p && $p->is_visible();
            }
        );

        ob_start();
        wcppp_get_template_part(
            'upsells',
            array(
                'products' => $products,
                'title'    => __( 'Related Products', 'wc-product-popup-pro' ),
            )
        );
        $html = ob_get_clean();

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Get frequently bought together product IDs.
     *
     * Uses a simple approach: finds products most commonly ordered together
     * with the current product using WooCommerce order data.
     *
     * @since 1.0.0
     * @param int $product_id Product ID.
     * @return array
     */
    private function get_fbt_products( $product_id ) {
        $settings = Plugin::instance()->get_settings();
        $limit    = absint( $settings['fbt_count'] ?? 4 );
        $fbt_ids  = array();

        // Query orders containing this product.
        $order_ids = wc_get_orders(
            array(
                'limit'        => 50,
                'status'       => array( 'wc-completed', 'wc-processing' ),
                'return'       => 'ids',
                'meta_key'     => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            )
        );

        $co_purchase_counts = array();

        foreach ( $order_ids as $order_id ) {
            $order = wc_get_order( $order_id );
            if ( ! $order ) {
                continue;
            }

            $items = $order->get_items();
            $has_product = false;
            $other_ids   = array();

            foreach ( $items as $item ) {
                $item_product_id = $item->get_product_id();
                if ( $item_product_id === $product_id ) {
                    $has_product = true;
                } else {
                    $other_ids[] = $item_product_id;
                }
            }

            if ( $has_product ) {
                foreach ( array_unique( $other_ids ) as $other_id ) {
                    if ( ! isset( $co_purchase_counts[ $other_id ] ) ) {
                        $co_purchase_counts[ $other_id ] = 0;
                    }
                    $co_purchase_counts[ $other_id ]++;
                }
            }
        }

        // Sort by count and limit.
        arsort( $co_purchase_counts );

        // Exclude current product and upsells.
        $product      = wc_get_product( $product_id );
        $upsell_ids   = $product ? $product->get_upsell_ids() : array();
        $exclude_ids  = array_merge( array( $product_id ), $upsell_ids );

        $fbt_ids = array_diff( array_keys( $co_purchase_counts ), $exclude_ids );
        $fbt_ids = array_slice( $fbt_ids, 0, $limit );

        /**
         * Filter the FBT product IDs.
         *
         * @since 1.0.0
         * @param array $fbt_ids    FBT product IDs.
         * @param int   $product_id Main product ID.
         */
        return apply_filters( 'wcppp_fbt_product_ids', $fbt_ids, $product_id );
    }

    /**
     * Get WooCommerce cart fragments for header/mini-cart refresh.
     *
     * Delegates to the standard woocommerce_add_to_cart_fragments
     * filter so that all registered fragment handlers (including
     * the plugin's own Cart class methods) contribute their markup.
     *
     * @since 1.0.0
     * @return array
     */
    private function get_cart_fragments() {
        if ( ! apply_filters( 'wcppp_enable_cart_fragments', true ) ) {
            return array();
        }

        // Start with an empty array and let all registered fragment
        // filters (including ours) build the complete fragment set.
        $fragments = apply_filters( 'woocommerce_add_to_cart_fragments', array() );

        /**
         * Filter cart fragments for popup AJAX responses.
         *
         * @since 1.0.0
         * @param array $fragments Cart fragments.
         */
        return apply_filters( 'wcppp_cart_fragments', $fragments );
    }
}
