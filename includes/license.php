<?php
if (!defined('ABSPATH'))exit;
/** Read-only, site-bound licensing connection to existing Flushnet account services. */
final class Flushnet_AI_License {
    const KEY_OPT='flushnet_wp_installation_secret';
    const CACHE_OPT='flushnet_wp_entitlement_cache_v1';
    const ENDPOINT='https://www.flushnet.net/api/wordpress_license.php?action=status';
    const PORTAL='https://www.flushnet.net/api/wordpress_license.php';

    private static function site_url() {
        $parts=wp_parse_url(home_url('/'));
        if (!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||empty($parts['host']))return '';
        $path=trim((string)($parts['path']??''),'/');
        return 'https://'.strtolower((string)$parts['host']).(empty($parts['port'])||$parts['port']==443?'':':'.(int)$parts['port']).'/'.($path!==''?$path.'/':'');
    }
    private static function crypto_key() {return hash('sha256',wp_salt('auth').'|flushnet-wordpress-license',true);}
    private static function seal($value) {
        $key=self::crypto_key();
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 'sb:'.base64_encode($nonce.sodium_crypto_secretbox($value,$nonce,$key));
        }
        if (function_exists('openssl_encrypt')) {
            $nonce=random_bytes(12);$tag='';
            $cipher=openssl_encrypt($value,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag);
            return $cipher===false?'':'gcm:'.base64_encode($nonce.$tag.$cipher);
        }
        return '';
    }
    private static function secret() {
        $stored=get_option(self::KEY_OPT,'');
        if (!is_string($stored)||$stored==='')return '';
        $key=self::crypto_key();
        if (substr($stored,0,3)==='sb:' && function_exists('sodium_crypto_secretbox_open')) {
            $raw=base64_decode(substr($stored,3),true);
            if ($raw===false||strlen($raw)<=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES)return '';
            $plain=sodium_crypto_secretbox_open(substr($raw,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),substr($raw,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),$key);
            return is_string($plain)?$plain:'';
        }
        if (substr($stored,0,4)==='gcm:' && function_exists('openssl_decrypt')) {
            $raw=base64_decode(substr($stored,4),true);
            if ($raw===false||strlen($raw)<29)return '';
            $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16));
            return is_string($plain)?$plain:'';
        }
        return '';
    }
    private static function query($secret) {
        $site=self::site_url();
        if (!preg_match('/^[a-f0-9]{64}$/D',(string)$secret)||$site==='')return array('status'=>'invalid','message'=>'Use an HTTPS WordPress home URL and a valid connection key.');
        $response=wp_remote_get(self::ENDPOINT,array(
            'timeout'=>8,'redirection'=>0,
            'headers'=>array('Authorization'=>'Bearer '.$secret,'X-Flushnet-Site'=>$site,'Accept'=>'application/json'),
        ));
        if (is_wp_error($response))return array('status'=>'unavailable','message'=>'Flushnet entitlement service unreachable.');
        $code=wp_remote_retrieve_response_code($response);
        $data=json_decode(wp_remote_retrieve_body($response),true);
        if ($code===403||$code===401)return array('status'=>'invalid','message'=>'This connection key was revoked or does not belong to this website.');
        if ($code!==200 || !is_array($data)||empty($data['ok'])||!is_array($data['entitlement']??null))return array('status'=>'unavailable','message'=>'Could not verify Flushnet entitlement.');
        $e=$data['entitlement'];
        if (($e['product']??'')!=='flushnet-ai-wordpress'||($e['site_url']??'')!==$site)return array('status'=>'invalid','message'=>'Website entitlement did not match.');
        $features=is_array($e['features']??null)?$e['features']:array();
        return array('status'=>(string)($e['status']??'inactive'),'tier'=>(string)($e['tier']??'none'),
            'site_url'=>$site,'features'=>array(
                'assistant'=>!empty($features['assistant']),
                'public_rag'=>!empty($features['public_rag']),
                'included_ai'=>!empty($features['included_ai']),
                'byok'=>!empty($features['byok']),
                'advisor'=>!empty($features['advisor']),
                'agent'=>false,'managed_ai_credits'=>false
            ),
            'message'=>'Entitlement verified from your existing Flushnet account.',
            'last_verified'=>time());
    }
    public static function status($fresh=false) {
        if (self::secret()==='')return array('status'=>'not_connected','tier'=>'none','features'=>array(),'message'=>'Not connected to Flushnet billing.');
        if (!$fresh) {
            $cached=get_transient(self::CACHE_OPT);
            if (is_array($cached))return $cached;
        }
        $status=self::query(self::secret());
        if (!in_array($status['status'],array('unavailable','invalid'),true))set_transient(self::CACHE_OPT,$status,300);
        return $status;
    }
    public static function permitted($feature) {
        // No local UI setting can promote an unverified remote entitlement.
        $s=self::status();
        return $s['status']==='active' && !empty($s['features'][$feature]);
    }
    public static function init() {
        add_action('admin_menu',array(__CLASS__,'menu'));
        add_action('admin_post_flushnet_wp_connect',array(__CLASS__,'connect'));
    }
    public static function menu() {
        add_submenu_page('flushnet-ai','Flushnet Account & License','Account & License','manage_options','flushnet-ai-license',array(__CLASS__,'page'));
    }
    public static function connect() {
        if (!current_user_can('manage_options'))wp_die('Permission denied',403);
        check_admin_referer('flushnet_wp_license_change');
        if (isset($_POST['disconnect']) && (string)$_POST['disconnect']==='1') {
            delete_option(self::KEY_OPT);
            delete_transient(self::CACHE_OPT);
            wp_safe_redirect(admin_url('admin.php?page=flushnet-ai-license&disconnected=1'));exit;
        }
        $key=isset($_POST['installation_key']) && is_string($_POST['installation_key'])?trim(sanitize_text_field(wp_unslash($_POST['installation_key']))):'';
        if (!preg_match('/^[a-f0-9]{64}$/D',$key))wp_die('Invalid Flushnet installation key format',400);
        $status=self::query($key);
        if ($status['status']!=='active')wp_die('Unable to verify this Flushnet installation key for the current site.',400);
        $sealed=self::seal($key);
        if ($sealed==='')wp_die('WordPress encryption unavailable; key not saved.',500);
        update_option(self::KEY_OPT,$sealed,false);
        delete_transient(self::CACHE_OPT);
        set_transient(self::CACHE_OPT,$status,300);
        wp_safe_redirect(admin_url('admin.php?page=flushnet-ai-license&connected=1'));exit;
    }
    public static function page() {
        if (!current_user_can('manage_options'))return;
        $status=self::status(true);
        $tier=(string)($status['tier']??'none');
        ?>
        <div class="wrap"><h1>Flushnet Account &amp; WordPress License</h1>
        <p>Connect this WordPress site to your existing Flushnet account. This is not a new account or separate PayPal checkout.</p>
        <p><a class="button button-primary" href="<?php echo esc_url(self::PORTAL); ?>" target="_blank" rel="noopener noreferrer">Register this website in Flushnet</a>
        <a class="button" href="https://www.flushnet.net/api/account.php" target="_blank" rel="noopener noreferrer">My Flushnet account</a>
        <a class="button" href="https://www.flushnet.net/api/pricing.php" target="_blank" rel="noopener noreferrer">Official pricing</a></p>
        <h2>Installation</h2><p><strong>WordPress home URL:</strong> <?php echo esc_html(self::site_url()); ?></p>
        <p><strong>Connection:</strong> <?php echo esc_html($status['status']); ?>
        · <strong>Licensed plan:</strong> <?php echo esc_html($tier); ?></p>
        <p><?php echo esc_html($status['message']??''); ?></p>
        <p><strong>Assistant:</strong> <?php echo !empty($status['features']['assistant'])?'Licensed':($status['status']==='not_connected'?'Free development preview':'Not verified'); ?>
        · <strong>Hosted Advisor service:</strong> <?php echo !empty($status['features']['advisor'])?'Enabled':'Not licensed'; ?>
        · <strong>Agent:</strong> Not commercially released</p>
        <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice; no state change.
        if (!empty($_GET['connected']))echo '<div class="notice notice-success"><p>Flushnet account connected and entitlement verified.</p></div>'; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('flushnet_wp_license_change'); ?>
        <input type="hidden" name="action" value="flushnet_wp_connect">
        <p><label for="fnwp-key">One-time Flushnet installation key</label></p>
        <input id="fnwp-key" class="regular-text" type="password" name="installation_key" autocomplete="new-password" maxlength="64" placeholder="Paste key from Flushnet WordPress installations">
        <p><button class="button button-primary" type="submit">Connect and verify</button></p></form>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('flushnet_wp_license_change'); ?>
        <input type="hidden" name="action" value="flushnet_wp_connect"><input type="hidden" name="disconnect" value="1">
        <button type="submit" class="button" onclick="return confirm('Disconnect this WordPress installation?')">Disconnect</button></form>
        <p class="description">The connection key is encrypted locally and never sent to website visitors. Disconnecting does not cancel a PayPal subscription; existing billing is managed in Flushnet. Account linking is optional and reports external service entitlements only. All built-in Assistant and Advisor functionality remains available without an account.</p>
        </div>
        <?php
    }
}
