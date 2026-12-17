<?php
/**
 * Meta box template for Devy SEO AI
 */

// Security check
if (!defined('ABSPATH')) exit;

// Get the post object
global $post;

// Add nonce for security
wp_nonce_field('devy_seo_ai_nonce', 'devy_seo_ai_nonce');

// Get saved values
$focus_keyphrase = get_post_meta($post->ID, '_devy_seo_focus_keyphrase', true);
$seo_title = get_post_meta($post->ID, '_devy_seo_seo_title', true);
$meta_description = get_post_meta($post->ID, '_devy_seo_meta_description', true);
$tags = get_post_meta($post->ID, '_devy_seo_tags', true);

// Get site info
$site_url = wp_parse_url(get_site_url(), PHP_URL_HOST);
$current_url = str_replace($site_url, '', get_permalink($post->ID));
?>

<div class="devy-seo-ai-metabox">
    <div class="devy-seo-ai-field">
        <label for="devy-seo-focus-keyphrase">Focus Keyphrase</label>
        <div class="devy-seo-ai-input-group">
            <input type="text" 
                   id="devy-seo-focus-keyphrase" 
                   name="devy_seo_focus_keyphrase" 
                   value="<?php echo esc_attr($focus_keyphrase); ?>" 
                   class="widefat"
                   placeholder="Enter focus keyphrase">
            <button type="button" 
                    class="button devy-seo-ai-generate" 
                    data-field="focus-keyphrase">
                Use AI
            </button>
        </div>
        <p class="description">The main keyword or phrase this content focuses on.</p>
    </div>

    <div class="devy-seo-ai-field">
        <label for="devy-seo-title">SEO Title</label>
        <div class="devy-seo-ai-input-group">
            <input type="text" 
                   id="devy-seo-title" 
                   name="devy_seo_title" 
                   value="<?php echo esc_attr($seo_title); ?>" 
                   class="widefat"
                   placeholder="Enter SEO title">
            <button type="button" 
                    class="button devy-seo-ai-generate" 
                    data-field="seo-title">
                Use AI
            </button>
        </div>
        <div class="devy-seo-ai-progress">
            <div class="devy-seo-ai-progress-bar"></div>
            <span class="devy-seo-ai-char-count">0/60</span>
        </div>
        <p class="description">The title that appears in search engine results (max 60 characters).</p>
    </div>

    <div class="devy-seo-ai-field">
        <label for="devy-seo-meta-description">Meta Description</label>
        <div class="devy-seo-ai-input-group">
            <textarea id="devy-seo-meta-description" 
                      name="devy_seo_meta_description" 
                      class="widefat" 
                      rows="3" 
                      placeholder="Enter meta description"><?php echo esc_textarea($meta_description); ?></textarea>
            <button type="button" 
                    class="button devy-seo-ai-generate" 
                    data-field="meta-description">
                Use AI
            </button>
        </div>
        <div class="devy-seo-ai-progress">
            <div class="devy-seo-ai-progress-bar"></div>
            <span class="devy-seo-ai-char-count">0/160</span>
        </div>
        <p class="description">The description that appears in search engine results (max 160 characters).</p>
    </div>

    <div class="devy-seo-ai-field">
        <label for="devy-seo-tags">Tags</label>
        <div class="devy-seo-ai-input-group">
            <input type="text" 
                   id="devy-seo-tags" 
                   name="devy_seo_tags" 
                   value="<?php echo esc_attr($tags); ?>" 
                   class="widefat"
                   placeholder="Enter tags (comma-separated)">
            <button type="button" 
                    class="button devy-seo-ai-generate" 
                    data-field="tags">
                Use AI
            </button>
        </div>
        <p class="description">Add relevant tags to help categorize your content (comma-separated).</p>
    </div>

    <div class="devy-seo-ai-preview">
        <h3>Search Preview</h3>
        <div class="devy-seo-ai-preview-content">
            <div class="devy-seo-ai-preview-url">
                <span class="devy-seo-ai-site-url"><?php echo esc_html($site_url); ?></span>
                <span class="devy-seo-ai-breadcrumb"><?php echo esc_html($current_url); ?></span>
            </div>
            <h3 class="devy-seo-ai-preview-title" id="preview-title"><?php echo esc_html($seo_title ?: get_the_title($post->ID)); ?></h3>
            <div class="devy-seo-ai-preview-description" id="preview-description"><?php echo esc_html($meta_description ?: 'Add a meta description to preview how this page might appear in search results.'); ?></div>
        </div>
    </div>

    <div class="devy-seo-ai-messages"></div>
</div>

<style>
.devy-seo-ai-metabox {
    padding: 12px;
    max-width: 800px;
    margin: 0 auto;
}

.devy-seo-ai-field {
    margin-bottom: 20px;
}

.devy-seo-ai-field label {
    display: block;
    font-weight: 600;
    margin-bottom: 5px;
}

.devy-seo-ai-input-group {
    display: flex;
    gap: 8px;
    margin-bottom: 5px;
}

.devy-seo-ai-input-group input,
.devy-seo-ai-input-group textarea {
    flex: 1;
}

.devy-seo-ai-progress {
    height: 4px;
    background: #e2e4e7;
    border-radius: 2px;
    margin: 5px 0;
    position: relative;
}

