<?php
/**
 * Main plugin class
 */
class Devy_SEO_AI {
    /**
     * Initialize the plugin
     */
    public function init() {
        // Add meta box
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        
        // Save post meta
        add_action('save_post', array($this, 'save_post_meta'));
        
        // Add meta tags to head
        add_action('wp_head', array($this, 'add_meta_tags'));
        
        // Add schema markup
        add_action('wp_footer', array($this, 'add_schema_markup'));
    }

    /**
     * Add meta box
     */
    public function add_meta_box() {
        add_meta_box(
            'devy_seo_ai_meta_box',
            'Devy SEO AI',
            array($this, 'render_meta_box'),
            array('post', 'page'),
            'normal',
            'high'
        );
    }

    /**
     * Render meta box
     */
    public function render_meta_box($post) {
        // Get post content
        $content = $post->post_content;
        
        // Get existing meta
        $meta_title = get_post_meta($post->ID, '_devy_seo_ai_meta_title', true);
        $meta_description = get_post_meta($post->ID, '_devy_seo_ai_meta_description', true);
        $faqs = get_post_meta($post->ID, '_devy_seo_ai_faqs', true);
        $schema_type = get_post_meta($post->ID, '_devy_seo_ai_schema_type', true);
        
        // Include meta box template
        include plugin_dir_path(dirname(__FILE__)) . 'templates/meta-box.php';
    }

