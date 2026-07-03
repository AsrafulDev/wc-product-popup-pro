<?php
/**
 * Admin Class.
 *
 * Handles admin-related functionality: admin notices, meta boxes,
 * and plugin action links.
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
 * Class Admin
 *
 * @since 1.0.0
 */
final class Admin {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Admin|null
     */
    private static $instance = null;

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Admin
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
     * Initialize admin hooks.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        // Plugin action links.
        add_filter( 'plugin_action_links_' . \WCPPP_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
        add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );

        // Admin bar.
        add_action( 'admin_bar_menu', array( $this, 'admin_bar_menu' ), 100 );

        // Product meta box (optional per-product popup settings).
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_product', array( $this, 'save_meta_boxes' ) );
    }

    /**
     * Add plugin action links.
     *
     * @since 1.0.0
     * @param array $links Existing action links.
     * @return array
     */
    public function plugin_action_links( $links ) {
        $settings_url = admin_url( 'admin.php?page=wcppp-settings' );

        $custom_links = array(
            '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'wc-product-popup-pro' ) . '</a>',
        );

        return array_merge( $custom_links, $links );
    }

    /**
     * Add plugin row meta links.
     *
     * @since 1.0.0
     * @param array  $links Row meta links.
     * @param string $file  Plugin basename.
     * @return array
     */
    public function plugin_row_meta( $links, $file ) {
        if ( \WCPPP_PLUGIN_BASENAME === $file ) {
            $row_meta = array(
                'docs'    => '<a href="https://example.com/docs" target="_blank">' . esc_html__( 'Documentation', 'wc-product-popup-pro' ) . '</a>',
                'support' => '<a href="https://example.com/support" target="_blank">' . esc_html__( 'Support', 'wc-product-popup-pro' ) . '</a>',
            );

            return array_merge( $links, $row_meta );
        }

        return $links;
    }

    /**
     * Add admin bar menu item for quick access to settings.
     *
     * @since 1.0.0
     * @param \WP_Admin_Bar $wp_admin_bar Admin bar instance.
     * @return void
     */
    public function admin_bar_menu( $wp_admin_bar ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $wp_admin_bar->add_node(
            array(
                'id'     => 'wcppp-settings',
                'parent' => 'woocommerce-site-visibility-badge',
                'title'  => esc_html__( 'Product Popup', 'wc-product-popup-pro' ),
                'href'   => admin_url( 'admin.php?page=wcppp-settings' ),
            )
        );
    }

    /**
     * Add product meta boxes.
     *
     * @since 1.0.0
     * @return void
     */
    public function add_meta_boxes() {
        add_meta_box(
            'wcppp_product_settings',
            __( 'Product Popup Settings', 'wc-product-popup-pro' ),
            array( $this, 'render_meta_box' ),
            'product',
            'side',
            'low'
        );
    }

    /**
     * Render product meta box.
     *
     * @since 1.0.0
     * @param \WP_Post $post Post object.
     * @return void
     */
    public function render_meta_box( $post ) {
        wp_nonce_field( 'wcppp_meta_box', 'wcppp_meta_box_nonce' );

        $disable_popup = get_post_meta( $post->ID, '_wcppp_disable_popup', true );
        $custom_button = get_post_meta( $post->ID, '_wcppp_custom_button_text', true );
        ?>
        <p>
            <label>
                <input type="checkbox" name="wcppp_disable_popup" value="1" <?php checked( '1', $disable_popup ); ?> />
                <?php esc_html_e( 'Disable popup for this product', 'wc-product-popup-pro' ); ?>
            </label>
        </p>
        <p>
            <label for="wcppp_custom_button_text"><?php esc_html_e( 'Custom button text:', 'wc-product-popup-pro' ); ?></label>
            <input
                type="text"
                id="wcppp_custom_button_text"
                name="wcppp_custom_button_text"
                value="<?php echo esc_attr( $custom_button ); ?>"
                class="widefat"
                placeholder="<?php esc_attr_e( 'e.g., Quick Buy', 'wc-product-popup-pro' ); ?>"
            />
        </p>
        <?php
    }

    /**
     * Save product meta box.
     *
     * @since 1.0.0
     * @param int $post_id Post ID.
     * @return void
     */
    public function save_meta_boxes( $post_id ) {
        // Verify nonce.
        if ( ! isset( $_POST['wcppp_meta_box_nonce'] )
            || ! wp_verify_nonce( sanitize_key( $_POST['wcppp_meta_box_nonce'] ), 'wcppp_meta_box' )
        ) {
            return;
        }

        // Prevent autosave.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check permissions.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save disable popup setting.
        $disable_popup = isset( $_POST['wcppp_disable_popup'] ) ? '1' : '0';
        update_post_meta( $post_id, '_wcppp_disable_popup', $disable_popup );

        // Save custom button text.
        if ( isset( $_POST['wcppp_custom_button_text'] ) ) {
            $custom_button = sanitize_text_field( wp_unslash( $_POST['wcppp_custom_button_text'] ) );
            if ( ! empty( $custom_button ) ) {
                update_post_meta( $post_id, '_wcppp_custom_button_text', $custom_button );
            } else {
                delete_post_meta( $post_id, '_wcppp_custom_button_text' );
            }
        }
    }
}