.devy-seo-ai-progress-bar {
    height: 100%;
    background: #00a32a;
    border-radius: 2px;
    transition: width 0.3s ease;
    width: 0;
}

.devy-seo-ai-char-count {
    position: absolute;
    right: 0;
    top: -20px;
    font-size: 12px;
    color: #757575;
}

.devy-seo-ai-preview {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 15px;
    margin: 20px 0;
}

.devy-seo-ai-preview h3 {
    margin: 0 0 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
    font-size: 14px;
    font-weight: 600;
}

.devy-seo-ai-preview-content {
    font-family: arial, sans-serif;
}

.devy-seo-ai-preview-url {
    display: flex;
    gap: 5px;
    color: #202124;
    font-size: 12px;
    margin-bottom: 3px;
}

.devy-seo-ai-site-url {
    color: #202124;
}

.devy-seo-ai-breadcrumb {
    color: #5f6368;
}

.devy-seo-ai-preview-title {
    color: #1a0dab;
    font-size: 16px;
    margin: 0 0 3px;
    font-weight: normal;
    cursor: pointer;
}

.devy-seo-ai-preview-description {
    color: #4d5156;
    font-size: 13px;
    line-height: 1.4;
}

.devy-seo-ai-messages {
    margin-top: 15px;
}

.devy-seo-ai-message {
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 10px;
}

.devy-seo-ai-message.success {
    background: #edfaef;
    color: #00a32a;
    border: 1px solid #c3e6cb;
}

.devy-seo-ai-message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.devy-seo-ai-generate {
    white-space: nowrap;
    background: #2271b1 !important;
    color: #fff !important;
    border-color: #2271b1 !important;
}

.devy-seo-ai-generate:hover {
    background: #135e96 !important;
    border-color: #135e96 !important;
}

.devy-seo-ai-generate.loading {
    position: relative;
    color: transparent !important;
    pointer-events: none;
    background: #135e96 !important;
}

.devy-seo-ai-generate.loading::after {
    content: '';
    position: absolute;
    width: 16px;
    height: 16px;
    top: 50%;
    left: 50%;
    margin: -8px 0 0 -8px;
    border: 2px solid #ffffff;
    border-radius: 50%;
    border-right-color: transparent;
    animation: devy-seo-ai-spin 0.75s linear infinite;
}

@keyframes devy-seo-ai-spin {
    to { transform: rotate(360deg); }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Character count updates
    function updateCharCount(field) {
        const input = $(field);
        const maxLength = field.id === 'devy-seo-meta-description' ? 160 : 60;
        const count = input.val().length;
        const progress = input.closest('.devy-seo-ai-field').find('.devy-seo-ai-progress-bar');
        const counter = input.closest('.devy-seo-ai-field').find('.devy-seo-ai-char-count');
        
        if (progress.length && counter.length) {
            progress.css('width', Math.min((count / maxLength) * 100, 100) + '%');
            counter.text(count + '/' + maxLength);
            
            if (count > maxLength) {
                progress.css('background', '#dc3232');
            } else {
                progress.css('background', '#00a32a');
            }
        }

        // Update preview
        if (field.id === 'devy-seo-title') {
            $('#preview-title').text(input.val() || '<?php echo esc_js(get_the_title($post->ID)); ?>');
        } else if (field.id === 'devy-seo-meta-description') {
            $('#preview-description').text(input.val() || 'Add a meta description to preview how this page might appear in search results.');
        }
    }

    $('#devy-seo-title, #devy-seo-meta-description').on('input', function() {
        updateCharCount(this);
    }).trigger('input');

    // AI Generation
    $('.devy-seo-ai-generate').on('click', function() {
        const button = $(this);
        const field = button.data('field');
        
        // Show loading state
        button.addClass('loading');
        
        // Clear previous messages
        $('.devy-seo-ai-messages').empty();

        // Make AJAX request
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'devy_seo_ai_generate',
                nonce: $('#devy_seo_ai_nonce').val(),
                field: field,
                post_id: <?php echo (int) $post->ID; ?>
            },
            success: function(response) {
                if (response.success) {
                    const fieldKey = field.replace(/-/g, '_');
                    const value = response.data[fieldKey];
                    
                    if (value) {
                        // Update field value
                        $('#devy-seo-' + field).val(value).trigger('input');
                        
                        // Show success message
                        $('.devy-seo-ai-messages').html(
                            '<div class="devy-seo-ai-message success">' +
                            'Successfully generated and saved content for ' + field.replace(/-/g, ' ') +
                            '</div>'
                        );
                        
                        // Hide message after 3 seconds
                        setTimeout(function() {
                            $('.devy-seo-ai-message').fadeOut();
                        }, 3000);
                    }
                } else {
                    // Show error message
                    $('.devy-seo-ai-messages').html(
                        '<div class="devy-seo-ai-message error">' +
                        (response.data.message || response.data || 'An error occurred. Please try again.') +
                        '</div>'
                    );
                }
            },
            error: function() {
                // Show error message
                $('.devy-seo-ai-messages').html(
                    '<div class="devy-seo-ai-message error">' +
                    'Failed to connect to the server. Please try again.' +
                    '</div>'
                );
            },
            complete: function() {
                // Remove loading state
                button.removeClass('loading');
            }
        });
    });
});
</script> 