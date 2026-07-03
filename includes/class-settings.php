<?php
/**
 * Settings Class.
 *
 * Registers and renders the plugin settings page.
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
 * Class Settings
 *
 * @since 1.0.0
 */
final class Settings {

    /**
     * Singleton instance.
     *
     * @since 1.0.0
     * @var Settings|null
     */
    private static $instance = null;

    /**
     * Settings page slug.
     *
     * @since 1.0.0
     * @var string
     */
    private $page_slug = 'wcppp-settings';

    /**
     * Option group name.
     *
     * @since 1.0.0
     * @var string
     */
    private $option_group = 'wcppp_settings_group';

    /**
     * Get instance.
     *
     * @since 1.0.0
     * @return Settings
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
     * Initialize settings.
     *
     * @since 1.0.0
     * @return void
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ), 99 );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add settings page to WordPress admin.
     *
     * @since 1.0.0
     * @return void
     */
    public function add_settings_page() {
        // Add under WooCommerce menu if available, otherwise as top-level.
        if ( function_exists( 'wc_admin_connect_page' ) ) {
            add_submenu_page(
                'woocommerce',
                __( 'Product Popup', 'wc-product-popup-pro' ),
                __( 'Product Popup', 'wc-product-popup-pro' ),
                'manage_woocommerce',
                $this->page_slug,
                array( $this, 'render_settings_page' )
            );
        } else {
            add_menu_page(
                __( 'Product Popup', 'wc-product-popup-pro' ),
                __( 'Product Popup', 'wc-product-popup-pro' ),
                'manage_options',
                $this->page_slug,
                array( $this, 'render_settings_page' ),
                'dashicons-external',
                56
            );
        }
    }

