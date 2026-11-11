# Devy AI

Free, open-source AI tools for store and site owners, by [DevsAround](https://devsaround.com).

**Status:** in development. The plugins below are early versions; neither is on WordPress.org yet.

## What is here

| Path | What it is |
| --- | --- |
| `wordpress/devy-seo-ai/` | Devy SEO AI: SEO titles, descriptions and content through OpenRouter, with your own API key |
| `wordpress/ai-alt-genius/` | AI Alt Genius: image alt text through the HuggingFace inference API (moved from the Devy-Image-AI repo) |

## Direction

The next version writes alt text with a model that runs in the admin's browser (Florence-2-base via Transformers.js), so images never leave the site and no API key is needed. Cloud models stay available as an opt-in. A Shopify app built the same way will live in `shopify/`.

## Setup

Copy a plugin folder into `wp-content/plugins/` and activate it.

AI Alt Genius reads its HuggingFace token from `wp-config.php`:

```php
define('HUGGINGFACE_API_TOKEN', 'hf_...');
```

## License

GPL-2.0-or-later, as stated in each plugin's header.
