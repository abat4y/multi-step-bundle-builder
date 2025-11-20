<?php
/**
 * Plugin Name: Multi-Step Product Bundle Builder
 * Plugin URI: https://sameh-helal.abatchy.site/
 * Description: Create customizable multi-step product bundles with progressive discounts for WooCommerce
 * Version: 1.0.0
 * Author: Sameh Helal
 * Author URI: https://sameh-helal.abatchy.site/
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * Text Domain: bundle-builder
 */

if (!defined('ABSPATH')) exit;

class Multi_Step_Bundle_Builder {
    
    private static $instance = null;
    
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Multi_Step_Bundle_Builder();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_shortcode('bundle_builder', array($this, 'render_bundle_builder'));
        add_action('wp_ajax_save_bundle_settings', array($this, 'save_bundle_settings'));
        add_action('wp_ajax_add_bundle_to_cart', array($this, 'add_bundle_to_cart'));
        add_action('wp_ajax_nopriv_add_bundle_to_cart', array($this, 'add_bundle_to_cart'));
        
        register_activation_hook(__FILE__, array($this, 'activate'));
    }
    
    public function activate() {
        // Create default settings
        $default_settings = array(
            'steps' => array(
                array(
                    'id' => 1,
                    'name' => 'SHAMPOO',
                    'required' => true,
                    'min_products' => 1,
                    'max_products' => 1
                ),
                array(
                    'id' => 2,
                    'name' => 'CONDITIONER',
                    'required' => false,
                    'min_products' => 0,
                    'max_products' => 1
                ),
                array(
                    'id' => 3,
                    'name' => 'HAIR MASK',
                    'required' => false,
                    'min_products' => 0,
                    'max_products' => 1
                ),
                array(
                    'id' => 4,
                    'name' => 'SERUM',
                    'required' => false,
                    'min_products' => 0,
                    'max_products' => 1
                ),
                array(
                    'id' => 5,
                    'name' => 'OILS',
                    'required' => false,
                    'min_products' => 0,
                    'max_products' => 1
                )
            ),
            'discount_structure' => array(
                array('products' => 3, 'discount' => 5),
                array('products' => 4, 'discount' => 10),
                array('products' => 5, 'discount' => 15),
                array('products' => 6, 'discount' => 25)
            ),
            'title' => 'CUSTOMIZE YOUR ROUTINE WITH EVERY STEP AND GET UP TO 25% OFF'
        );
        
        if (!get_option('msbb_settings')) {
            add_option('msbb_settings', $default_settings);
        }
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Bundle Builder',
            'Bundle Builder',
            'manage_options',
            'bundle-builder',
            array($this, 'render_admin_page'),
            'dashicons-cart',
            56
        );
    }
    
    public function enqueue_admin_scripts($hook) {
        if ($hook != 'toplevel_page_bundle-builder') return;
        
        wp_enqueue_style('msbb-admin-css', plugin_dir_url(__FILE__) . 'assets/admin-style.css', array(), '1.0.0');
        wp_enqueue_script('msbb-admin-js', plugin_dir_url(__FILE__) . 'assets/admin-script.js', array('jquery'), '1.0.0', true);
        
        wp_localize_script('msbb-admin-js', 'msbbAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('msbb_admin_nonce')
        ));
    }
    
    public function enqueue_frontend_scripts() {
        wp_enqueue_style('msbb-frontend-css', plugin_dir_url(__FILE__) . 'assets/frontend-style.css', array(), '1.0.0');
        wp_enqueue_script('msbb-frontend-js', plugin_dir_url(__FILE__) . 'assets/frontend-script.js', array('jquery'), '1.0.0', true);
        
        wp_localize_script('msbb-frontend-js', 'msbbFrontend', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('msbb_frontend_nonce')
        ));
    }
    
    public function render_admin_page() {
        $settings = get_option('msbb_settings', array());
        ?>
        <div class="wrap msbb-admin-wrap">
            <h1>Bundle Builder Settings</h1>
            
            <form id="msbb-settings-form" method="post">
                <?php wp_nonce_field('msbb_save_settings', 'msbb_nonce'); ?>
                
                <div class="msbb-section">
                    <h2>General Settings</h2>
                    <table class="form-table">
                        <tr>
                            <th><label for="bundle_title">Bundle Title</label></th>
                            <td>
                                <input type="text" id="bundle_title" name="bundle_title" 
                                       value="<?php echo esc_attr($settings['title'] ?? ''); ?>" 
                                       class="regular-text" />
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div class="msbb-section">
                    <h2>Steps Configuration</h2>
                    <div id="steps-container">
                        <?php
                        if (!empty($settings['steps'])) {
                            foreach ($settings['steps'] as $index => $step) {
                                $this->render_step_row($step, $index);
                            }
                        }
                        ?>
                    </div>
                    <button type="button" id="add-step" class="button">Add Step</button>
                </div>
                
                <div class="msbb-section">
                    <h2>Discount Structure</h2>
                    <p class="description">Define discounts based on number of products selected</p>
                    <div id="discounts-container">
                        <?php
                        if (!empty($settings['discount_structure'])) {
                            foreach ($settings['discount_structure'] as $index => $discount) {
                                $this->render_discount_row($discount, $index);
                            }
                        }
                        ?>
                    </div>
                    <button type="button" id="add-discount" class="button">Add Discount Tier</button>
                </div>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">Save Settings</button>
                </p>
            </form>
            
            <div class="msbb-section">
                <h2>Shortcode</h2>
                <p>Use this shortcode to display the bundle builder:</p>
                <code>[bundle_builder]</code>
            </div>
        </div>
        <?php
    }
    
    private function render_step_row($step, $index) {
        ?>
        <div class="step-row" data-index="<?php echo $index; ?>">
            <div class="step-header">
                <span class="dashicons dashicons-move"></span>
                <strong>Step <?php echo ($index + 1); ?></strong>
                <button type="button" class="button-link delete-step" style="color: #b32d2e;">Remove</button>
            </div>
            <div class="step-content">
                <div class="step-field">
                    <label>Step Name:</label>
                    <input type="text" name="steps[<?php echo $index; ?>][name]" 
                           value="<?php echo esc_attr($step['name'] ?? ''); ?>" required />
                </div>
                <div class="step-field">
                    <label>Category/Product IDs (comma-separated):</label>
                    <input type="text" name="steps[<?php echo $index; ?>][product_ids]" 
                           value="<?php echo esc_attr($step['product_ids'] ?? ''); ?>" 
                           placeholder="e.g., 123,456,789" />
                </div>
                <div class="step-field">
                    <label>
                        <input type="checkbox" name="steps[<?php echo $index; ?>][required]" 
                               value="1" <?php checked($step['required'] ?? false, true); ?> />
                        Required Step
                    </label>
                </div>
                <div class="step-field">
                    <label>Min Products:</label>
                    <input type="number" name="steps[<?php echo $index; ?>][min_products]" 
                           value="<?php echo esc_attr($step['min_products'] ?? 0); ?>" min="0" />
                </div>
                <div class="step-field">
                    <label>Max Products:</label>
                    <input type="number" name="steps[<?php echo $index; ?>][max_products]" 
                           value="<?php echo esc_attr($step['max_products'] ?? 1); ?>" min="1" />
                </div>
            </div>
        </div>
        <?php
    }
    
    private function render_discount_row($discount, $index) {
        ?>
        <div class="discount-row">
            <label>When</label>
            <input type="number" name="discounts[<?php echo $index; ?>][products]" 
                   value="<?php echo esc_attr($discount['products'] ?? ''); ?>" min="1" required />
            <label>products selected, discount:</label>
            <input type="number" name="discounts[<?php echo $index; ?>][discount]" 
                   value="<?php echo esc_attr($discount['discount'] ?? ''); ?>" 
                   min="0" max="100" step="0.01" required />
            <label>%</label>
            <button type="button" class="button-link delete-discount" style="color: #b32d2e;">Remove</button>
        </div>
        <?php
    }
    
    public function save_bundle_settings() {
        check_ajax_referer('msbb_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $settings = array(
            'title' => sanitize_text_field($_POST['bundle_title']),
            'steps' => array(),
            'discount_structure' => array()
        );
        
        if (isset($_POST['steps']) && is_array($_POST['steps'])) {
            foreach ($_POST['steps'] as $step) {
                $settings['steps'][] = array(
                    'name' => sanitize_text_field($step['name']),
                    'product_ids' => sanitize_text_field($step['product_ids'] ?? ''),
                    'required' => isset($step['required']),
                    'min_products' => intval($step['min_products'] ?? 0),
                    'max_products' => intval($step['max_products'] ?? 1)
                );
            }
        }
        
        if (isset($_POST['discounts']) && is_array($_POST['discounts'])) {
            foreach ($_POST['discounts'] as $discount) {
                $settings['discount_structure'][] = array(
                    'products' => intval($discount['products']),
                    'discount' => floatval($discount['discount'])
                );
            }
        }
        
        update_option('msbb_settings', $settings);
        wp_send_json_success('Settings saved successfully');
    }
    
    public function render_bundle_builder($atts) {
        if (!class_exists('WooCommerce')) {
            return '<p>WooCommerce is required for this plugin to work.</p>';
        }
        
        $settings = get_option('msbb_settings', array());
        
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/bundle-builder.php';
        return ob_get_clean();
    }
    
    public function add_bundle_to_cart() {
        check_ajax_referer('msbb_frontend_nonce', 'nonce');
        
        $products = json_decode(stripslashes($_POST['products']), true);
        
        if (empty($products)) {
            wp_send_json_error('No products selected');
        }
        
        foreach ($products as $product) {
            WC()->cart->add_to_cart($product['id'], 1);
        }
        
        wp_send_json_success(array(
            'message' => 'Products added to cart',
            'cart_url' => wc_get_cart_url()
        ));
    }
}

Multi_Step_Bundle_Builder::getInstance();
?>