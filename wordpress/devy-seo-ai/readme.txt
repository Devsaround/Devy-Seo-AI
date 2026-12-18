=== Devy SEO AI ===
Contributors: devsaround
Tags: seo, ai, meta description, schema, faq
Requires at least: 5.0
Tested up to: 7.2
Stable tag: 2.3.6
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered SEO optimization for WordPress content.

== Description ==

Devy SEO AI is a powerful WordPress plugin that uses artificial intelligence to optimize your content for search engines. It generates meta titles, descriptions, FAQs, and schema markup to improve your content's visibility and ranking.

== External services ==

This plugin sends content to OpenRouter (https://openrouter.ai) to generate SEO text. It only does so when you click a generate button in the editor, or when you save and test your API key in Settings > Devy SEO AI. Each request sends the post title and content you are working on, plus your OpenRouter API key and your site URL. Nothing is sent in the background or from the public site.

OpenRouter terms: https://openrouter.ai/terms
OpenRouter privacy policy: https://openrouter.ai/privacy

== Installation ==

1. Upload the `devy-seo-ai` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings > Devy SEO AI and enter your OpenRouter API key
4. Start using the plugin in your post editor

== Frequently Asked Questions ==

= Where do I get an OpenRouter API key? =

You can get your API key from [OpenRouter](https://openrouter.ai/). Sign up for an account and generate an API key.

= What types of content does the plugin support? =

The plugin works with posts and pages by default. It can generate different types of schema markup including Article, Blog Post, FAQ Page, and Product.

= Can I edit the AI-generated suggestions? =

Yes, all suggestions are fully editable. You can modify any generated content before saving.

== Changelog ==

= 2.3.6 =
* Security: post meta now saves only from the plugin's own form (nonce check).
* Escaped output, sanitised the API key setting, wordpress.org readme.

= 2.3.4 =
* Added individual options for AI content generation
* Added AI Page Title generation
* Added AI Page Meta Title generation
* Added AI Page Meta Description generation
* Added AI JSON Schema generation
* Added AI FAQ generation
* Improved content analysis and generation
* Enhanced user interface with checkboxes for options
* Added better error handling for each option

= 2.3.3 =
* Improved error handling and user feedback
* Fixed permission issues for non-admin users
* Enhanced API connection validation
* Added detailed error messages for various scenarios
* Improved timeout handling for API requests
* Added better console logging for debugging
* Fixed content extraction from editor
* Enhanced security with proper nonce validation

= 2.3.2 =
* Fixed API connection issues
* Added timeout handling for API requests
* Improved API key validation
* Enhanced error handling with specific messages
* Added console logging for debugging

= 2.3.1 =
* Fixed content analysis for minimal content
* Improved SEO suggestions generation
* Updated meta box UI
* Enhanced error handling

= 2.3.0 =
* Improved plugin initialization
* Enhanced admin menu and settings registration
* Fixed capability requirements
* Added better error handling and user feedback

= 2.2.0 =
* Initial release with basic functionality
* Added meta title and description generation
* Added FAQ generation
* Added schema type selection
* Added content improvement suggestions
* Added internal and external linking suggestions

= 2.1.0 =
* Fixed access control issues
* Changed capability requirement from manage_options to edit_posts
* Added proper submenu for settings
* Added default options during activation
* Improved security and access control
* Enhanced admin notices and error handling

= 2.0.0 =
* Initial release
* Added API key validation
* Added test connection feature
* Improved settings page UI
* Enhanced security measures

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release of Devy SEO AI. 