    /**
     * Register plugin settings.
     *
     * @since 1.0.0
     * @return void
     */
    public function register_settings() {
        register_setting(
            $this->option_group,
            'wcppp_settings',
            array(
                'type'              => 'array',
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => array(),
            )
        );

        // General section.
        add_settings_section(
            'wcppp_general_section',
            __( 'General Settings', 'wc-product-popup-pro' ),
            array( $this, 'render_general_section' ),
            $this->page_slug
        );

        // Popup Display section.
        add_settings_section(
            'wcppp_display_section',
            __( 'Popup Display', 'wc-product-popup-pro' ),
            array( $this, 'render_display_section' ),
            $this->page_slug
        );

        // Product Sections section.
        add_settings_section(
            'wcppp_sections_section',
            __( 'Product Sections', 'wc-product-popup-pro' ),
            array( $this, 'render_sections_section' ),
            $this->page_slug
        );

        // Cart section.
        add_settings_section(
            'wcppp_cart_section',
            __( 'Cart Integration', 'wc-product-popup-pro' ),
            array( $this, 'render_cart_section' ),
            $this->page_slug
        );

        // Custom CSS section.
        add_settings_section(
            'wcppp_css_section',
            __( 'Custom CSS', 'wc-product-popup-pro' ),
            array( $this, 'render_css_section' ),
            $this->page_slug
        );

        // --- General fields --- //

        add_settings_field(
            'button_text',
            __( 'Default Button Text', 'wc-product-popup-pro' ),
            array( $this, 'render_text_field' ),
            $this->page_slug,
            'wcppp_general_section',
            array(
                'label_for' => 'button_text',
                'default'   => __( 'Quick View', 'wc-product-popup-pro' ),
                'desc'      => __( 'Default text for the popup trigger button. Can be overridden per shortcode.', 'wc-product-popup-pro' ),
            )
        );

        add_settings_field(
            'add_to_cart_text',
            __( 'Add to Cart Text', 'wc-product-popup-pro' ),
            array( $this, 'render_text_field' ),
            $this->page_slug,
            'wcppp_general_section',
            array(
                'label_for' => 'add_to_cart_text',
                'default'   => __( 'Add to Cart', 'wc-product-popup-pro' ),
                'desc'      => __( 'Text for the Add to Cart button inside the popup.', 'wc-product-popup-pro' ),
            )
        );

        // --- Display fields --- //

        add_settings_field(
            'popup_width',
            __( 'Popup Width (px)', 'wc-product-popup-pro' ),
            array( $this, 'render_number_field' ),
            $this->page_slug,
            'wcppp_display_section',
            array(
                'label_for' => 'popup_width',
                'default'   => '900',
                'min'       => 320,
                'max'       => 1920,
                'step'      => 10,
            )
        );

        add_settings_field(
            'popup_max_width',
            __( 'Max Width', 'wc-product-popup-pro' ),
            array( $this, 'render_select_field' ),
            $this->page_slug,
            'wcppp_display_section',
            array(
                'label_for' => 'popup_max_width',
                'default'   => '95vw',
                'options'   => array(
                    '90vw'  => '90vw',
                    '95vw'  => '95vw',
                    '100vw' => '100vw',
                    '100%'  => '100%',
                ),
            )
        );

        add_settings_field(
            'animation',
            __( 'Animation', 'wc-product-popup-pro' ),
            array( $this, 'render_select_field' ),
            $this->page_slug,
            'wcppp_display_section',
            array(
                'label_for' => 'animation',
                'default'   => 'fade',
                'options'   => array(
                    'fade'       => __( 'Fade', 'wc-product-popup-pro' ),
                    'slide-up'   => __( 'Slide Up', 'wc-product-popup-pro' ),
                    'slide-down' => __( 'Slide Down', 'wc-product-popup-pro' ),
                    'zoom'       => __( 'Zoom', 'wc-product-popup-pro' ),
                ),
            )
        );

        add_settings_field(
            'overlay_color',
            __( 'Overlay Color', 'wc-product-popup-pro' ),
            array( $this, 'render_text_field' ),
            $this->page_slug,
            'wcppp_display_section',
            array(
                'label_for' => 'overlay_color',
                'default'   => 'rgba(0, 0, 0, 0.85)',
                'desc'      => __( 'Background overlay color. Supports rgba, hex, etc.', 'wc-product-popup-pro' ),
                'class'     => 'wcppp-color-picker',
            )
        );

        // --- Sections fields --- //

        add_settings_field(
            'enable_upsells',
            __( 'Show Upsells', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_sections_section',
            array(
                'label_for' => 'enable_upsells',
                'default'   => 'yes',
                'desc'      => __( 'Display upsell products in the popup.', 'wc-product-popup-pro' ),
            )
        );

        add_settings_field(
            'enable_fbt',
            __( 'Show Frequently Bought Together', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_sections_section',
            array(
                'label_for' => 'enable_fbt',
                'default'   => 'yes',
                'desc'      => __( 'Display Frequently Bought Together products.', 'wc-product-popup-pro' ),
            )
        );

        add_settings_field(
            'enable_related',
            __( 'Show Related Products', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_sections_section',
            array(
                'label_for' => 'enable_related',
                'default'   => 'yes',
                'desc'      => __( 'Show related products as fallback when no upsells/FBT exist.', 'wc-product-popup-pro' ),
            )
        );

        add_settings_field(
            'upsells_count',
            __( 'Upsells Count', 'wc-product-popup-pro' ),
            array( $this, 'render_number_field' ),
            $this->page_slug,
            'wcppp_sections_section',
            array(
                'label_for' => 'upsells_count',
                'default'   => '4',
                'min'       => 1,
                'max'       => 12,
            )
        );

        add_settings_field(
            'fbt_count',
            __( 'FBT Count', 'wc-product-popup-pro' ),
            array( $this, 'render_number_field' ),
            $this->page_slug,
            'wcppp_sections_section',
            array(
                'label_for' => 'fbt_count',
                'default'   => '4',
                'min'       => 1,
                'max'       => 12,
            )
        );

        add_settings_field(
            'related_count',
            __( 'Related Products Count', 'wc-product-popup-pro' ),
            array( $this, 'render_number_field' ),
            $this->page_slug,
            'wcppp_sections_section',
            array(
                'label_for' => 'related_count',
                'default'   => '4',
                'min'       => 1,
                'max'       => 12,
            )
        );

        // --- Cart fields --- //

        add_settings_field(
            'enable_quantity',
            __( 'Show Quantity Selector', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_cart_section',
            array(
                'label_for' => 'enable_quantity',
                'default'   => 'yes',
            )
        );

        add_settings_field(
            'show_view_cart',
            __( 'Show "View Cart" Button', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_cart_section',
            array(
                'label_for' => 'show_view_cart',
                'default'   => 'yes',
            )
        );

        add_settings_field(
            'show_checkout',
            __( 'Show "Checkout" Button', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_cart_section',
            array(
                'label_for' => 'show_checkout',
                'default'   => 'yes',
            )
        );

        add_settings_field(
            'redirect_after_cart',
            __( 'Redirect to Cart', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_cart_section',
            array(
                'label_for' => 'redirect_after_cart',
                'default'   => 'no',
                'desc'      => __( 'Redirect to cart page after adding product, instead of showing success in popup.', 'wc-product-popup-pro' ),
            )
        );

        add_settings_field(
            'enable_menu_cart_refresh',
            __( 'Refresh Menu Cart', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_cart_section',
            array(
                'label_for' => 'enable_menu_cart_refresh',
                'default'   => 'yes',
                'desc'      => __( 'Automatically refresh Elementor Pro Menu Cart widget.', 'wc-product-popup-pro' ),
            )
        );

        add_settings_field(
            'enable_cart_fragments',
            __( 'Cart Fragments', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_cart_section',
            array(
                'label_for' => 'enable_cart_fragments',
                'default'   => 'yes',
                'desc'      => __( 'Enable WooCommerce cart fragments for live cart updates.', 'wc-product-popup-pro' ),
            )
        );

        // --- CSS field --- //

        add_settings_field(
            'custom_css',
            __( 'Custom CSS', 'wc-product-popup-pro' ),
            array( $this, 'render_textarea_field' ),
            $this->page_slug,
            'wcppp_css_section',
            array(
                'label_for' => 'custom_css',
                'desc'      => __( 'Add custom CSS to customize the popup appearance.', 'wc-product-popup-pro' ),
                'rows'      => 8,
            )
        );

        // Behavior section.
        add_settings_field(
            'close_on_overlay',
            __( 'Close on Overlay Click', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_display_section',
            array(
                'label_for' => 'close_on_overlay',
                'default'   => 'yes',
            )
        );

        add_settings_field(
            'close_on_esc',
            __( 'Close on ESC Key', 'wc-product-popup-pro' ),
            array( $this, 'render_checkbox_field' ),
            $this->page_slug,
            'wcppp_display_section',
            array(
                'label_for' => 'close_on_esc',
                'default'   => 'yes',
            )
        );
    }

    /**
     * Sanitize settings before saving.
     *
     * @since 1.0.0
     * @param array $input Raw settings.
     * @return array
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        // Text fields.
        $text_fields = array( 'button_text', 'add_to_cart_text', 'overlay_color', 'popup_max_width' );
        foreach ( $text_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : '';
        }

        // Number fields.
        $number_fields = array( 'popup_width', 'upsells_count', 'fbt_count', 'related_count' );
        foreach ( $number_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) ? absint( $input[ $field ] ) : 0;
        }

        // Select fields.
        $sanitized['animation'] = isset( $input['animation'] )
            ? sanitize_key( $input['animation'] )
            : 'fade';

        // Checkbox fields.
        $checkbox_fields = array(
            'enable_upsells',
            'enable_fbt',
            'enable_related',
            'enable_quantity',
            'show_view_cart',
            'show_checkout',
            'redirect_after_cart',
            'enable_menu_cart_refresh',
            'enable_cart_fragments',
            'close_on_overlay',
            'close_on_esc',
        );
        foreach ( $checkbox_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) ? 'yes' : 'no';
        }

        // Custom CSS (allow raw CSS, strip tags only).
        $sanitized['custom_css'] = isset( $input['custom_css'] )
            ? wp_strip_all_tags( $input['custom_css'] )
            : '';

        /**
         * Filter sanitized settings before saving.
         *
         * @since 1.0.0
         * @param array $sanitized Sanitized settings.
         * @param array $input     Raw input.
         */
        return apply_filters( 'wcppp_sanitize_settings', $sanitized, $input );
    }

    /**
     * Render the settings page.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wc-product-popup-pro' ) );
        }
        ?>
        <div class="wrap wcppp-settings-wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <form method="post" action="options.php">
                <?php
                settings_fields( $this->option_group );
                do_settings_sections( $this->page_slug );
                submit_button();
                ?>
            </form>

            <div class="wcppp-settings-sidebar" style="margin-top: 30px; padding: 20px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px;">
                <h2><?php esc_html_e( 'Shortcode Usage', 'wc-product-popup-pro' ); ?></h2>
                <p><?php esc_html_e( 'Use these shortcodes to add product popups anywhere:', 'wc-product-popup-pro' ); ?></p>
                <table class="widefat striped" style="max-width: 600px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Shortcode', 'wc-product-popup-pro' ); ?></th>
                            <th><?php esc_html_e( 'Description', 'wc-product-popup-pro' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>[wc_product_popup]</code></td>
                            <td><?php esc_html_e( 'Basic usage inside the WooCommerce loop', 'wc-product-popup-pro' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>[wc_product_popup button="Quick Buy"]</code></td>
                            <td><?php esc_html_e( 'Custom button text', 'wc-product-popup-pro' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>[wc_product_popup style="modern"]</code></td>
                            <td><?php esc_html_e( 'Alternative button style', 'wc-product-popup-pro' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>[wc_product_popup id="123"]</code></td>
                            <td><?php esc_html_e( 'Show popup for a specific product', 'wc-product-popup-pro' ); ?></td>
                        </tr>
                    </tbody>
                </table>

                <h3 style="margin-top: 20px;"><?php esc_html_e( 'Elementor Integration', 'wc-product-popup-pro' ); ?></h3>
                <p><?php esc_html_e( 'Use the Shortcode widget in your Elementor Loop Grid template and add:', 'wc-product-popup-pro' ); ?></p>
                <code>[wc_product_popup]</code>
                <p><?php esc_html_e( 'Each product in the loop will automatically open its own popup.', 'wc-product-popup-pro' ); ?></p>

                <h3 style="margin-top: 20px;"><?php esc_html_e( 'Template Overrides', 'wc-product-popup-pro' ); ?></h3>
                <p><?php esc_html_e( 'To override popup templates, copy files from the plugin\'s', 'wc-product-popup-pro' ); ?> <code>templates/</code> <?php esc_html_e( 'folder to your theme:', 'wc-product-popup-pro' ); ?></p>
                <code>your-theme/wc-product-popup-pro/popup.php</code><br>
                <code>your-theme/wc-product-popup-pro/product.php</code><br>
                <code>your-theme/wc-product-popup-pro/upsells.php</code><br>
                <code>your-theme/wc-product-popup-pro/cart-success.php</code>
            </div>
        </div>
        <?php
    }

    /**
     * Render text field.
     *
     * @since 1.0.0
     * @param array $args Field arguments.
     * @return void
     */
    public function render_text_field( $args ) {
        $settings = Plugin::instance()->get_settings();
        $name     = $args['label_for'];
        $default  = $args['default'] ?? '';
        $value    = $settings[ $name ] ?? $default;
        $desc     = $args['desc'] ?? '';
        $class    = $args['class'] ?? '';
        ?>
        <input
            type="text"
            id="<?php echo esc_attr( $name ); ?>"
            name="wcppp_settings[<?php echo esc_attr( $name ); ?>]"
            value="<?php echo esc_attr( $value ); ?>"
            class="regular-text <?php echo esc_attr( $class ); ?>"
        />
        <?php if ( $desc ) : ?>
            <p class="description"><?php echo esc_html( $desc ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render number field.
     *
     * @since 1.0.0
     * @param array $args Field arguments.
     * @return void
     */
    public function render_number_field( $args ) {
        $settings = Plugin::instance()->get_settings();
        $name     = $args['label_for'];
        $default  = $args['default'] ?? '';
        $value    = $settings[ $name ] ?? $default;
        $min      = $args['min'] ?? 0;
        $max      = $args['max'] ?? 9999;
        $step     = $args['step'] ?? 1;
        ?>
        <input
            type="number"
            id="<?php echo esc_attr( $name ); ?>"
            name="wcppp_settings[<?php echo esc_attr( $name ); ?>]"
            value="<?php echo esc_attr( $value ); ?>"
            min="<?php echo esc_attr( $min ); ?>"
            max="<?php echo esc_attr( $max ); ?>"
            step="<?php echo esc_attr( $step ); ?>"
            class="small-text"
        />
        <?php
    }

    /**
     * Render checkbox field.
     *
     * @since 1.0.0
     * @param array $args Field arguments.
     * @return void
     */
    public function render_checkbox_field( $args ) {
        $settings = Plugin::instance()->get_settings();
        $name     = $args['label_for'];
        $default  = $args['default'] ?? 'yes';
        $value    = $settings[ $name ] ?? $default;
        $desc     = $args['desc'] ?? '';
        ?>
        <label>
            <input
                type="checkbox"
                id="<?php echo esc_attr( $name ); ?>"
                name="wcppp_settings[<?php echo esc_attr( $name ); ?>]"
                value="yes"
                <?php checked( 'yes', $value ); ?>
            />
            <?php echo esc_html( $desc ); ?>
        </label>
        <?php
    }

    /**
     * Render select field.
     *
     * @since 1.0.0
     * @param array $args Field arguments.
     * @return void
     */
    public function render_select_field( $args ) {
        $settings = Plugin::instance()->get_settings();
        $name     = $args['label_for'];
        $default  = $args['default'] ?? '';
        $value    = $settings[ $name ] ?? $default;
        $options  = $args['options'] ?? array();
        ?>
        <select
            id="<?php echo esc_attr( $name ); ?>"
            name="wcppp_settings[<?php echo esc_attr( $name ); ?>]"
        >
            <?php foreach ( $options as $opt_value => $opt_label ) : ?>
                <option value="<?php echo esc_attr( $opt_value ); ?>" <?php selected( $value, $opt_value ); ?>>
                    <?php echo esc_html( $opt_label ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    /**
     * Render textarea field.
     *
     * @since 1.0.0
     * @param array $args Field arguments.
     * @return void
     */
    public function render_textarea_field( $args ) {
        $settings = Plugin::instance()->get_settings();
        $name     = $args['label_for'];
        $default  = $args['default'] ?? '';
        $value    = $settings[ $name ] ?? $default;
        $desc     = $args['desc'] ?? '';
        $rows     = $args['rows'] ?? 5;
        ?>
        <textarea
            id="<?php echo esc_attr( $name ); ?>"
            name="wcppp_settings[<?php echo esc_attr( $name ); ?>]"
            rows="<?php echo esc_attr( $rows ); ?>"
            class="large-text code"
            spellcheck="false"
        ><?php echo esc_textarea( $value ); ?></textarea>
        <?php if ( $desc ) : ?>
            <p class="description"><?php echo esc_html( $desc ); ?></p>
        <?php endif; ?>
        <?php
    }

    // --- Section descriptions --- //

    /**
     * Render general section description.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_general_section() {
        echo '<p>' . esc_html__( 'Configure the general settings for the popup.', 'wc-product-popup-pro' ) . '</p>';
    }

    /**
     * Render display section description.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_display_section() {
        echo '<p>' . esc_html__( 'Customize how the popup looks and behaves.', 'wc-product-popup-pro' ) . '</p>';
    }

    /**
     * Render sections section description.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_sections_section() {
        echo '<p>' . esc_html__( 'Choose which product sections appear in the popup.', 'wc-product-popup-pro' ) . '</p>';
    }

    /**
     * Render cart section description.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_cart_section() {
        echo '<p>' . esc_html__( 'Configure cart-related behavior.', 'wc-product-popup-pro' ) . '</p>';
    }

    /**
     * Render CSS section description.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_css_section() {
        echo '<p>' . esc_html__( 'Add your own CSS to further customize the popup.', 'wc-product-popup-pro' ) . '</p>';
    }
}
