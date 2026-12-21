<?php
/**
 * LicensorPro Client SDK
 *
 * Drop-in WordPress library for license activation, validation,
 * and auto-updates against a self-hosted LicensorPro instance.
 *
 * Usage:
 *   require_once __DIR__ . '/licensorpro-client/licensorpro-client.php';
 *   $client = new LicensorPro_Client([
 *       'api_url'        => 'https://your-licensor.example',
 *       'product_slug'   => 'your-plugin',
 *       'plugin_file'    => __FILE__,
 *       'plugin_version' => '1.0.0',
 *       'plugin_name'    => 'Your Plugin',
 *       'text_domain'    => 'your-plugin',
 *   ]);
 *   $client->init();
 *
 * Text domain: every translation call uses the literal domain 'entryvault'.
 * Your build replaces it with your plugin's slug, e.g.
 *   sed -i "s/'entryvault'/'your-plugin'/g" licensorpro-client.php
 * Plugin Check (the wordpress.org tool the LicensorPro hub runs on listed
 * plugins) requires a literal domain that matches the plugin slug; a domain
 * passed in a variable fails it. The 'text_domain' option is still accepted
 * for older callers but no longer used for lookups.
 *
 * @package LicensorPro
 */

if (!defined('ABSPATH')) {
    exit;
}

