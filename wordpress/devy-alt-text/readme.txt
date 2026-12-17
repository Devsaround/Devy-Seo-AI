=== Devy Alt Text ===
Contributors: devsaround
Tags: alt text, accessibility, images, media library, ai
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Writes image alt text with an AI model that runs in your browser. Images never leave your site and no API key is needed.

== Description ==

Devy Alt Text adds a page under Media that lists images with no alt text and suggests a description for each one.

The suggestions come from Florence-2, an image captioning model that runs inside your browser tab. Your images are read by the browser on your own admin screen and are never uploaded to any AI service. There is no API key, account or monthly fee.

* Lists up to 50 images without alt text per page load, oldest first.
* Suggests alt text for each image; you can edit any suggestion before saving.
* Keeps anything you have already typed.
* Saves through the WordPress REST API with your normal login.

== External services ==

The first time you click "Suggest alt text", your browser downloads the Florence-2-base model weights (about 260 MB) from Hugging Face (https://huggingface.co/onnx-community/Florence-2-base-ft). The browser then caches them. No images, text or site data are sent to Hugging Face; the request only fetches the model files.

Hugging Face terms: https://huggingface.co/terms-of-service
Hugging Face privacy policy: https://huggingface.co/privacy

== Installation ==

1. Upload the plugin and activate it.
2. Go to Media > Devy Alt Text.
3. Click "Suggest alt text", review the suggestions, then click "Save all".

== Frequently Asked Questions ==

= Are my images sent anywhere? =

No. The model runs in your browser and reads the images from your own site.

= Why is the first run slow? =

The model is downloaded once (about 260 MB). Later runs use the cached copy.

= Source code =

The files in assets/vendor/ are built from the @huggingface/transformers and onnxruntime-web npm packages. The source and build script are at https://github.com/Devsaround/Devy-Seo-AI/tree/main/wordpress/devy-alt-text (run `npm ci && npm run build`).

== Changelog ==

= 1.0.0 =
* First release.
