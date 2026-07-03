<?php
/**
 * Helper Functions.
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Locate a template file.
 *
 * Searches theme directory first, then plugin templates directory.
 *
 * @since 1.0.0
 * @param string $template_name Template name (without .php extension).
 * @return string|false Full path to template file, or false if not found.
 */
function wcppp_locate_template( $template_name ) {
    $template_name = $template_name . '.php';

    $theme_template = locate_template(
        array(
            'wc-product-popup-pro/' . $template_name,
            'woocommerce/wc-product-popup-pro/' . $template_name,
        )
    );

    if ( $theme_template ) {
        /**
         * Filter the theme template path.
         *
         * @since 1.0.0
         * @param string $theme_template Theme template path.
         * @param string $template_name  Template name.
         */
        return apply_filters( 'wcppp_theme_template', $theme_template, $template_name );
    }

    $plugin_template = \WCPPP_PLUGIN_DIR . 'templates/' . $template_name;

    if ( file_exists( $plugin_template ) ) {
        /**
         * Filter the plugin template path.
         *
         * @since 1.0.0
         * @param string $plugin_template Plugin template path.
         * @param string $template_name   Template name.
         */
        return apply_filters( 'wcppp_plugin_template', $plugin_template, $template_name );
    }

    return false;
}

/**
 * Get a template part.
 *
 * Loads a template file with variables passed as an array.
 *
 * @since 1.0.0
 * @param string $template_name Template name (without extension).
 * @param array  $args          Variables to pass to the template.
 * @return void
 */
function wcppp_get_template_part( $template_name, $args = array() ) {
    $template = wcppp_locate_template( $template_name );

    if ( ! $template ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error
            trigger_error(
                sprintf(
                    /* translators: %s: template name */
                    esc_html__( 'WC Product Popup Pro: Template "%s" not found.', 'wc-product-popup-pro' ),
                    esc_html( $template_name )
                ),
                E_USER_WARNING
            );
        }
        return;
    }

    /**
     * Fires before a template part is loaded.
     *
     * @since 1.0.0
     * @param string $template_name Template name.
     * @param array  $args          Template arguments.
     */
    do_action( 'wcppp_before_template_part', $template_name, $args );

    // Extract args so they're available in template scope.
    if ( is_array( $args ) && ! empty( $args ) ) {
        extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
    }

    include $template;

    /**
     * Fires after a template part is loaded.
     *
     * @since 1.0.0
     * @param string $template_name Template name.
     * @param array  $args          Template arguments.
     */
    do_action( 'wcppp_after_template_part', $template_name, $args );
}

/**
 * Get product gallery image IDs.
 *
 * @since 1.0.0
 * @param \WC_Product $product Product object.
 * @return array
 */
function wcppp_get_gallery_ids( $product ) {
    if ( ! $product ) {
        return array();
    }

    $gallery_ids = $product->get_gallery_image_ids();

    if ( $product->is_type( 'variable' ) ) {
        // For variable products, include variation images too.
        $variations = $product->get_available_variations();
        foreach ( $variations as $variation ) {
            if ( ! empty( $variation['image_id'] ) ) {
                $gallery_ids[] = $variation['image_id'];
            }
        }
    }

    /**
     * Filter the gallery image IDs used in the popup.
     *
     * @since 1.0.0
     * @param array       $gallery_ids Image IDs.
     * @param \WC_Product $product     Product object.
     */
    return apply_filters( 'wcppp_gallery_ids', array_unique( $gallery_ids ), $product );
}

/**
 * Get product rating HTML.
 *
 * @since 1.0.0
 * @param \WC_Product $product Product object.
 * @return string
 */
function wcppp_get_rating_html( $product ) {
    if ( ! $product || ! wc_review_ratings_enabled() ) {
        return '';
    }

    $rating_count = $product->get_rating_count();
    $average      = $product->get_average_rating();

    if ( $rating_count <= 0 ) {
        return '';
    }

    /* translators: %s: rating */
    $label = sprintf( __( 'Rated %s out of 5', 'wc-product-popup-pro' ), $average );

    $html = '<div class="wcppp-rating" title="' . esc_attr( $label ) . '">';
    $html .= wc_get_star_rating_html( $average, $rating_count );
    $html .= '<span class="wcppp-rating-count">(' . esc_html( $rating_count ) . ')</span>';
    $html .= '</div>';

    /**
     * Filter the rating HTML in the popup.
     *
     * @since 1.0.0
     * @param string      $html    Rating HTML.
     * @param \WC_Product $product Product object.
     */
    return apply_filters( 'wcppp_rating_html', $html, $product );
}

/**
 * Get product price HTML for the popup.
 *
 * @since 1.0.0
 * @param \WC_Product $product Product object.
 * @return string
 */
function wcppp_get_price_html( $product ) {
    if ( ! $product ) {
        return '';
    }

    $html = $product->get_price_html();

    /**
     * Filter the price HTML in the popup.
     *
     * @since 1.0.0
     * @param string      $html    Price HTML.
     * @param \WC_Product $product Product object.
     */
    return apply_filters( 'wcppp_price_html', $html, $product );
}

/**
 * Check if popup is disabled for a product.
 *
 * @since 1.0.0
 * @param int $product_id Product ID.
 * @return bool
 */
function wcppp_is_popup_disabled( $product_id ) {
    $disabled = get_post_meta( $product_id, '_wcppp_disable_popup', true );

    /**
     * Filter whether the popup is disabled for a product.
     *
     * @since 1.0.0
     * @param bool $disabled   Whether popup is disabled.
     * @param int  $product_id Product ID.
     */
    return apply_filters( 'wcppp_is_popup_disabled', '1' === $disabled, $product_id );
}

/**
 * Get custom button text for a product.
 *
 * @since 1.0.0
 * @param int $product_id Product ID.
 * @return string
 */
function wcppp_get_custom_button_text( $product_id ) {
    $text = get_post_meta( $product_id, '_wcppp_custom_button_text', true );

    /**
     * Filter the custom button text.
     *
     * @since 1.0.0
     * @param string $text       Custom button text.
     * @param int    $product_id Product ID.
     */
    return apply_filters( 'wcppp_custom_button_text', $text, $product_id );
}

/**
 * Escape output with wp_kses for popup content.
 *
 * @since 1.0.0
 * @param string $content Content to escape.
 * @return string
 */
function wcppp_kses( $content ) {
    $allowed = wp_kses_allowed_html( 'post' );

    // Allow additional tags.
    $allowed['select'] = array(
        'id'       => true,
        'class'    => true,
        'name'     => true,
        'style'    => true,
        'data-*'   => true,
        'disabled' => true,
    );
    $allowed['option'] = array(
        'value'    => true,
        'selected' => true,
        'disabled' => true,
    );
    $allowed['input']  = array(
        'type'     => true,
        'id'       => true,
        'class'    => true,
        'name'     => true,
        'value'    => true,
        'min'      => true,
        'max'      => true,
        'step'     => true,
        'checked'  => true,
        'disabled' => true,
        'data-*'   => true,
    );
    $allowed['label']  = array(
        'for'   => true,
        'class' => true,
    );

    return wp_kses( $content, $allowed );
}
