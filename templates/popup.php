<?php
/**
 * Popup Overlay Template.
 *
 * This template can be overridden by copying it to:
 * yourtheme/wc-product-popup-pro/popup.php
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

$settings      = \WCPPP\Plugin::instance()->get_settings();
$overlay_color = $settings['overlay_color'] ?? 'rgba(0, 0, 0, 0.7)';
$width         = absint( $settings['popup_width'] ?? 900 );
$max_width     = esc_attr( $settings['popup_max_width'] ?? '95vw' );
$animation     = esc_attr( $settings['animation'] ?? 'fade' );
?>

<!-- WC Product Popup Pro -->
<div
    id="wcppp-popup-overlay"
    class="wcppp-overlay wcppp-animation-<?php echo esc_attr( $animation ); ?>"
    style="--wcppp-overlay-bg: <?php echo esc_attr( $overlay_color ); ?>; display: none;"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="wcppp-popup-title"
>
    <div
        id="wcppp-popup-container"
        class="wcppp-popup-container"
        style="--wcppp-popup-width: <?php echo absint( $width ); ?>px; --wcppp-popup-max-width: <?php echo esc_attr( $max_width ); ?>;"
        tabindex="-1"
    >
        <!-- Close button -->
        <button
            id="wcppp-close-popup"
            class="wcppp-close"
            aria-label="<?php esc_attr_e( 'Close popup', 'wc-product-popup-pro' ); ?>"
            type="button"
        >
            <span aria-hidden="true">&times;</span>
        </button>

        <!-- Popup content area -->
        <div id="wcppp-popup-content" class="wcppp-popup-content">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>
<!-- /WC Product Popup Pro -->

<!-- WC Product Popup Pro Loader Template -->
<template id="wcppp-loader-template">
    <div class="wcppp-loader-wrapper">
        <div class="wcppp-loader">
            <div class="wcppp-loader-spinner"></div>
        </div>
        <p class="wcppp-loader-text"><?php esc_html_e( 'Loading...', 'wc-product-popup-pro' ); ?></p>
    </div>
</template>
