# Devy AI

Free, open-source AI tools for store and site owners, by [DevsAround](https://devsaround.com).

**Status:** in development. The plugins below are early versions; neither is on WordPress.org yet.

## What is here

| Path | What it is |
| --- | --- |
| `wordpress/devy-seo-ai/` | Devy SEO AI: SEO titles, descriptions and content through OpenRouter, with your own API key |
| `wordpress/devy-alt-text/` | Devy Alt Text 1.0: alt text from Florence-2 running in the admin's browser. No API key, images stay on the site |
| `wordpress/ai-alt-genius/` | AI Alt Genius: image alt text through the HuggingFace inference API (moved from the Devy-Image-AI repo) |

## Devy Alt Text

Media > Devy Alt Text lists images without alt text (50 at a time). "Suggest alt text" runs [Florence-2-base](https://huggingface.co/onnx-community/Florence-2-base-ft) in the browser with Transformers.js and combines each caption with the title of the post or product the image belongs to. Review the suggestions, then "Save all" writes them through the WordPress REST API.

- First run downloads the model (about 260 MB) from Hugging Face; the browser caches it.
- Speed: about 15 seconds per image on plain WebAssembly in a headless test browser; faster with WebGPU.
- Images must be served from the site's own domain (or a CDN that allows CORS).
- Needs WordPress 6.5+ (script modules).

Build the browser bundle before using or packaging the plugin:

```bash
cd wordpress/devy-alt-text
npm ci
npm run build
npm test
```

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
