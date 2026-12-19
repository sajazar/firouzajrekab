<?php
/**
 * Plugin Name: Firouza J-Rekab
 * Description: Ring setting catalog, gemstone compatibility, visual previews and WooCommerce ring configuration.
 * Version: 0.1.7
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Sajazar
 * Text Domain: firouza-j-rekab
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Prevent duplicate bootstrap when another loader includes this plugin file again.
if ( defined( 'FJR_BOOTSTRAPPED' ) ) { return; }
define( 'FJR_BOOTSTRAPPED', true );

if ( ! defined( 'FJR_VERSION' ) ) { define( 'FJR_VERSION', '0.1.7' ); }
if ( ! defined( 'FJR_FILE' ) ) { define( 'FJR_FILE', __FILE__ ); }
if ( ! defined( 'FJR_DIR' ) ) { define( 'FJR_DIR', plugin_dir_path( __FILE__ ) ); }
if ( ! defined( 'FJR_URL' ) ) { define( 'FJR_URL', plugin_dir_url( __FILE__ ) ); }
require_once FJR_DIR . 'includes/class-fjr-composer.php';

if ( ! class_exists( 'FJR_Plugin', false ) ) {
final class FJR_Plugin {
    private static $instance = null;
    public static function instance() {
        if ( null === self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }
    private function __construct() {
        add_action( 'init', array( $this, 'register_catalog' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_fjr_setting', array( $this, 'save_setting' ) );
        add_action( 'save_post_product', array( $this, 'save_product_compatibility' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_selector' ), 15 );
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_cart_add' ), 10, 3 );
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'capture_cart_data' ), 10, 3 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_cart_price' ), 20 );
        add_action( 'woocommerce_check_cart_items', array( $this, 'validate_cart_settings' ) );
        add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_data' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item' ), 10, 4 );
        add_shortcode( 'fj_rekab_selector', array( $this, 'shortcode_selector' ) );
    }
    public static function activate() {
        self::instance()->register_catalog();
        flush_rewrite_rules();
    }
    public static function deactivate() { flush_rewrite_rules(); }

    public function register_catalog() {
        register_post_type( 'fjr_setting', array(
            'labels' => array(
                'name' => 'رکاب‌ها', 'singular_name' => 'رکاب',
                'add_new' => 'افزودن رکاب', 'add_new_item' => 'افزودن رکاب جدید',
                'edit_item' => 'ویرایش رکاب', 'search_items' => 'جست‌وجوی رکاب‌ها',
                'menu_name' => 'مدیریت رکاب‌ها'
            ),
            'public' => false, 'show_ui' => true, 'show_in_menu' => true,
            'menu_icon' => 'dashicons-products', 'supports' => array( 'title', 'thumbnail' ),
            'show_in_rest' => false, 'capability_type' => 'post',
        ) );
        register_taxonomy( 'fjr_setting_cat', 'fjr_setting', array(
            'labels' => array( 'name' => 'دسته‌های رکاب', 'singular_name' => 'دسته رکاب', 'menu_name' => 'دسته‌بندی‌ها' ),
            'hierarchical' => true, 'show_ui' => true, 'show_admin_column' => true,
            'show_in_rest' => false,
        ) );
        $default_categories = array( 'رکاب زنانه', 'رکاب مردانه سایز کوچک', 'رکاب مردانه سایز بزرگ', 'گردن‌آویز', 'دستبند' );
        foreach ( $default_categories as $category_name ) {
            if ( ! term_exists( $category_name, 'fjr_setting_cat' ) ) {
                wp_insert_term( $category_name, 'fjr_setting_cat' );
            }
        }
    }

    public function add_meta_boxes() {
        add_meta_box( 'fjr_setting_data', 'مشخصات رکاب', array( $this, 'setting_metabox' ), 'fjr_setting', 'normal', 'high' );
        add_meta_box( 'fjr_product_settings', 'انتخاب رکاب‌های مجاز برای این نگین', array( $this, 'product_metabox' ), 'product', 'normal', 'default' );
    }

    public function setting_metabox( $post ) {
        wp_nonce_field( 'fjr_save_setting', 'fjr_setting_nonce' );
        $code = get_post_meta( $post->ID, '_fjr_code', true );
        $price = get_post_meta( $post->ID, '_fjr_price', true );
        $material = get_post_meta( $post->ID, '_fjr_material', true );
        $side = absint( get_post_meta( $post->ID, '_fjr_side_image', true ) );
        $top = absint( get_post_meta( $post->ID, '_fjr_top_image', true ) );
        $stock = get_post_meta( $post->ID, '_fjr_stock_status', true );
        if ( ! $stock ) { $stock = 'instock'; }
        ?>
        <div class="fjr-admin-fields">
            <p class="fjr-field-code"><label for="fjr_code"><strong>کد رکاب</strong></label><br>
            <input id="fjr_code" name="fjr_code" type="text" class="regular-text" value="<?php echo esc_attr( $code ); ?>" placeholder="پس از اولین ذخیره خودکار ساخته می‌شود" readonly></p>
            <p class="fjr-field-price"><label for="fjr_price"><strong>قیمت (واحد پول فروشگاه)</strong></label><br>
            <input id="fjr_price" name="fjr_price" type="number" min="0" step="1" class="regular-text" value="<?php echo esc_attr( $price ); ?>" required></p>
            <p class="fjr-field-material"><label for="fjr_material"><strong>جنس رکاب</strong></label><br>
            <input id="fjr_material" name="fjr_material" type="text" class="regular-text" value="<?php echo esc_attr( $material ); ?>" placeholder="مثلاً نقره ۹۲۵"></p>
            <p class="fjr-field-image fjr-field-top"><strong>تصویر نمای بالا (برای ترکیب با نگین)</strong><br>
            <input type="hidden" id="fjr_top_image" name="fjr_top_image" value="<?php echo esc_attr( $top ); ?>">
            <button type="button" class="button fjr-media-select" data-target="fjr_top_image">انتخاب تصویر نمای بالا</button>
            <span class="fjr-image-preview"><?php if ( $top ) { echo wp_get_attachment_image( $top, 'medium' ); } ?></span></p>
            <p class="fjr-field-image fjr-field-side"><strong>تصویر نمای پهلو</strong><br>
            <input type="hidden" id="fjr_side_image" name="fjr_side_image" value="<?php echo esc_attr( $side ); ?>">
            <button type="button" class="button fjr-media-select" data-target="fjr_side_image">انتخاب تصویر نمای پهلو</button>
            <span class="fjr-image-preview"><?php if ( $side ) { echo wp_get_attachment_image( $side, 'medium' ); } ?></span></p>
            <p class="fjr-field-stock"><label for="fjr_stock_status"><strong>وضعیت موجودی</strong></label><br>
            <select name="fjr_stock_status" id="fjr_stock_status">
                <option value="instock" <?php selected( $stock, 'instock' ); ?>>موجود</option>
                <option value="outofstock" <?php selected( $stock, 'outofstock' ); ?>>ناموجود</option>
            </select></p>
        </div>
        <?php
    }

    public function product_metabox( $post ) {
        wp_nonce_field( 'fjr_save_product', 'fjr_product_nonce' );
        $selected = get_post_meta( $post->ID, '_fjr_allowed_settings', true );
        if ( ! is_array( $selected ) ) { $selected = array(); }
        $selected_cats = get_post_meta( $post->ID, '_fjr_allowed_categories', true );
        $selected_cats = is_array( $selected_cats ) ? array_map( 'absint', $selected_cats ) : array();
        $terms = get_terms( array( 'taxonomy' => 'fjr_setting_cat', 'hide_empty' => false ) );
        echo '<p><strong>روش اول: انتخاب دسته‌های مجاز</strong></p><div class="fjr-admin-categories">';
        if ( ! is_wp_error( $terms ) ) { foreach ( $terms as $term ) {
            printf( '<label><input type="checkbox" name="fjr_allowed_categories[]" value="%1$d" %2$s> %3$s</label> ', absint( $term->term_id ), checked( in_array( $term->term_id, $selected_cats, true ), true, false ), esc_html( $term->name ) );
        } }
        echo '</div><p><strong>روش دوم: انتخاب رکاب‌های مشخص (در صورت انتخاب، بر دسته‌ها اولویت دارد)</strong></p>';
        $settings = get_posts( array( 'post_type' => 'fjr_setting', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
        echo '<p>برای انتخاب چند مورد از Ctrl یا Command استفاده کنید.</p>';
        echo '<select name="fjr_allowed_settings[]" multiple="multiple" style="width:100%;min-height:190px">';
        foreach ( $settings as $setting ) {
            $code = get_post_meta( $setting->ID, '_fjr_code', true );
            printf( '<option value="%1$d" %2$s>%3$s</option>', absint( $setting->ID ), selected( in_array( $setting->ID, array_map( 'absint', $selected ), true ), true, false ), esc_html( ( $code ? $code . ' — ' : '' ) . $setting->post_title ) );
        }
        echo '</select><p class="description">ابتدا رکاب‌ها را در منوی مدیریت رکاب‌ها ثبت و منتشر کنید.</p>';
    }

    public function save_setting( $post_id ) {
        if ( ! isset( $_POST['fjr_setting_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fjr_setting_nonce'] ) ), 'fjr_save_setting' ) ) { return; }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
        if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
        $fields = array(
            '_fjr_price' => isset( $_POST['fjr_price'] ) ? wc_format_decimal( wp_unslash( $_POST['fjr_price'] ) ) : '',
            '_fjr_material' => isset( $_POST['fjr_material'] ) ? sanitize_text_field( wp_unslash( $_POST['fjr_material'] ) ) : '',
            '_fjr_top_image' => isset( $_POST['fjr_top_image'] ) ? absint( $_POST['fjr_top_image'] ) : 0,
            '_fjr_side_image' => isset( $_POST['fjr_side_image'] ) ? absint( $_POST['fjr_side_image'] ) : 0,
            '_fjr_stock_status' => isset( $_POST['fjr_stock_status'] ) && 'outofstock' === $_POST['fjr_stock_status'] ? 'outofstock' : 'instock',
        );
        foreach ( $fields as $key => $value ) { update_post_meta( $post_id, $key, $value ); }
        if ( ! get_post_meta( $post_id, '_fjr_code', true ) ) {
            update_post_meta( $post_id, '_fjr_code', 'R' . str_pad( (string) $post_id, 5, '0', STR_PAD_LEFT ) );
        }
    }

    public function save_product_compatibility( $post_id ) {
        if ( ! isset( $_POST['fjr_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fjr_product_nonce'] ) ), 'fjr_save_product' ) ) { return; }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
        if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
        $ids = isset( $_POST['fjr_allowed_settings'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['fjr_allowed_settings'] ) ) ) ) ) : array();
        update_post_meta( $post_id, '_fjr_allowed_settings', $ids );
        $cats = isset( $_POST['fjr_allowed_categories'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['fjr_allowed_categories'] ) ) ) ) ) : array();
        update_post_meta( $post_id, '_fjr_allowed_categories', $cats );
    }

    private function get_allowed_setting_ids( $product_id ) {
        $ids = get_post_meta( $product_id, '_fjr_allowed_settings', true );
        if ( is_array( $ids ) && ! empty( $ids ) ) { return array_values( array_unique( array_map( 'absint', $ids ) ) ); }
        $cats = get_post_meta( $product_id, '_fjr_allowed_categories', true );
        if ( ! is_array( $cats ) || empty( $cats ) ) { return array(); }
        return array_map( 'absint', get_posts( array(
            'post_type' => 'fjr_setting', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids',
            'tax_query' => array( array( 'taxonomy' => 'fjr_setting_cat', 'field' => 'term_id', 'terms' => array_map( 'absint', $cats ) ) ),
        ) ) );
    }

    public function admin_assets( $hook ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || ! in_array( $screen->post_type, array( 'fjr_setting', 'product' ), true ) ) { return; }
        wp_enqueue_media();
        wp_enqueue_style( 'fjr-admin', FJR_URL . 'assets/css/admin.css', array(), FJR_VERSION );
        wp_enqueue_script( 'fjr-admin', FJR_URL . 'assets/js/admin.js', array( 'jquery' ), FJR_VERSION, true );
    }
    public function frontend_assets() {
        if ( ! function_exists( 'is_product' ) || ! is_product() ) { return; }
        wp_enqueue_style( 'fjr-front', FJR_URL . 'assets/css/frontend.css', array(), FJR_VERSION );
        wp_enqueue_script( 'fjr-front', FJR_URL . 'assets/js/frontend.js', array( 'jquery' ), FJR_VERSION, true );
        wp_localize_script( 'fjr-front', 'FJR_DATA', array( 'currency' => get_woocommerce_currency_symbol(), 'decimals' => wc_get_price_decimals(), 'choose' => 'لطفاً یک رکاب انتخاب کنید.' ) );
    }

    public function render_selector() {
        global $product;
        if ( ! $product instanceof WC_Product ) { return; }
        $ids = $this->get_allowed_setting_ids( $product->get_id() );
        if ( empty( $ids ) ) { return; }
        $settings = get_posts( array( 'post_type' => 'fjr_setting', 'post_status' => 'publish', 'post__in' => $ids, 'numberposts' => -1, 'orderby' => 'post__in' ) );
        if ( empty( $settings ) ) { return; }
        $filter_terms = get_terms( array( 'taxonomy' => 'fjr_setting_cat', 'hide_empty' => false, 'object_ids' => $ids ) );
        $base_price = (float) $product->get_price();
        echo '<section class="fjr-selector" data-product="' . esc_attr( $product->get_id() ) . '" data-base-price="' . esc_attr( wc_format_decimal( $base_price ) ) . '">';
        echo '<h3>انتخاب رکاب</h3><button type="button" class="button fjr-open-selector">انتخاب رکاب دلخواه برای این نگین</button>';
        echo '<input type="hidden" name="fjr_setting_id" class="fjr-selected-id" value="">';
        echo '<div class="fjr-selected-summary" aria-live="polite"></div>';
        echo '<div class="fjr-price-breakdown" hidden aria-live="polite"><div class="fjr-price-line"><span>قیمت نگین</span><strong class="fjr-gem-price">' . wp_kses_post( wc_price( $base_price ) ) . '</strong></div><div class="fjr-price-line"><span>قیمت رکاب</span><strong class="fjr-setting-price">—</strong></div><div class="fjr-price-total"><span>مجموع قیمت</span><strong class="fjr-total-price">' . wp_kses_post( wc_price( $base_price ) ) . '</strong></div></div>';
        echo '<div class="fjr-modal" hidden><div class="fjr-modal-backdrop"></div><div class="fjr-modal-panel" role="dialog" aria-modal="true" aria-label="انتخاب رکاب">';
        echo '<button type="button" class="fjr-close" aria-label="بستن">×</button><h3>رکاب مناسب نگین را انتخاب کنید</h3>';
        echo '<div class="fjr-filter-bar"><label class="screen-reader-text" for="fjr-setting-search">جست‌وجوی رکاب</label><input type="search" class="fjr-setting-search" id="fjr-setting-search" placeholder="جست‌وجو بر اساس نام یا کد رکاب…">';
        echo '<label class="screen-reader-text" for="fjr-setting-category">دسته‌بندی رکاب</label><select class="fjr-setting-category" id="fjr-setting-category"><option value="">همه دسته‌ها</option>';
        if ( ! is_wp_error( $filter_terms ) ) { foreach ( $filter_terms as $filter_term ) { printf( '<option value="%1$d">%2$s</option>', absint( $filter_term->term_id ), esc_html( $filter_term->name ) ); } }
        echo '</select><span class="fjr-result-count" aria-live="polite"></span></div><div class="fjr-cards">';
        foreach ( $settings as $setting ) {
            $price = (float) get_post_meta( $setting->ID, '_fjr_price', true );
            $material = get_post_meta( $setting->ID, '_fjr_material', true );
            $code = get_post_meta( $setting->ID, '_fjr_code', true );
            $top = absint( get_post_meta( $setting->ID, '_fjr_top_image', true ) );
            $side = absint( get_post_meta( $setting->ID, '_fjr_side_image', true ) );
            $stock = get_post_meta( $setting->ID, '_fjr_stock_status', true );
            $preview = absint( get_post_meta( $product->get_id(), '_fjr_preview_' . $setting->ID, true ) );
            $setting_terms = get_the_terms( $setting->ID, 'fjr_setting_cat' );
            $setting_category_ids = ( ! is_wp_error( $setting_terms ) && $setting_terms ) ? wp_list_pluck( $setting_terms, 'term_id' ) : array();
            echo '<article class="fjr-card" data-id="' . esc_attr( $setting->ID ) . '" data-price="' . esc_attr( $price ) . '" data-name="' . esc_attr( $setting->post_title ) . '" data-code="' . esc_attr( $code ) . '" data-category="' . esc_attr( implode( ',', array_map( 'absint', $setting_category_ids ) ) ) . '" data-preview="' . esc_url( $preview ? wp_get_attachment_image_url( $preview, 'large' ) : '' ) . '">';
            echo '<div class="fjr-card-images">';
            if ( $preview ) {
                $preview_full = wp_get_attachment_image_url( $preview, 'full' );
                echo '<div class="fjr-card-image fjr-card-image-preview"><span>ترکیب نگین و رکاب</span><button type="button" class="fjr-zoom-image" data-full="' . esc_url( $preview_full ) . '" aria-label="بزرگ‌نمایی ترکیب نگین و رکاب">' . wp_get_attachment_image( $preview, 'medium', false, array( 'class' => 'fjr-preview-image' ) ) . '</button></div>';
            } elseif ( $top ) {
                $top_full = wp_get_attachment_image_url( $top, 'full' );
                echo '<div class="fjr-card-image"><span>نمای بالا</span><button type="button" class="fjr-zoom-image" data-full="' . esc_url( $top_full ) . '" aria-label="بزرگ‌نمایی نمای بالای رکاب">' . wp_get_attachment_image( $top, 'medium', false, array( 'class' => 'fjr-preview-image' ) ) . '</button></div>';
            }
            if ( $side ) {
                $side_full = wp_get_attachment_image_url( $side, 'full' );
                echo '<div class="fjr-card-image"><span>نمای پهلو</span><button type="button" class="fjr-zoom-image" data-full="' . esc_url( $side_full ) . '" aria-label="بزرگ‌نمایی نمای پهلوی رکاب">' . wp_get_attachment_image( $side, 'medium', false, array( 'class' => 'fjr-side-image' ) ) . '</button></div>';
            }
            echo '</div><h4>' . esc_html( $setting->post_title ) . '</h4>';
            echo '<p>' . esc_html( $code ) . ( $material ? ' · ' . esc_html( $material ) : '' ) . '</p>';
            echo '<p class="fjr-price">' . wp_kses_post( wc_price( $price ) ) . '</p>';
            if ( 'outofstock' === $stock ) { echo '<span class="fjr-out">ناموجود</span>'; }
            else { echo '<button type="button" class="button fjr-choose">انتخاب این رکاب</button>'; }
            echo '</article>';
        }
        echo '</div></div></div></section>';
    }

    public function shortcode_selector( $atts ) {
        if ( ! function_exists( 'is_product' ) || ! is_product() ) { return ''; }
        ob_start(); $this->render_selector(); return ob_get_clean();
    }

    public function validate_cart_add( $passed, $product_id, $quantity ) {
        $allowed = $this->get_allowed_setting_ids( $product_id );
        if ( empty( $allowed ) ) { return $passed; }
        $setting_id = isset( $_POST['fjr_setting_id'] ) ? absint( wp_unslash( $_POST['fjr_setting_id'] ) ) : 0;
        // Ring selection is optional; validate only when the customer selected one.
        if ( ! $setting_id ) { return $passed; }
        if ( ! in_array( $setting_id, array_map( 'absint', $allowed ), true ) ) {
            wc_add_notice( 'رکاب انتخاب‌شده برای این نگین مجاز نیست.', 'error' ); return false;
        }
        if ( 'publish' !== get_post_status( $setting_id ) || 'outofstock' === get_post_meta( $setting_id, '_fjr_stock_status', true ) ) {
            wc_add_notice( 'رکاب انتخاب‌شده در حال حاضر قابل سفارش نیست.', 'error' ); return false;
        }
        return $passed;
    }

    public function capture_cart_data( $cart_item_data, $product_id, $variation_id ) {
        $allowed = $this->get_allowed_setting_ids( $product_id );
        if ( empty( $allowed ) || empty( $_POST['fjr_setting_id'] ) ) { return $cart_item_data; }
        $id = absint( wp_unslash( $_POST['fjr_setting_id'] ) );
        if ( ! in_array( $id, array_map( 'absint', $allowed ), true ) ) { return $cart_item_data; }
        $cart_product = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $cart_product ) { return $cart_item_data; }
        $cart_item_data['fjr_setting_id'] = $id;
        $cart_item_data['fjr_base_price'] = (float) $cart_product->get_price( 'edit' );
        $cart_item_data['fjr_setting_price'] = (float) get_post_meta( $id, '_fjr_price', true );
        $cart_item_data['fjr_setting_name'] = get_the_title( $id );
        $cart_item_data['fjr_setting_code'] = get_post_meta( $id, '_fjr_code', true );
        $cart_item_data['fjr_unique_key'] = md5( $product_id . ':' . $id . ':' . wp_rand() );
        return $cart_item_data;
    }

    public function apply_cart_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) { return; }
        if ( ! $cart instanceof WC_Cart ) { return; }
        foreach ( $cart->get_cart() as $item ) {
            if ( isset( $item['fjr_setting_id'], $item['fjr_setting_price'] ) && isset( $item['data'] ) ) {
                $base = isset( $item['fjr_base_price'] ) ? (float) $item['fjr_base_price'] : (float) $item['data']->get_price( 'edit' );
                $setting_id = absint( $item['fjr_setting_id'] );
                // Use the price snapshot captured when the item entered the cart.
                // This keeps cart display, checkout totals and order metadata consistent.
                $setting_price = isset( $item['fjr_setting_price'] ) ? (float) $item['fjr_setting_price'] : 0;
                $item['data']->set_price( $base + max( 0, $setting_price ) );
            }
        }
    }

    public function validate_cart_settings() {
        if ( ! WC()->cart ) { return; }
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            if ( empty( $cart_item['fjr_setting_id'] ) ) { continue; }
            $setting_id = absint( $cart_item['fjr_setting_id'] );
            if ( 'fjr_setting' !== get_post_type( $setting_id ) || 'publish' !== get_post_status( $setting_id ) || 'outofstock' === get_post_meta( $setting_id, '_fjr_stock_status', true ) ) {
                wc_add_notice( 'یکی از رکاب‌های انتخاب‌شده دیگر قابل سفارش نیست. لطفاً آن را از سبد خرید حذف کنید و دوباره انتخاب کنید.', 'error' );
                break;
            }
        }
    }

    public function display_cart_data( $item_data, $cart_item ) {
        if ( ! empty( $cart_item['fjr_setting_id'] ) ) {
            $item_data[] = array( 'key' => 'رکاب', 'value' => esc_html( $cart_item['fjr_setting_name'] . ' (' . $cart_item['fjr_setting_code'] . ')' ) );
            $item_data[] = array( 'key' => 'قیمت رکاب', 'value' => wc_price( $cart_item['fjr_setting_price'] ) );
        }
        return $item_data;
    }

    public function save_order_item( $item, $cart_item_key, $values, $order ) {
        if ( empty( $values['fjr_setting_id'] ) ) { return; }
        $item->add_meta_data( 'رکاب انتخابی', $values['fjr_setting_name'], true );
        $item->add_meta_data( 'کد رکاب', $values['fjr_setting_code'], true );
        $item->add_meta_data( 'قیمت رکاب', wc_price( $values['fjr_setting_price'] ), true );
        $item->add_meta_data( '_fjr_setting_id', absint( $values['fjr_setting_id'] ), true );
    }
}
} // End FJR_Plugin class_exists guard.
add_action( 'plugins_loaded', function() {
    if ( class_exists( 'WooCommerce' ) ) { FJR_Plugin::instance(); }
}, 20 );
register_activation_hook( __FILE__, array( 'FJR_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'FJR_Plugin', 'deactivate' ) );
