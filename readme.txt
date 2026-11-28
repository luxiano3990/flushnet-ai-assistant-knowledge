=== Flushnet AI Assistant & Knowledge ===
Contributors: flushnetai
Tags: ai, assistant, chat, advisor, knowledge-base
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.6
License: GPLv2 or later

Add an AI Assistant or Advisor to your website with a simple, approved Knowledge Base.

== Description ==
Flushnet AI provides integrated, privacy-focused AI assistance for your website. Included AI requires no API key or paid AI subscription. Configure an approved Website Knowledge Base, choose an Assistant or Advisor, and add an inline or floating chat. Optional integration with external AI providers is available using your own API key. Initial setup requires an internet connection and sufficient device resources.

== Installation ==
1. Upload the ZIP in WordPress Admin > Plugins > Add New > Upload Plugin.
2. Activate it and open Flushnet AI in your admin menu.
3. Choose a standard assistant/advisor or your own previously published assistant.
4. Enable floating chat and Save settings.
5. Optional: paste [flushnet_ai] into any page (Shortcode block).

== Set up the Knowledge Base ==
Open Flushnet AI > AI & Knowledge Base. Add approved FAQs or select published WordPress pages that visitors can use for answers. Do not add confidential content.

== Notes ==
Included AI processes questions locally using approved website knowledge. Initial setup may require additional device resources. BYOK requests go from WordPress to the selected provider; keys are encrypted at rest and never exposed to visitors. Legacy custom agent widgets remain hosted externally.
Shortcode: [flushnet_ai], [flushnet_ai type="advisor" height="700"], or [flushnet_ai type="custom" agent="my_business_assistant"].

== Changelog ==
= 1.0.0 =
* First release: standard assistant, advisor, custom agent embeds; admin settings; shortcode; Knowledge Base links.

= 1.1.0 =
* Custom agent validation, admin test links, fallback links and Escape key support.

= 1.2.0 (development preview) =
* Added Included AI with approved website knowledge.
* Optional server-side BYOK for OpenRouter, OpenAI, Anthropic and Gemini.
* Provider API key stored encrypted, public endpoint nonce and rate limits, source-grounded replies.
* Agent action execution, commercial license enforcement, and Engine credit billing remain unavailable.

* Development build correction: Gemini response parser repaired; four provider adapters retested.

== Account and entitlement bridge (1.2.1-dev) ==
Connect this installation through the existing Flushnet account portal. The site-bound key is encrypted at rest; entitlement is verified via the central HTTPS service. Account linking is optional. All included Assistant and Advisor functionality is free and does not require a Flushnet license. Entitlements apply only to separately hosted services. This plugin does not create PayPal subscriptions or activate paid billing.

== Version 1.2.2-dev ==
Simpler administrator and visitor wording: Website Knowledge Base replaces technical RAG terminology. Existing retrieval logic and saved settings remain unchanged.

== Version 1.2.3-dev ==
Improved visitor greetings and conservative multilingual keyword matching for the Website Knowledge Base. Answers without matching published content remain restricted. Existing settings and licensing unchanged.

== Version 1.3.1 ==
* All built-in Assistant and Advisor functionality is available without account linking or a paid license.

== External services and privacy ==

The free Included AI option downloads model data (approximately 491 MB) from Hugging Face when a visitor first asks a question. The language model runs in the visitor's browser where supported, and the website's public Knowledge Base is passed to the local model. The model weights are governed by Apache 2.0; see https://huggingface.co/Qwen/Qwen2.5-0.5B-Instruct-GGUF . The plugin includes a local Wllama JavaScript/WASM runtime under its MIT license; original source: https://github.com/ngxson/wllama .

When a site owner explicitly selects BYOK, questions and approved source passages are sent by the owner's WordPress server to the selected provider (OpenAI, Anthropic, Google Gemini or OpenRouter); that provider's data terms apply. Provider API keys are encrypted locally and are not exposed in visitors' pages. External provider requests require owner configuration.

Optional Flushnet account linking sends the installation key and registered HTTPS site URL to https://www.flushnet.net/api/wordpress_license.php to check plan entitlements. Account registration occurs on the Flushnet website. Existing customer-specific hosted assistants may send questions to separately configured Flushnet services. Customers should review the applicable service policies before enabling those features.

== Upgrade Notice ==

The same plugin settings and Knowledge Base are retained when updating from earlier development builds. A database backup is recommended before upgrading.
