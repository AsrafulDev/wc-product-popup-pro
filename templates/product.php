<?php
/**
 * Product Detail Template for Popup.
 *
 * This template can be overridden by copying it to:
 * yourtheme/wc-product-popup-pro/product.php
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 * @var \WC_Product $product Product object.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $product ) {
    return;
}

$settings        = \WCPPP\Plugin::instance()->get_settings();
$show_quantity   = $settings['enable_quantity'] ?? 'yes';
$add_to_cart_txt = $settings['add_to_cart_text'] ?? __( 'Add to Cart', 'wc-product-popup-pro' );
$gallery_ids     = wcppp_get_gallery_ids( $product );
$main_image_id   = $product->get_image_id();
$is_variable     = $product->is_type( 'variable' );
$is_in_stock     = $product->is_in_stock();
$product_id      = $product->get_id();

/**
 * Hook before the popup product content.
 *
 * @since 1.0.0
 */
do_action( 'wcppp_before_product', $product );
?>

<div class="wcppp-product" data-product-id="<?php echo esc_attr( $product_id ); ?>">

    <!-- Product Gallery -->
    <div class="wcppp-product-gallery">
        <div class="wcppp-main-image">
            <?php
            if ( $main_image_id ) {
                echo wp_get_attachment_image(
                    $main_image_id,
                    'woocommerce_single',
                    false,
                    array(
                        'class'   => 'wcppp-main-image-img',
                        'loading' => 'lazy',
                        'alt'     => esc_attr( $product->get_name() ),
                    )
                );
            } else {
                echo wc_placeholder_img( 'woocommerce_single', array( 'class' => 'wcppp-main-image-img' ) );
            }
            ?>

            <?php if ( ! $is_in_stock ) : ?>
                <span class="wcppp-badge wcppp-out-of-stock-badge">
                    <?php esc_html_e( 'Out of Stock', 'wc-product-popup-pro' ); ?>
                </span>
            <?php elseif ( $product->is_on_sale() ) : ?>
                <span class="wcppp-badge wcppp-sale-badge">
                    <?php
                    if ( $product->is_type( 'simple' ) ) {
                        $regular_price = $product->get_regular_price();
                        $sale_price    = $product->get_sale_price();
                        if ( $regular_price && $sale_price ) {
                            $percentage = round( 100 - ( $sale_price / $regular_price * 100 ) );
                            /* translators: %s: discount percentage */
                            echo esc_html( sprintf( __( '-%s%%', 'wc-product-popup-pro' ), $percentage ) );
                        }
                    } else {
                        esc_html_e( 'Sale', 'wc-product-popup-pro' );
                    }
                    ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ( ! empty( $gallery_ids ) ) : ?>
            <div class="wcppp-gallery-thumbnails">
                <?php
                // Show main image in thumbnails too.
                $all_images = array_merge( array( $main_image_id ), $gallery_ids );
                $all_images = array_unique( array_filter( $all_images ) );

                foreach ( $all_images as $image_id ) :
                    $thumb = wp_get_attachment_image_src( $image_id, 'woocommerce_gallery_thumbnail' );
                    $full  = wp_get_attachment_image_src( $image_id, 'woocommerce_single' );
                    if ( ! $thumb || ! $full ) {
                        continue;
                    }
                    ?>
                    <div
                        class="wcppp-thumb<?php echo $image_id === $main_image_id ? ' active' : ''; ?>"
                        data-full-src="<?php echo esc_url( $full[0] ); ?>"
                        data-full-width="<?php echo esc_attr( $full[1] ); ?>"
                        data-full-height="<?php echo esc_attr( $full[2] ); ?>"
                        role="button"
                        tabindex="0"
                        aria-label="<?php esc_attr_e( 'View image', 'wc-product-popup-pro' ); ?>"
                    >
                        <img
                            src="<?php echo esc_url( $thumb[0] ); ?>"
                            alt="<?php esc_attr_e( 'Product thumbnail', 'wc-product-popup-pro' ); ?>"
                            loading="lazy"
                            width="<?php echo esc_attr( $thumb[1] ); ?>"
                            height="<?php echo esc_attr( $thumb[2] ); ?>"
                        />
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Product Details -->
    <div class="wcppp-product-details">
        <!-- Title -->
        <h1 id="wcppp-popup-title" class="wcppp-product-title">
            <?php echo esc_html( $product->get_name() ); ?>
        </h1>

        <!-- Rating -->
        <?php echo wcppp_get_rating_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <!-- Price -->
        <div class="wcppp-product-price">
            <?php echo wcppp_get_price_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>

        <!-- Short Description -->
        <?php if ( $product->get_short_description() ) : ?>
            <div class="wcppp-product-excerpt">
                <?php echo wp_kses_post( $product->get_short_description() ); ?>
            </div>
        <?php endif; ?>

        <!-- Add to Cart Form -->
        <form class="wcppp-cart-form" method="post" enctype="multipart/form-data">
            <?php
            /**
             * Hook before add to cart button.
             *
             * @since 1.0.0
             */
            do_action( 'wcppp_before_add_to_cart', $product );
            ?>

            <?php if ( $is_variable ) : ?>
                <!-- Variable product options -->
                <div class="wcppp-variations">
                    <?php
                    $attributes     = $product->get_variation_attributes();
                    $available_vars = $product->get_available_variations();

                    foreach ( $attributes as $attribute_name => $options ) :
                        $sanitized_name = sanitize_title( $attribute_name );
                        $selected       = isset( $_REQUEST[ 'attribute_' . $sanitized_name ] )
                            ? wc_clean( wp_unslash( $_REQUEST[ 'attribute_' . $sanitized_name ] ) )
                            : $product->get_variation_default_attribute( $attribute_name );
                        ?>
                        <div class="wcppp-variation-row">
                            <label for="<?php echo esc_attr( $sanitized_name ); ?>">
                                <?php echo wc_attribute_label( $attribute_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </label>
                            <select
                                id="<?php echo esc_attr( $sanitized_name ); ?>"
                                class="wcppp-variation-select"
                                name="<?php echo esc_attr( 'attribute_' . $sanitized_name ); ?>"
                                data-attribute_name="<?php echo esc_attr( 'attribute_' . $sanitized_name ); ?>"
                            >
                                <option value="">
                                    <?php
                                    /* translators: %s: attribute name */
                                    printf( esc_html__( 'Choose %s', 'wc-product-popup-pro' ), wc_attribute_label( $attribute_name ) );
                                    ?>
                                </option>
                                <?php foreach ( $options as $option ) : ?>
                                    <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $selected, $option ); ?>>
                                        <?php echo esc_html( $option ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>

                    <?php
                    // Variation data as JSON for JS.
                    $variation_data = array();
                    foreach ( $available_vars as $var ) {
                        $variation_data[ $var['variation_id'] ] = array(
                            'attributes'       => $var['attributes'],
                            'availability_html' => $var['availability_html'],
                            'is_in_stock'      => $var['is_in_stock'],
                            'is_purchasable'   => $var['is_purchasable'],
                            'image_id'         => $var['image_id'],
                            'image'            => isset( $var['image'] ) ? $var['image']['src'] : '',
                            'price_html'       => $var['price_html'],
                        );
                    }
                    ?>
                    <script type="application/json" id="wcppp-variation-data-<?php echo esc_attr( $product_id ); ?>">
                        <?php echo wp_json_encode( $variation_data ); ?>
                    </script>

                    <div class="wcppp-variation-price"></div>
                    <div class="wcppp-variation-availability"></div>
                </div>
            <?php endif; ?>

            <?php if ( 'yes' === $show_quantity && $product->is_purchasable() && $is_in_stock ) : ?>
                <!-- Quantity -->
                <div class="wcppp-quantity-row">
                    <label for="wcppp-quantity-<?php echo esc_attr( $product_id ); ?>">
                        <?php esc_html_e( 'Quantity', 'wc-product-popup-pro' ); ?>
                    </label>
                    <div class="wcppp-quantity-input">
                        <button type="button" class="wcppp-qty-btn wcppp-qty-minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'wc-product-popup-pro' ); ?>">&minus;</button>
                        <input
                            type="number"
                            id="wcppp-quantity-<?php echo esc_attr( $product_id ); ?>"
                            class="wcppp-quantity"
                            name="quantity"
                            value="1"
                            min="1"
                            max="<?php echo esc_attr( $product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : 9999 ); ?>"
                            step="1"
                            inputmode="numeric"
                        />
                        <button type="button" class="wcppp-qty-btn wcppp-qty-plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'wc-product-popup-pro' ); ?>">+</button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Add to Cart Button -->
            <div class="wcppp-add-to-cart-wrapper">
                <button
                    type="submit"
                    class="wcppp-add-to-cart-btn single_add_to_cart_button button alt"
                    data-product-id="<?php echo esc_attr( $product_id ); ?>"
                    <?php echo ! $is_in_stock ? 'disabled' : ''; ?>
                >
                    <?php if ( ! $is_in_stock ) : ?>
                        <?php esc_html_e( 'Out of Stock', 'wc-product-popup-pro' ); ?>
                    <?php else : ?>
                        <?php echo esc_html( $add_to_cart_txt ); ?>
                    <?php endif; ?>
                </button>

                <div class="wcppp-cart-message" aria-live="polite"></div>
            </div>

            <input type="hidden" name="wcppp_product_id" value="<?php echo esc_attr( $product_id ); ?>" />
            <input type="hidden" name="wcppp_variation_id" value="0" />
            <?php wp_nonce_field( 'wcppp_add_to_cart', 'wcppp_cart_nonce' ); ?>
        </form>

        <!-- Product Meta -->
        <div class="wcppp-product-meta">
            <?php if ( wc_product_sku_enabled() && $product->get_sku() ) : ?>
                <div class="wcppp-meta-row">
                    <span class="wcppp-meta-label"><?php esc_html_e( 'SKU:', 'wc-product-popup-pro' ); ?></span>
                    <span class="wcppp-meta-value wcppp-sku"><?php echo esc_html( $product->get_sku() ); ?></span>
                </div>
            <?php endif; ?>

            <?php
            $categories = wc_get_product_category_list( $product_id, ', ', '<span class="wcppp-meta-label">' . _n( 'Category:', 'Categories:', count( $product->get_category_ids() ), 'wc-product-popup-pro' ) . ' ', '</span>' );
            if ( $categories ) :
                ?>
                <div class="wcppp-meta-row">
                    <?php echo wp_kses_post( $categories ); ?>
                </div>
            <?php endif; ?>

            <?php
            $tags = wc_get_product_tag_list( $product_id, ', ', '<span class="wcppp-meta-label">' . _n( 'Tag:', 'Tags:', count( $product->get_tag_ids() ), 'wc-product-popup-pro' ) . ' ', '</span>' );
            if ( $tags ) :
                ?>
                <div class="wcppp-meta-row">
                    <?php echo wp_kses_post( $tags ); ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- View Full Details Link -->
        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="wcppp-view-details" target="_blank" rel="noopener">
            <?php esc_html_e( 'View Full Details', 'wc-product-popup-pro' ); ?> &rarr;
        </a>
    </div>
</div>

<?php
/**
 * Hook after the popup product content.
 *
 * @since 1.0.0
 */
do_action( 'wcppp_after_product', $product );
