<?php
/**
 * Plugin Name: Lime Light Preloader
 * Description: High-performance frosted glass Lime preloader for Woodmart/Elementor with WooCommerce Add-to-Cart exclusions.
 * Version: 4.0.0
 * Author: Domonique Dantu
 */

if (!defined('ABSPATH')) exit;

class LL_Preloader {
    private $option_name = 'll_preloader_settings';

    public function __construct() {
        // Admin
        add_action('admin_menu',  [$this, 'register_submenu'], 999);
        add_action('admin_init',  [$this, 'register_settings']);
        add_action('admin_post_ll_preloader_reset', [$this, 'handle_reset']);

        // Frontend — HTML injected as early as possible
        add_action('wp_body_open', [$this, 'output_html'], 1);   // modern themes
        add_action('wp_footer',    [$this, 'output_html'], 1);   // fallback for older themes
        add_action('wp_head',      [$this, 'inject_assets'], 1);
        add_action('wp_footer',    [$this, 'output_config'], 99);
        add_action('wp_footer',    [$this, 'output_js'], 100);

        add_filter('body_class',  [$this, 'add_body_class']);
        add_action('wp_head',     [$this, 'add_add_to_cart_flag']);
    }

    // Inject CSS
    public function inject_assets() {
        if (is_admin()) return;
        $settings = get_option($this->option_name);
        $css = !empty($settings['css']) ? $settings['css'] : $this->default_css();
        ?>
        <style id="ll-preloader-core">
            /* Kill theme loaders */
            #preloader, .preloader, .wd-preloader, .woodmart-preloader,
            .cb-preloader, .loading-screen, #status, .site-preloader {
                display: none !important; visibility: hidden !important; opacity: 0 !important;
                pointer-events: none !important; z-index: -9999 !important;
            }
            <?php echo $css; ?>
        </style>
        <?php
    }

    // Output loader HTML — wp_body_open fires first; wp_footer is the fallback.
    // did_action('ll_loader_shown') prevents double output.
    public function output_html() {
        if (is_admin() || did_action('ll_loader_shown')) return;
        $settings  = get_option($this->option_name);
        $asset_url = $settings['asset_url'] ?? '';
        echo '<div id="ll-preloader" style="display:none">
                <div class="ll-lime-container">
                    <div class="ll-lime-slice">
                        <div class="ll-lime-segments"></div>
                        ' . ($asset_url ? '<img src="' . esc_url($asset_url) . '" class="ll-inner-logo">' : '') . '
                    </div>
                </div>
              </div>';
        do_action('ll_loader_shown');
    }

    // Output JS config so the threshold set in admin is available to the script
    public function output_config() {
        if (is_admin()) return;
        $settings = get_option($this->option_name, []);
        $slow_ms  = intval($settings['slow_threshold'] ?? 4000);
        echo '<script>window.LLPreloader={slowMs:' . $slow_ms . '};</script>';
    }

    // Output main JS
    public function output_js() {
        if (is_admin()) return;
        $settings = get_option($this->option_name);
        $js = !empty($settings['js']) ? $settings['js'] : $this->default_js();
        echo "<script id='ll-preloader-logic'>{$js}</script>";
    }

    // Admin menu
    public function register_submenu() {
        add_submenu_page('lime-light-toolbox', 'Preloader', 'Preloader', 'manage_options', 'll-preloader', [$this, 'settings_page_html']);
    }

    // Register settings
    public function register_settings() {
        register_setting('ll_preloader_group', $this->option_name);
    }

    // Reset CSS, JS, and threshold to defaults (keeps logo URL)
    public function handle_reset() {
        if (!current_user_can('manage_options') || !check_admin_referer('ll_preloader_reset')) return;
        $settings = get_option($this->option_name, []);
        unset($settings['css'], $settings['js'], $settings['slow_threshold']);
        update_option($this->option_name, $settings);
        wp_redirect(admin_url('admin.php?page=ll-preloader&reset=1'));
        exit;
    }

    // Settings page
    public function settings_page_html() {
        $settings       = get_option($this->option_name, []);
        $asset_url      = $settings['asset_url']      ?? '';
        $slow_threshold = $settings['slow_threshold'] ?? 4000;
        $css            = $settings['css']            ?? $this->default_css();
        $js             = $settings['js']             ?? $this->default_js();
        // Scope the preview by replacing the ID selector
        $preview_css    = str_replace('#ll-preloader', '#ll-preview-wrap', $css);
        ?>
        <div class="wrap">
            <h1>Lime Light Preloader</h1>

            <?php if (isset($_GET['reset'])): ?>
                <div class="notice notice-success is-dismissible"><p>Settings reset to defaults.</p></div>
            <?php endif; ?>

            <!-- Live Preview -->
            <div style="background:#1a1a1a;padding:40px;border-radius:8px;display:flex;justify-content:center;align-items:center;margin-bottom:24px;min-height:220px;">
                <style>
                    #ll-preview-wrap {
                        display: flex !important; flex-direction: column;
                        justify-content: center; align-items: center;
                        opacity: 1 !important; visibility: visible !important;
                    }
                    <?php echo $preview_css; ?>
                    /* Always show in preview regardless of show/hide classes */
                    #ll-preview-wrap { position: relative !important; width: auto !important; height: auto !important;
                        background: none !important; backdrop-filter: none !important; z-index: auto !important; }
                </style>
                <div id="ll-preview-wrap" class="ll-show">
                    <div class="ll-lime-container">
                        <div class="ll-lime-slice">
                            <div class="ll-lime-segments"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings form -->
            <form method="post" action="options.php">
                <?php settings_fields('ll_preloader_group'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Logo URL</th>
                        <td><input type="text" name="<?php echo $this->option_name; ?>[asset_url]"
                                   value="<?php echo esc_attr($asset_url); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row">Slow-load Threshold (ms)</th>
                        <td>
                            <input type="number"
                                   name="<?php echo $this->option_name; ?>[slow_threshold]"
                                   value="<?php echo esc_attr($slow_threshold); ?>"
                                   min="500" max="15000" step="500" class="small-text">
                            <p class="description">
                                Preloader only shows on direct/organic page loads if loading takes longer than this.
                                Default: <strong>4000 ms</strong> (4 seconds). Does not affect click-navigated pages.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Custom CSS</th>
                        <td><textarea name="<?php echo $this->option_name; ?>[css]"
                                      rows="14" cols="80" class="large-text code"><?php echo esc_textarea($css); ?></textarea>
                            <p class="description">Leave blank and save to restore default CSS.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Custom JS</th>
                        <td><textarea name="<?php echo $this->option_name; ?>[js]"
                                      rows="14" cols="80" class="large-text code"><?php echo esc_textarea($js); ?></textarea>
                            <p class="description">Leave blank and save to restore default JS.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Save Settings', 'primary', 'submit', false); ?>
            </form>

            <br>

            <!-- Reset form -->
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                <input type="hidden" name="action" value="ll_preloader_reset">
                <?php wp_nonce_field('ll_preloader_reset'); ?>
                <?php submit_button(
                    'Reset CSS, JS &amp; Threshold to Defaults',
                    'secondary',
                    'reset_submit',
                    false,
                    ['onclick' => 'return confirm("This will reset CSS, JS and threshold to defaults. Your logo URL will be kept. Continue?")']
                ); ?>
            </form>
        </div>
        <?php
    }

    // Body class for add-to-cart pages
    public function add_body_class($classes) {
        if (isset($_GET['add-to-cart'])) $classes[] = 'll-add-to-cart-active';
        return $classes;
    }

    // Set skip flag on any WooCommerce cart-action page
    public function add_add_to_cart_flag() {
        if (isset($_GET['add-to-cart'])   ||
            isset($_GET['added-to-cart']) ||
            isset($_GET['remove-item'])   ||
            is_cart()                     ||
            is_checkout()) {
            echo "<script>document.body.setAttribute('data-ll-preloader-skip','yes');</script>";
        }
    }

    // Default CSS
    private function default_css() {
        return "
#ll-preloader {
    position: fixed !important; top: 0; left: 0; width: 100vw; height: 100vh;
    background: rgba(255,255,255,0.1) !important;
    backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
    z-index: 2147483647 !important;
    display: none; flex-direction: column; justify-content: center; align-items: center;
    opacity: 0; visibility: hidden;
}
/* JS adds .ll-show to reveal */
#ll-preloader.ll-show {
    display: flex !important;
    visibility: visible !important;
    animation: ll-fadein 0.45s ease forwards;
}
@keyframes ll-fadein {
    from { opacity: 0; transform: scale(0.96); }
    to   { opacity: 1; transform: scale(1); }
}
/* .fade-out triggers the exit transition */
#ll-preloader.fade-out {
    opacity: 0 !important; visibility: hidden !important;
    pointer-events: none;
    transition: opacity 0.6s ease, visibility 0.6s ease;
}

