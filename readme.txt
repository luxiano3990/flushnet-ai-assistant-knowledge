=== Flushnet AI Assistant & Knowledge ===

Contributors: flushnetai
Tags: ai, assistant, chat, advisor, knowledge-base
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.9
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

== Version 1.3.7 ==

* Move hosted widget JavaScript to an enqueued local asset.
* Clarify external services and privacy.

== External services and privacy ==

Included AI performs inference locally. After visitor permission, on first use, required AI model data (approximately 491 MB) is retrieved from Hugging Face; normal connection metadata such as IP address and browser headers may be received by the download service. Questions and knowledge content are not sent to Hugging Face. Model data: [Apache 2.0 licensed model](https://huggingface.co/Qwen/Qwen2.5-0.5B-Instruct-GGUF). The bundled MIT-licensed runtime source is available at https://github.com/ngxson/wllama .
Hugging Face: [Terms](https://huggingface.co/terms-of-service), [Privacy](https://huggingface.co/privacy).

Optional Bring Your Own Key (BYOK): when the site administrator selects and configures a provider, after visitor permission, submitting a relevant question sends that question, selected public knowledge excerpts, instructions, model selection and the owner's API credential from the WordPress server to that provider. OpenRouter additionally receives the website URL and title and may route requests to upstream providers. Provider processing and charges follow the owner's provider agreement. Do not enter sensitive information.

* OpenAI: [Service agreement](https://openai.com/policies/services-agreement/), [API data privacy](https://openai.com/enterprise-privacy/).
* Anthropic: [Commercial terms](https://www.anthropic.com/legal/commercial-terms), [Privacy](https://www.anthropic.com/legal/privacy).
* Google Gemini: [API terms](https://ai.google.dev/gemini-api/terms), [Privacy](https://policies.google.com/privacy).
* OpenRouter: [Terms](https://openrouter.ai/terms), [Privacy](https://openrouter.ai/privacy).

Optional Flushnet account connection: when the administrator connects an account or opens its connected account status page, the installation credential and registered site URL are sent to Flushnet to verify external service entitlements. This is not required for built-in Assistant or Advisor features. Optional hosted assistants connect the visitor to Flushnet when opened and may send visitor questions, connection metadata and configured public knowledge to the hosted service. No account connection is necessary for local inference. Flushnet website and account services: [Terms](https://www.flushnet.net/api/terms.php), [Privacy](https://www.flushnet.net/api/privacy.php). Hosted assistants are optional website services; the site operator must disclose its own processing of visitor questions.

For abuse prevention in BYOK mode, the WordPress site temporarily stores a keyed hash derived from the request IP and request counts. The per-address counter expires after one minute and the aggregate counter after one day. These counters are not sent to an external analytics service by the plugin.

== Upgrade Notice ==

Existing settings and approved Knowledge Base are retained. Back up the website before upgrading.
