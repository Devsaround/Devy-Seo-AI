<?php
/**
 * Plugin Name:       Devy Alt Text
 * Description:       Writes image alt text with an AI model that runs in your browser. Images never leave your site and no API key is needed.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            DevsAround
 * Author URI:        https://devsaround.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       devy-alt-text
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const DEVY_ALT_TEXT_VERSION = '1.0.0';
const DEVY_ALT_TEXT_BATCH   = 50; // images per page load; the model takes seconds per image

add_action( 'admin_menu', function () {
    $hook = add_media_page( __( 'Devy Alt Text', 'devy-alt-text' ), __( 'Devy Alt Text', 'devy-alt-text' ), 'upload_files', 'devy-alt-text', 'devy_alt_text_page' );
    add_action( 'load-' . $hook, function () {
        wp_enqueue_script_module( 'devy-alt-text', plugins_url( 'assets/devy-alt-text.js', __FILE__ ), array(), DEVY_ALT_TEXT_VERSION );
    } );
} );

/** Images with no alt text, oldest first. */
function devy_alt_text_missing() {
    return get_posts( array(
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'post_status'    => 'inherit',
        'posts_per_page' => DEVY_ALT_TEXT_BATCH,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => array(
            'relation' => 'OR',
            array( 'key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS' ),
            array( 'key' => '_wp_attachment_image_alt', 'value' => '' ),
        ),
    ) );
}

function devy_alt_text_page() {
    $images = devy_alt_text_missing();
    ?>
    <div class="wrap" id="devy-alt-text" data-rest="<?php echo esc_url( rest_url() ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
        <h1><?php esc_html_e( 'Devy Alt Text', 'devy-alt-text' ); ?></h1>
        <p><?php esc_html_e( 'An AI model runs in this browser tab and suggests alt text. Your images are not uploaded anywhere. The first run downloads the model (about 260 MB) from Hugging Face; after that it is cached.', 'devy-alt-text' ); ?></p>
        <?php if ( ! $images ) : ?>
            <p><strong><?php esc_html_e( 'Every image has alt text.', 'devy-alt-text' ); ?></strong></p>
        <?php else : ?>
            <p>
                <button type="button" class="button button-primary" data-generate><?php esc_html_e( 'Suggest alt text', 'devy-alt-text' ); ?></button>
                <button type="button" class="button" data-save disabled><?php esc_html_e( 'Save all', 'devy-alt-text' ); ?></button>
            </p>
            <p role="status" aria-live="polite" data-status></p>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e( 'Image', 'devy-alt-text' ); ?></th><th><?php esc_html_e( 'Alt text', 'devy-alt-text' ); ?></th></tr></thead>
                <tbody>
                <?php foreach ( $images as $image ) :
                    $src    = wp_get_attachment_image_url( $image->ID, 'large' ); // the model reads 768 px; 'medium' (300 px) loses detail
                    $parent = $image->post_parent ? get_the_title( $image->post_parent ) : '';
                    ?>
                    <tr data-id="<?php echo esc_attr( $image->ID ); ?>" data-url="<?php echo esc_url( $src ); ?>" data-title="<?php echo esc_attr( $parent ); ?>">
                        <td><img src="<?php echo esc_url( wp_get_attachment_image_url( $image->ID, 'thumbnail' ) ); ?>" alt="" width="80" height="80" style="object-fit: cover;" /><br /><?php echo esc_html( get_the_title( $image ) ); ?></td>
                        <td><label class="screen-reader-text" for="devy-alt-<?php echo esc_attr( $image->ID ); ?>"><?php esc_html_e( 'Alt text', 'devy-alt-text' ); ?></label>
                            <input type="text" class="large-text" id="devy-alt-<?php echo esc_attr( $image->ID ); ?>" maxlength="250" /></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}
