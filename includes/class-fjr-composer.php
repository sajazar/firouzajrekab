<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Admin-side PNG composer. Each product can have an individual composite for
 * each compatible ring setting. The browser canvas is used for positioning;
 * the resulting PNG is stored in the WordPress Media Library.
 */
final class FJR_Composer {
    private static $instance = null;
    public static function instance() {
        if ( null === self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }
    private function __construct() {
        add_action( 'add_meta_boxes_product', array( $this, 'add_box' ), 30 );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'wp_ajax_fjr_save_composite', array( $this, 'save_composite' ) );
    }
    public function add_box() {
        add_meta_box( 'fjr_visual_composer', 'استودیو ساخت پیش‌نمایش نگین و رکاب', array( $this, 'render' ), 'product', 'normal', 'low' );
    }
    public function assets( $hook ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'product' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
        wp_enqueue_media();
        wp_enqueue_style( 'fjr-composer', FJR_URL . 'assets/css/composer.css', array(), FJR_VERSION );
        wp_enqueue_script( 'fjr-composer', FJR_URL . 'assets/js/composer.js', array( 'jquery' ), FJR_VERSION, true );
        wp_localize_script( 'fjr-composer', 'FJRComposer', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'fjr_save_composite' ),
            'productId' => get_the_ID(),
            'saved' => 'پیش‌نمایش با موفقیت در کتابخانه رسانه ذخیره شد.',
            'error' => 'ذخیره تصویر انجام نشد. دوباره تلاش کنید.',
            'chooseGem' => 'برای ساخت پیش‌نمایش، تصویر نگین را انتخاب کنید.',
        ) );
    }
    public function render( $post ) {
        $ids = get_post_meta( $post->ID, '_fjr_allowed_settings', true );
        $ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();
        if ( empty( $ids ) ) {
            $cats = get_post_meta( $post->ID, '_fjr_allowed_categories', true );
            $cats = is_array( $cats ) ? array_map( 'absint', $cats ) : array();
            if ( $cats ) { $ids = array_map( 'absint', get_posts( array( 'post_type' => 'fjr_setting', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'fjr_setting_cat', 'field' => 'term_id', 'terms' => $cats ) ) ) ) ); }
        }
        $settings = $ids ? get_posts( array( 'post_type' => 'fjr_setting', 'post_status' => 'publish', 'post__in' => $ids, 'numberposts' => -1, 'orderby' => 'post__in' ) ) : array();
        $gem = get_the_post_thumbnail_url( $post->ID, 'full' );
        $previews = get_post_meta( $post->ID, '_fjr_preview_map', true );
        $previews = is_array( $previews ) ? $previews : array();
        wp_nonce_field( 'fjr_composer_box', 'fjr_composer_box_nonce' );
        ?>
        <div class="fjr-composer" dir="rtl">
            <div class="fjr-composer-intro"><strong>پیش‌نمایش اختصاصی هر رکاب برای همین نگین</strong><p>ابتدا تصویر اصلی نگین را در بخش «تصویر محصول» وردپرس قرار دهید. سپس رکاب را انتخاب کنید، نگین را روی نمای بالای رکاب جابه‌جا و اندازه‌اش را تنظیم کنید و خروجی PNG را ذخیره کنید.</p></div>
            <?php if ( ! $gem ) : ?><div class="notice notice-warning inline"><p>برای شروع، تصویر محصول (نگین) را انتخاب و محصول را ذخیره کنید.</p></div><?php endif; ?>
            <?php if ( empty( $settings ) ) : ?><p>ابتدا در بخش «انتخاب رکاب‌های مجاز» یک یا چند رکاب را انتخاب و محصول را ذخیره کنید.</p><?php else : ?>
            <div class="fjr-composer-toolbar">
                <label>رکاب موردنظر
                    <select id="fjr-composer-setting">
                        <?php foreach ( $settings as $setting ) :
                            $top_id = absint( get_post_meta( $setting->ID, '_fjr_top_image', true ) );
                            $top_url = $top_id ? wp_get_attachment_image_url( $top_id, 'full' ) : '';
                            $saved_id = isset( $previews[ $setting->ID ] ) ? absint( $previews[ $setting->ID ] ) : 0;
                            printf( '<option value="%1$d" data-top="%2$s" data-saved="%3$s">%4$s</option>', absint( $setting->ID ), esc_url( $top_url ), esc_url( $saved_id ? wp_get_attachment_image_url( $saved_id, 'large' ) : '' ), esc_html( get_post_meta( $setting->ID, '_fjr_code', true ) . ' — ' . $setting->post_title ) );
                        endforeach; ?>
                    </select>
                </label>
                <button type="button" class="button" id="fjr-gem-upload">انتخاب تصویر PNG نگین</button>
                <span class="fjr-composer-hint">برای بهترین نتیجه، PNG شفاف و نمای روبه‌روی نگین استفاده کنید.</span>
            </div>
            <div class="fjr-composer-workspace">
                <div class="fjr-composer-stage-wrap"><canvas id="fjr-composer-canvas" width="900" height="650" aria-label="محیط تنظیم موقعیت نگین"></canvas></div>
                <aside class="fjr-composer-controls">
                    <label>اندازه نگین <output id="fjr-scale-value">25%</output><input id="fjr-gem-scale" type="range" min="5" max="90" value="25"></label>
                    <label>چرخش نگین <output id="fjr-rotate-value">0°</output><input id="fjr-gem-rotate" type="range" min="-180" max="180" value="0"></label>
                    <label>کج‌کردن از پهلو <output id="fjr-skew-value">0°</output><input id="fjr-gem-skew" type="range" min="-45" max="45" value="0"></label>
                    <label>فشرده‌سازی از بالا <output id="fjr-squash-value">100%</output><input id="fjr-gem-squash" type="range" min="40" max="140" value="100"></label>
                    <p class="fjr-handle-help">دستگیره‌های دور نگین: گوشه‌ها برای تغییر اندازه، دستگیره بالایی برای چرخش و دستگیره کناری برای کج‌کردن.</p>
                    <div class="fjr-control-buttons"><button type="button" class="button" id="fjr-center-gem">مرکز کردن نگین</button><button type="button" class="button" id="fjr-reset-gem">بازنشانی</button></div>
                    <button type="button" class="button button-primary button-large" id="fjr-save-composite" <?php disabled( ! $gem ); ?>>ذخیره پیش‌نمایش این رکاب</button>
                    <p id="fjr-composer-status" role="status" aria-live="polite"></p>
                    <div class="fjr-saved-preview-block"><strong>پیش‌نمایش ذخیره‌شده</strong><div id="fjr-saved-preview" aria-live="polite"><?php
                        $current_id = isset( $previews[ $settings[0]->ID ] ) ? absint( $previews[ $settings[0]->ID ] ) : 0;
                        if ( $current_id ) { echo wp_get_attachment_image( $current_id, 'medium' ); }
                    ?></div></div>
                </aside>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    public function save_composite() {
        check_ajax_referer( 'fjr_save_composite', 'nonce' );
        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $setting_id = isset( $_POST['setting_id'] ) ? absint( $_POST['setting_id'] ) : 0;
        if ( ! $product_id || ! $setting_id || ! current_user_can( 'edit_post', $product_id ) ) {
            wp_send_json_error( array( 'message' => 'دسترسی یا اطلاعات درخواست معتبر نیست.' ), 403 );
        }
        $allowed = get_post_meta( $product_id, '_fjr_allowed_settings', true );
        $allowed = is_array( $allowed ) ? array_map( 'absint', $allowed ) : array();
        if ( empty( $allowed ) ) {
            $cats = get_post_meta( $product_id, '_fjr_allowed_categories', true );
            $cats = is_array( $cats ) ? array_map( 'absint', $cats ) : array();
            if ( $cats ) { $allowed = array_map( 'absint', get_posts( array( 'post_type' => 'fjr_setting', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'fjr_setting_cat', 'field' => 'term_id', 'terms' => $cats ) ) ) ) ); }
        }
        if ( ! in_array( $setting_id, $allowed, true ) ) {
            wp_send_json_error( array( 'message' => 'این رکاب برای محصول انتخاب نشده است.' ), 400 );
        }
        $data = isset( $_POST['image'] ) ? (string) wp_unslash( $_POST['image'] ) : '';
        if ( ! preg_match( '#^data:image/png;base64,#', $data ) ) {
            wp_send_json_error( array( 'message' => 'خروجی باید تصویر PNG باشد.' ), 400 );
        }
        $binary = base64_decode( substr( $data, strpos( $data, ',' ) + 1 ), true );
        if ( false === $binary || strlen( $binary ) > 8 * MB_IN_BYTES ) {
            wp_send_json_error( array( 'message' => 'حجم تصویر نامعتبر یا بیش از حد مجاز است.' ), 400 );
        }
        $info = getimagesizefromstring( $binary );
        if ( ! $info || IMAGETYPE_PNG !== $info[2] || empty( $info[0] ) || empty( $info[1] ) || $info[0] > 5000 || $info[1] > 5000 ) {
            wp_send_json_error( array( 'message' => 'فایل PNG معتبر نیست یا ابعاد آن بیش از حد مجاز است.' ), 400 );
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $upload = wp_upload_bits( 'fjr-preview-product-' . $product_id . '-setting-' . $setting_id . '.png', null, $binary );
        if ( ! empty( $upload['error'] ) ) {
            wp_send_json_error( array( 'message' => $upload['error'] ), 500 );
        }
        $attachment_id = wp_insert_attachment( array(
            'post_mime_type' => 'image/png',
            'post_title' => 'پیش‌نمایش نگین و رکاب ' . get_post_meta( $setting_id, '_fjr_code', true ),
            'post_status' => 'inherit',
            'post_parent' => $product_id,
        ), $upload['file'], $product_id );
        if ( is_wp_error( $attachment_id ) ) {
            if ( file_exists( $upload['file'] ) ) { wp_delete_file( $upload['file'] ); }
            wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ), 500 );
        }
        wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
        $map = get_post_meta( $product_id, '_fjr_preview_map', true );
        $map = is_array( $map ) ? $map : array();
        $old_id = isset( $map[ $setting_id ] ) ? absint( $map[ $setting_id ] ) : 0;
        $map[ $setting_id ] = absint( $attachment_id );
        update_post_meta( $product_id, '_fjr_preview_map', $map );
        update_post_meta( $product_id, '_fjr_preview_' . $setting_id, absint( $attachment_id ) );
        if ( $old_id && $old_id !== $attachment_id ) {
            // Keep the previous image in Media Library to avoid breaking historic orders/content.
        }
        wp_send_json_success( array( 'id' => $attachment_id, 'url' => wp_get_attachment_image_url( $attachment_id, 'large' ), 'thumb' => wp_get_attachment_image_url( $attachment_id, 'medium' ) ) );
    }
}
add_action( 'plugins_loaded', array( 'FJR_Composer', 'instance' ), 25 );
