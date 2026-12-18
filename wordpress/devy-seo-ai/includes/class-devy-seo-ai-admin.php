<?php
/**
 * Admin class for Devy SEO AI
 */
class Devy_SEO_AI_Admin {
    /**
     * Initialize admin functionality
     */
    public function init() {
        // Add settings page
        add_action('admin_menu', array($this, 'add_settings_page'));
        
        // Register settings
        add_action('admin_init', array($this, 'register_settings'));
        
        // Add admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Add metabox
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        
        // Save post meta
        add_action('save_post', array($this, 'save_post_meta'));
        
        // Add AJAX handlers
        add_action('wp_ajax_devy_seo_ai_generate', array($this, 'handle_generate_ajax'));
        add_action('wp_ajax_devy_seo_ai_validate_api_key', array($this, 'handle_validate_api_key'));
    }

    /**
     * Add settings page
     */
    public function add_settings_page() {
        add_menu_page(
            'Devy SEO AI Settings',
            'Devy SEO AI',
            'manage_options',
            'devy-seo-ai-settings',
            array($this, 'render_settings_page'),
            'dashicons-search',
            30
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('devy_seo_ai_settings', 'devy_seo_ai_openrouter_api_key', array('sanitize_callback' => 'sanitize_text_field'));
        
        add_settings_section(
            'devy_seo_ai_main_section',
            'Main Settings',
            array($this, 'render_main_section'),
            'devy-seo-ai-settings'
        );
        
        add_settings_field(
            'devy_seo_ai_openrouter_api_key',
            'OpenRouter API Key',
            array($this, 'render_api_key_field'),
            'devy-seo-ai-settings',
            'devy_seo_ai_main_section'
        );
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('devy_seo_ai_settings');
                do_settings_sections('devy-seo-ai-settings');
                submit_button('Save Settings');
                ?>
            </form>

            <div class="devy-seo-ai-test-section">
                <h2>Test API Connection</h2>
                <p>Click the button below to test if your API key is working correctly.</p>
                <button type="button" class="button button-secondary" id="devy-seo-ai-test-api">Test API Key</button>
                <span class="spinner"></span>
                <div id="devy-seo-ai-test-result"></div>
            </div>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#devy-seo-ai-test-api').on('click', function() {
                var $button = $(this);
                var $spinner = $button.next('.spinner');
                var $result = $('#devy-seo-ai-test-result');

                $button.prop('disabled', true);
                $spinner.addClass('is-active');
                $result.html('');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'devy_seo_ai_validate_api_key',
                        nonce: '<?php echo esc_js(wp_create_nonce('devy_seo_ai_validate_api_key')); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                        } else {
                            $result.html('<div class="notice notice-error"><p>' + response.data + '</p></div>');
                        }
                    },
                    error: function() {
                        $result.html('<div class="notice notice-error"><p>Error testing API connection. Please try again.</p></div>');
                    },
                    complete: function() {
                        $button.prop('disabled', false);
                        $spinner.removeClass('is-active');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render main section
     */
    public function render_main_section() {
        echo '<p>Configure your Devy SEO AI settings below. You can get your OpenRouter API key from <a href="https://openrouter.ai/" target="_blank">OpenRouter</a>.</p>';
    }

    /**
     * Render API key field
     */
    public function render_api_key_field() {
        $api_key = get_option('devy_seo_ai_openrouter_api_key');
        ?>
        <input type="password" name="devy_seo_ai_openrouter_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text">
        <p class="description">Enter your OpenRouter API key.</p>
        <?php
    }

    /**
     * Add metabox
     */
    public function add_meta_box() {
        // Add to Posts
        add_meta_box(
            'devy_seo_ai_meta_box',
            'Devy SEO AI',
            array($this, 'render_meta_box'),
            'post',
            'normal',
            'high'
        );

        // Add to Pages
        add_meta_box(
            'devy_seo_ai_meta_box',
            'Devy SEO AI',
            array($this, 'render_meta_box'),
            'page',
            'normal',
            'high'
        );
    }

    /**
     * Render metabox
     */
    public function render_meta_box($post) {
        // Add nonce for security
        wp_nonce_field('devy_seo_ai_meta_box', 'devy_seo_ai_meta_box_nonce');
        
        // Get saved values
        $page_title = get_post_meta($post->ID, 'devy_seo_ai_page_title', true);
        $meta_title = get_post_meta($post->ID, 'devy_seo_ai_meta_title', true);
        $meta_description = get_post_meta($post->ID, 'devy_seo_ai_meta_description', true);
        $schema_type = get_post_meta($post->ID, 'devy_seo_ai_schema_type', true);
        $faqs = get_post_meta($post->ID, 'devy_seo_ai_faqs', true);
        $links = get_post_meta($post->ID, 'devy_seo_ai_links', true);
        $content = get_post_meta($post->ID, 'devy_seo_ai_content', true);
        
        // Include the template
        include plugin_dir_path(__FILE__) . '../templates/meta-box.php';
    }

    /**
     * Save post meta
     */
    public function save_post_meta($post_id) {
        // Check if our nonce is set
        if (!isset($_POST['devy_seo_ai_meta_box_nonce'])) {
            return;
        }

        // Verify that the nonce is valid
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['devy_seo_ai_meta_box_nonce'])), 'devy_seo_ai_meta_box')) {
            return;
        }

        // If this is an autosave, our form has not been submitted, so we don't want to do anything
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check the user's permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save the meta fields
        $fields = array(
            'devy_seo_ai_page_title',
            'devy_seo_ai_meta_title',
            'devy_seo_ai_meta_description',
            'devy_seo_ai_schema_type',
            'devy_seo_ai_faqs',
            'devy_seo_ai_links',
            'devy_seo_ai_content'
        );

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, sanitize_text_field(wp_unslash($_POST[$field])));
            }
        }
    }

    /**
     * Handle API key validation
     */
    public function handle_validate_api_key() {
        // Check nonce
        if (!check_ajax_referer('devy_seo_ai_validate_api_key', 'nonce', false)) {
            wp_send_json_error('Invalid security token. Please refresh the page and try again.');
        }

        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error('You do not have permission to perform this action.');
        }

        $api_key = get_option('devy_seo_ai_openrouter_api_key');
        if (empty($api_key)) {
            wp_send_json_error('API key is not configured. Please enter your OpenRouter API key in the settings.');
        }

        // Test API connection with a simple prompt
        $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
                'HTTP-Referer' => get_site_url(),
                'X-Title' => 'Devy SEO AI'
            ),
            'body' => json_encode(array(
                'model' => 'openai/gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => 'Test connection'
                    )
                ),
                'temperature' => 0.7,
                'max_tokens' => 5
            )),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            wp_send_json_error('API request failed: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $error_message = wp_remote_retrieve_response_message($response);
            wp_send_json_error('API Error: ' . $error_message . ' (Code: ' . $response_code . ')');
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            wp_send_json_error('API error: ' . $body['error']['message']);
        }

        wp_send_json_success(array(
            'message' => 'API key is valid and working correctly!'
        ));
    }

    /**
     * Handle generate AJAX request
     */
    public function handle_generate_ajax() {
        // Check nonce
        if (!check_ajax_referer('devy_seo_ai_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Invalid security token. Please refresh the page and try again.'));
        }

        // Check user capabilities
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'You do not have permission to perform this action.'));
        }

        $field = isset($_POST['field']) ? sanitize_text_field(wp_unslash($_POST['field'])) : '';
        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

        if (empty($field)) {
            wp_send_json_error(array('message' => 'No field specified for generation.'));
        }

        $api_key = get_option('devy_seo_ai_openrouter_api_key');
        if (empty($api_key)) {
            wp_send_json_error(array('message' => 'OpenRouter API key is not configured. Please enter your API key in the settings.'));
        }

        // Get post content
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error(array('message' => 'Post not found.'));
        }

        // Prepare the prompt based on the field
        $prompt = $this->get_prompt_for_field($field, $post_id);

        // Make API request to OpenRouter
        $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
                'HTTP-Referer' => get_site_url(),
                'X-Title' => 'Devy SEO AI'
            ),
            'body' => json_encode(array(
                'model' => 'openai/gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => $prompt
                    )
                ),
                'temperature' => 0.7,
                'max_tokens' => 1000
            )),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'API request failed: ' . $response->get_error_message()));
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $error_message = wp_remote_retrieve_response_message($response);
            wp_send_json_error(array('message' => 'API Error: ' . $error_message . ' (Code: ' . $response_code . ')'));
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            wp_send_json_error(array('message' => 'API Error: ' . $body['error']['message']));
        }

        // Process the response based on the field
        $result = $this->process_api_response($field, $body['choices'][0]['message']['content']);
        
        // Auto-save the generated content
        if ($post_id && isset($result[str_replace('-', '_', $field)])) {
            $meta_key = '_devy_seo_' . str_replace('-', '_', $field);
            $meta_value = $result[str_replace('-', '_', $field)];
            
            // Update post meta
            update_post_meta($post_id, $meta_key, $meta_value);
            
            // If this is meta description, also update Yoast or Rank Math meta if they exist
            if ($field === 'meta-description') {
                update_post_meta($post_id, '_yoast_wpseo_metadesc', $meta_value);
                update_post_meta($post_id, 'rank_math_description', $meta_value);
            }
            
            // If this is focus keyphrase, update SEO plugin keywords
            if ($field === 'focus-keyphrase') {
                update_post_meta($post_id, '_yoast_wpseo_focuskw', $meta_value);
                update_post_meta($post_id, 'rank_math_focus_keyword', $meta_value);
            }

            // If this is tags, update WordPress post tags
            if ($field === 'tags') {
                $tags = array_map('trim', explode(',', $meta_value));
                wp_set_post_tags($post_id, $tags, false); // false means don't append, replace instead
            }
            
            // Add save confirmation to result
            $result['saved'] = true;
        }
        
        wp_send_json_success($result);
    }

    /**
     * Get prompt for specific field
     */
    private function get_prompt_for_field($field, $post_id) {
        $post = get_post($post_id);
        $content = '';
        
        if ($post) {
            $content = wp_strip_all_tags($post->post_content);
            $title = $post->post_title;
            $content = $title . "\n\n" . $content;
        }
        
        switch ($field) {
            case 'focus-keyphrase':
                return "Analyze this content and suggest the best focus keyphrase for SEO (max 4 words). Return ONLY the keyphrase without any additional text or punctuation:\n\n" . $content;
            
            case 'seo-title':
                return "Create an SEO-optimized title for this content (max 60 characters). Return ONLY the title without any additional text or punctuation:\n\n" . $content;
            
            case 'meta-description':
                return "Write an engaging meta description with a call-to-action for this content (max 160 characters). Return ONLY the description without any additional text or punctuation:\n\n" . $content;
            
            case 'tags':
                return "Analyze this content and suggest 5-8 relevant tags for categorization. Return ONLY the comma-separated tags without any additional text or punctuation:\n\n" . $content;
            
            default:
                return "Analyze this content and provide SEO suggestions:\n\n" . $content;
        }
    }

    /**
     * Process API response based on field
     */
    private function process_api_response($field, $response) {
        // Clean and format the response
        $response = trim($response);
        $response = trim($response, '"\'');
        $response = preg_replace('/[`*_]/', '', $response);
        
        // Handle different field types
        switch ($field) {
            case 'meta-description':
                $response = substr($response, 0, 160);
                break;
            case 'seo-title':
                $response = substr($response, 0, 60);
                break;
            case 'focus-keyphrase':
                $words = explode(' ', $response);
                if (count($words) > 4) {
                    $response = implode(' ', array_slice($words, 0, 4));
                }
                break;
            case 'tags':
                // Clean up tags
                $tags = array_map('trim', explode(',', $response));
                $tags = array_slice($tags, 0, 8); // Limit to 8 tags
                $response = implode(', ', $tags);
                break;
        }
        
        $field_key = str_replace('-', '_', $field);
        return array(
            $field_key => $response
        );
    }

    /**
     * Calculate content score based on various factors
     */
    private function calculate_content_score($content) {
        $score = 0;
        
        // Check content length
        $content_length = strlen($content);
        if ($content_length > 300) {
            $score += 30;
        } elseif ($content_length > 150) {
            $score += 20;
        } else {
            $score += 10;
        }
        
        // Check for keywords (simple implementation)
        $keywords = array('SEO', 'optimization', 'content', 'marketing', 'digital');
        foreach ($keywords as $keyword) {
            if (stripos($content, $keyword) !== false) {
                $score += 10;
            }
        }
        
        // Check for headings
        if (preg_match('/<h[1-6][^>]*>/i', $content)) {
            $score += 20;
        }
        
        // Check for links
        if (preg_match('/<a[^>]*>/i', $content)) {
            $score += 20;
        }
        
        return min($score, 100);
    }

    /**
     * Calculate readability score using Flesch-Kincaid Grade Level
     */
    private function calculate_readability_score($content) {
        // Remove HTML tags
        $content = wp_strip_all_tags($content);
        
        // Count sentences
        $sentences = preg_split('/[.!?]+/', $content);
        $sentence_count = count($sentences);
        
        // Count words
        $words = str_word_count($content);
        
        // Count syllables (approximate)
        $syllables = 0;
        $words_array = explode(' ', $content);
        foreach ($words_array as $word) {
            $syllables += $this->count_syllables($word);
        }
        
        if ($sentence_count > 0 && $words > 0) {
            // Flesch-Kincaid Grade Level formula
            $score = 0.39 * ($words / $sentence_count) + 11.8 * ($syllables / $words) - 15.59;
            
            // Convert to a 0-100 scale (higher is better)
            $score = 100 - ($score * 2);
            return max(0, min(100, $score));
        }
        
        return 50; // Default score if calculation fails
    }

    /**
     * Count syllables in a word (approximate)
     */
    private function count_syllables($word) {
        $word = strtolower($word);
        $count = 0;
        $vowels = array('a', 'e', 'i', 'o', 'u', 'y');
        
        // Count vowel groups
        $chars = str_split($word);
        $prev_char_was_vowel = false;
        
        foreach ($chars as $char) {
            if (in_array($char, $vowels)) {
                if (!$prev_char_was_vowel) {
                    $count++;
                }
                $prev_char_was_vowel = true;
            } else {
                $prev_char_was_vowel = false;
            }
        }
        
        // Adjust for common exceptions
        if (substr($word, -1) == 'e') {
            $count--;
        }
        if (substr($word, -2) == 'le') {
            $count++;
        }
        
        return max(1, $count);
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if ('post.php' !== $hook && 'post-new.php' !== $hook) {
            return;
        }

        wp_enqueue_style(
            'devy-seo-ai-admin',
            plugins_url('assets/css/admin.css', dirname(__FILE__)),
            array(),
            '1.0.0'
        );

        wp_enqueue_script(
            'devy-seo-ai-admin',
            plugins_url('assets/js/admin.js', dirname(__FILE__)),
            array('jquery'),
            '1.0.0',
            true
        );

        wp_localize_script('devy-seo-ai-admin', 'devySeoAi', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('devy_seo_ai_nonce')
        ));
    }
} 