/* Reduced motion: skip animations, simple instant fade only */
@media (prefers-reduced-motion: reduce) {
    #ll-preloader.ll-show    { animation: none !important; opacity: 1 !important; }
    #ll-preloader.fade-out   { transition: none !important; }
    .ll-lime-slice           { animation: none !important; }
    .ll-lime-slice::after    { animation: none !important; }
}

.ll-lime-slice {
    position: relative; width: 100px; height: 100px;
    border: 4px solid #a5cd39; border-radius: 50%; overflow: hidden;
    background: rgba(165,205,57,0.05);
    animation: lime-pulse 2s infinite ease-in-out;
}
@keyframes lime-pulse {
    0%,100% { box-shadow: 0 0 10px rgba(165,205,57,0.2); }
    50%     { box-shadow: 0 0 35px rgba(165,205,57,0.6); }
}
.ll-lime-segments {
    position: absolute; inset: 0; z-index: 10;
    background:
        linear-gradient(90deg, transparent 48%,#a5cd39 49%,#a5cd39 51%,transparent 52%),
        linear-gradient(0deg,  transparent 48%,#a5cd39 49%,#a5cd39 51%,transparent 52%),
        linear-gradient(45deg, transparent 48%,#a5cd39 49%,#a5cd39 51%,transparent 52%),
        linear-gradient(-45deg,transparent 48%,#a5cd39 49%,#a5cd39 51%,transparent 52%);
    -webkit-mask-image: radial-gradient(circle at center, transparent 10%, black 11%);
}
.ll-lime-slice::after {
    content: ''; position: absolute; bottom: -50%; left: -50%; width: 200%; height: 200%;
    background: #a5cd39; border-radius: 38%; z-index: 2;
    animation: lime-fill 3.5s infinite linear;
}
@keyframes lime-fill {
    0%   { transform: translateY(15%)  rotate(0deg); }
    100% { transform: translateY(-75%) rotate(360deg); }
}
";
    }

    // Default JS
    private function default_js() {
        return "
(function(){
    var loader = document.getElementById('ll-preloader');
    if(!loader) return;

    // Skip entirely on cart-action pages (set by PHP)
    if(document.body.dataset.llPreloaderSkip === 'yes') return;

    // Config — slowMs is set by output_config() from the admin threshold setting
    var SLOW_MS    = (window.LLPreloader && window.LLPreloader.slowMs) ? window.LLPreloader.slowMs : 4000;
    var MIN_MS     = 600;    // minimum time the loader stays visible once shown
    var TIMEOUT_MS = 12000;  // hard cap: force-hide after this long regardless

    var loaderShown = false;
    var showTime    = null;
    var slowTimer   = null;
    var safetyTimer = null;

    // --- Suppress Woodmart / theme preloaders via JS (CSS alone isn't enough) ---
    function killThemePreloaders() {
        var kills = document.querySelectorAll(
            '#preloader,.preloader,.wd-preloader,.woodmart-preloader,.cb-preloader,.loading-screen,#status,.site-preloader'
        );
        for(var i = 0; i < kills.length; i++) {
            var el = kills[i];
            if(el.id === 'll-preloader') continue;
            el.style.setProperty('display',       'none',   'important');
            el.style.setProperty('visibility',    'hidden', 'important');
            el.style.setProperty('opacity',       '0',      'important');
            el.style.setProperty('z-index',       '-9999',  'important');
            el.style.setProperty('pointer-events','none',   'important');
        }
    }
    killThemePreloaders();
    document.addEventListener('DOMContentLoaded', killThemePreloaders);

    // --- Show ---
    function showLoader() {
        if(loaderShown) return;
        loaderShown = true;
        showTime    = Date.now();
        loader.classList.remove('fade-out');
        loader.classList.add('ll-show');
        // Safety net: force-hide if load never completes
        safetyTimer = setTimeout(doHide, TIMEOUT_MS);
    }

    // --- Hide (respects minimum visible time) ---
    function hideLoader() {
        if(!loaderShown) {
            if(slowTimer)   { clearTimeout(slowTimer);   slowTimer   = null; }
            if(safetyTimer) { clearTimeout(safetyTimer); safetyTimer = null; }
            return;
        }
        var elapsed = showTime ? (Date.now() - showTime) : MIN_MS;
        var wait    = Math.max(0, MIN_MS - elapsed);
        setTimeout(doHide, wait);
    }

    // --- Actual DOM hide after fade transition ---
    function doHide() {
        if(slowTimer)   { clearTimeout(slowTimer);   slowTimer   = null; }
        if(safetyTimer) { clearTimeout(safetyTimer); safetyTimer = null; }
        loaderShown = false;
        loader.classList.add('fade-out');
        setTimeout(function(){
            loader.classList.remove('ll-show');
            loader.classList.remove('fade-out');
        }, 650);
    }


    // --- Decide whether to show on THIS page load ---
    var navKey    = 'll-nav-click';
    var navStamp  = sessionStorage.getItem(navKey);
    var viaClick  = navStamp && (Date.now() - parseInt(navStamp, 10)) < 12000;
    var atcActive = sessionStorage.getItem('ll-atc-active');
    if(atcActive) sessionStorage.removeItem('ll-atc-active');

    if(viaClick || atcActive) {
        // Previous page already covered this transition — do nothing here
        sessionStorage.removeItem(navKey);
    } else {
        // Organic load: only show if the page is genuinely slow.
        // Subtract time already elapsed since navigation start before setting the timer.
        var elapsed   = (self.performance && performance.now) ? performance.now() : 0;
        var remaining = Math.max(0, SLOW_MS - elapsed);
        slowTimer = setTimeout(showLoader, remaining);
    }

    // When fully loaded: hide (or cancel the pending show)
    window.addEventListener('load', function() {
        if(slowTimer) { clearTimeout(slowTimer); slowTimer = null; }
        if(loaderShown) {
            setTimeout(hideLoader, 400);
        }
    });

    // --- Helper: is this a WooCommerce cart action? ---
    function isCartAction(el) {
        var cls = el.classList;
        if(cls.contains('add_to_cart_button')       ||
           cls.contains('ajax_add_to_cart')          ||
           cls.contains('single_add_to_cart_button') ||
           cls.contains('added_to_cart')             ||
           cls.contains('remove_from_cart_button')   ||
           cls.contains('wc-forward')                ||
           cls.contains('wc-backward')) return true;
        if(el.hasAttribute('data-product_id')  ||
           el.hasAttribute('data-product_sku') ||
           el.hasAttribute('data-add-to-cart') ||
           el.getAttribute('name') === 'add-to-cart') return true;
        if(el.closest('form.cart')              ||
           el.closest('.woocommerce-cart-form') ||
           el.closest('.woocommerce-checkout')  ||
           el.closest('[data-product_id]'))     return true;
        var href = (el.getAttribute('href') || '').toLowerCase();
        if(href.includes('add-to-cart=')   ||
           href.includes('added-to-cart=') ||
           href.includes('remove-item=')   ||
           href.includes('/cart/')         ||
           href.includes('/checkout/'))    return true;
        return false;
    }

    // --- Navigation / cart click listener ---
    document.addEventListener('click', function(e) {
        // Check buttons and submit inputs first — WooCommerce product-page
        // add-to-cart is a button[type=submit], not an anchor tag.
        var btn = e.target.closest('button, input[type=submit]');
        if(btn && isCartAction(btn)) {
            sessionStorage.setItem('ll-atc-active', '1');
            return;
        }

        // Now handle <a> navigation links
        var link = e.target.closest('a');
        if(!link) return;
        var href = link.getAttribute('href');
        if(!href) return;
        var h = href.toLowerCase();
        if(h.startsWith('#') || h.startsWith('javascript:') || h === '') return;
        if(link.hasAttribute('download') || link.target === '_blank') return;
        if(isCartAction(link)) {
            sessionStorage.setItem('ll-atc-active', '1');
            return;
        }
        // Real page navigation
        sessionStorage.setItem(navKey, Date.now());
        showLoader();
    });

    // --- WooCommerce form submit (non-AJAX add-to-cart) ---
    document.addEventListener('submit', function(e) {
        var form = e.target;
        if(form.classList.contains('cart')               ||
           form.classList.contains('woocommerce-cart-form') ||
           form.classList.contains('checkout')           ||
           form.querySelector('[name=\"add-to-cart\"]')  ||
           form.querySelector('[name=\"update_cart\"]')  ||
           form.querySelector('[name=\"apply_coupon\"]')) {
            sessionStorage.removeItem(navKey);
            sessionStorage.setItem('ll-atc-active', '1');
        }
    });

    // --- WooCommerce jQuery AJAX cart events ---
    // These cover programmatic redirects after AJAX add-to-cart that bypass the click listener
    function onCartAction() {
        if(slowTimer) { clearTimeout(slowTimer); slowTimer = null; }
        if(loaderShown) doHide();
        sessionStorage.removeItem(navKey);
        sessionStorage.setItem('ll-atc-active', '1');
    }
    if(window.jQuery) {
        jQuery(document.body).on('adding_to_cart removed_from_cart wc_cart_button_updated', onCartAction);
        jQuery(document.body).on('added_to_cart', function() {
            onCartAction();
            setTimeout(function(){ sessionStorage.removeItem('ll-atc-active'); }, 8000);
        });
    }

    // --- Back / Forward (BFCache restore) ---
    window.addEventListener('pageshow', function(ev) {
        if(!ev.persisted) return;
        if(document.body.dataset.llPreloaderSkip === 'yes') return;
        loaderShown = false;
        showLoader();
        setTimeout(hideLoader, 1200);
    });
})();
";
    }
}

new LL_Preloader();
