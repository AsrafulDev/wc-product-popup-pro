<?php
/**
 * Upsells / Frequently Bought Together / Related Products Template.
 *
 * This template can be overridden by copying it to:
 * yourtheme/wc-product-popup-pro/upsells.php
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 * @var array       $products Array of WC_Product objects.
 * @var string      $title    Section title.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $products ) ) {
    return;
}

$settings     = \WCPPP\Plugin::instance()->get_settings();
$is_upsells   = ( __( 'You May Also Like', 'wc-product-popup-pro' ) === $title );
$is_fbt       = ( __( 'Frequently Bought Together', 'wc-product-popup-pro' ) === $title );
$section_id   = $is_fbt ? 'fbt' : ( $is_upsells ? 'upsells' : 'related' );
?>

<div class="wcppp-section wcppp-section-<?php echo esc_attr( $section_id ); ?>">
    <h3 class="wcppp-section-title"><?php echo esc_html( $title ); ?></h3>

    <div class="wcppp-products-grid wcppp-grid-<?php echo esc_attr( count( $products ) ); ?>">
        <?php foreach ( $products as $upsell_product ) : ?>
            <?php
            $upsell_id        = $upsell_product->get_id();
            $upsell_image_id  = $upsell_product->get_image_id();
            $upsell_price     = $upsell_product->get_price_html();
            $upsell_permalink = get_permalink( $upsell_id );
            ?>
            <div class="wcppp-product-card">
                <a href="<?php echo esc_url( $upsell_permalink ); ?>" class="wcppp-product-card-image" target="_blank" rel="noopener">
                    <?php
                    if ( $upsell_image_id ) {
                        echo wp_get_attachment_image(
                            $upsell_image_id,
                            'woocommerce_thumbnail',
                            false,
                            array(
                                'class'   => 'wcppp-card-img',
                                'loading' => 'lazy',
                                'alt'     => esc_attr( $upsell_product->get_name() ),
                            )
                        );
                    } else {
                        echo wc_placeholder_img( 'woocommerce_thumbnail', array( 'class' => 'wcppp-card-img' ) );
                    }
                    ?>
                </a>

                <div class="wcppp-product-card-body">
                    <h4 class="wcppp-product-card-title">
                        <a href="<?php echo esc_url( $upsell_permalink ); ?>" target="_blank" rel="noopener">
                            <?php echo esc_html( $upsell_product->get_name() ); ?>
                        </a>
                    </h4>

                    <div class="wcppp-product-card-price">
                        <?php echo wp_kses_post( $upsell_price ); ?>
                    </div>

                    <?php if ( $upsell_product->is_purchasable() && $upsell_product->is_in_stock() ) : ?>
                        <button
                            type="button"
                            class="wcppp-card-add-to-cart"
                            data-product-id="<?php echo esc_attr( $upsell_id ); ?>"
                            data-nonce="<?php echo esc_attr( wp_create_nonce( 'wcppp_ajax_nonce' ) ); ?>"
                        >
                            <?php esc_html_e( 'Add to Cart', 'wc-product-popup-pro' ); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
