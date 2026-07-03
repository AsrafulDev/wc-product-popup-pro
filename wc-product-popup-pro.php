<?php
/**
 * Plugin Name: WC Product Popup Pro
 * Plugin URI:  https://asraful.bd/wc-product-popup-pro
 * Description: Display WooCommerce products in a beautiful AJAX popup with variable product support, upsells, frequently bought together, and more.
 * Version:     1.1.2
 * Author:      Asraful Islam
 * Author URI:  https://asraful.com.bd
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-product-popup-pro
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 *
 * @package WC_Product_Popup_Pro
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin constants.
 */
define( 'WCPPP_VERSION', '1.1.2' );
define( 'WCPPP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCPPP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WCPPP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'WCPPP_PLUGIN_FILE', __FILE__ );

/**
 * Check if WooCommerce is active.
 *
 * @since 1.0.0
 * @return bool
 */
function wcppp_is_woocommerce_active() {
    $active_plugins = (array) get_option( 'active_plugins', array() );

    if ( is_multisite() ) {
        $active_plugins = array_merge( $active_plugins, get_site_option( 'active_sitewide_plugins', array() ) );
    }

    return in_array( 'woocommerce/woocommerce.php', $active_plugins, true )
        || array_key_exists( 'woocommerce/woocommerce.php', $active_plugins );
}

/**
 * Declare High-Performance Order Storage (HPOS) compatibility.
 *
 * Even though this plugin does not directly interact with orders,
 * declaring compatibility ensures no warnings appear in
 * WooCommerce → Settings → Advanced → Features.
 *
 * @since 1.0.0
 * @return void
 */
function wcppp_declare_hpos_compatibility() {
    if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        return;
    }
    \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
        'custom_order_tables',
        __FILE__,
        true
    );
    \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
        'cart_checkout_blocks',
        __FILE__,
        true
    );
}
add_action( 'before_woocommerce_init', 'wcppp_declare_hpos_compatibility' );

/** 
 * Admin notice when WooCommerce is not active.
 *
 * @since 1.0.0
 */
function wcppp_missing_woocommerce_notice() {
    ?>
    <div class="notice notice-error">
        <p>
            <?php
            printf(
                /* translators: %s: WooCommerce plugin URL */
                esc_html__( 'WC Product Popup Pro requires %s to be installed and activated.', 'wc-product-popup-pro' ),
                '<a href="https://wordpress.org/plugins/woocommerce/" target="_blank">WooCommerce</a>'
            );
            ?>
        </p>
    </div>
    <?php
}

/**
 * Bootstrap the plugin.
 *
 * @since 1.0.0
 */
function wcppp_init() {
    if ( ! wcppp_is_woocommerce_active() ) {
        add_action( 'admin_notices', 'wcppp_missing_woocommerce_notice' );
        return;
    }

    // Load helpers.
    require_once WCPPP_PLUGIN_DIR . 'includes/helpers.php';

    // Load plugin classes.
    require_once WCPPP_PLUGIN_DIR . 'includes/class-plugin.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-assets.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-shortcodes.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-ajax.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-cart.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-popup.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-admin.php';
    require_once WCPPP_PLUGIN_DIR . 'includes/class-settings.php';

    // Initialize the plugin.
    \WCPPP\Plugin::instance()->init();
}

add_action( 'plugins_loaded', 'wcppp_init', 20 );

/**
 * Activation hook.
 *
 * @since 1.0.0
 */
function wcppp_activate() {
    // Set default options if not already set.
    if ( ! get_option( 'wcppp_settings' ) ) {
        $defaults = array(
            'popup_width'           => '900',
            'popup_max_width'       => '95vw',
            'enable_upsells'        => 'yes',
            'enable_fbt'            => 'yes',
            'enable_related'        => 'yes',
            'upsells_count'         => '4',
            'fbt_count'             => '4',
            'related_count'         => '4',
            'animation'             => 'fade',
            'overlay_color'         => 'rgba(0, 0, 0, 0.85)',
            'close_on_overlay'      => 'yes',
            'close_on_esc'          => 'yes',
            'enable_quantity'        => 'yes',
            'redirect_after_cart'   => 'no',
            'show_view_cart'        => 'yes',
            'show_checkout'         => 'yes',
            'button_text'           => __( 'Quick View', 'wc-product-popup-pro' ),
            'add_to_cart_text'      => __( 'Add to Cart', 'wc-product-popup-pro' ),
            'custom_css'            => '',
            'enable_menu_cart_refresh' => 'yes',
            'enable_cart_fragments'    => 'yes',
        );
        update_option( 'wcppp_settings', $defaults );
    }

    // Flush rewrite rules.
    flush_rewrite_rules();
}

register_activation_hook( __FILE__, 'wcppp_activate' );

/**
 * Deactivation hook.
 *
 * @since 1.0.0
 */
function wcppp_deactivate() {
    flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'wcppp_deactivate' );
