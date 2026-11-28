<?php
/**
 * Plugin Name: Flushnet AI Assistant & Knowledge
 * Description: Flushnet AI website Assistant with an approved Knowledge Base, Included AI and optional BYOK. Legacy published assistants remain supported.
 * Version: 1.3.6
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Flushnet AI
 * License: GPL-2.0-or-later
 * Text Domain: flushnet-ai-assistant-knowledge
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__.'/includes/mvp.php';
require_once __DIR__.'/includes/license.php';

final class Flushnet_AI_WordPress {
    const OPTION = 'flushnet_ai_settings';
    const VERSION = '1.3.6';
    private static function defaults() {
        return array('enabled'=>0,'type'=>'assistant','agent_id'=>'','position'=>'right','label'=>'','mobile'=>1);
    }
    private static function opts() {
        $o = get_option(self::OPTION, array());
        return wp_parse_args(is_array($o) ? $o : array(), self::defaults());
    }
    public static function init() {
        add_action('admin_menu', array(__CLASS__,'menu'));
        add_action('admin_init', array(__CLASS__,'settings'));
        add_action('admin_notices', array(__CLASS__,'notice'));
        add_action('wp_footer', array(__CLASS__,'floating'));
        add_shortcode('flushnet_ai', array(__CLASS__,'shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__,'styles'));
        Flushnet_AI_MVP::init();
        Flushnet_AI_License::init();
    }
    public static function menu() {
        add_menu_page('Flushnet AI', 'Flushnet AI', 'manage_options', 'flushnet-ai', array(__CLASS__,'page'), 'dashicons-format-chat', 63);
    }
    public static function settings() {
        register_setting('flushnet_ai_group', self::OPTION, array('type'=>'array','sanitize_callback'=>array(__CLASS__,'sanitize'),'default'=>self::defaults()));
    }
    public static function sanitize($input) {
        $input = is_array($input) ? $input : array();
        $existing = self::opts();
        $type = isset($input['type']) ? sanitize_key($input['type']) : 'assistant';
        if (!in_array($type, array('assistant','advisor','custom'), true)) { $type='assistant'; }
        $agent = isset($input['agent_id']) ? strtolower(trim(sanitize_text_field(wp_unslash($input['agent_id'])))) : '';
        if ($agent !== '' && !preg_match('/^[a-z][a-z0-9_-]{1,62}$/D', $agent)) {
            add_settings_error(self::OPTION,'agent','Enter a valid Agent ID (2–63 characters, starting with a letter).');
            $agent = $existing['agent_id'];
        }
        if ($type === 'custom' && !self::valid_agent($agent)) {
            add_settings_error(self::OPTION,'agent_required','Enter a published Agent ID before using My website assistant. Previous assistant selection kept.','error');
            $type = $existing['type']==='custom' && !self::valid_agent($existing['agent_id']) ? 'assistant' : $existing['type'];
        }
        $label = isset($input['label']) ? sanitize_text_field(wp_unslash($input['label'])) : '';
        $label = function_exists('mb_substr') ? mb_substr($label,0,60) : substr($label,0,60);
        return array(
            'enabled'=>!empty($input['enabled']) ? 1 : 0,
            'type'=>$type,
            'agent_id'=>$agent,
            'position'=>isset($input['position']) && $input['position']==='left' ? 'left' : 'right',
            'label'=>$label,
            'mobile'=>!empty($input['mobile']) ? 1 : 0,
        );
    }
    public static function notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing; no state change.
        if (!current_user_can('manage_options') || !isset($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'flushnet-ai') { return; }
        settings_errors(self::OPTION);
    }
    public static function page() {
        if (!current_user_can('manage_options')) { return; }
        $o=self::opts();
        ?>
        <div class="wrap flushnet-admin">
          <h1>Flushnet AI</h1>
           <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=flushnet-ai-license')); ?>">Connect Flushnet account and check license</a></p>
          <p><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=flushnet-ai-mvp')); ?>">Configure AI and Knowledge Base</a></p>
          <p class="description">Add an AI helper to your website in a few clicks. No coding or API key is required for the standard widgets.</p>
          <div class="flushnet-card">
            <h2>1. Choose your assistant</h2>
            <form method="post" action="options.php">
            <?php settings_fields('flushnet_ai_group'); ?>
            <fieldset>
              <legend class="screen-reader-text">Assistant type</legend>
              <p><label><input type="radio" name="<?php echo esc_attr(self::OPTION); ?>[type]" value="assistant" <?php checked($o['type'],'assistant'); ?> /> <strong>AI Assistant</strong> <span class="description">Answers questions about Flushnet products and services.</span></label></p>
              <p><label><input type="radio" name="<?php echo esc_attr(self::OPTION); ?>[type]" value="advisor" <?php checked($o['type'],'advisor'); ?> /> <strong>AI Advisor</strong> <span class="description">Helps visitors discover appropriate Flushnet solutions.</span></label></p>
              <p><label><input type="radio" name="<?php echo esc_attr(self::OPTION); ?>[type]" value="custom" <?php checked($o['type'],'custom'); ?> /> <strong>My website assistant</strong> <span class="description">Uses your separately published Flushnet website assistant and public knowledge.</span></label></p>
            </fieldset>
            <div class="flushnet-custom">
              <p><label for="flushnet-agent"><strong>Published Agent ID</strong></label></p>
              <input class="regular-text" id="flushnet-agent" type="text" name="<?php echo esc_attr(self::OPTION); ?>[agent_id]" value="<?php echo esc_attr($o['agent_id']); ?>" placeholder="my_business_assistant" autocomplete="off" />
              <p class="description">First create and publish your assistant in Flushnet. Do not enter a secret or access code here. <a href="https://www.flushnet.net/agent-builder/embedding/" target="_blank" rel="noopener noreferrer">Create my assistant ↗</a></p>
            </div>
            <hr />
            <h2>2. Display settings</h2>
            <p><label><input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>[enabled]" value="1" <?php checked($o['enabled'],1); ?> /> <strong>Show floating chat on my website</strong></label></p>
            <p><label for="flushnet-position">Chat position</label> <select id="flushnet-position" name="<?php echo esc_attr(self::OPTION); ?>[position]"><option value="right" <?php selected($o['position'],'right'); ?>>Bottom right</option><option value="left" <?php selected($o['position'],'left'); ?>>Bottom left</option></select></p>
            <p><label for="flushnet-label">Button label (optional)</label><br /><input class="regular-text" id="flushnet-label" maxlength="60" type="text" name="<?php echo esc_attr(self::OPTION); ?>[label]" value="<?php echo esc_attr($o['label']); ?>" placeholder="Chat with us" /></p>
            <p><label><input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>[mobile]" value="1" <?php checked($o['mobile'],1); ?> /> Show on phones and tablets</label></p>
            <?php submit_button('Save settings'); ?>
            </form>
          </div>
          <div class="flushnet-card">
            <h2>Test the assistant</h2>
            <p>Test the configured Assistant or Advisor directly on your WordPress website after saving the display and knowledge settings.</p>
            <p><a class="button button-primary" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener noreferrer">Test my website chat</a> <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=flushnet-ai-mvp')); ?>">AI &amp; Knowledge Base settings</a></p>
            <?php if ($o['type']==='custom'): ?>
            <?php $test_url=self::widget_url('custom',$o['agent_id']); ?>
            <?php if ($test_url): ?><p><a href="<?php echo esc_url($test_url); ?>" target="_blank" rel="noopener noreferrer">Open my separately published hosted assistant</a></p><?php endif; ?>
            <p class="description">Custom published assistants use the separately hosted Flushnet widget. Standard Assistant and Advisor use your configured Included AI or BYOK mode.</p>
            <?php else: ?>
            <p class="description">Included AI performance depends on the visitor's device and may require a first-use download. BYOK requires the website owner's configured provider key and provider account.</p>
            <?php endif; ?>
          </div>
          <div class="flushnet-card">
            <h2>3. Website Knowledge Base <span class="flushnet-muted">(optional)</span></h2>
            <p>Use AI & Knowledge Base to add approved FAQs and selected public WordPress pages. For legacy hosted custom assistants, public knowledge can also be configured through Flushnet. Private documents stay in your protected knowledge library and are not automatically shared with visitors.</p>
            <p><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=flushnet-ai-mvp')); ?>">Manage Website Knowledge Base</a> <a class="button" href="https://www.flushnet.net/agent-builder/embedding/" target="_blank" rel="noopener noreferrer">Legacy hosted assistant knowledge ↗</a> <a class="button" href="https://www.flushnet.net/flushnet-compute/#knowledge" target="_blank" rel="noopener noreferrer">Private Knowledge Library ↗</a> <a class="button" href="https://www.flushnet.net/agent-builder/knowledge/" target="_blank" rel="noopener noreferrer">Agent permissions ↗</a></p>
            <p class="description">Private documents and access permissions are managed through Flushnet after sign-in. No credentials are stored in this WordPress plugin.</p>
          </div>
          <div class="flushnet-card">
            <h2>Optional: add an assistant inside a page</h2>
            <p>Paste the shortcode into a WordPress page, post or Shortcode block:</p>
            <p><code>[flushnet_ai]</code></p>
            <p>Or choose the service directly: <code>[flushnet_ai type="advisor" height="700"]</code></p>
            <p>For your own published assistant: <code>[flushnet_ai type="custom" agent="my_business_assistant"]</code></p>
            <p><a href="https://www.flushnet.net/enterprise/docs/embedding/" target="_blank" rel="noopener noreferrer">View Flushnet integration documentation ↗</a></p>
          </div>
        </div>
        <?php
    }
    private static function valid_type($t) { return in_array($t,array('assistant','advisor','custom'),true) ? $t : 'assistant'; }
    private static function valid_agent($s) { return is_string($s) && preg_match('/^[a-z][a-z0-9_-]{1,62}$/D',$s); }
    private static function widget_url($type,$agent='') {
        if ($type==='custom') {
            if (!self::valid_agent($agent)) { return ''; }
            return 'https://www.flushnet.net/agent-builder/widget/?agent='.rawurlencode($agent);
        }
        return 'https://www.flushnet.net/enterprise/widgets/'.$type.'/';
    }
    public static function styles() {
        wp_enqueue_style('flushnet-ai-site', plugins_url('assets/site.css',__FILE__),array(),self::VERSION);
    }
    public static function shortcode($atts) {
        $o=self::opts();
        $a=shortcode_atts(array('type'=>$o['type'],'agent'=>$o['agent_id'],'height'=>'650'),$atts,'flushnet_ai');
        $type=self::valid_type(sanitize_key($a['type']));
        $agent=strtolower(sanitize_text_field($a['agent']));
        if ($type!=='custom') return Flushnet_AI_MVP::render_widget($type,max(350,min(950,absint($a['height']))));
        $url=self::widget_url($type,$agent);
        if (!$url) { return current_user_can('manage_options') ? '<p>Flushnet AI: Set a valid, published Agent ID in Settings.</p>' : ''; }
        $height=max(350,min(1100,absint($a['height'])));
        wp_enqueue_style('flushnet-ai-site');
        return '<div class="flushnet-ai-inline"><iframe title="'.esc_attr($type==='advisor'?'Flushnet AI Advisor':'Flushnet AI Assistant').'" src="'.esc_url($url).'" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-forms allow-downloads allow-popups allow-popups-to-escape-sandbox" style="width:100%;height:'.esc_attr($height).'px;border:0;border-radius:12px"></iframe><p class="flushnet-ai-open"><a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">Open chat in a new tab</a></p></div>';
    }
    public static function floating() {
        if (is_admin()) { return; }
        $o=self::opts();
        if (!$o['enabled']) { return; }
        $type=self::valid_type($o['type']);
        if ($type!=='custom') {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes dynamic attributes and JSON at their output sinks; preserving form markup is required.
            echo Flushnet_AI_MVP::render_floating($type,$o);
            return;
        }
        $url=self::widget_url($type,$o['agent_id']);
        if (!$url) { return; }
        wp_enqueue_style('flushnet-ai-site');
        $label=$o['label']!=='' ? $o['label'] : ($type==='advisor'?'Find a solution':'Chat with us');
        $id='flushnet-ai-'.$type;
        ?>
        <div id="<?php echo esc_attr($id); ?>" class="flushnet-ai-floating flushnet-ai-<?php echo esc_attr($o['position']); ?><?php echo esc_attr(!$o['mobile']?' flushnet-ai-desktop-only':''); ?>">
           <div class="flushnet-ai-panel" id="<?php echo esc_attr($id); ?>-panel" hidden><div class="flushnet-ai-panel-bar"><span><?php echo esc_html($type==='advisor'?'AI Advisor':'AI Assistant'); ?></span><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer">Open full page</a></div><div class="flushnet-ai-frame-holder"></div></div>
           <button type="button" class="flushnet-ai-toggle" aria-controls="<?php echo esc_attr($id); ?>-panel" aria-expanded="false" data-label="<?php echo esc_attr($label); ?>"><?php echo esc_html($label); ?></button>
        </div>
        <script>
        (function(){'use strict';
          var root=document.getElementById(<?php echo wp_json_encode($id); ?>);
          if(!root)return;
          var panel=root.querySelector('.flushnet-ai-panel'),holder=root.querySelector('.flushnet-ai-frame-holder'),btn=root.querySelector('.flushnet-ai-toggle'),loaded=false;
          btn.addEventListener('click',function(){
            var show=panel.hidden;panel.hidden=!show;btn.setAttribute('aria-expanded',String(show));
            btn.textContent=show?'Close chat':btn.getAttribute('data-label');
            if(show&&!loaded){var f=document.createElement('iframe');f.src=<?php echo wp_json_encode($url); ?>;
              f.title=<?php echo wp_json_encode($type==='advisor'?'Flushnet AI Advisor':'Flushnet AI Assistant'); ?>;
              f.setAttribute('referrerpolicy','strict-origin-when-cross-origin');
              f.setAttribute('sandbox','allow-scripts allow-same-origin allow-forms allow-downloads allow-popups allow-popups-to-escape-sandbox');
              f.setAttribute('loading','eager');f.style.cssText='width:100%;height:100%;border:0;border-radius:12px';holder.appendChild(f);loaded=true;
            }
          });
          document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!panel.hidden){panel.hidden=true;btn.textContent=btn.getAttribute('data-label');btn.setAttribute('aria-expanded','false');btn.focus();}});
        })();
        </script>
        <?php
    }
}
Flushnet_AI_WordPress::init();
add_action('admin_enqueue_scripts',function($hook){
    if($hook!=='toplevel_page_flushnet-ai')return;
    wp_enqueue_style('flushnet-ai-admin',plugins_url('assets/admin.css',__FILE__),array(),Flushnet_AI_WordPress::VERSION);
    wp_enqueue_script('flushnet-ai-admin',plugins_url('assets/admin.js',__FILE__),array(),Flushnet_AI_WordPress::VERSION,true);
});
