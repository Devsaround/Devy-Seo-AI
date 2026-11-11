<?php
/**
 * Plugin Name: AI Alt Genius - HuggingFace Edition
 * Description: Automatically generates alt text for images using HuggingFace's free image captioning API.
 * Version: 1.0
 * Author: DevsAround
 * Author URI: https://devsaround.com
 * Plugin URI: https://devsaround.com/plugins/ai-alt-genius
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-alt-genius
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

// HuggingFace API token: set it in wp-config.php, never in this file.
// define('HUGGINGFACE_API_TOKEN', 'hf_...');
if (!defined('HUGGINGFACE_API_TOKEN')) {
    define('HUGGINGFACE_API_TOKEN', 'YOUR_HUGGINGFACE_API_TOKEN');
}

// Add settings page
add_action('admin_menu', 'ai_alt_genius_hf_add_settings_page');
function ai_alt_genius_hf_add_settings_page() {
    add_options_page(
        'AI Alt Genius Settings',
        'AI Alt Genius',
        'manage_options',
        'ai-alt-genius-settings',
        'ai_alt_genius_hf_settings_page'
    );
}

// Settings page content
function ai_alt_genius_hf_settings_page() {
    // Handle form submission for bulk processing
    if (isset($_POST['ai_alt_genius_bulk_process']) && check_admin_referer('ai_alt_genius_bulk_process')) {
        $processed = ai_alt_genius_hf_process_all_images();
        ?>
        <div class="notice notice-success">
            <p>AI Alt Genius: Successfully processed <?php echo $processed; ?> images.</p>
        </div>
        <?php
    }
    
    ?>
    <div class="wrap">
        <h1>AI Alt Genius - HuggingFace Edition</h1>
        <p>This plugin automatically generates alt text for images using HuggingFace's image captioning API.</p>
        <p>Your API token is configured and the plugin is ready to use.</p>
        <p>Simply upload images to your media library, and alt text will be automatically generated.</p>
        
        <h2>Process Existing Images</h2>
        <p>Click the button below to generate alt text for all existing images in your media library.</p>
        <form method="post" action="">
            <?php wp_nonce_field('ai_alt_genius_bulk_process'); ?>
            <input type="submit" name="ai_alt_genius_bulk_process" class="button button-primary" value="Process All Images" />
        </form>

        <div class="card" style="max-width: 100%; margin-top: 20px;">
            <h2>About AI Alt Genius</h2>
            <p>AI Alt Genius is developed by <a href="https://devsaround.com" target="_blank">DevsAround</a>, a leading WordPress development company.</p>
            <p>For support, feature requests, or custom development, please visit our <a href="https://devsaround.com/contact" target="_blank">website</a>.</p>
        </div>
    </div>
    <?php
}

// Process all existing images
function ai_alt_genius_hf_process_all_images() {
    $args = array(
        'post_type' => 'attachment',
        'post_mime_type' => 'image',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
    );
    
    $images = get_posts($args);
    $processed = 0;
    
    foreach ($images as $image) {
        $attachment_id = $image->ID;
        $file = get_attached_file($attachment_id);
        
        // Skip if file doesn't exist
        if (!file_exists($file)) {
            continue;
        }
        
        $image_data = file_get_contents($file);
        
        // Skip if image data couldn't be read
        if ($image_data === false) {
            continue;
        }
        
        // Make API request to HuggingFace
        $response = wp_remote_post('https://api-inference.huggingface.co/models/nlpconnect/vit-gpt2-image-captioning', [
            'headers' => [
                'Authorization' => 'Bearer ' . HUGGINGFACE_API_TOKEN,
                'Content-Type' => 'application/octet-stream'
            ],
            'body' => $image_data,
            'timeout' => 60
        ]);
        
        // Skip if API request failed
        if (is_wp_error($response)) {
            continue;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        // Update alt text if generated text is available
        if (isset($data[0]['generated_text'])) {
            $alt_text = sanitize_text_field($data[0]['generated_text']);
            update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt_text);
            $processed++;
        }
    }
    
    return $processed;
}

// Add settings link to plugins page
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'ai_alt_genius_hf_add_settings_link');
function ai_alt_genius_hf_add_settings_link($links) {
    $settings_link = '<a href="' . admin_url('options-general.php?page=ai-alt-genius-settings') . '">Settings</a>';
    $devsaround_link = '<a href="https://devsaround.com" target="_blank" style="color: #2271b1; font-weight: 600;">DevsAround</a>';
    array_unshift($links, $settings_link);
    array_unshift($links, $devsaround_link);
    return $links;
}

// Generate alt text when an image is uploaded
add_action('add_attachment', 'ai_alt_genius_hf_generate_alt_text');

function ai_alt_genius_hf_generate_alt_text($attachment_id) {
    $attachment = get_post($attachment_id);
    $mime_type = get_post_mime_type($attachment);

    // Only process images
    if (strpos($mime_type, 'image/') !== 0) return;

    $file = get_attached_file($attachment_id);
    
    // Check if file exists
    if (!file_exists($file)) {
        error_log('AI Alt Genius: File not found for attachment ID ' . $attachment_id);
        return;
    }
    
    $image_data = file_get_contents($file);
    
    // Check if image data was retrieved successfully
    if ($image_data === false) {
        error_log('AI Alt Genius: Failed to read image file for attachment ID ' . $attachment_id);
        return;
    }

    // Make API request to HuggingFace
    $response = wp_remote_post('https://api-inference.huggingface.co/models/nlpconnect/vit-gpt2-image-captioning', [
        'headers' => [
            'Authorization' => 'Bearer ' . HUGGINGFACE_API_TOKEN,
            'Content-Type' => 'application/octet-stream'
        ],
        'body' => $image_data,
        'timeout' => 60
    ]);

    // Check for errors
    if (is_wp_error($response)) {
        error_log('AI Alt Genius: API request failed - ' . $response->get_error_message());
        return;
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    // Check if response contains generated text
    if (isset($data[0]['generated_text'])) {
        $alt_text = sanitize_text_field($data[0]['generated_text']);
        update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt_text);
        
        // Log success
        error_log('AI Alt Genius: Successfully generated alt text for attachment ID ' . $attachment_id);
    } else {
        error_log('AI Alt Genius: No generated text found in API response for attachment ID ' . $attachment_id);
    }
}

// Add admin notice if API token is not set
add_action('admin_notices', 'ai_alt_genius_hf_admin_notices');
function ai_alt_genius_hf_admin_notices() {
    if (HUGGINGFACE_API_TOKEN === 'YOUR_HUGGINGFACE_API_TOKEN') {
        ?>
        <div class="notice notice-error">
            <p>AI Alt Genius: Please add your HuggingFace API token to wp-config.php: define('HUGGINGFACE_API_TOKEN', 'hf_...');</p>
        </div>
        <?php
    }
}

// Add "Generate Alt Text" button to the attachment details sidebar
add_action('add_meta_boxes', 'ai_alt_genius_hf_add_meta_box');
function ai_alt_genius_hf_add_meta_box() {
    add_meta_box(
        'ai_alt_genius_meta_box',
        'AI Alt Genius',
        'ai_alt_genius_hf_meta_box_callback',
        'attachment',
        'side',
        'high'
    );
}

function ai_alt_genius_hf_meta_box_callback($post) {
    // Only show for images
    if (strpos($post->post_mime_type, 'image/') !== 0) {
        echo '<p>This feature is only available for images.</p>';
        return;
    }
    
    ?>
    <p>Generate alt text for this image using AI.</p>
    <button type="button" class="button button-primary ai-alt-genius-generate-sidebar" data-attachment-id="<?php echo $post->ID; ?>">Generate Alt Text</button>
    <span class="spinner ai-alt-genius-spinner-sidebar" style="float:none; margin-top:0;"></span>
    <div class="ai-alt-genius-result-sidebar" style="margin-top:5px;"></div>
    
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        $('.ai-alt-genius-generate-sidebar').on('click', function() {
            var button = $(this);
            var spinner = button.next('.ai-alt-genius-spinner-sidebar');
            var result = button.next('.ai-alt-genius-spinner-sidebar').next('.ai-alt-genius-result-sidebar');
            var attachmentId = button.data('attachment-id');
            
            // Show spinner
            spinner.addClass('is-active');
            result.html('');
            
            // Make AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ai_alt_genius_generate_alt_text',
                    attachment_id: attachmentId,
                    nonce: '<?php echo wp_create_nonce('ai_alt_genius_generate_alt_text'); ?>'
                },
                success: function(response) {
                    spinner.removeClass('is-active');
                    
                    if (response.success) {
                        result.html('<div class="notice notice-success inline"><p>' + response.data.message + '</p></div>');
                        // Update the alt text field if it exists
                        if ($('#attachment_image_alt').length) {
                            $('#attachment_image_alt').val(response.data.alt_text);
                        }
                    } else {
                        result.html('<div class="notice notice-error inline"><p>Error: ' + response.data.message + '</p></div>');
                    }
                },
                error: function() {
                    spinner.removeClass('is-active');
                    result.html('<div class="notice notice-error inline"><p>Error: Failed to connect to the server.</p></div>');
                }
            });
        });
    });
    </script>
    <?php
}

// AJAX handler for generating alt text
add_action('wp_ajax_ai_alt_genius_generate_alt_text', 'ai_alt_genius_hf_ajax_generate_alt_text');
function ai_alt_genius_hf_ajax_generate_alt_text() {
    // Check nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ai_alt_genius_generate_alt_text')) {
        wp_send_json_error(array('message' => 'Security check failed.'));
    }
    
    // Check if attachment ID is provided
    if (!isset($_POST['attachment_id']) || !is_numeric($_POST['attachment_id'])) {
        wp_send_json_error(array('message' => 'Invalid attachment ID.'));
    }
    
    $attachment_id = intval($_POST['attachment_id']);
    $attachment = get_post($attachment_id);
    
    // Check if attachment exists and is an image
    if (!$attachment || strpos($attachment->post_mime_type, 'image/') !== 0) {
        wp_send_json_error(array('message' => 'Attachment not found or not an image.'));
    }
    
    $file = get_attached_file($attachment_id);
    
    // Check if file exists
    if (!file_exists($file)) {
        wp_send_json_error(array('message' => 'Image file not found.'));
    }
    
    $image_data = file_get_contents($file);

    // Check if image data was retrieved successfully
    if ($image_data === false) {
        wp_send_json_error(array('message' => 'Failed to read image file.'));
    }
    
    // Make API request to HuggingFace
    $response = wp_remote_post('https://api-inference.huggingface.co/models/nlpconnect/vit-gpt2-image-captioning', [
        'headers' => [
            'Authorization' => 'Bearer ' . HUGGINGFACE_API_TOKEN,
            'Content-Type' => 'application/octet-stream'
        ],
        'body' => $image_data,
        'timeout' => 60
    ]);

    // Check for errors
    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'API request failed: ' . $response->get_error_message()));
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    // Check if response contains generated text
    if (isset($data[0]['generated_text'])) {
        $alt_text = sanitize_text_field($data[0]['generated_text']);
        
        // Update the attachment metadata
        $attachment_data = array(
            'ID' => $attachment_id,
            'post_title' => $attachment->post_title,
            'post_content' => $attachment->post_content,
            'post_excerpt' => $alt_text
        );
        
        // Update the post
        $update_result = wp_update_post($attachment_data);
        
        if (is_wp_error($update_result)) {
            wp_send_json_error(array('message' => 'Failed to update attachment: ' . $update_result->get_error_message()));
        }
        
        // Update the alt text meta
        update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt_text);
        
        // Clear the attachment cache
        clean_attachment_cache($attachment_id);
        
        wp_send_json_success(array(
            'message' => 'Alt text generated successfully!',
            'alt_text' => $alt_text,
            'attachment_id' => $attachment_id
        ));
    } else {
        wp_send_json_error(array('message' => 'No alt text generated. API response did not contain generated text.'));
    }
}

// Add "Generate Alt Text" button to media library list view
add_filter('media_row_actions', 'ai_alt_genius_hf_add_row_action', 10, 2);
function ai_alt_genius_hf_add_row_action($actions, $post) {
    // Only add action for images
    if (strpos($post->post_mime_type, 'image/') === 0) {
        $actions['ai_alt_genius_generate'] = sprintf(
            '<a href="#" class="ai-alt-genius-generate-list" data-attachment-id="%d">%s</a>',
            $post->ID,
            __('Generate Alt Text', 'ai-alt-genius')
        );
    }
    return $actions;
}

// Add JavaScript for the list view generate button
add_action('admin_footer', 'ai_alt_genius_hf_admin_footer_scripts_list');
function ai_alt_genius_hf_admin_footer_scripts_list() {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'upload') {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.ai-alt-genius-generate-list').on('click', function(e) {
                e.preventDefault();
                
                var link = $(this);
                var attachmentId = link.data('attachment-id');
                var row = link.closest('tr');
                
                // Add loading indicator
                row.addClass('ai-alt-genius-loading');
                
                // Make AJAX request
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ai_alt_genius_generate_alt_text',
                        attachment_id: attachmentId,
                        nonce: '<?php echo wp_create_nonce('ai_alt_genius_generate_alt_text'); ?>'
                    },
                    success: function(response) {
                        row.removeClass('ai-alt-genius-loading');
                        
                        if (response.success) {
                            // Show success message
                            var message = $('<div class="notice notice-success inline"><p>' + response.data.message + '</p></div>');
                            row.find('.column-title').append(message);
                            
                            // Remove message after 3 seconds
                            setTimeout(function() {
                                message.fadeOut(function() {
                                    $(this).remove();
                                });
                            }, 3000);
                        } else {
                            // Show error message
                            var message = $('<div class="notice notice-error inline"><p>Error: ' + response.data.message + '</p></div>');
                            row.find('.column-title').append(message);
                            
                            // Remove message after 3 seconds
                            setTimeout(function() {
                                message.fadeOut(function() {
                                    $(this).remove();
                                });
                            }, 3000);
                        }
                    },
                    error: function() {
                        row.removeClass('ai-alt-genius-loading');
                        
                        // Show error message
                        var message = $('<div class="notice notice-error inline"><p>Error: Failed to connect to the server.</p></div>');
                        row.find('.column-title').append(message);
                        
                        // Remove message after 3 seconds
                        setTimeout(function() {
                            message.fadeOut(function() {
                                $(this).remove();
                            });
                        }, 3000);
                    }
                });
            });
        });
        </script>
        <style>
        .ai-alt-genius-loading {
            position: relative;
        }
        .ai-alt-genius-loading:after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.7) url('<?php echo admin_url('images/spinner.gif'); ?>') no-repeat center;
            z-index: 1;
        }
        </style>
        <?php
    }
}

// Add direct button to the attachment details page
add_action('admin_footer', 'ai_alt_genius_hf_add_direct_button');
function ai_alt_genius_hf_add_direct_button() {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'attachment') {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Check if we're on an image attachment
            if ($('body').hasClass('post-type-attachment')) {
                // Get the attachment ID from the URL
                var urlParams = new URLSearchParams(window.location.search);
                var attachmentId = urlParams.get('post');
                
                if (attachmentId) {
                    // Find the alt text field
                    var altField = $('#attachment_image_alt');
                    
                    if (altField.length) {
                        // Create the button container
                        var buttonContainer = $('<div class="ai-alt-genius-direct-container" style="margin-top: 10px;"></div>');
                        
                        // Create the button
                        var button = $('<button type="button" class="button ai-alt-genius-generate-direct" data-attachment-id="' + attachmentId + '">Generate Alt Text</button>');
                        
                        // Create the spinner
                        var spinner = $('<span class="spinner ai-alt-genius-spinner-direct" style="float:none; margin-left: 5px;"></span>');
                        
                        // Create the result container
                        var result = $('<div class="ai-alt-genius-result-direct" style="margin-top: 5px;"></div>');
                        
                        // Add everything to the container
                        buttonContainer.append(button);
                        buttonContainer.append(spinner);
                        buttonContainer.append(result);
                        
                        // Add the container after the alt text field
                        altField.after(buttonContainer);
                        
                        // Add click handler
                        button.on('click', function() {
                            // Show spinner
                            spinner.addClass('is-active');
                            result.html('');
                            
                            // Make AJAX request
                            $.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'ai_alt_genius_generate_alt_text',
                                    attachment_id: attachmentId,
                                    nonce: '<?php echo wp_create_nonce('ai_alt_genius_generate_alt_text'); ?>'
                                },
                                success: function(response) {
                                    spinner.removeClass('is-active');
                                    
                                    if (response.success) {
                                        result.html('<div class="notice notice-success inline"><p>' + response.data.message + '</p></div>');
                                        // Update the alt text field
                                        altField.val(response.data.alt_text);
                                    } else {
                                        result.html('<div class="notice notice-error inline"><p>Error: ' + response.data.message + '</p></div>');
                                    }
                                },
                                error: function() {
                                    spinner.removeClass('is-active');
                                    result.html('<div class="notice notice-error inline"><p>Error: Failed to connect to the server.</p></div>');
                                }
                            });
                        });
                    }
                }
            }
        });
        </script>
        <?php
    }
}

// Add "Generate Alt Text" button to attachment fields
add_filter('attachment_fields_to_edit', 'ai_alt_genius_hf_add_attachment_field', 10, 2);
function ai_alt_genius_hf_add_attachment_field($form_fields, $post) {
    // Only add for images
    if (strpos($post->post_mime_type, 'image/') === 0) {
        $form_fields['ai_alt_genius_field'] = array(
            'label' => 'AI Alt Text',
            'input' => 'html',
            'html' => '<button type="button" class="button ai-alt-genius-btn" data-id="' . $post->ID . '">Generate Alt Text</button><span class="spinner ai-alt-genius-spin" style="float:none;margin-top:0;"></span><div class="ai-alt-genius-msg"></div>',
            'helps' => 'Click to generate alt text using AI'
        );
    }
    return $form_fields;
}

// Add JavaScript to handle the attachment field button click
add_action('admin_head', 'ai_alt_genius_hf_admin_head_scripts');
function ai_alt_genius_hf_admin_head_scripts() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Handle the button click in the attachment fields
        $(document).on('click', '.ai-alt-genius-btn', function() {
            var button = $(this);
            var attachmentId = button.data('id');
            var spinner = button.next('.ai-alt-genius-spin');
            var message = button.siblings('.ai-alt-genius-msg');
            
            // Show spinner
            spinner.addClass('is-active');
            message.html('');
            
            // Make AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ai_alt_genius_generate_alt_text',
                    attachment_id: attachmentId,
                    nonce: '<?php echo wp_create_nonce('ai_alt_genius_generate_alt_text'); ?>'
                },
                success: function(response) {
                    spinner.removeClass('is-active');
                    
                    if (response.success) {
                        message.html('<div class="notice notice-success inline"><p>' + response.data.message + '</p></div>');
                        
                        // Force a page reload to ensure all fields are updated
                        if (wp.media && wp.media.frame) {
                            // If in media modal, refresh the attachment
                            var selection = wp.media.frame.state().get('selection');
                            if (selection) {
                                var attachment = selection.first();
                                if (attachment) {
                                    attachment.fetch().done(function() {
                                        // Update the alt text field
                                        $('.setting[data-setting="alt"] input').val(response.data.alt_text);
                                        $('#attachment_image_alt').val(response.data.alt_text);
                                    });
                                }
                            }
                        } else {
                            // If not in modal, reload the page
                            window.location.reload();
                        }
                    } else {
                        message.html('<div class="notice notice-error inline"><p>Error: ' + response.data.message + '</p></div>');
                    }
                },
                error: function() {
                    spinner.removeClass('is-active');
                    message.html('<div class="notice notice-error inline"><p>Error: Failed to connect to the server.</p></div>');
                }
            });
        });
    });
    </script>
    <style>
    .ai-alt-genius-btn {
        margin-right: 10px !important;
    }
    .ai-alt-genius-spin {
        margin-left: 5px !important;
    }
    .ai-alt-genius-msg {
        margin-top: 5px;
    }
    </style>
    <?php
}

// Add admin footer credit
add_action('admin_footer', 'ai_alt_genius_hf_admin_footer_credit');
function ai_alt_genius_hf_admin_footer_credit() {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'upload') {
        ?>
        <div style="text-align: center; margin: 20px 0; color: #666;">
            <p>AI Alt Genius by <a href="https://devsaround.com" target="_blank" style="color: #2271b1; font-weight: 600;">DevsAround</a></p>
        </div>
        <?php
    }
}
?>
