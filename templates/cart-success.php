<?php
/**
 * Cart Success Template.
 *
 * Shown inside the popup after a product is successfully added to cart.
 *
 * This template can be overridden by copying it to:
 * yourtheme/wc-product-popup-pro/cart-success.php
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 * @var \WC_Product $product    The product just added.
 * @var int         $quantity   Quantity added.
 * @var int         $cart_count Current cart count.
 * @var string      $cart_total Cart total HTML.
 */

defined( 'ABSPATH' ) || exit;

$settings        = \WCPPP\Plugin::instance()->get_settings();
$show_view_cart  = $settings['show_view_cart'] ?? 'yes';
$show_checkout   = $settings['show_checkout'] ?? 'yes';
?>

<div class="wcppp-cart-success">
    <div class="wcppp-cart-success-icon">
        <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
            <polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
    </div>

    <h4 class="wcppp-cart-success-title">
        <?php esc_html_e( 'Added to Cart!', 'wc-product-popup-pro' ); ?>
    </h4>

    <p class="wcppp-cart-success-info">
        <?php
        printf(
            /* translators: 1: product name, 2: quantity */
            esc_html__( '%1$s (%2$d) has been added to your cart.', 'wc-product-popup-pro' ),
            esc_html( $product->get_name() ),
            absint( $quantity )
        );
        ?>
    </p>

    <p class="wcppp-cart-success-summary">
        <?php
        printf(
            /* translators: 1: cart item count, 2: cart total */
            esc_html__( 'Cart Total: %1$d item(s) &mdash; %2$s', 'wc-product-popup-pro' ),
            absint( $cart_count ),
            wp_kses_post( $cart_total )
        );
        ?>
    </p>

    <div class="wcppp-cart-success-actions">
        <?php if ( 'yes' === $show_view_cart ) : ?>
            <a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="wcppp-btn wcppp-btn-view-cart">
                <?php esc_html_e( 'View Cart', 'wc-product-popup-pro' ); ?>
            </a>
        <?php endif; ?>

        <?php if ( 'yes' === $show_checkout ) : ?>
            <a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="wcppp-btn wcppp-btn-checkout">
                <?php esc_html_e( 'Checkout', 'wc-product-popup-pro' ); ?>
            </a>
        <?php endif; ?>

        <button type="button" class="wcppp-btn wcppp-btn-continue">
            <?php esc_html_e( 'Continue Shopping', 'wc-product-popup-pro' ); ?>
        </button>
    </div>
</div>