    /**
     * Save post meta
     */
    public function save_post_meta($post_id) {
        // The meta box template prints this nonce; without it the request is not from our form.
        if (!isset($_POST['devy_seo_ai_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['devy_seo_ai_nonce'])), 'devy_seo_ai_nonce')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        
        // Save meta data
        if (isset($_POST['devy_seo_ai_meta_title'])) {
            update_post_meta($post_id, '_devy_seo_ai_meta_title', sanitize_text_field(wp_unslash($_POST['devy_seo_ai_meta_title'])));
        }
        if (isset($_POST['devy_seo_ai_meta_description'])) {
            update_post_meta($post_id, '_devy_seo_ai_meta_description', sanitize_textarea_field(wp_unslash($_POST['devy_seo_ai_meta_description'])));
        }
        if (isset($_POST['devy_seo_ai_faqs'])) {
            update_post_meta($post_id, '_devy_seo_ai_faqs', sanitize_textarea_field(wp_unslash($_POST['devy_seo_ai_faqs'])));
        }
        if (isset($_POST['devy_seo_ai_schema_type'])) {
            update_post_meta($post_id, '_devy_seo_ai_schema_type', sanitize_text_field(wp_unslash($_POST['devy_seo_ai_schema_type'])));
        }
    }

    /**
     * Add meta tags to head
     */
    public function add_meta_tags() {
        if (is_singular()) {
            $post_id = get_the_ID();
            $meta_title = get_post_meta($post_id, '_devy_seo_ai_meta_title', true);
            $meta_description = get_post_meta($post_id, '_devy_seo_ai_meta_description', true);
            
            if ($meta_title) {
                echo '<meta name="title" content="' . esc_attr($meta_title) . '">' . "\n";
            }
            if ($meta_description) {
                echo '<meta name="description" content="' . esc_attr($meta_description) . '">' . "\n";
            }
        }
    }

    /**
     * Add schema markup
     */
    public function add_schema_markup() {
        if (is_singular()) {
            $post_id = get_the_ID();
            $schema_type = get_post_meta($post_id, '_devy_seo_ai_schema_type', true);
            $faqs = get_post_meta($post_id, '_devy_seo_ai_faqs', true);
            
            if ($schema_type || $faqs) {
                $schema = array(
                    '@context' => 'https://schema.org',
                    '@type' => $schema_type ?: 'Article',
                    'headline' => get_the_title(),
                    'description' => get_post_meta($post_id, '_devy_seo_ai_meta_description', true),
                    'datePublished' => get_the_date('c'),
                    'dateModified' => get_the_modified_date('c'),
                    'author' => array(
                        '@type' => 'Person',
                        'name' => get_the_author()
                    )
                );
                
                if ($faqs) {
                    $faq_items = array();
                    $faq_lines = explode("\n", $faqs);
                    foreach ($faq_lines as $line) {
                        if (strpos($line, 'Q:') === 0) {
                            $question = trim(substr($line, 2));
                        } elseif (strpos($line, 'A:') === 0 && isset($question)) {
                            $answer = trim(substr($line, 2));
                            $faq_items[] = array(
                                '@type' => 'Question',
                                'name' => $question,
                                'acceptedAnswer' => array(
                                    '@type' => 'Answer',
                                    'text' => $answer
                                )
                            );
                            unset($question);
                        }
                    }
                    if (!empty($faq_items)) {
                        $schema['mainEntity'] = array(
                            '@type' => 'FAQPage',
                            'mainEntity' => $faq_items
                        );
                    }
                }
                
                echo '<script type="application/ld+json">' . json_encode($schema) . '</script>' . "\n";
            }
        }
    }

    /**
     * Generate SEO suggestions
     */
    public function generate_seo_suggestions($content) {
        // Get API key
        $api_key = get_option('devy_seo_ai_openrouter_api_key');
        if (empty($api_key)) {
            return new WP_Error('api_key_missing', 'OpenRouter API key is not configured. Please enter your API key in the settings.');
        }

        // Prepare content for analysis
        $content = wp_strip_all_tags($content);
        $content = trim($content);
        
        // If content is too short, use the title and excerpt as well
        if (strlen($content) < 50) {
            $post = get_post();
            if ($post) {
                $content .= "\n\nTitle: " . $post->post_title;
                $content .= "\n\nExcerpt: " . $post->post_excerpt;
            }
        }

        // Validate content
        if (empty($content)) {
            return new WP_Error('empty_content', 'Please add some content to analyze.');
        }

        // Prepare the prompt
        $prompt = "Analyze the following content and provide SEO suggestions:\n\n" . $content . "\n\n";
        $prompt .= "Please provide:\n";
        $prompt .= "1. A short, SEO-optimized page title (max 60 characters)\n";
        $prompt .= "2. An SEO meta title (max 60 characters)\n";
        $prompt .= "3. An engaging meta description with a CTA (max 160 characters)\n";
        $prompt .= "4. 3-5 relevant FAQs with helpful answers\n";
        $prompt .= "5. The appropriate schema type (Article, BlogPost, FAQ, or Product)\n";
        $prompt .= "6. Internal linking keywords\n";
        $prompt .= "7. External linking keywords\n";
        $prompt .= "8. Content improvements for SEO and readability\n";
        $prompt .= "Format the response as a JSON object with these keys: page_title, meta_title, meta_description, faqs, schema_type, internal_links, external_links, content_improvements";

        // Make API request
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
            return new WP_Error('api_request_failed', 'Failed to connect to OpenRouter API. Please check your internet connection and try again.');
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $error_message = wp_remote_retrieve_response_message($response);
            return new WP_Error('api_error', 'API Error: ' . $error_message . ' (Code: ' . $response_code . ')');
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return new WP_Error('api_error', 'OpenRouter API Error: ' . $body['error']['message']);
        }

        if (empty($body['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', 'Invalid API response. Please try again.');
        }

        // Parse the response
        $suggestions = json_decode($body['choices'][0]['message']['content'], true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('parse_error', 'Failed to parse AI response. Please try again.');
        }

        // Validate required fields
        $required_fields = array('meta_title', 'meta_description', 'faqs', 'schema_type');
        foreach ($required_fields as $field) {
            if (empty($suggestions[$field])) {
                return new WP_Error('missing_field', 'Missing required field: ' . $field);
            }
        }

        return $suggestions;
    }
} 