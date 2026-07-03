<?php
/**
 * Popup Rendering Class.
 *
 * Renders the popup overlay and container markup.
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
 * Class Popup
 *
 * @since 1.0.0
 */
final class Popup {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Popup|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Popup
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
     * Initialize popup rendering.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        add_action( 'wp_footer', array( $this, 'render_popup_markup' ) );
        add_action( 'wp_footer', array( $this, 'render_loader' ) );
    }

    /**
     * Render the popup overlay markup in the footer.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_popup_markup() {
        $settings = Plugin::instance()->get_settings();
        $overlay_color = $settings['overlay_color'] ?? 'rgba(0, 0, 0, 0.7)';
        $width         = absint( $settings['popup_width'] ?? 900 );
        $max_width     = esc_attr( $settings['popup_max_width'] ?? '95vw' );
        $animation     = esc_attr( $settings['animation'] ?? 'fade' );

        /**
         * Filter whether to render the popup markup.
         *
         * @since 1.0.0
         * @param bool $render Whether to render.
         */
        if ( ! apply_filters( 'wcppp_render_popup', true ) ) {
            return;
        }

        /**
         * Allow template override via theme.
         * Looks for: yourtheme/wc-product-popup-pro/popup.php
         */
        $template_path = wcppp_locate_template( 'popup' );

        if ( $template_path ) {
            include $template_path;
            return;
        }

        // Default popup markup.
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
        <?php
    }

    /**
     * Render a loading spinner for the popup.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_loader() {
        ?>
        <!-- WC Product Popup Pro Loader Template -->
        <template id="wcppp-loader-template">
            <div class="wcppp-loader-wrapper">
                <div class="wcppp-loader">
                    <div class="wcppp-loader-spinner"></div>
                </div>
                <p class="wcppp-loader-text"><?php esc_html_e( 'Loading...', 'wc-product-popup-pro' ); ?></p>
            </div>
        </template>
        <?php
    }
}
