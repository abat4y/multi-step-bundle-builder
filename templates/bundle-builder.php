<?php
/**
 * Template: Bundle Builder Frontend
 * Save this as: templates/bundle-builder.php
 */

if (!defined('ABSPATH')) exit;

$steps = $settings['steps'] ?? array();
$discounts = $settings['discount_structure'] ?? array();
$title = $settings['title'] ?? 'CUSTOMIZE YOUR ROUTINE';
?>

<div class="msbb-bundle-builder">
    <div class="msbb-header">
        <h2><?php echo esc_html($title); ?></h2>
    </div>
    
    <div class="msbb-steps-navigation">
        <?php foreach ($steps as $index => $step): ?>
            <div class="msbb-step-nav" data-step="<?php echo $index; ?>">
                <span class="step-number">STEP <?php echo ($index + 1); ?>:</span>
                <span class="step-name"><?php echo esc_html($step['name']); ?></span>
                <span class="step-count">(0/<?php echo $step['max_products']; ?>)</span>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="msbb-progress-bar">
        <div class="msbb-progress-fill" style="width: 0%"></div>
    </div>
    
    <div class="msbb-content">
        <div class="msbb-notice">
            You Need To Add At Least 1 Product, 1 Maximum For Your Routine in this step
        </div>
        
        <div class="msbb-products-container">
            <?php foreach ($steps as $step_index => $step): ?>
                <div class="msbb-step-products" data-step="<?php echo $step_index; ?>" 
                     style="<?php echo $step_index === 0 ? '' : 'display:none;'; ?>">
                    
                    <?php
                    $product_ids = !empty($step['product_ids']) ? explode(',', $step['product_ids']) : array();
                    
                    if (empty($product_ids)) {
                        // Get products from WooCommerce (example: get 4 products)
                        $args = array(
                            'post_type' => 'product',
                            'posts_per_page' => 4,
                            'post_status' => 'publish'
                        );
                        $products = get_posts($args);
                    } else {
                        $products = array();
                        foreach ($product_ids as $id) {
                            $product = get_post(trim($id));
                            if ($product) $products[] = $product;
                        }
                    }
                    
                    foreach ($products as $product):
                        $wc_product = wc_get_product($product->ID);
                        if (!$wc_product) continue;
                        ?>
                        <div class="msbb-product-card" data-product-id="<?php echo $product->ID; ?>">
                            <div class="msbb-product-image">
                                <?php echo $wc_product->get_image('medium'); ?>
                                <div class="msbb-product-selector">
                                    <input type="radio" name="step_<?php echo $step_index; ?>_product" 
                                           value="<?php echo $product->ID; ?>" />
                                </div>
                            </div>
                            <div class="msbb-product-details">
                                <h4><?php echo esc_html($wc_product->get_name()); ?></h4>
                                <div class="msbb-product-price">
                                    <?php if ($wc_product->is_on_sale()): ?>
                                        <span class="original-price"><?php echo $wc_product->get_regular_price(); ?></span>
                                    <?php endif; ?>
                                    <span class="current-price"><?php echo $wc_product->get_price_html(); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="msbb-navigation-buttons">
            <button type="button" class="msbb-btn msbb-btn-prev" style="display:none;">
                ← PREVIOUS
            </button>
            <button type="button" class="msbb-btn msbb-btn-next">
                NEXT →
            </button>
        </div>
    </div>
    
    <div class="msbb-sidebar">
        <div class="msbb-discount-info">
            <h3>SELECTED PRODUCTS FOR YOUR ROUTINE</h3>
            <div class="msbb-discount-progress">
                <p>Discount: <strong class="current-discount">0%</strong></p>
                <p class="discount-message">Maximum discount achieved!</p>
                <div class="discount-scale">
                    <?php foreach ($discounts as $d): ?>
                        <div class="discount-marker" data-products="<?php echo $d['products']; ?>" 
                             data-discount="<?php echo $d['discount']; ?>">
                            <span><?php echo $d['products']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="msbb-selected-products">
            <!-- Selected products will be displayed here -->
        </div>
        
        <div class="msbb-summary">
            <div class="msbb-subtotal">
                <span>Subtotal:</span>
                <span class="subtotal-amount">L.E 0.00</span>
            </div>
            <div class="msbb-discount-amount">
                <span>Discount:</span>
                <span class="discount-value">L.E 0.00</span>
            </div>
            <div class="msbb-total">
                <span>Grand total:</span>
                <span class="total-amount">L.E 0.00</span>
            </div>
        </div>
        
        <button type="button" class="msbb-btn msbb-btn-add-cart" disabled>
            (0) ADD TO CART
        </button>
    </div>
</div>

<script type="text/javascript">
    var msbbDiscountStructure = <?php echo json_encode($discounts); ?>;
    var msbbSteps = <?php echo json_encode($steps); ?>;
</script>