// The declaration MUST stay inside this `if`. Several plugins bundle identical
// copies of this file. A top-level `class` is bound when the file is compiled,
// and OPcache replays that binding every time the cached file loads, before
// any line runs, so an early `return` guard cannot stop the second copy and
// the site dies with "Cannot redeclare class". A class declared inside a block
// is only ever bound at runtime, which is what makes the guard real.
// Regression test: LicensorPro\Tests\Feature\SdkMultiCopyOpcacheTest.
if (!class_exists('LicensorPro_Client', false)) {

class LicensorPro_Client {

    /**
     * Base64 Ed25519 public key of the LicensorPro server that signs license
     * verdicts.
     *
     * Committed rather than injected at build time, which the previous comment
     * promised and nothing ever did — so every shipped build had verification
     * silently disabled while the marketing pages claimed otherwise. There is
     * nothing to protect here: it is a PUBLIC key, and the same value is already
     * in version control in Support/LicenseKeyring.php as 'jnk-2026'.
     *
     * Empty string disables verification. Overridable via the
     * `licensorpro_signing_pubkey` filter, which is how a self-hosted operator
     * running their own LicensorPro points this at their own key.
     */
    const SIGNING_PUBKEY = '24G03ne7LHrSBvLO9tJDLEYzsWm54f6o4UY6uMft/r4=';

    /**
     * Bundled-SDK version. Every JnK plugin ships a copy of this class; when two
     * are active, PHP loads whichever copy is required first (the class_exists
     * guard above blocks the redeclare fatal). Keep this file byte-identical
     * across all plugins so the "first one wins" copy is always API-complete —
     * a skew here is what causes "Call to undefined method" fatals. Bump on any
     * change and re-propagate to every plugin's pro/licensorpro-client/.
     * Audit sync with: LicensorPro_Client::SDK_VERSION.
     */
    const SDK_VERSION = '1.8.14';

    /** @var array */
    private $opts;

    /** @var string */
    private $api_url;

    /** @var string */
    private $slug;

    /** @var string */
    private $plugin_file;

    /** @var string */
    private $plugin_basename;

    /** @var string */
    private $version;

    /** @var string */
    private $plugin_name;

    /** @var string */
    private $text_domain;

    /** @var string */
    private $menu_slug;

    /** @var string */
    private $opt_key;

    /** @var string */
    private $opt_license;

    /** @var string */
    private $opt_remote;

    /** @var string Legacy (before 1.8.7): the verdict cache was a transient. Only deleted now. */
    private $tr_validate;

    /**
     * @var string The last verdict, cached for 12 hours (1.8.7). An autoloaded
     * option, not a transient: a transient with an expiry is never autoloaded, so
     * reading it cost a database query on every page of the site.
     */
    private $opt_vcache;

    /** @var string */
    private $tr_update;

    /** @var string */
    private $channel = 'stable';

    /** @var int */
    private $grace_days = 7;

    /** @var int Days Pro admin tools keep working after a licence expires. */
    private $expiry_grace_days = 30;

    /** @var string */
    private $opt_lapse;

    /** @var string */
    private $opt_ever;

    /** @var string */
    private $cron_hook;

    /** @var bool This build ships the paid features (false: a free build that only self-updates). */
    private $pro_build = true;

    /**
     * @var bool The plugin SAID it is a Pro build (1.8.0+ callers pass pro_build).
     *
     * Older callers pass nothing, and the first SDK copy loaded serves every JnK
     * plugin on the site, so this class runs for plugins built before it
     * existed, free builds among them. Anything that would harm a free build if
     * guessed wrong (blocking its updates, a "Pro is installed" notice) waits
     * for an explicit true.
     */
    private $pro_build_declared = false;

    public function __construct(array $opts) {
        $defaults = [
            'api_url'            => 'https://api.jnkplugins.com',
            'product_slug'       => '',
            'plugin_file'        => '',
            'plugin_version'     => '0.0.0',
            'plugin_name'        => 'Plugin',
            'text_domain'        => 'licensorpro',
            'menu_slug'          => '',
            'update_channel'     => 'stable',   // stable|beta|rc|dev
            'offline_grace_days' => 7,
            // After expiry, Pro admin tools keep working this many days. See status().
            'expiry_grace_days'  => 30,
            // Expiry / revoke notices in wp-admin. Builds that use the SDK only for
            // updates (free builds) turn them off: they have no Pro to lose.
            'licence_notices'    => true,
            // Where "Renew" points. Defaults to the customer account on api_url.
            'renew_url'          => '',
            // ---- Plugin wiring (1.8.0). Everything a plugin used to hand-roll
            // around this class, so every plugin behaves the same. All optional.
            //
            // false for a free build that ships this class only to update itself:
            // its licence is a free one, it has no Pro to switch on, and it must
            // not show "enter your Pro key" prompts.
            'pro_build'          => true,
            // An action the plugin fires on its settings screen; the license card
            // renders there. Empty: the plugin calls render_settings_page() itself.
            'card_hook'          => '',
            // The admin URL of that screen, for the Plugins-row link and notices.
            'settings_url'       => '',
            // A Plugins-row action link key the plugin adds for upselling, removed
            // in a Pro build ("Upgrade" next to "Activate license" reads as a bug).
            'upsell_link'        => '',
            // Shown under the license card.
            'support_url'        => '',
            // Where buyers download Pro and manage sites. Defaults to the account.
            'account_url'        => '',
            // (1.8.14) false: never ask why on deactivation. The store can also
            // switch it off, which the plugin learns at its next update check.
            'deactivation_feedback' => true,
            // (1.8.14) A "Write a review" link on the Plugins screen, shown only
            // when the store has a public review page for this plugin.
            'review_link'        => true,
        ];
        $this->opts        = array_merge($defaults, $opts);
        /**
         * Filter: licensorpro_api_url. A self-hosted operator runs their own
         * LicensorPro, and the signing key already has the same escape hatch.
         */
        $this->api_url     = untrailingslashit(
            (string) apply_filters('licensorpro_api_url', $this->opts['api_url'], sanitize_key((string) $this->opts['product_slug']))
        );
        $this->slug        = sanitize_key((string) $this->opts['product_slug']);
        $this->plugin_file = (string) $this->opts['plugin_file'];
        $this->version     = (string) $this->opts['plugin_version'];
        $this->plugin_name = (string) $this->opts['plugin_name'];
        $this->text_domain = (string) $this->opts['text_domain'];
        $this->menu_slug   = $this->opts['menu_slug'] ? sanitize_key((string) $this->opts['menu_slug'])
                                                      : 'licensorpro-' . $this->slug;
        $allowed_channels   = ['stable', 'beta', 'rc', 'dev'];
        $chan               = strtolower((string) $this->opts['update_channel']);
        $this->channel      = in_array($chan, $allowed_channels, true) ? $chan : 'stable';
        $this->grace_days   = max(0, (int) $this->opts['offline_grace_days']);
        $this->expiry_grace_days = max(0, (int) apply_filters(
            'licensorpro_expiry_grace_days', (int) $this->opts['expiry_grace_days'], sanitize_key((string) $this->opts['product_slug'])
        ));

        $this->plugin_basename = $this->plugin_file ? plugin_basename($this->plugin_file) : '';
        $this->pro_build       = (bool) $this->opts['pro_build'];
        $this->pro_build_declared = array_key_exists('pro_build', $opts) && (bool) $opts['pro_build'];

        $this->opt_key      = 'licensorpro_' . $this->slug . '_key';
        $this->opt_license  = 'licensorpro_' . $this->slug . '_license';
        $this->opt_remote   = 'licensorpro_' . $this->slug . '_remote';
        $this->tr_validate  = 'licensorpro_' . $this->slug . '_validate';
        $this->opt_vcache   = 'licensorpro_' . $this->slug . '_verdict_cache';
        $this->tr_update    = 'licensorpro_' . $this->slug . '_update';
        $this->opt_lapse    = 'licensorpro_' . $this->slug . '_lapse';
        $this->opt_ever     = 'licensorpro_' . $this->slug . '_ever';
        $this->cron_hook    = 'licensorpro_' . $this->slug . '_daily_check';
    }

    public function init() {
        // Admin UI.
        add_action('admin_menu', [$this, 'register_menu']);
        // AJAX handlers.
        add_action('wp_ajax_licensorpro_' . $this->slug . '_activate',   [$this, 'ajax_activate']);
        add_action('wp_ajax_licensorpro_' . $this->slug . '_deactivate', [$this, 'ajax_deactivate']);
        add_action('wp_ajax_licensorpro_' . $this->slug . '_check',     [$this, 'ajax_check']);
        // Key-only upgrade from a free build (1.8.0). See ajax_install_pro().
        add_action('wp_ajax_licensorpro_' . $this->slug . '_install_pro', [$this, 'ajax_install_pro']);
        // One question on the way out. See deactivation_prompt().
        add_action('wp_ajax_licensorpro_' . $this->slug . '_feedback', [$this, 'ajax_feedback']);
        add_action('admin_footer-plugins.php', [$this, 'deactivation_prompt']);
        add_filter('plugin_row_meta', [$this, 'review_row_link'], 10, 2);
        // Update injection.
        add_filter('pre_set_site_transient_update_plugins', [$this, 'inject_update']);
        // Read-time guard: never show an update that is not newer than the files on disk.
        add_filter('site_transient_update_plugins', [$this, 'drop_stale_update']);
        add_filter('plugins_api', [$this, 'plugins_api'], 10, 3);
        // Clear update transient when license changes.
        add_action('upgrader_process_complete', [$this, 'clear_cache_after_upgrade'], 10, 2);
        // Dashboard > Updates > "Check again" must also ask our server (1.8.0).
        add_action('load-update-core.php', [$this, 'forget_update_on_force_check'], 1);
        // A fresh signed download link at the moment the update starts.
        add_filter('upgrader_package_options', [$this, 'fresh_package']);
        // Daily re-check, so an expiry or refund is noticed without anyone clicking
        // "Check". Scheduled on every request when missing, so a lost cron event
        // comes back by itself instead of silently ending all checks.
        add_action($this->cron_hook, [$this, 'scheduled_check']);
        add_action('init', [$this, 'ensure_schedule']);
        if ($this->plugin_file !== '' && function_exists('register_deactivation_hook')) {
            register_deactivation_hook($this->plugin_file, [$this, 'unschedule']);
        }
        if (!empty($this->opts['licence_notices'])) {
            add_action('admin_notices', [$this, 'render_licence_notice']);
            if ($this->pro_build_declared) {
                add_action('admin_notices', [$this, 'render_unlicensed_notice']);
                add_action('admin_notices', [$this, 'render_activated_notice']);
            }
        }
        if ((string) $this->opts['card_hook'] !== '') {
            add_action((string) $this->opts['card_hook'], [$this, 'render_settings_page']);
        }
        if ($this->pro_build && $this->plugin_basename !== '' && (string) $this->opts['settings_url'] !== '') {
            add_filter('plugin_action_links_' . $this->plugin_basename, [$this, 'plugin_action_links'], 20);
        }

        // WP-CLI: register `wp licensorpro <slug> <subcommand>` if available.
        if (defined('WP_CLI') && WP_CLI) {
            $slug = $this->slug;
            $self = $this;
            \WP_CLI::add_command('licensorpro ' . $slug, function ($args, $assoc_args) use ($self) {
                $sub = isset($args[0]) ? (string) $args[0] : '';
                switch ($sub) {
                    case 'status':
                        $info = $self->get_license();
                        if (!$info) {
                            \WP_CLI::log('not licensed');
                            return;
                        }
                        \WP_CLI::log(json_encode($info, JSON_PRETTY_PRINT));
                        return;
                    case 'activate':
                        $key = isset($args[1]) ? (string) $args[1] : '';
                        if ($key === '') {
                            \WP_CLI::error('usage: wp licensorpro <slug> activate <license_key>');
                        }
                        $r = $self->activate($key);
                        if (!empty($r['ok'])) {
                            \WP_CLI::success('activated');
                        } else {
                            \WP_CLI::error($self->with_message($r)['message']);
                        }
                        return;
                    case 'deactivate':
                        $r = $self->deactivate();
                        \WP_CLI::success($r['ok'] ? 'deactivated' : ($r['message'] ?? 'failed'));
                        return;
                    case 'check':
                        $r = $self->check_license();
                        \WP_CLI::log(json_encode($r, JSON_PRETTY_PRINT));
                        return;
                    default:
                        \WP_CLI::error('subcommand must be one of: status, activate, deactivate, check');
                }
            });
        }
    }

    // ---- Signature verification -------------------------------------------

    /** Resolve the signing public key (constant, overridable via filter). */
    private function signing_pubkey() {
        return (string) apply_filters('licensorpro_signing_pubkey', (string) self::SIGNING_PUBKEY);
    }

    /**
     * Whether a valid signature is hard-required (fail-closed).
     *
     * Now TRUE. Until this flipped, a verdict with the signature stripped
     * entirely was accepted — so a cracked build could simply delete it and the
     * tamper detection never ran. Detecting forgery while ignoring deletion is
     * not much of a defence.
     *
     * The rollout hazard this used to guard against was an install still holding
     * a verdict cached before the server began signing: it would read as
     * unlicensed until its next successful validate. Checked before flipping —
     * every plugin licence issued belongs to us, activated only on our own test
     * sites, so there is nobody to strand.
     *
     * Still filterable: a self-hosted operator running their own LicensorPro
     * without signing keys configured turns it off here.
     */
    private function require_signature() {
        return (bool) apply_filters('licensorpro_require_signature', true);
    }

    /**
     * Site hash matching the server's LicenseService::siteHash(): sha256 of the
     * lowercased host with a leading "www." stripped.
     */
    private function client_site_hash($url) {
        $host = wp_parse_url((string) $url, PHP_URL_HOST);
        if (!$host) {
            $host = (string) $url;
        }
        $host = preg_replace('/^www\./', '', strtolower(trim((string) $host)));
        return hash('sha256', (string) $host);
    }

    /**
     * Classify a server/cached response's signature relative to the entitlement body
     * it carries:
     *   'absent'  — no public key provisioned, or no signature present (cannot judge)
     *   'valid'   — signature verifies AND covers exactly this license body + this site
     *   'invalid' — signature present but forged, mismatched, or for another site/body
     *
     * The body-match check is essential: without it an attacker could staple a valid
     * signature for a cheap license onto a response body claiming a higher plan.
     */
    private function signature_status($resp) {
        $pk_b64 = $this->signing_pubkey();
        if ($pk_b64 === '' || !function_exists('sodium_crypto_sign_verify_detached')) {
            return 'absent';
        }
        if (empty($resp['signature']) || !is_array($resp['signature'])) {
            return 'absent';
        }
        $sig           = $resp['signature'];
        $pk            = base64_decode($pk_b64, true);
        $payload       = isset($sig['payload']) ? base64_decode((string) $sig['payload'], true) : false;
        $raw_signature = isset($sig['signature']) ? base64_decode((string) $sig['signature'], true) : false;

        if ($pk === false || $payload === false || $raw_signature === false
            || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || strlen($raw_signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return 'invalid';
        }
        if (!sodium_crypto_sign_verify_detached($raw_signature, $payload, $pk)) {
            return 'invalid';
        }
        $claims = json_decode($payload, true);
        if (!is_array($claims)) {
            return 'invalid';
        }
        // Must be signed for THIS site.
        if (!hash_equals($this->client_site_hash(home_url('/')), (string) (isset($claims['site_hash']) ? $claims['site_hash'] : ''))) {
            return 'invalid';
        }
        // ...and must vouch for exactly the license body the plugin will trust.
        $lic = (isset($resp['license']) && is_array($resp['license'])) ? $resp['license'] : [];
        foreach (['key', 'status', 'plan', 'plan_id', 'product_id', 'expires_at'] as $f) {
            $claimed = isset($claims[$f]) ? $claims[$f] : null;
            $actual  = isset($lic[$f]) ? $lic[$f] : null;
            if ((string) $claimed !== (string) $actual) {
                return 'invalid';
            }
        }

        // Entitlements decide what this plugin unlocks, so the body the plugin
        // reads must be the body that was signed. Without this an attacker could
        // leave the claims untouched and rewrite license.entitlements beside
        // them — the signature would still verify and the plugin would read the
        // rewritten copy.
        //
        // Compared canonically, not with a string cast: these are arrays, and
        // (string) on an array is "Array" — which would compare equal to every
        // other array and verify nothing at all.
        $claimedEnt = isset($claims['entitlements']) && is_array($claims['entitlements'])
            ? $claims['entitlements'] : array();
        $actualEnt = isset($lic['entitlements']) && is_array($lic['entitlements'])
            ? $lic['entitlements'] : array();
        if (self::canonical_json($claimedEnt) !== self::canonical_json($actualEnt)) {
            return 'invalid';
        }

        // Same for is_free (1.8.0): the server signs it on free licences only, so
        // deleting it from a stored verdict must not turn a free key into Pro.
        if ((int) !empty($claims['is_free']) !== (int) !empty($lic['is_free'])) {
            return 'invalid';
        }

        return 'valid';
    }

    /**
     * Whether an "ok" verdict is acceptable under the signature policy. A present but
     * INVALID signature is always rejected (tamper/forgery detection). A missing
     * signature is accepted unless signatures are hard-required.
     */
    private function signature_acceptable($resp) {
        $status = $this->signature_status($resp);
        if ($status === 'invalid') {
            return false;
        }
        if ($status === 'absent' && $this->require_signature()) {
            return false;
        }
        return true;
    }

    // ---- Public API --------------------------------------------------------

    /**
     * May the site owner use Pro tools in wp-admin right now?
     *
     * True while the licence is active and during the grace period after it
     * expires. False once that runs out, and straight away after a refund or a
     * revoke. This is the question every "Pro admin" gate should ask.
     *
     * Until SDK 1.7.0 this returned the last "OK" the server ever gave, forever:
     * a refusal never replaced it and expires_at was never read, so an expired,
     * refunded or revoked licence kept Pro on indefinitely.
     *
     * NOT the question for anything visitors see. That is was_ever_licensed().
     */
    public function is_licensed() {
        $state = $this->status()['state'];
        return $state === 'active' || $state === 'grace';
    }

    /**
     * Has this site ever held a valid Pro licence?
     *
     * The gate for everything that runs on the public site: forms with Pro fields,
     * payments, integrations fired on submit, front-end displays. A forgotten
     * renewal must never break a visitor's page, so once a site has been licensed
     * those keep running whatever happens to the licence later. Only the admin
     * tools (is_licensed()) stop.
     *
     * Survives "Deactivate this site" on purpose, for the same reason.
     */
    public function was_ever_licensed() {
        $ever = (bool) $this->autoloaded_option($this->opt_ever, 0);
        // Installs licensed before 1.7.0 have a stored verdict but no marker yet.
        if (!$ever && $this->valid_verdict($this->stored_verdict()) && !self::verdict_is_free($this->stored_verdict())) {
            update_option($this->opt_ever, time(), true);
            $ever = true;
        }
        /** Filter: licensorpro_was_ever_licensed. Tests use it to simulate a lapsed site. */
        return (bool) apply_filters('licensorpro_was_ever_licensed', $ever, $this->slug);
    }

    /**
     * Where the licence stands, for gates and for the notices.
     *
     *   state      'unlicensed' | 'active' | 'grace' | 'locked' | 'revoked'
     *              grace   = expired, Pro admin tools still on until grace_ends
     *              locked  = expired and the grace period is over
     *              revoked = refunded, cancelled, blocklisted, or this site is
     *                        no longer activated: admin tools lock straight away
     *   expired_at unix time the licence expired (grace / locked), else 0
     *   grace_ends unix time Pro admin tools lock (grace / locked), else 0
     *   days_left  whole days until grace_ends, rounded up (grace only)
     *   code       the server's reason, for 'revoked'
     *
     *   free       true when the stored licence is a free one (1.8.0). In a Pro
     *              build the state is then 'unlicensed'.
     *
     * @return array{state:string,expired_at:int,grace_ends:int,days_left:int,code:string,free:bool}
     */
    public function status() {
        /**
         * Filter: licensorpro_status. The computed status; tests use it to put a
         * site in any state without a licence server.
         */
        $st = apply_filters('licensorpro_status', $this->compute_status(), $this->slug);
        return is_array($st) && isset($st['state']) ? $st : $this->compute_status();
    }

    private function compute_status() {
        $out   = ['state' => 'unlicensed', 'expired_at' => 0, 'grace_ends' => 0, 'days_left' => 0, 'code' => '', 'free' => false];
        $lapse = $this->autoloaded_option($this->opt_lapse, '');
        $lapse = is_array($lapse) ? $lapse : null;

        if ($lapse && ($lapse['kind'] ?? '') === 'revoked') {
            $out['state'] = 'revoked';
            $out['code']  = (string) ($lapse['code'] ?? '');
            return $out;
        }

        // Grace is for a licence that really was valid. A missing or tampered
        // verdict is simply unlicensed, whatever the lapse record says.
        $info = $this->get_license();
        if (!$this->valid_verdict($info)) {
            return $out;
        }
        // A free licence (1.8.0) only buys updates of the free build. In a Pro
        // build it is no licence at all: until then any free key, which anyone
        // can download, switched every Pro tool on.
        if (self::verdict_is_free($info)) {
            $out['free'] = true;
            if ($this->pro_build) {
                return $out;
            }
        }

        $now     = time();
        $expires = 0;
        if (is_array($info) && !empty($info['license']['expires_at'])) {
            $expires = (int) strtotime((string) $info['license']['expires_at']);
        }
        $expired_locally = $expires > 0 && $expires <= $now;

        if (!$lapse && !$expired_locally) {
            $out['state'] = 'active';
            return $out;
        }

        if (!$lapse) {
            // First time this site notices the expiry. The grace period runs from
            // the later of the expiry date and today, so a site that was already
            // long expired when it got this version is not locked on the spot.
            $lapse = ['kind' => 'expired', 'code' => 'expired', 'since' => $now, 'expires_at' => $expires];
            update_option($this->opt_lapse, $lapse, true);
        }

        // The expiry date is when it lapsed, unless the server said "expired"
        // before that date (the term was shortened on the server): then it is
        // the day this site was told.
        $since      = (int) ($lapse['since'] ?? $now);
        $expired_at = (int) ($lapse['expires_at'] ?? 0) ?: $expires;
        if ($expired_at <= 0 || $expired_at > $since) {
            $expired_at = $since;
        }
        $start      = max($expired_at, $since);
        $ends       = $start + $this->expiry_grace_days * DAY_IN_SECONDS;

        $out['expired_at'] = $expired_at;
        $out['grace_ends'] = $ends;
        $out['code']       = (string) ($lapse['code'] ?? 'expired');
        if ($now < $ends) {
            $out['state']     = 'grace';
            $out['days_left'] = (int) ceil(($ends - $now) / DAY_IN_SECONDS);
        } else {
            $out['state'] = 'locked';
        }
        return $out;
    }

    /** A stored "OK" verdict with a licence body and an acceptable signature. */
    private function valid_verdict($info) {
        return is_array($info) && !empty($info['ok']) && !empty($info['license'])
            // Re-verify the signature on the cached verdict so a tampered wp_options
            // row (or a forged one, when signatures are required) is not trusted.
            && $this->signature_acceptable($info);
    }

    private function stored_verdict() {
        return get_option($this->opt_license, null) ?: null;
    }

    /**
     * Server refusal codes and what they mean here. Anything not listed (an
     * unknown key, a malformed answer) changes nothing: only a definite, signed
     * "no" may lock the admin tools.
     *
     * Expiry and a failed renewal payment get the grace period. A refund, a
     * manual revoke or a blocklisting do not: those lock the admin tools at once,
     * or a refund would buy a free month of Pro.
     */
    private static function lapse_kind($code) {
        switch ((string) $code) {
            case 'expired':
            case 'license_expired':
            case 'license_suspended':
                return 'expired';
            case 'license_cancelled':
            case 'license_revoked':
            case 'license_refunded':
            case 'blocklisted':
            case 'site_not_activated':
            case 'invalid_license':
            case 'product_mismatch':
                return 'revoked';
        }
        return '';
    }

    /**
     * Whether a refusal really came from our server, for this key and this site.
     *
     * A refusal is signed like an approval (LicenseService::denial). Acting on an
     * unsigned one would let anything that can answer the request (a captive
     * portal, a hijacked DNS entry) lock a paying customer out of their tools.
     */
    private function denial_acceptable($resp, $key) {
        $pk_b64 = $this->signing_pubkey();
        $sig    = isset($resp['signature']) && is_array($resp['signature']) ? $resp['signature'] : null;
        if ($pk_b64 === '' || !$sig || !function_exists('sodium_crypto_sign_verify_detached')) {
            // Nothing to check against. Trust it only where signatures are optional.
            return !$this->require_signature();
        }
        $pk      = base64_decode($pk_b64, true);
        $payload = isset($sig['payload']) ? base64_decode((string) $sig['payload'], true) : false;
        $raw     = isset($sig['signature']) ? base64_decode((string) $sig['signature'], true) : false;
        if ($pk === false || $payload === false || $raw === false
            || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || strlen($raw) !== SODIUM_CRYPTO_SIGN_BYTES
            || !sodium_crypto_sign_verify_detached($raw, $payload, $pk)) {
            return false;
        }
        $claims = json_decode($payload, true);
        if (!is_array($claims)) {
            return false;
        }
        return (string) ($claims['ok'] ?? '') === 'false'
            && (string) ($claims['code'] ?? '') === (string) ($resp['code'] ?? '')
            && hash_equals((string) $key, (string) ($claims['key'] ?? ''))
            && hash_equals($this->client_site_hash(home_url('/')), (string) ($claims['site_hash'] ?? ''))
            && (int) ($claims['exp'] ?? 0) >= time();
    }

    /** Remember a definite refusal. The stored "OK" stays, as the record of the past. */
    private function record_lapse($code) {
        $kind = self::lapse_kind($code);
        if ($kind === '') {
            return;
        }
        $prev = get_option($this->opt_lapse, null);
        if (is_array($prev) && ($prev['kind'] ?? '') === $kind && ($prev['code'] ?? '') === $code) {
            return; // Keep the original date: the grace period must not restart daily.
        }
        $expires = 0;
        $info    = $this->stored_verdict();
        if (is_array($info) && !empty($info['license']['expires_at'])) {
            $expires = (int) strtotime((string) $info['license']['expires_at']);
        }
        $since = (is_array($prev) && ($prev['kind'] ?? '') === 'expired' && $kind === 'expired')
            ? (int) $prev['since'] : time();
        update_option($this->opt_lapse, [
            'kind'       => $kind,
            'code'       => (string) $code,
            'since'      => $since,
            'expires_at' => $expires,
        ], true);
        $this->forget_cached_verdict();
    }

    // ---- Daily check ---------------------------------------------------------

    public function ensure_schedule() {
        // Runs on every request. On a site with no key the option did not exist,
        // and a missing option costs a query each time (1.8.8).
        if ((string) $this->autoloaded_option($this->opt_key, '') === '') {
            return;
        }
        if (!wp_next_scheduled($this->cron_hook)) {
            // Spread sites over the day so they don't all call in at midnight.
            wp_schedule_event(time() + wp_rand(60, DAY_IN_SECONDS), 'daily', $this->cron_hook);
        }
    }

    public function unschedule() {
        wp_clear_scheduled_hook($this->cron_hook);
    }

    public function scheduled_check() {
        if ((string) get_option($this->opt_key, '') !== '') {
            $this->check_license();
        }
    }

    /**
     * Is the stored licence a free one? Free licences come with free builds,
     * from the public download page, and only fetch updates of the free build.
     * Read from the verdict, whose is_free the signature check has vouched for.
     */
    public function is_free_licence() {
        $info = $this->get_license();
        return $this->valid_verdict($info) && self::verdict_is_free($info);
    }

    /** Has a key been entered on this site (any key, free or Pro)? */
    public function has_key() {
        return (string) $this->autoloaded_option($this->opt_key, '') !== '';
    }

    /** Is this the Pro build (the one with paid features), as the plugin said? */
    public function is_pro_build() {
        return $this->pro_build;
    }

    /** Where the buyer downloads Pro and manages their sites. */
    public function account_url() {
        $url = (string) $this->opts['account_url'];
        return $url !== '' ? $url : $this->api_url . '/account/licenses';
    }

    /** A valid stored licence that is not a free one, whatever build this is. */
    private function is_licensed_paid() {
        $info = $this->get_license();
        return $this->valid_verdict($info) && !self::verdict_is_free($info);
    }

    /** @param mixed $info */
    private static function verdict_is_free($info) {
        return is_array($info) && !empty($info['license']['is_free']);
    }

    public function renew_url() {
        $url = (string) $this->opts['renew_url'];
        return $url !== '' ? $url : $this->api_url . '/account';
    }

    // ---- Plugins screen ------------------------------------------------------

    /**
     * The Plugins-row link for a Pro build: Manage, Renew or Activate license,
     * pointing at the license card. Replaces the plugin's upsell link, which on a
     * Pro build that only lacks a key read as "buy it again".
     *
     * @param array<string,string> $links
     * @return array<string,string>
     */
    public function plugin_action_links($links) {
        $links = (array) $links;
        $url   = esc_url((string) $this->opts['settings_url']);
        $key   = 'licensorpro_' . $this->slug . '_license';
        if ($this->is_licensed()) {
            $links[$key] = '<a href="' . $url . '">' . esc_html__('Manage license', 'entryvault') . '</a>';
        } else {
            $label = $this->has_key() && !$this->is_free_licence()
                ? __('Renew license', 'entryvault')
                : __('Activate license', 'entryvault');
            $links[$key] = '<a href="' . $url . '" style="color:#b45309;font-weight:600;">' . esc_html($label) . '</a>';
        }
        $upsell = (string) $this->opts['upsell_link'];
        if ($upsell !== '') {
            unset($links[$upsell]);
        }
        return $links;
    }

    // ---- Admin notice --------------------------------------------------------

    /**
     * "Pro is on", once, after a Pro key activates. Until 1.8.0 the only signs
     * were indirect: upgrade links vanishing, tabs that started working.
     */
    public function render_activated_notice() {
        if (!$this->pro_build_declared || !current_user_can('manage_options')) {
            return;
        }
        // An autoloaded option holding "show until" (1.8.8). A transient with an
        // expiry is never autoloaded, so checking it cost a query on every admin
        // screen. Licence first: an unlicensed site never reads the flag.
        if (!$this->is_licensed()) {
            return;
        }
        $flag  = 'licensorpro_' . $this->slug . '_activated';
        $until = (int) $this->autoloaded_option($flag, 0);
        if ($until === 0) {
            return;
        }
        update_option($flag, 0, true);
        if ($until < time()) {
            return;
        }
        $msg = sprintf(
            /* translators: %s: plugin name */
            __('<strong>%s Pro is on.</strong> Thank you! Every Pro tool is switched on for this site, and updates come to your dashboard.', 'entryvault'),
            esc_html($this->plugin_name)
        );
        echo '<div class="notice notice-success is-dismissible"><p>' . wp_kses($msg, ['strong' => []]) . '</p></div>';
    }

    /** Is the current admin screen one where license notices belong? */
    private function notice_screen_here() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $id     = $screen ? (string) $screen->id : '';
        return in_array($id, ['dashboard', 'plugins', 'update-core'], true)
            || ($this->slug !== '' && strpos($id, $this->slug) !== false)
            || ($this->menu_slug !== '' && strpos($id, $this->menu_slug) !== false);
    }

    /** Is this request the screen the license card is on? */
    private function on_settings_screen() {
        $url = (string) $this->opts['settings_url'];
        if ($url === '' || !isset($_GET['page'])) {
            return false;
        }
        $query = (string) wp_parse_url($url, PHP_URL_QUERY);
        parse_str($query, $args);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing only.
        return isset($args['page']) && (string) $args['page'] === sanitize_key(wp_unslash((string) $_GET['page']));
    }

    /**
     * "Pro is installed, but no Pro license is active." A Pro build uploaded over
     * the free one ends on WordPress's "Plugin updated" screen with nothing that
     * says where the key goes. Not shown on the license card's own screen, and
     * hidden in place the moment a key activates there.
     */
    public function render_unlicensed_notice() {
        if (!$this->pro_build_declared || !current_user_can('manage_options')) {
            return;
        }
        $st = $this->status();
        if ($st['state'] !== 'unlicensed' || $this->on_settings_screen()) {
            return;
        }
        $here = $this->notice_screen_here();
        if (!(bool) apply_filters('licensorpro_show_unlicensed_notice', $here, $this->slug)) {
            return;
        }
        $url  = (string) $this->opts['settings_url'];
        $msg  = sprintf(
            /* translators: %s: plugin name */
            __('<strong>%s Pro is installed, but no Pro license is active on this site.</strong> Enter your license key to switch on the Pro tools.', 'entryvault'),
            esc_html($this->plugin_name)
        );
        echo '<div class="notice notice-warning licensorpro-unlicensed-notice" data-licensorpro="' . esc_attr($this->slug) . '"><p>'
            . wp_kses($msg, ['strong' => []]);
        if ($url !== '') {
            echo ' <a href="' . esc_url($url) . '">' . esc_html__('Enter license key', 'entryvault') . '</a>';
        }
        echo ' &middot; <a href="' . esc_url($this->account_url()) . '" target="_blank" rel="noopener">'
            . esc_html__('Find your key in your account', 'entryvault') . '</a></p></div>';
    }

    /**
     * The expiry notice. Shown to admins on the dashboard, the Plugins and
     * Updates screens and the plugin's own screens, not on every admin page.
     */
    public function render_licence_notice() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $st = $this->status();
        if (!in_array($st['state'], ['grace', 'locked', 'revoked'], true)) {
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $id     = $screen ? (string) $screen->id : '';
        $here   = $this->notice_screen_here();
        if (!(bool) apply_filters('licensorpro_show_licence_notice', $here, $this->slug, $id)) {
            return;
        }

        $name  = $this->plugin_name;
        $fmt   = get_option('date_format') ?: 'j F Y';
        $renew = '<a href="' . esc_url($this->renew_url()) . '" target="_blank" rel="noopener">'
            . esc_html__('Renew your license', 'entryvault') . '</a>';

        if ($st['state'] === 'grace') {
            $class = 'notice-warning';
            $msg   = sprintf(
                /* translators: 1: plugin name, 2: expiry date, 3: lock date, 4: days left */
                __('<strong>Your %1$s Pro license expired on %2$s.</strong> Pro keeps working as normal until %3$s (%4$d days left). Updates, including security fixes, and email support have stopped. After %3$s, everything you already set up keeps working and your visitors won\'t notice a thing, but the Pro tools in your dashboard will lock.', 'entryvault'),
                esc_html($name),
                esc_html(date_i18n($fmt, $st['expired_at'])),
                esc_html(date_i18n($fmt, $st['grace_ends'])),
                (int) $st['days_left']
            );
        } elseif ($st['state'] === 'locked') {
            $class = 'notice-error';
            $msg   = sprintf(
                /* translators: 1: plugin name, 2: expiry date */
                __('<strong>%1$s Pro tools are locked because your license expired on %2$s.</strong> Your site, and everything visitors see, still works. Renew to unlock the Pro tools and get updates, including security fixes, again.', 'entryvault'),
                esc_html($name),
                esc_html(date_i18n($fmt, $st['expired_at']))
            );
        } elseif ($st['code'] === 'site_not_activated') {
            $class = 'notice-error';
            $msg   = sprintf(
                /* translators: %s: plugin name */
                __('<strong>This site is no longer activated on your %s Pro license.</strong> The Pro tools in your dashboard are locked until you activate it again. Everything visitors see keeps working.', 'entryvault'),
                esc_html($name)
            );
        } elseif (in_array($st['code'], ['license_cancelled', 'license_refunded', ''], true)) {
            $class = 'notice-error';
            $msg   = sprintf(
                /* translators: %s: plugin name */
                __('<strong>Your %s Pro license is no longer active.</strong> It was refunded or cancelled, so the Pro tools in your dashboard are locked and updates have stopped. Everything visitors see keeps working.', 'entryvault'),
                esc_html($name)
            );
        } else {
            // A wrong-product key, an unknown key or a revoked one is not "refunded
            // or cancelled" (1.8.5): say what the server said.
            $class = 'notice-error';
            $msg   = '<strong>' . esc_html(sprintf(
                /* translators: %s: plugin name */
                __('Your %s Pro license is no longer active on this site.', 'entryvault'),
                $name
            )) . '</strong> ' . esc_html($this->message_for($st['code']));
        }
        // Tagged so the license card can take it away once a check says the
        // license is fine again (1.8.5), instead of after the next page load.
        echo '<div class="notice ' . esc_attr($class) . ' licensorpro-licence-notice" data-licensorpro="' . esc_attr($this->slug) . '"><p>' . wp_kses($msg, ['strong' => []]) . ' ' . wp_kses($renew, ['a' => ['href' => [], 'target' => [], 'rel' => []]]) . '</p></div>';
    }

    /**
     * Key-sorted JSON, recursively, so two equal maps always produce identical
     * bytes regardless of the order the server happened to serialise them in.
     */
    private static function canonical_json($value) {
        if (is_array($value)) {
            $isList = array_keys($value) === range(0, count($value) - 1);
            if (!$isList) {
                ksort($value);
            }
            foreach ($value as $k => $v) {
                $value[$k] = self::canonical_json_value($v);
            }
        }
        return json_encode($value);
    }

    private static function canonical_json_value($v) {
        if (!is_array($v)) {
            return $v;
        }
        $isList = array_keys($v) === range(0, count($v) - 1);
        if (!$isList) {
            ksort($v);
        }
        foreach ($v as $k => $vv) {
            $v[$k] = self::canonical_json_value($vv);
        }
        return $v;
    }

    /**
     * What this licence grants, as defined on the plan by the vendor.
     *
     * This is the point of SDK 1.5.0. Before it, the server sent a plan *slug*
     * and every plugin kept its own copy of the tier table:
     *
     *     if ($lp->plan() === 'pro') { $seats = 5; }
     *
     * which means a pricing change is a plugin release, and a plan the plugin
     * has never heard of grants nothing at all. Ask instead:
     *
     *     $seats = $lp->limit('seats');          // 0 means unlimited
     *     if ($lp->can('white_label')) { ... }
     *
     * Empty when unlicensed, or when the vendor has defined none — never
     * invented defaults, because granting what nobody granted is worse than
     * granting nothing.
     *
     * @return array
     */
    public function entitlements() {
        if (!$this->is_licensed()) {
            return array();
        }
        $info = $this->get_license();
        $ent = isset($info['license']['entitlements']) ? $info['license']['entitlements'] : null;
        return is_array($ent) ? $ent : array();
    }

    /** Boolean entitlement, e.g. $lp->can('white_label'). */
    public function can($feature) {
        $ent = $this->entitlements();
        return !empty($ent[$feature]);
    }

    /**
     * Numeric entitlement, e.g. $lp->limit('seats').
     *
     * By convention 0 means UNLIMITED, not zero — read the other way round the
     * most expensive tier, the one that lifts every cap, would be the most
     * restricted. $default is returned only when the key is absent entirely.
     */
    public function limit($feature, $default = 0) {
        $ent = $this->entitlements();
        return array_key_exists($feature, $ent) ? (int) $ent[$feature] : (int) $default;
    }

    /** Is $value among a list entitlement, e.g. $lp->allows('channels', 'beta'). */
    public function allows($feature, $value) {
        $ent = $this->entitlements();
        return isset($ent[$feature]) && is_array($ent[$feature]) && in_array($value, $ent[$feature], true);
    }

    public function get_license() {
        $cached = $this->autoloaded_option($this->opt_vcache, '');
        if (is_array($cached) && (int) ($cached['until'] ?? 0) > time() && is_array($cached['verdict'] ?? null)) {
            return $cached['verdict'];
        }
        return $this->autoloaded_option($this->opt_license, '') ?: null;
    }

    /** Keep a verdict for $ttl seconds (what the 12-hour transient did before 1.8.7). */
    private function cache_verdict($verdict, $ttl) {
        update_option($this->opt_vcache, ['until' => time() + (int) $ttl, 'verdict' => $verdict], true);
    }

    /** Drop the cached verdict, and the pre-1.8.7 transient if one is left. */
    private function forget_cached_verdict() {
        update_option($this->opt_vcache, '', true);
        delete_transient($this->tr_validate);
    }

    /**
     * An option every page reads (licence state), read so that it costs no query.
     *
     * WordPress loads all autoloaded options in one query per request; any other
     * option, or one that does not exist, costs a query of its own each time. Until
     * 1.8.7 these were stored with autoload off or left missing, so every page of a
     * site with a JnK Pro plugin made 3-4 extra queries. An option found outside the
     * autoloaded set is fixed once here: switched to autoload, or stored with the
     * $missing value (which every reader treats the same as "not there").
     *
     * @param mixed $missing
     * @return mixed
     */
    private function autoloaded_option($name, $missing) {
        $value = get_option($name, null);
        if (!function_exists('wp_load_alloptions') || array_key_exists($name, (array) wp_load_alloptions())) {
            return $value === null ? $missing : $value;
        }
        if ($value === null) {
            update_option($name, $missing, true);
            return $missing;
        }
        if (function_exists('wp_set_option_autoload')) {
            // WordPress 6.4+. Called by name: Plugin Check 2.x flags a direct
            // call as above a plugin's "Requires at least" even when guarded.
            call_user_func('wp_set_option_autoload', $name, true);
        } else {
            delete_option($name);
            add_option($name, $value, '', 'yes');
        }
        return $value;
    }

    public function activate($key) {
        $key = trim((string) $key);
        if ($key === '') {
            return ['ok' => false, 'message' => __('Please enter a license key.', 'entryvault')];
        }
        $resp = $this->post('/api/v1/license/activate', [
            'license_key'    => $key,
            'site_url'       => home_url('/'),
            // One key unlocks one product (1.8.4): the server refuses a key
            // bought for a different plugin.
            'product_slug'   => $this->slug,
            'plugin_version' => $this->version,
            'wp_version'     => get_bloginfo('version'),
            'php_version'    => PHP_VERSION,
        ]);
        if (!empty($resp['ok'])) {
            if (!$this->signature_acceptable($resp)) {
                return ['ok' => false, 'code' => 'signature_invalid',
                        'message' => __('License response failed signature verification.', 'entryvault')];
            }
            $resp['_checked_at'] = time();
            update_option($this->opt_key, $key, true);
            update_option($this->opt_license, $resp);
            $this->cache_verdict($resp, 12 * HOUR_IN_SECONDS);
            delete_option($this->opt_lapse);
            if (!self::verdict_is_free($resp)) {
                update_option($this->opt_ever, time(), true);
                // Shown once, on the page the card reloads to. See render_activated_notice().
                update_option('licensorpro_' . $this->slug . '_activated', time() + 10 * MINUTE_IN_SECONDS, true);
            }
            $this->ensure_schedule();
            $this->refresh_remote(true);
        }
        return $resp;
    }

    public function deactivate() {
        $key = (string) get_option($this->opt_key, '');
        if ($key === '') {
            return ['ok' => true, 'deactivated' => true];
        }
        $resp = $this->post('/api/v1/license/deactivate', [
            'license_key' => $key,
            'site_url'    => home_url('/'),
        ]);
        // Always clear local state on deactivate. The "ever licensed" marker stays:
        // what visitors see must not change because a key moved to another site.
        delete_option($this->opt_key);
        delete_option($this->opt_license);
        delete_option($this->opt_remote);
        delete_option($this->opt_lapse);
        $this->forget_cached_verdict();
        delete_transient($this->tr_update);
        $this->unschedule();
        return $resp;
    }

    public function check_license() {
        $key = (string) get_option($this->opt_key, '');
        if ($key === '') {
            return ['ok' => false, 'code' => 'no_key', 'message' => __('No license key set.', 'entryvault')];
        }
        $resp = $this->post('/api/v1/license/validate', [
            'license_key' => $key,
            'site_url'    => home_url('/'),
            'product_slug' => $this->slug,
            // Sent on every validate, not only at activation. Without these the
            // server's record of what a site runs freezes at install time, and
            // the operator's Site Activations table answers "which version is
            // this customer on?" with a figure that can be a year stale while
            // looking like a fresh fact.
            'plugin_version' => $this->version,
            'wp_version'     => get_bloginfo('version'),
            'php_version'    => PHP_VERSION,
        ]);
        if (!empty($resp['ok'])) {
            if (!$this->signature_acceptable($resp)) {
                return ['ok' => false, 'code' => 'signature_invalid',
                        'message' => __('License response failed signature verification.', 'entryvault')];
            }
            $resp['_checked_at'] = time();
            unset($resp['_offline']);
            update_option($this->opt_license, $resp);
            $this->cache_verdict($resp, 12 * HOUR_IN_SECONDS);
            // Renewed, or re-activated after a refund: whatever lapsed is over.
            // A licence still past its expiry date stays in its grace period;
            // status() reads expires_at from the verdict just stored.
            $lapse = get_option($this->opt_lapse, null);
            $still_expired = !empty($resp['license']['expires_at'])
                && strtotime((string) $resp['license']['expires_at']) <= time();
            if (is_array($lapse) && !($still_expired && ($lapse['kind'] ?? '') === 'expired')) {
                delete_option($this->opt_lapse);
            }
            if (!self::verdict_is_free($resp)) {
                update_option($this->opt_ever, time(), true);
            }
            return $resp;
        }
        // A definite, signed refusal: remember it. Before 1.7.0 this was dropped
        // and the old "OK" kept Pro on forever.
        $code = isset($resp['code']) ? (string) $resp['code'] : '';
        if (self::lapse_kind($code) !== '' && $this->denial_acceptable($resp, $key)) {
            $this->record_lapse($code);
            return $resp;
        }
        // Offline-grace fallback: if the API was unreachable and we have a recent cached "ok",
        // keep the plugin behaving as licensed for `offline_grace_days`.
        $is_network = ($code === 'http_error' || $code === 'bad_response');
        if ($is_network) {
            $cached = get_option($this->opt_license, null);
            if (is_array($cached) && !empty($cached['ok']) && !empty($cached['_checked_at'])) {
                $age = time() - (int) $cached['_checked_at'];
                if ($age <= $this->grace_days * DAY_IN_SECONDS) {
                    $cached['_offline']     = true;
                    $cached['_offline_age'] = $age;
                    $this->cache_verdict($cached, HOUR_IN_SECONDS);
                    return $cached;
                }
            }
        }
        return $resp;
    }

    /**
     * "Check again" on Dashboard > Updates (update-core.php?force-check=1).
     *
     * WordPress refreshes its own list there, but the list asks inject_update(),
     * which answered from this class's 12-hour cache: a release made after the
     * last check stayed invisible until the cache ran out, however often the
     * owner clicked (seen 23 Oct 2026 after several releases in one day). Drop
     * that cache first, at priority 1, ahead of core's wp_update_plugins() at 10.
     */
    public function forget_update_on_force_check() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only refresh, as in core.
        if (empty($_GET['force-check']) || !current_user_can('update_plugins')) {
            return;
        }
        delete_transient($this->tr_update);
        // Core skips its refresh when the last one is under a minute old, which
        // would leave the list as it was. The owner asked for a check: make it one.
        delete_site_transient('update_plugins');
    }

    /**
     * Swap the package URL for a fresh one just before WordPress downloads it.
     *
     * Our download links are signed with a short expiry, but WordPress keeps the
     * URL from the last update check for up to 12 hours, so "Update now" clicked
     * later failed with "Download link expired" (23 Oct 2026; the server now also
     * allows a day of grace). Only our own links for this plugin are touched.
     *
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function fresh_package($options) {
        if (!is_array($options) || empty($options['package']) || !is_string($options['package'])) {
            return $options;
        }
        $plugin = isset($options['hook_extra']['plugin']) ? (string) $options['hook_extra']['plugin'] : '';
        if ($plugin === '' || $plugin !== $this->plugin_basename
            || strpos($options['package'], '/api/v1/update/download') === false) {
            return $options;
        }
        // The last gate before files are replaced. A Pro build without a proven
        // paid licence installs nothing, whatever an older cached response says:
        // an empty package makes the upgrader stop with "package not available".
        if ($this->pro_update_refused()) {
            $options['package'] = '';
            return $options;
        }
        $remote = $this->refresh_remote(true);
        if (is_array($remote) && !empty($remote['blocked'])) {
            $options['package'] = '';
            return $options;
        }
        if (is_array($remote) && !empty($remote['download_url'])) {
            $options['package'] = (string) $remote['download_url'];
        }
        return $options;
    }

    /**
     * True when this is the Pro build and the site cannot prove a paid licence
     * (free key, no key, or a missing or unreadable verdict). Such a site must
     * not take an update: the server would send the free build and pro/ would
     * be deleted. Keys off pro_build_declared, so a free build, and an older
     * plugin that loaded this copy without declaring a build, are unaffected.
     */
    private function pro_update_refused() {
        return $this->pro_build_declared && !$this->is_licensed_paid();
    }

    public function clear_cache() {
        $this->forget_cached_verdict();
        delete_transient($this->tr_update);
        delete_option($this->opt_remote);
    }

    /**
     * Cross-site linking: fetch the sibling sites activated under this license
     * plus the shared per-license peer key. Refreshes the (1h) activation token
     * first, since this is called from an infrequent background sync.
     *
     * @return array{sites: string[], peer_key: string}|null null if unlicensed
     *         or the request fails.
     */
    /**
     * Reasons offered on deactivation. Keys must match the server's
     * PluginFeedbackService::REASONS; an unknown key is filed as 'other' there
     * rather than dropped, so an older plugin can still report.
     *
     * @return array<string,string>
     */
    public function feedback_reasons() {
        return [
            'temporary'      => __('Only deactivating temporarily', 'entryvault'),
            'confusing'      => __('I could not work out how to use it', 'entryvault'),
            'missing'        => __('It is missing a feature I need', 'entryvault'),
            'not_working'    => __('It did not work', 'entryvault'),
            'broke_site'     => __('It broke something on my site', 'entryvault'),
            'found_better'   => __('I found a better plugin', 'entryvault'),
            'no_longer_need' => __('I no longer need it', 'entryvault'),
            'other'          => __('Something else', 'entryvault'),
        ];
    }

    /**
     * One question when somebody deactivates this plugin, asked on the plugins
     * screen itself.
     *
     * Deactivation is the only moment a departing user is still in front of us,
     * and until now it told us nothing at all: an uninstall looked exactly like
     * a quiet site. Everything here is optional — "Skip" deactivates
     * immediately — and the dialog says plainly what it sends.
     */
    public function deactivation_prompt() {
        if (!current_user_can('activate_plugins') || $this->plugin_basename === '' || !$this->asks_feedback()) {
            return;
        }

        $modal_id = 'licensorpro-feedback-' . $this->slug;
        $reasons  = $this->feedback_reasons();
        ?>
        <div id="<?php echo esc_attr($modal_id); ?>" class="licensorpro-fb-overlay" style="display:none"
             role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr($modal_id); ?>-title">
            <div class="licensorpro-fb-box">
                <h2 id="<?php echo esc_attr($modal_id); ?>-title" style="margin-top:0">
                    <?php
                    /* translators: %s: plugin name. */
                    echo esc_html(sprintf(__('Before you turn %s off', 'entryvault'), $this->plugin_name));
                    ?>
                </h2>
                <p class="description">
                    <?php esc_html_e('If you have a moment, what went wrong? It is the only way we hear about it.', 'entryvault'); ?>
                </p>
                <div class="licensorpro-fb-reasons">
                    <?php foreach ($reasons as $key => $label) : ?>
                        <label style="display:block;margin:6px 0">
                            <input type="radio" name="<?php echo esc_attr($modal_id); ?>-reason" value="<?php echo esc_attr($key); ?>">
                            <?php echo esc_html($label); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <textarea class="licensorpro-fb-message" rows="3" style="width:100%;margin-top:8px"
                          placeholder="<?php esc_attr_e('Anything else? (optional)', 'entryvault'); ?>"></textarea>
                <p class="description" style="margin-top:6px">
                    <?php esc_html_e('Sends your answer, the plugin version, your site address and, if you entered one, your license key. Nothing from your site content is sent.', 'entryvault'); ?>
                </p>
                <div style="margin-top:14px;display:flex;gap:8px;align-items:center">
                    <button type="button" class="button button-primary licensorpro-fb-send">
                        <?php esc_html_e('Send and deactivate', 'entryvault'); ?>
                    </button>
                    <button type="button" class="button licensorpro-fb-skip">
                        <?php esc_html_e('Skip and deactivate', 'entryvault'); ?>
                    </button>
                    <button type="button" class="button-link licensorpro-fb-cancel" style="margin-left:auto">
                        <?php esc_html_e('Cancel', 'entryvault'); ?>
                    </button>
                </div>
            </div>
        </div>
        <style>
            .licensorpro-fb-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100100;
                display:flex;align-items:center;justify-content:center;padding:20px}
            .licensorpro-fb-box{background:#fff;border-radius:6px;padding:22px 24px;max-width:460px;width:100%;
                box-shadow:0 6px 30px rgba(0,0,0,.3)}
        </style>
        <script>
        (function () {
            var slug     = <?php echo wp_json_encode($this->slug); ?>;
            var basename = <?php echo wp_json_encode($this->plugin_basename); ?>;
            var overlay  = document.getElementById(<?php echo wp_json_encode($modal_id); ?>);
            if (!overlay) { return; }
            var target = null;
            var opener = null;

            // The deactivate link is the only thing we intercept, and only for
            // this plugin's own row. Anything else on the screen behaves normally.
            document.addEventListener('click', function (e) {
                var link = e.target.closest ? e.target.closest('a') : null;
                if (!link || !link.href) { return; }
                if (link.href.indexOf('action=deactivate') === -1) { return; }
                if (link.href.indexOf(encodeURIComponent(basename)) === -1) { return; }
                e.preventDefault();
                target = link.href;
                opener = link;
                overlay.style.display = 'flex';
                var first = overlay.querySelector('input[type=radio]');
                if (first) { first.focus(); }
            });

            function close() {
                overlay.style.display = 'none';
                target = null;
                if (opener) { opener.focus(); }
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && overlay.style.display !== 'none') { close(); }
            });

            function go() { if (target) { window.location.href = target; } }

            overlay.querySelector('.licensorpro-fb-cancel').addEventListener('click', close);
            overlay.querySelector('.licensorpro-fb-skip').addEventListener('click', go);

            overlay.querySelector('.licensorpro-fb-send').addEventListener('click', function () {
                var btn = this;
                var picked = overlay.querySelector('input[type=radio]:checked');
                var body = new URLSearchParams();
                body.append('action', 'licensorpro_' + slug + '_feedback');
                body.append('_ajax_nonce', <?php echo wp_json_encode(wp_create_nonce('licensorpro_feedback_' . $this->slug)); ?>);
                body.append('reason', picked ? picked.value : 'other');
                body.append('message', overlay.querySelector('.licensorpro-fb-message').value || '');
                btn.disabled = true;

                // Deactivation goes ahead whatever the network does. Trapping
                // someone on this screen because our server is down would be a
                // far worse bug than losing one answer.
                fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                }).then(go).catch(go);
                setTimeout(go, 4000);
            });
        })();
        </script>
        <?php
    }

    /**
     * Ask on deactivation? Not when the plugin says no, nor when the store
     * switched it off: its last update check answered `feedback: false` (1.8.14).
     */
    private function asks_feedback() {
        if (empty($this->opts['deactivation_feedback'])) {
            return false;
        }
        $remote = get_option($this->opt_remote, null);
        return !(is_array($remote) && array_key_exists('feedback', $remote) && $remote['feedback'] === false);
    }

    /**
     * "Write a review" under this plugin on the Plugins screen (1.8.14), where
     * the store's last update check named a public review page. Shown to
     * everybody alike: asking only the happy ones is not allowed on the hub.
     *
     * @param array<int|string,string> $links
     * @param string $file
     * @return array<int|string,string>
     */
    public function review_row_link($links, $file) {
        if ($file !== $this->plugin_basename || empty($this->opts['review_link'])) {
            return $links;
        }
        $remote = get_option($this->opt_remote, null);
        $url    = is_array($remote) && isset($remote['review_url']) ? (string) $remote['review_url'] : '';
        if ($url === '' || strpos($url, 'https://') !== 0) {
            return $links;
        }
        $links = (array) $links;
        $links[] = '<a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html__('Write a review', 'entryvault') . '</a>';
        return $links;
    }

    /**
     * Relays one answer to LicensorPro. Server to server on purpose: the browser
     * never talks to our API directly, so there is no CORS to open up and the
     * licence key never leaves the site in a page the user can read.
     */
    public function ajax_feedback() {
        check_ajax_referer('licensorpro_feedback_' . $this->slug);
        if (!current_user_can('activate_plugins')) {
            wp_send_json_success(['sent' => false]);
        }

        $reason  = isset($_POST['reason']) ? sanitize_key(wp_unslash($_POST['reason'])) : 'other';
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

        $res = $this->post('/api/v1/feedback/deactivation', [
            'product_slug' => $this->slug,
            'version'      => $this->version,
            'reason'       => $reason,
            'message'      => $message,
            'site_url'     => home_url(),
            'license_key'  => (string) get_option($this->opt_key, ''),
        ]);

        // Always a success to the browser: the only thing waiting on this reply
        // is a redirect to the deactivation the user already asked for.
        wp_send_json_success(['sent' => !empty($res['ok'])]);
    }

    public function fetch_siblings() {
        $key = (string) get_option($this->opt_key, '');
        if ($key === '') {
            return null;
        }
        $checked = $this->check_license();
        $token   = is_array($checked) ? (string) ($checked['token'] ?? '') : '';
        if ($token === '') {
            return null;
        }
        $resp = $this->post('/api/v1/license/siblings', [
            'license_key' => $key,
            'site_url'    => home_url('/'),
            'token'       => $token,
        ]);
        if (empty($resp['ok'])) {
            return null;
        }
        return [
            'sites'    => array_values((array) ($resp['sites'] ?? [])),
            'peer_key' => (string) ($resp['peer_key'] ?? ''),
        ];
    }

    // ---- HTTP --------------------------------------------------------------

    // Every call is a POST (1.8.13): the license key goes in the body, because
    // servers and proxies write the URL, query string included, to their logs.
    private function post($path, array $body) {
        if ($this->api_url === '') {
            return ['ok' => false, 'message' => __('API URL not configured.', 'entryvault')];
        }
        $resp = wp_remote_post($this->api_url . $path, [
            'timeout'   => 15,
            'sslverify' => true,
            'headers'   => [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ],
            'body'      => wp_json_encode($body),
        ]);
        return $this->parse_response($resp);
    }

    private function parse_response($resp) {
        if (is_wp_error($resp)) {
            return ['ok' => false, 'code' => 'http_error', 'message' => $resp->get_error_message()];
        }
        $body = wp_remote_retrieve_body($resp);
        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            return ['ok' => false, 'code' => 'bad_response',
                    'message' => __('Unexpected response from license server.', 'entryvault')];
        }
        // The API's rate limiter answers {"error": "rate_limit_exceeded"} with no
        // `code`, so the card had nothing to map and showed "Too Many Requests"
        // in English (1.8.5).
        if (empty($data['ok']) && !isset($data['code']) && isset($data['error']) && is_string($data['error'])) {
            $data['code'] = $data['error'];
        }
        return $data;
    }

    // ---- Update integration -----------------------------------------------

    /**
     * Resolve a WordPress-shaped `icons` array for the update screen.
     *
     * Priority:
     *   1. Server-provided: an `icons` array on the cached remote payload
     *      (lets LicensorPro centrally serve icons). Falls back to a single
     *      `icon_url` if present (legacy field).
     *   2. Bundled assets next to the plugin: assets/icon.svg,
     *      assets/icon-256x256.png, assets/icon-128x128.png.
     *
     * Returns an empty array when nothing is found.
     *
     * @param array|null $remote The refresh_remote() payload, if already fetched.
     * @return array
     */
    private function plugin_icons($remote = null) {
        // 1. Server-provided icons.
        if (is_array($remote)) {
            if (!empty($remote['icons']) && is_array($remote['icons'])) {
                return array_map('strval', $remote['icons']);
            }
            if (!empty($remote['icon_url'])) {
                return ['default' => (string) $remote['icon_url']];
            }
        }

        // 2. Bundled assets next to the plugin file.
        if ($this->plugin_file === '') {
            return [];
        }
        $icons = [];
        if ($this->asset_exists('assets/icon.svg')) {
            $icons['svg'] = plugins_url('assets/icon.svg', $this->plugin_file);
        }
        if ($this->asset_exists('assets/icon-256x256.png')) {
            $icons['2x'] = plugins_url('assets/icon-256x256.png', $this->plugin_file);
        }
        if ($this->asset_exists('assets/icon-128x128.png')) {
            $url = plugins_url('assets/icon-128x128.png', $this->plugin_file);
            $icons['1x'] = $url;
            if (!isset($icons['default'])) {
                $icons['default'] = $url;
            }
        }
        return $icons;
    }

    /**
     * Resolve a WordPress-shaped `banners` array for the plugin info screen.
     *
     * Priority mirrors plugin_icons(): server-provided `banners`, else bundled
     * assets/banner-1544x500.png ('high') and assets/banner-772x250.png ('low').
     *
     * @param array|null $remote
     * @return array
     */
    private function plugin_banners($remote = null) {
        if (is_array($remote) && !empty($remote['banners']) && is_array($remote['banners'])) {
            return array_map('strval', $remote['banners']);
        }
        if ($this->plugin_file === '') {
            return [];
        }
        $banners = [];
        if ($this->asset_exists('assets/banner-1544x500.png')) {
            $banners['high'] = plugins_url('assets/banner-1544x500.png', $this->plugin_file);
        }
        if ($this->asset_exists('assets/banner-772x250.png')) {
            $banners['low'] = plugins_url('assets/banner-772x250.png', $this->plugin_file);
        }
        return $banners;
    }

    /**
     * True when a path relative to the plugin's own directory exists on disk.
     *
     * @param string $rel e.g. 'assets/icon-128x128.png'
     * @return bool
     */
    private function asset_exists($rel) {
        if ($this->plugin_file === '') {
            return false;
        }
        return is_readable(plugin_dir_path($this->plugin_file) . $rel);
    }

    private function refresh_remote($force = false) {
        if (!$force) {
            $cached = get_transient($this->tr_update);
            if (is_array($cached)) {
                return $cached;
            }
        }
        $key = (string) get_option($this->opt_key, '');
        if ($key === '') {
            return null;
        }
        $args = [
            'license_key'     => $key,
            'site_url'        => home_url('/'),
            'product_slug'    => $this->slug,
            'current_version' => $this->installed_version(),
            'channel'         => $this->channel,
        ];
        // Says which build is installed, so the server can refuse to "update" a
        // Pro build to the free one when the key is free (1.8.9).
        if ($this->pro_build_declared) {
            $args['build'] = 'pro';
        }
        $resp = $this->post('/api/v1/update/check', $args);
        if (!empty($resp['ok'])) {
            set_transient($this->tr_update, $resp, 12 * HOUR_IN_SECONDS);
            update_option($this->opt_remote, $resp);
            return $resp;
        }
        return null;
    }

    public function inject_update($transient) {
        if (empty($transient) || !is_object($transient)) {
            return $transient;
        }

        // This (Pro) build can share its slug with a free listing on wordpress.org.
        // Without this guard, w.org would offer the *free* build as an "update" over
        // Pro and silently downgrade it (stripping pro/). The Pro build also carries
        // an `Update URI:` header so WP 5.8+ excludes it from the w.org check; this
        // is the belt-and-suspenders for older cores and for the moment between the
        // w.org response and this filter. We own updates for this basename: drop any
        // w.org-provided entry and serve only our own (or none).
        if (isset($transient->response) && is_array($transient->response)
            && isset($transient->response[$this->plugin_basename])) {
            unset($transient->response[$this->plugin_basename]);
        }

        $remote     = $this->refresh_remote(false);
        $installed  = $this->installed_version();
        $has_update = $remote && !empty($remote['version']) && !empty($remote['has_update'])
            && version_compare((string) $remote['version'], $installed, '>')
            // The server answers a free licence with the free build. Installed over
            // a Pro build that would delete pro/ without a word (1.8.0). Until 1.8.9
            // this asked "is the licence free?", which a missing or unreadable
            // verdict answers "no", so the update went through anyway (TF Pro
            // 2.25.2 -> free 2.26.0, 7 Nov 2026). A Pro build now updates only on
            // a verdict that proves a paid licence.
            && !$this->pro_update_refused();

        $icons   = $this->plugin_icons($remote);
        $banners = $this->plugin_banners($remote);

        if (!$has_update) {
            // Mark as up-to-date so core shows no update for our slug.
            if (!isset($transient->no_update) || !is_array($transient->no_update)) {
                $transient->no_update = [];
            }
            $transient->no_update[$this->plugin_basename] = (object) [
                'id'          => $this->plugin_basename,
                'slug'        => $this->slug,
                'plugin'      => $this->plugin_basename,
                'new_version' => $installed,
                'url'         => '',
                'package'     => '',
                'icons'       => $icons,
                'banners'     => $banners,
            ];
            return $transient;
        }

        $obj = (object) [
            'id'            => $this->plugin_basename,
            'slug'          => $this->slug,
            'plugin'        => $this->plugin_basename,
            'new_version'   => (string) $remote['version'],
            'url'           => isset($remote['product']['homepage']) ? (string) $remote['product']['homepage'] : '',
            'package'       => isset($remote['download_url']) ? (string) $remote['download_url'] : '',
            'tested'        => isset($remote['tested_wp']) ? (string) $remote['tested_wp'] : '',
            'requires'      => isset($remote['requires_wp']) ? (string) $remote['requires_wp'] : '',
            'requires_php'  => isset($remote['requires_php']) ? (string) $remote['requires_php'] : '',
            'icons'         => $icons,
            'banners'       => $banners,
        ];
        if (!isset($transient->response) || !is_array($transient->response)) {
            $transient->response = [];
        }
        $transient->response[$this->plugin_basename] = $obj;
        return $transient;
    }

    /**
     * The version of the plugin files on disk, not the one this request loaded.
     *
     * "Update now" runs in a request that loaded the OLD code. After the new files
     * are in place, WordPress rebuilds its update list in that same request; comparing
     * against $this->version (the old version) offered the release just installed as
     * an update again, and it stayed listed until the next check, up to 12 hours later.
     */
    private function installed_version() {
        if ($this->plugin_file !== '' && function_exists('get_file_data') && is_readable($this->plugin_file)) {
            $data = get_file_data($this->plugin_file, ['Version' => 'Version']);
            if (!empty($data['Version'])) {
                return (string) $data['Version'];
            }
        }
        return $this->version;
    }

    /**
     * Drop our entry from the update list when it is not newer than what is installed.
     *
     * Heals lists written by an older copy of this client during an update (see
     * installed_version()), which this release cannot change: that code ran before
     * these files existed.
     */
    public function drop_stale_update($transient) {
        if (!is_object($transient)) {
            return $transient;
        }
        // Core's last update check may predate this plugin's activation, and the
        // Plugins screen only offers "View details" for an entry it knows. Until
        // the next check (up to 12 hours), say it is up to date.
        if (empty($transient->response[$this->plugin_basename]) && empty($transient->no_update[$this->plugin_basename])) {
            if (!isset($transient->no_update) || !is_array($transient->no_update)) {
                $transient->no_update = [];
            }
            $transient->no_update[$this->plugin_basename] = (object) [
                'id'          => $this->plugin_basename,
                'slug'        => $this->slug,
                'plugin'      => $this->plugin_basename,
                'new_version' => $this->installed_version(),
                'url'         => '',
                'package'     => '',
            ];
            return $transient;
        }
        if (empty($transient->response[$this->plugin_basename])) {
            return $transient;
        }
        $entry = $transient->response[$this->plugin_basename];
        $new   = is_object($entry) && isset($entry->new_version) ? (string) $entry->new_version : '';
        if ($new !== '' && version_compare($new, $this->installed_version(), '<=')) {
            unset($transient->response[$this->plugin_basename]);
        }
        return $transient;
    }

    public function plugins_api($result, $action, $args) {
        if ($action !== 'plugin_information') {
            return $result;
        }
        if (empty($args->slug) || $args->slug !== $this->slug) {
            return $result;
        }
        $key  = (string) get_option($this->opt_key, '');
        $resp = $this->post('/api/v1/update/info', [
            'product_slug' => $this->slug,
            'license_key'  => $key,
            'site_url'     => home_url('/'),
        ]);
        if (empty($resp['ok']) || empty($resp['info'])) {
            return $result;
        }
        $info = $resp['info'];
        $out = (object) [
            'name'          => $info['name'] ?? $this->plugin_name,
            'slug'          => $info['slug'] ?? $this->slug,
            'version'       => $info['version'] ?? '',
            'requires'      => $info['requires'] ?? '',
            'tested'        => $info['tested'] ?? '',
            'requires_php'  => $info['requires_php'] ?? '',
            'homepage'      => $info['homepage'] ?? '',
            'download_link' => $info['download_link'] ?? '',
            // Every section the server sends, screenshots included: WordPress shows
            // one tab per section and runs each through wp_kses itself.
            'sections'      => isset($info['sections']) && is_array($info['sections']) ? $info['sections'] : [],
            // Banner on top of the popup and the icon, by URL from the server
            // (1.8.2); the copies bundled in assets/ are the fallback.
            'banners'       => $this->plugin_banners($info),
            'icons'         => $this->plugin_icons($info),
        ];
        return $out;
    }

    public function clear_cache_after_upgrade($upgrader, $hook_extra) {
        if (empty($hook_extra['type']) || $hook_extra['type'] !== 'plugin') {
            return;
        }
        $this->clear_cache();
        $this->release_seat_if_downgraded();
    }

    /**
     * Pro replaced by a free build (1.8.6). Uploading the free zip over Pro runs
     * in a request where this Pro code is still loaded, so this is the last
     * moment anything can free the seat: the free build has no client, and its
     * uninstall cannot. If the plugin's folder is still there but holds no copy
     * of this client any more, give the seat back. Local key state is cleared
     * only when the server confirmed, so an unreachable server leaves the key in
     * place (a reinstalled Pro then still works) rather than stranding the seat.
     */
    public function release_seat_if_downgraded() {
        if (!$this->pro_build || $this->plugin_file === '' || !file_exists($this->plugin_file)) {
            return false;
        }
        $key = (string) get_option($this->opt_key, '');
        if ($key === '' || $this->api_url === '') {
            return false;
        }
        $dir = dirname($this->plugin_file);
        foreach (['/licensorpro-client.php', '/*/licensorpro-client.php', '/*/*/licensorpro-client.php'] as $pattern) {
            if (glob($dir . $pattern)) {
                return false; // Still a Pro build (an update, not a downgrade).
            }
        }
        // Short: a slow licensing server must not hang the upload screen.
        $resp = wp_remote_post($this->api_url . '/api/v1/license/deactivate', [
            'timeout'   => 5,
            'sslverify' => true,
            'headers'   => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body'      => wp_json_encode(['license_key' => $key, 'site_url' => home_url('/')]),
        ]);
        $data = $this->parse_response($resp);
        if (empty($data['ok'])) {
            return false;
        }
        // The "ever licensed" marker stays, as in deactivate().
        delete_option($this->opt_key);
        delete_option($this->opt_license);
        delete_option($this->opt_remote);
        delete_option($this->opt_lapse);
        $this->forget_cached_verdict();
        delete_transient($this->tr_update);
        $this->unschedule();
        return true;
    }

    // ---- Admin UI ----------------------------------------------------------

    public function register_menu() {
        /*
         * Intentionally does NOT register a Settings → "<Plugin> License" page.
         * The license/activation UI is now rendered inline on each plugin's own
         * settings screen via render_settings_page() (called from the plugin's
         * settings-page extension hook), so license + settings live in one place
         * instead of being scattered under WP → Settings. Kept as a no-op so the
         * admin_menu hook wired in init() stays harmless.
         */
    }

    /**
     * Format a timestamp (unix int, MySQL datetime, or ISO-8601 like
     * "2026-07-23T19:59:53.000000Z") as a human-friendly US date/time, optionally
     * with a relative suffix, e.g. "Jul 23, 2026 7:59 PM (in 3 months)".
     */
    private function human_dt($value, $relative = true) {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        if (!$ts) {
            // strtotime can choke on fractional seconds — retry without them.
            $ts = strtotime(preg_replace('/\.\d+/', '', (string) $value));
        }
        if (!$ts) {
            return (string) $value;
        }
        // The site's own date and time format, so the order and month names read right
        // in every language (a fixed 'M j, Y' gave "أغسطس 14, 2027" on an Arabic site).
        $fmt = trim(get_option('date_format', 'F j, Y') . ' ' . get_option('time_format', 'g:i a'));
        $abs = function_exists('wp_date') ? wp_date($fmt, $ts) : date_i18n($fmt, $ts);
        if (!$relative) {
            return $abs;
        }
        $now = time();
        $rel = ($ts >= $now)
            /* translators: %s: a span of time, e.g. "3 days" */
            ? sprintf(__('in %s', 'entryvault'), human_time_diff($now, $ts))
            /* translators: %s: a span of time, e.g. "3 days" */
            : sprintf(__('%s ago', 'entryvault'), human_time_diff($ts, $now));
        return $abs . ' (' . $rel . ')';
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $st       = $this->status();
        $licensed = $st['state'] !== 'unlicensed';
        $nonce    = wp_create_nonce('licensorpro_' . $this->slug);
        $ajax_url = admin_url('admin-ajax.php');

        // Rendered inline within the plugin's own settings screen (not a standalone
        // wrap/page), so emit a section heading rather than an <h1> + .wrap.
        /* translators: %s: plugin name */
        echo '<h2 id="lp-' . esc_attr($this->slug) . '-license">' . esc_html(sprintf(__('%s License', 'entryvault'), $this->plugin_name)) . '</h2>';
        echo '<div id="lp-' . esc_attr($this->slug) . '-msg" style="margin:1em 0;"></div>';

        // "Deactivate this site" reloads the page, which used to take its own
        // confirmation with it. Say once, after the reload, what happened.
        $flag = 'licensorpro_' . $this->slug . '_deactivated_' . get_current_user_id();
        if (get_transient($flag)) {
            delete_transient($flag);
            if (!$licensed) {
                echo '<div class="notice notice-info inline"><p>'
                    . esc_html__('This site was deactivated, so its seat is free for another site. Enter the key again here to switch the Pro tools back on.', 'entryvault')
                    . '</p></div>';
            }
        }

        // The status table, the buttons and the key box. In a wrapper the check
        // button can swap in place (1.8.5): until then a check, or one after a
        // renewal, said "License is valid" over a table that still read
        // "expired" until the page was reloaded.
        echo '<div id="lp-' . esc_attr($this->slug) . '-card">';
        $this->render_card();
        echo '</div>';

        // Inline JS for AJAX flow. Its messages come from here so they are
        // translated like the rest of the card. What a server refusal means is
        // decided in PHP (message_for()), so every answer arrives with its text.
        $slug_js = esc_js($this->slug);
        $js_text = [
            'no_key'             => __('Enter your license key first.', 'entryvault'),
            'installing'         => __('Installing Pro. This takes a few seconds, keep this page open…', 'entryvault'),
            'reload_pro'         => __('Reloading to switch on the Pro tools…', 'entryvault'),
            'reload'             => __('Reload now', 'entryvault'),
            'offline'            => __('Could not reach the licensing server. Check your connection and try again.', 'entryvault'),
            'confirm_deactivate' => __('Deactivate this license on this site? Premium features switch off here and the seat is freed for another site.', 'entryvault'),
            'done'               => __('Done.', 'entryvault'),
            'deactivated'        => __('Deactivated.', 'entryvault'),
            'checked'            => __('Checked.', 'entryvault'),
        ];
        ?>
        <script>
        (function(){
            var slug = '<?php echo esc_js($slug_js); ?>';
            var ajaxUrl = '<?php echo esc_url($ajax_url); ?>';
            var nonce   = '<?php echo esc_js($nonce); ?>';
            var $msg    = document.getElementById('lp-' + slug + '-msg');
            var card    = document.getElementById('lp-' + slug + '-card');
            var T       = <?php echo wp_json_encode($js_text); ?>;
            function setMsg(text, ok, kind){
                if (!$msg) return;
                var div = document.createElement('div');
                div.className = 'notice notice-' + (kind || (ok ? 'success' : 'error'));
                var p = document.createElement('p');
                p.textContent = text || '';
                div.appendChild(p);
                $msg.textContent = '';
                $msg.appendChild(div);
            }
            function post(action, extra){
                var body = 'action=' + encodeURIComponent(action) +
                           '&_wpnonce=' + encodeURIComponent(nonce);
                if (extra) {
                    Object.keys(extra).forEach(function(k){
                        body += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(extra[k]);
                    });
                }
                return fetch(ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type':'application/x-www-form-urlencoded'},
                    body: body
                }).then(function(r){ return r.json(); });
            }
            // The PHP side puts a translated next step in every answer, refusals
            // included (message_for()), so the raw server code never reaches the
            // screen. A free key in a Pro build is accepted but switches nothing
            // on: shown as a warning, not a success.
            function setResult(d, fallback){
                var ok = !!(d && d.ok);
                setMsg((d && d.message) ? d.message : fallback, ok, (d && d.warn) ? 'warning' : '');
            }
            function byId(name){ return document.getElementById('lp-' + slug + '-' + name); }
            // One listener for the whole card, so the buttons still work after a
            // check swaps the card's contents in place.
            document.addEventListener('click', function(e){
                var t = e.target && e.target.closest ? e.target.closest('button') : null;
                if (!t || !card || !card.contains(t)) return;
                if (t.id === 'lp-' + slug + '-activate') { e.preventDefault(); activate(t); }
                else if (t.id === 'lp-' + slug + '-deactivate') { e.preventDefault(); deactivate(t); }
                else if (t.id === 'lp-' + slug + '-check') { e.preventDefault(); check(t); }
            });
            function activate(actBtn){
                var keyEl = byId('key');
                // A key copied out of an email routinely carries a trailing newline
                // or a stray space, which the server rejects as invalid. Normalise
                // it here and write it back so the field shows what was sent.
                var key = keyEl ? String(keyEl.value).replace(/\s+/g, '') : '';
                if (keyEl) { keyEl.value = key; }
                var install = actBtn.getAttribute('data-install') === '1';
                if (!key && actBtn.getAttribute('data-nokey') !== '1') { setMsg(T.no_key, false); return; }
                actBtn.disabled = true;
                if (install) { setMsg(T.installing, true); }
                post('licensorpro_' + slug + (install ? '_install_pro' : '_activate'), {license_key: key}).then(function(d){
                    actBtn.disabled = false;
                    setResult(d, T.done);
                    // Reloading 800ms after success threw away the confirmation
                    // before it could be read — the one moment the plugin has the
                    // user's full attention. Show the result, and let them move on
                    // when they are ready.
                    if (d && d.ok) {
                        // Take the key prompt away: under "License activated." it
                        // read as if the key had not been accepted. style.display,
                        // not el.hidden, because wp-admin styles can override
                        // [hidden] on form tables.
                        var unlicensed = byId('unlicensed');
                        if (unlicensed) { unlicensed.style.display = 'none'; }
                        // Plugins print their own "no license key yet" notices outside
                        // this box; this lets them hide those without a reload.
                        try {
                            document.dispatchEvent(new CustomEvent('licensorpro:activated', {detail: {slug: slug}}));
                        } catch (err) { /* very old browsers: the reload link still works */ }
                        document.querySelectorAll('.licensorpro-unlicensed-notice[data-licensorpro="' + slug + '"]').forEach(function(n){
                            n.style.display = 'none';
                        });
                        // The Pro screens only appear after a reload. Do it for
                        // them, after long enough to read "License activated.";
                        // the button stays for a browser that blocks it.
                        var again = document.createElement('p');
                        var a = document.createElement('a');
                        a.href = location.href;
                        a.className = 'button button-primary';
                        // The install message already says it is reloading, and a free
                        // key switches nothing on: a plain link for both.
                        a.textContent = (d.free || install) ? T.reload : T.reload_pro;
                        again.appendChild(a);
                        if ($msg) { $msg.appendChild(again); }
                        actBtn.disabled = true;
                        // A free key in a Pro build: give them time to read why.
                        setTimeout(function(){ location.reload(); }, d.warn ? 6000 : 1500);
                    }
                }).catch(function(){
                    actBtn.disabled = false;
                    setMsg(T.offline, false);
                });
            }
            function deactivate(deBtn){
                // Deactivation frees a seat and turns premium features off. It is
                // one click next to buttons that do not, so confirm it.
                if (!window.confirm(T.confirm_deactivate)) {
                    return;
                }
                deBtn.disabled = true;
                post('licensorpro_' + slug + '_deactivate', {}).then(function(d){
                    deBtn.disabled = false;
                    setResult(d, T.deactivated);
                    setTimeout(function(){ location.reload(); }, 1500);
                }).catch(function(){
                    deBtn.disabled = false;
                    setMsg(T.offline, false);
                });
            }
            function check(chkBtn){
                chkBtn.disabled = true;
                post('licensorpro_' + slug + '_check', {}).then(function(d){
                    chkBtn.disabled = false;
                    setResult(d, T.checked);
                    // The card as it stands after this check (1.8.5).
                    if (d && typeof d.card === 'string' && card) { card.innerHTML = d.card; }
                    // A renewal ended the lapse: the expiry notice at the top goes too.
                    if (d && d.state === 'active') {
                        document.querySelectorAll('.licensorpro-licence-notice[data-licensorpro="' + slug + '"]').forEach(function(n){
                            n.style.display = 'none';
                        });
                    }
                }).catch(function(){
                    chkBtn.disabled = false;
                    setMsg(T.offline, false);
                });
            }
        })();
        </script>
        <?php
    }

    /**
     * The part of the license card that shows state: the status table, its
     * buttons and the key box. Also sent back by the "Check for updates now"
     * request, so the card reflects the answer without a page reload.
     */
    public function render_card() {
        $st       = $this->status();
        $free     = !empty($st['free']);
        $licensed = $st['state'] !== 'unlicensed';
        $info     = $this->get_license();
        $key      = (string) get_option($this->opt_key, '');
        $masked   = $key !== '' ? $this->mask_key($key) : '';

        $license = is_array($info) && isset($info['license']) ? $info['license'] : [];
        $status     = isset($license['status']) ? (string) $license['status'] : '';
        $site_limit = isset($license['site_limit']) ? (int) $license['site_limit'] : 0;
        $expires_at = isset($license['expires_at']) ? (string) $license['expires_at'] : '';

        if ($free) {
            // A free licence: it came stamped into the free zip. There is nothing
            // to deactivate (it has no seats) and nothing Pro to switch off.
            $checkedAt = isset($info['_checked_at']) ? (int) $info['_checked_at'] : 0;
            echo '<table class="form-table"><tbody>';
            echo '<tr><th>' . esc_html__('License key', 'entryvault') . '</th><td><code>' . esc_html($masked) . '</code></td></tr>';
            echo '<tr><th>' . esc_html__('Type', 'entryvault') . '</th><td>' . esc_html(
                $this->pro_build
                    ? __('Free license: updates of the free version only. It does not switch on Pro.', 'entryvault')
                    : __('Free license: updates arrive in your dashboard like any other plugin.', 'entryvault')
            ) . '</td></tr>';
            echo '<tr><th>' . esc_html__('Last checked', 'entryvault') . '</th><td>' . esc_html($checkedAt ? $this->human_dt($checkedAt) : '—') . '</td></tr>';
            echo '</tbody></table>';
            if (!$this->pro_build) {
                echo '<p><button class="button" id="lp-' . esc_attr($this->slug) . '-check">'
                     . esc_html__('Check for updates now', 'entryvault') . '</button></p>';
                // Key-only upgrade (1.8.0): the key installs Pro over this copy.
                echo '<div id="lp-' . esc_attr($this->slug) . '-unlicensed">';
                echo '<p><strong>' . esc_html__('Bought Pro?', 'entryvault') . '</strong> '
                     . esc_html__('Enter your Pro license key and Pro is installed over this version. Everything you set up stays.', 'entryvault') . '</p>';
                echo '<table class="form-table"><tbody><tr>';
                echo '<th><label for="lp-' . esc_attr($this->slug) . '-key">' . esc_html__('Pro license key', 'entryvault') . '</label></th>';
                echo '<td><input type="text" class="regular-text" id="lp-' . esc_attr($this->slug) . '-key" autocomplete="off" /> ';
                echo '<button class="button button-primary" id="lp-' . esc_attr($this->slug) . '-activate" data-install="1">'
                     . esc_html__('Install Pro now', 'entryvault') . '</button></td>';
                echo '</tr></tbody></table>';
                echo '<p class="description">' . esc_html__('Rather do it by hand? Download the Pro zip from your account and upload it over this plugin.', 'entryvault')
                     . ' <a href="' . esc_url($this->account_url()) . '" target="_blank" rel="noopener">' . esc_html__('Go to your account', 'entryvault') . '</a></p>';
                echo '</div>';
            }
        } elseif ($licensed) {
            $offline   = !empty($info['_offline']);
            $checkedAt = isset($info['_checked_at']) ? (int) $info['_checked_at'] : 0;
            $checkedStr = $checkedAt ? $this->human_dt($checkedAt) : '—';
            $graceUntil = $checkedAt ? date_i18n(get_option('date_format'), $checkedAt + ($this->grace_days * DAY_IN_SECONDS)) : '';
            echo '<table class="form-table"><tbody>';
            echo '<tr><th>' . esc_html__('License key', 'entryvault') . '</th><td><code>' . esc_html($masked) . '</code></td></tr>';
            // Revoked has several causes; "refunded or cancelled" was shown for all
            // of them, including a key for another plugin (1.8.5).
            $revoked = [
                'site_not_activated' => __('this site is not activated', 'entryvault'),
                'product_mismatch'   => __('this key is for a different plugin', 'entryvault'),
                'invalid_license'    => __('key not recognised', 'entryvault'),
                'blocklisted'        => __('revoked', 'entryvault'),
                'license_revoked'    => __('revoked', 'entryvault'),
            ];
            $labels = [
                // The server's raw status word is English; show our own translated label.
                'active'  => __('active', 'entryvault'),
                /* translators: %s: date the Pro tools lock */
                'grace'   => sprintf(__('expired, Pro tools stay on until %s', 'entryvault'), date_i18n(get_option('date_format'), $st['grace_ends'])),
                'locked'  => __('expired, Pro tools locked', 'entryvault'),
                'revoked' => $revoked[$st['code']] ?? __('no longer active (refunded or cancelled)', 'entryvault'),
            ];
            if ($st['state'] === 'grace' && $st['code'] === 'license_suspended') {
                /* translators: %s: date the Pro tools lock */
                $labels['grace'] = sprintf(__('renewal payment failed, Pro tools stay on until %s', 'entryvault'), date_i18n(get_option('date_format'), $st['grace_ends']));
            }
            echo '<tr><th>' . esc_html__('Status', 'entryvault') . '</th><td>' . esc_html($labels[$st['state']] ?? $status);
            if ($st['state'] !== 'active') {
                echo ' <a href="' . esc_url($this->renew_url()) . '" target="_blank" rel="noopener">' . esc_html__('Renew', 'entryvault') . '</a>';
            }
            if ($offline) {
                echo ' <span style="background:#f0b849;color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;margin-left:6px">'
                     . esc_html__('Offline mode', 'entryvault') . '</span>';
                if ($graceUntil !== '') {
                    /* translators: %s: date and time */
                    echo ' <small>' . esc_html(sprintf(__('cached license valid until %s', 'entryvault'), $graceUntil)) . '</small>';
                }
            }
            echo '</td></tr>';
            $channels = [
                'stable' => _x('stable', 'update channel', 'entryvault'),
                'beta'   => _x('beta', 'update channel', 'entryvault'),
                'rc'     => _x('release candidate', 'update channel', 'entryvault'),
                'dev'    => _x('development', 'update channel', 'entryvault'),
            ];
            echo '<tr><th>' . esc_html__('Update channel', 'entryvault') . '</th><td>' . esc_html($channels[$this->channel] ?? $this->channel) . '</td></tr>';
            echo '<tr><th>' . esc_html__('Site limit', 'entryvault') . '</th><td>' . esc_html((int) $site_limit > 0 ? number_format_i18n((int) $site_limit) : __('Unlimited', 'entryvault')) . '</td></tr>';
            echo '<tr><th>' . esc_html__('Expires', 'entryvault') . '</th><td>' . esc_html($expires_at ? $this->human_dt($expires_at) : __('Never', 'entryvault')) . '</td></tr>';
            echo '<tr><th>' . esc_html__('Last checked', 'entryvault') . '</th><td>' . esc_html($checkedStr) . '</td></tr>';
            echo '</tbody></table>';
            echo '<p>';
            echo '<button class="button button-secondary" id="lp-' . esc_attr($this->slug) . '-deactivate">'
                 . esc_html__('Deactivate this site', 'entryvault') . '</button> ';
            echo '<button class="button" id="lp-' . esc_attr($this->slug) . '-check">'
                 . esc_html__('Check for updates now', 'entryvault') . '</button>';
            echo '</p>';
            if (!$this->pro_build && $st['state'] === 'active') {
                // A Pro key on the free build: the install did not run or did not
                // finish. One click, with the key already here.
                echo '<p>' . esc_html__('This is the free version, running on your Pro license.', 'entryvault') . ' '
                     . '<button class="button button-primary" id="lp-' . esc_attr($this->slug) . '-activate" data-install="1" data-nokey="1">'
                     . esc_html__('Install Pro now', 'entryvault') . '</button></p>';
            }
        }
        // The key box. In a Pro build: no licence, a free one, or a lapsed one. In
        // a free build only when there is no key at all (the stamp did not take).
        $show_box = $this->pro_build
            ? (!$licensed || in_array($st['state'], ['locked', 'revoked'], true))
            : !$this->has_key();
        if ($show_box) {
            // Wrapped so a successful activation can take the prompt away. Leaving
            // "Enter your license key" and the Activate button under "License
            // activated." read as if the key had not been accepted.
            echo '<div id="lp-' . esc_attr($this->slug) . '-unlicensed">';
            echo '<p>' . esc_html(
                $free
                    ? __('Have a Pro license key? Enter it here to switch on the Pro tools. It replaces the free license on this site.', 'entryvault')
                    : __('Enter your license key to activate this site.', 'entryvault')
            ) . '</p>';
            echo '<table class="form-table"><tbody><tr>';
            echo '<th><label for="lp-' . esc_attr($this->slug) . '-key">' . esc_html__('License key', 'entryvault') . '</label></th>';
            echo '<td><input type="text" class="regular-text" id="lp-' . esc_attr($this->slug) . '-key" autocomplete="off" /> ';
            echo '<button class="button button-primary" id="lp-' . esc_attr($this->slug) . '-activate"'
                 . ($this->pro_build ? '' : ' data-install="1"') . '>'
                 . esc_html__('Activate', 'entryvault') . '</button></td>';
            echo '</tr></tbody></table>';
            if ($this->pro_build) {
                echo '<p class="description">' . esc_html__('Your key is in your purchase email and in your account.', 'entryvault')
                     . ' <a href="' . esc_url($this->account_url()) . '" target="_blank" rel="noopener">' . esc_html__('Go to your account', 'entryvault') . '</a></p>';
            }
            echo '</div>';
        }

        $support = (string) $this->opts['support_url'];
        if ($support !== '') {
            echo '<p class="description">' . esc_html__('Need a hand?', 'entryvault')
                 . ' <a href="' . esc_url($support) . '" target="_blank" rel="noopener">' . esc_html__('Contact support', 'entryvault') . '</a></p>';
        }
    }

    /**
     * The latest build this site's key may download, from the update API.
     *
     * Asked as if nothing were installed (current_version 0.0.0), so the server
     * always answers with a signed download URL. A paid key gets the Pro build:
     * UpdateService picks the file by the licence, not by what is installed.
     *
     * @return array{version:string,package:string}|null
     */
    public function pro_package() {
        $key = (string) get_option($this->opt_key, '');
        if ($key === '') {
            return null;
        }
        $resp = $this->post('/api/v1/update/check', [
            'license_key'     => $key,
            'site_url'        => home_url('/'),
            'product_slug'    => $this->slug,
            'current_version' => '0.0.0',
            'channel'         => $this->channel,
        ]);
        if (empty($resp['ok']) || empty($resp['download_url']) || empty($resp['version'])) {
            return null;
        }
        return ['version' => (string) $resp['version'], 'package' => (string) $resp['download_url']];
    }

    /**
     * "Have a Pro key? Install Pro now", from the free build's license card.
     *
     * Until 1.8.0 a buyer had to find their account, download the Pro zip,
     * upload it and pick "Replace current with uploaded", then come back for the
     * key. Here the key is activated, the Pro package is fetched with it and
     * installed over this plugin the way WordPress applies any update (the
     * plugin stays active, nothing in the database is touched). The manual zip
     * stays as the fallback, and every refusal says so.
     *
     * A free key typed here is simply activated: it is what this build runs on.
     */
    public function ajax_install_pro() {
        $this->verify_ajax();
        if (!current_user_can('update_plugins') || !current_user_can('install_plugins')) {
            wp_send_json(['ok' => false, 'message' => __('Only someone who may install plugins on this site can install Pro.', 'entryvault')], 403);
        }
        $key = isset($_POST['license_key']) ? sanitize_text_field((string) wp_unslash($_POST['license_key'])) : '';
        // No key typed: the Pro key is already active here and an earlier install
        // did not finish. Use it rather than asking for it again.
        $resp = ($key === '' && $this->has_key() && $this->is_licensed_paid())
            ? (array) $this->get_license()
            : $this->activate($key);
        if (empty($resp['ok'])) {
            wp_send_json($this->with_message($resp));
        }
        if (self::verdict_is_free($resp)) {
            wp_send_json(['ok' => true, 'reload' => true, 'free' => true,
                'message' => __('That is a free license key, so it keeps this free version updated. Pro needs the key from your purchase email.', 'entryvault')]);
        }

        $fallback = ' ' . sprintf(
            /* translators: %s: URL of the customer account */
            __('Your key is active. Download the Pro zip from your account (%s) and upload it over this plugin instead.', 'entryvault'),
            $this->account_url()
        );
        if (defined('DISALLOW_FILE_MODS') && DISALLOW_FILE_MODS) {
            wp_send_json(['ok' => false, 'message' => __('This site does not allow installing plugins from the dashboard.', 'entryvault') . $fallback]);
        }
        $pkg = $this->pro_package();
        if (!$pkg) {
            wp_send_json(['ok' => false, 'message' => __('The Pro download could not be fetched for this key.', 'entryvault') . $fallback]);
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        if (!WP_Filesystem()) {
            // The host wants FTP details for every install; that dialog cannot run
            // inside this request.
            wp_send_json(['ok' => false, 'message' => __('This site asks for FTP details to install plugins.', 'entryvault') . $fallback]);
        }

        // Hand core's updater the Pro package for this plugin, for this request
        // only, then run the same bulk_upgrade() as "Update now" on the Plugins
        // screen: the plugin stays active and its data is not touched. Priority
        // 99 runs after drop_stale_update(), which would remove an entry whose
        // version equals the one on disk (free and Pro share a version).
        $basename = $this->plugin_basename;
        $inject = static function ($t) use ($basename, $pkg) {
            if (!is_object($t)) {
                $t = new \stdClass();
            }
            if (!isset($t->response) || !is_array($t->response)) {
                $t->response = [];
            }
            $t->response[$basename] = (object) [
                'slug'        => dirname($basename),
                'plugin'      => $basename,
                'new_version' => $pkg['version'],
                'package'     => $pkg['package'],
            ];
            return $t;
        };
        add_filter('site_transient_update_plugins', $inject, 99);
        $skin     = new \WP_Ajax_Upgrader_Skin();
        $upgrader = new \Plugin_Upgrader($skin);
        $result   = $upgrader->bulk_upgrade([$basename], ['clear_update_cache' => true]);
        remove_filter('site_transient_update_plugins', $inject, 99);
        delete_transient($this->tr_update);
        delete_option($this->opt_remote);

        if (is_wp_error($skin->result) || $skin->get_errors()->has_errors() || !is_array($result) || empty($result[$basename]) || true === $result[$basename]) {
            $why = is_wp_error($skin->result) ? $skin->result->get_error_message()
                : ($skin->get_errors()->has_errors() ? implode(' ', (array) $skin->get_error_messages()) : '');
            wp_send_json(['ok' => false, 'message' => __('Installing Pro did not finish.', 'entryvault') . ($why !== '' ? ' ' . $why : '') . $fallback]);
        }
        wp_send_json(['ok' => true, 'reload' => true,
            'message' => sprintf(
                /* translators: %s: plugin name */
                __('%s Pro is installed and your license is active. Reloading…', 'entryvault'),
                $this->plugin_name
            )]);
    }

    public function ajax_activate() {
        $this->verify_ajax();
        $key = isset($_POST['license_key']) ? sanitize_text_field((string) wp_unslash($_POST['license_key'])) : '';
        $resp = $this->activate($key);
        if (!empty($resp['ok']) && self::verdict_is_free($resp)) {
            $resp['free'] = true;
            if ($this->pro_build) {
                // Accepted (it keeps the free version updated) but it switches
                // nothing on here. "License activated." read as if Pro were on.
                $resp['warn']    = true;
                $resp['message'] = $this->message_for('free_key_on_pro');
            }
        }
        if (!empty($resp['ok']) && empty($resp['message'])) {
            $resp['message'] = __('License activated.', 'entryvault');
        }
        wp_send_json($this->with_message($resp));
    }

    public function ajax_deactivate() {
        $this->verify_ajax();
        $resp = $this->deactivate();
        if (!empty($resp['ok'])) {
            set_transient('licensorpro_' . $this->slug . '_deactivated_' . get_current_user_id(), 1, 5 * MINUTE_IN_SECONDS);
        }
        if (!empty($resp['ok']) && empty($resp['message'])) {
            $resp['message'] = __('Site deactivated.', 'entryvault');
        }
        wp_send_json($this->with_message($resp));
    }

    public function ajax_check() {
        $this->verify_ajax();
        wp_send_json($this->check_now());
    }

    /**
     * "Check for updates now": validate, refresh the update info, and answer
     * with a translated message, the new state and the re-rendered card, so the
     * status table shows the result at once (1.8.5).
     *
     * @return array<string,mixed>
     */
    public function check_now() {
        $this->clear_cache();
        $resp = $this->check_license();
        $this->refresh_remote(true);
        if (!empty($resp['ok']) && empty($resp['message'])) {
            $resp['message'] = __('License is valid. Update info refreshed.', 'entryvault');
        }
        // Only what the card needs; the verdict and its signature stay server-side.
        $out = $this->with_message([
            'ok'      => !empty($resp['ok']),
            'code'    => isset($resp['code']) ? (string) $resp['code'] : '',
            'message' => isset($resp['message']) ? (string) $resp['message'] : '',
        ]);
        if (!empty($resp['_offline'])) {
            $out['offline'] = true;
        }
        $out['state'] = (string) $this->status()['state'];
        ob_start();
        $this->render_card();
        $out['card'] = (string) ob_get_clean();
        return $out;
    }

    /**
     * What to tell the site owner about a server answer code, translated (1.8.5).
     *
     * The card used to show the server's own `message`, and for most refusals
     * that is the bare code ("license_expired", "license_cancelled"). Every code
     * the licensing API can return is listed here; anything else gets a general
     * message that quotes the code, so support can still tell what happened.
     *
     * @param string $code
     * @return string
     */
    public function message_for($code) {
        $code = (string) $code;
        switch ($code) {
            case 'site_limit_reached':
                return __('Every seat on this license is in use. Deactivate one of your other sites from your account, then try again.', 'entryvault');
            case 'expired':
            case 'license_expired':
                return __('This license has expired. Renewing it from your account reactivates this site immediately. Your settings and data are untouched.', 'entryvault');
            case 'license_suspended':
                return __('The last renewal payment for this license did not go through, so it is paused. Update your payment details in your account and it switches back on. Your settings and data are untouched.', 'entryvault');
            case 'license_cancelled':
            case 'license_refunded':
                return __('This license was cancelled or refunded, so it no longer switches on Pro. If that is a mistake, reply to your purchase email.', 'entryvault');
            case 'invalid_license':
            case 'license_not_found':
                return __('That key was not recognised. Check for a missing character, or copy it again from your purchase email.', 'entryvault');
            case 'product_mismatch':
                return __('This key is for a different plugin. Each plugin has its own key: use the one from the purchase email for this plugin.', 'entryvault');
            case 'blocklisted':
            case 'license_revoked':
                return __('This key has been revoked. If you believe that is a mistake, reply to your purchase email and we will sort it out.', 'entryvault');
            case 'site_not_activated':
                return __('This site is not activated on this license any more. Enter the key again to activate it.', 'entryvault');
            case 'free_key_on_pro':
                return __('That is a free license key. It keeps the free version updated but does not switch on Pro. Enter the Pro key from your purchase email.', 'entryvault');
            case 'no_free_tier':
            case 'not_available':
                return __('This plugin has no free license. Use the key from your purchase email.', 'entryvault');
            case 'product_not_found':
                return __('The licensing server does not know this plugin. Update the plugin, or reply to your purchase email.', 'entryvault');
            case 'unauthorized':
                return __('This site\'s license session ran out. Check the license again to renew it.', 'entryvault');
            case 'invalid_token':
            case 'token_expired':
                return __('The download link has expired. Check for updates again to get a fresh one.', 'entryvault');
            case 'file_not_found':
                return __('The download is not on the server right now. Try again later, or download the zip from your account.', 'entryvault');
            case 'invalid_email':
                return __('Enter a valid email address.', 'entryvault');
            case 'missing_params':
            case 'missing_product':
                return __('The request to the licensing server was missing details. Reload this page and try again.', 'entryvault');
            case 'no_key':
                return __('Enter your license key first.', 'entryvault');
            case 'signature_invalid':
                return __('The answer from the licensing server could not be verified, so it was not trusted. Try again in a few minutes. If it keeps happening, reply to your purchase email.', 'entryvault');
            case 'http_error':
            case 'bad_response':
                return __('Could not reach the licensing server. Your site may be blocking outbound requests. This is usually temporary, so try again in a minute.', 'entryvault');
            case 'too_many_requests':
            case 'rate_limit_exceeded':
                return __('Too many attempts in a short window. Wait a minute and try again.', 'entryvault');
            case 'server_error':
                return __('The licensing server had a problem on its side. Your key was not rejected. Try again in a few minutes, and if it keeps happening, reply to your purchase email.', 'entryvault');
        }
        return sprintf(
            /* translators: %s: short error code from the licensing server */
            __('The licensing server could not confirm this license (%s). Try again in a few minutes. If it keeps happening, reply to your purchase email and quote that code.', 'entryvault'),
            $code !== '' ? substr((string) preg_replace('/[^a-z0-9_]/', '', strtolower($code)), 0, 40) : '?'
        );
    }

    /**
     * A refusal with its message replaced by message_for() when it carries a
     * code; a refusal without one keeps its own message (the SDK's own, already
     * translated), or gets the general one.
     *
     * @param array<string,mixed> $resp
     * @return array<string,mixed>
     */
    public function with_message(array $resp) {
        if (!empty($resp['ok'])) {
            return $resp;
        }
        $code = isset($resp['code']) ? (string) $resp['code'] : '';
        if ($code !== '' || empty($resp['message'])) {
            $resp['message'] = $this->message_for($code !== '' ? $code : 'error');
        }
        return $resp;
    }

    private function verify_ajax() {
        if (!current_user_can('manage_options')) {
            wp_send_json(['ok' => false, 'message' => __('Permission denied.', 'entryvault')], 403);
        }
        check_ajax_referer('licensorpro_' . $this->slug, '_wpnonce');
    }

    private function mask_key($key) {
        $key = (string) $key;
        $len = strlen($key);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($key, 0, 4) . str_repeat('*', max(0, $len - 8)) . substr($key, -4);
    }
}

} // end if (!class_exists('LicensorPro_Client', false)); see the note above the class.
