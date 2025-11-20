/**
 * Frontend JavaScript
 * Save this as: assets/frontend-script.js
 */

(function($) {
    'use strict';
    
    var BundleBuilder = {
        currentStep: 0,
        selectedProducts: [],
        steps: [],
        discountStructure: [],
        
        init: function() {
            this.steps = window.msbbSteps || [];
            this.discountStructure = window.msbbDiscountStructure || [];
            this.bindEvents();
            this.updateUI();
        },
        
        bindEvents: function() {
            var self = this;
            
            // Product selection
            $('.msbb-product-card').on('click', function() {
                var radio = $(this).find('input[type="radio"]');
                radio.prop('checked', true);
                $(this).addClass('selected').siblings().removeClass('selected');
            });
            
            // Navigation buttons
            $('.msbb-btn-next').on('click', function() {
                self.nextStep();
            });
            
            $('.msbb-btn-prev').on('click', function() {
                self.prevStep();
            });
            
            // Step navigation clicks
            $('.msbb-step-nav').on('click', function() {
                var stepIndex = $(this).data('step');
                self.goToStep(stepIndex);
            });
            
            // Add to cart
            $('.msbb-btn-add-cart').on('click', function() {
                self.addToCart();
            });
            
            // Remove product
            $(document).on('click', '.msbb-remove-product', function() {
                var productId = $(this).closest('.msbb-selected-product').data('product-id');
                self.removeProduct(productId);
            });
        },
        
        nextStep: function() {
            // Get selected product in current step
            var currentStepEl = $('.msbb-step-products[data-step="' + this.currentStep + '"]');
            var selectedRadio = currentStepEl.find('input[type="radio"]:checked');
            
            if (selectedRadio.length > 0) {
                var productCard = selectedRadio.closest('.msbb-product-card');
                var productId = productCard.data('product-id');
                
                // Check if product already selected
                var existingIndex = this.selectedProducts.findIndex(p => p.id === productId);
                
                if (existingIndex === -1) {
                    var productData = {
                        id: productId,
                        name: productCard.find('h4').text(),
                        price: this.extractPrice(productCard.find('.current-price').text()),
                        image: productCard.find('img').attr('src'),
                        step: this.currentStep
                    };
                    
                    this.selectedProducts.push(productData);
                } else {
                    // Update step for existing product
                    this.selectedProducts[existingIndex].step = this.currentStep;
                }
            }
            
            // Move to next step or finish
            if (this.currentStep < this.steps.length - 1) {
                this.currentStep++;
                this.updateUI();
            } else {
                // Final step - enable add to cart
                this.updateSidebar();
            }
        },
        
        prevStep: function() {
            if (this.currentStep > 0) {
                this.currentStep--;
                this.updateUI();
            }
        },
        
        goToStep: function(stepIndex) {
            if (stepIndex >= 0 && stepIndex < this.steps.length) {
                this.currentStep = stepIndex;
                this.updateUI();
            }
        },
        
        updateUI: function() {
            // Update step visibility
            $('.msbb-step-products').hide();
            $('.msbb-step-products[data-step="' + this.currentStep + '"]').show();
            
            // Update navigation buttons
            if (this.currentStep === 0) {
                $('.msbb-btn-prev').hide();
            } else {
                $('.msbb-btn-prev').show();
            }
            
            if (this.currentStep === this.steps.length - 1) {
                $('.msbb-btn-next').text('FINISH');
            } else {
                $('.msbb-btn-next').text('NEXT →');
            }
            
            // Update step navigation
            $('.msbb-step-nav').removeClass('active');
            $('.msbb-step-nav[data-step="' + this.currentStep + '"]').addClass('active');
            
            // Update progress bar
            var progress = ((this.currentStep + 1) / this.steps.length) * 100;
            $('.msbb-progress-fill').css('width', progress + '%');
            
            // Update step counts
            this.updateStepCounts();
            
            // Update sidebar
            this.updateSidebar();
            
            // Restore selection for current step
            this.restoreStepSelection();
        },
        
        updateStepCounts: function() {
            var self = this;
            $('.msbb-step-nav').each(function() {
                var stepIndex = $(this).data('step');
                var count = self.selectedProducts.filter(p => p.step === stepIndex).length;
                var maxProducts = self.steps[stepIndex].max_products;
                $(this).find('.step-count').text('(' + count + '/' + maxProducts + ')');
            });
        },
        
        restoreStepSelection: function() {
            // Find product selected for current step
            var selectedProduct = this.selectedProducts.find(p => p.step === this.currentStep);
            
            if (selectedProduct) {
                var productCard = $('.msbb-product-card[data-product-id="' + selectedProduct.id + '"]');
                productCard.find('input[type="radio"]').prop('checked', true);
                productCard.addClass('selected').siblings().removeClass('selected');
            }
        },
        
        updateSidebar: function() {
            var self = this;
            
            // Update selected products list
            var html = '';
            this.selectedProducts.forEach(function(product) {
                html += '<div class="msbb-selected-product" data-product-id="' + product.id + '">';
                html += '<img src="' + product.image + '" alt="' + product.name + '">';
                html += '<div class="msbb-selected-product-info">';
                html += '<h5>' + product.name + '</h5>';
                html += '<div class="price">L.E ' + product.price.toFixed(2) + '</div>';
                html += '</div>';
                html += '<button class="msbb-remove-product">&times;</button>';
                html += '</div>';
            });
            $('.msbb-selected-products').html(html);
            
            // Calculate totals
            var subtotal = this.selectedProducts.reduce((sum, p) => sum + p.price, 0);
            var discountPercent = this.calculateDiscount();
            var discountAmount = (subtotal * discountPercent) / 100;
            var total = subtotal - discountAmount;
            
            // Update discount display
            $('.current-discount').text(discountPercent + '%');
            this.updateDiscountMarkers(this.selectedProducts.length);
            
            // Update totals
            $('.subtotal-amount').text('L.E ' + subtotal.toFixed(2));
            $('.discount-value').text('L.E ' + discountAmount.toFixed(2));
            $('.total-amount').text('L.E ' + total.toFixed(2));
            
            // Update add to cart button
            var productCount = this.selectedProducts.length;
            if (productCount > 0) {
                $('.msbb-btn-add-cart').prop('disabled', false)
                    .text('(' + productCount + ') ADD TO CART');
            } else {
                $('.msbb-btn-add-cart').prop('disabled', true)
                    .text('(0) ADD TO CART');
            }
        },
        
        calculateDiscount: function() {
            var productCount = this.selectedProducts.length;
            var discount = 0;
            
            // Sort discounts by product count descending
            var sortedDiscounts = this.discountStructure.slice().sort((a, b) => b.products - a.products);
            
            for (var i = 0; i < sortedDiscounts.length; i++) {
                if (productCount >= sortedDiscounts[i].products) {
                    discount = sortedDiscounts[i].discount;
                    break;
                }
            }
            
            return discount;
        },
        
        updateDiscountMarkers: function(productCount) {
            $('.discount-marker').removeClass('active');
            $('.discount-marker').each(function() {
                var markerProducts = parseInt($(this).data('products'));
                if (productCount >= markerProducts) {
                    $(this).addClass('active');
                }
            });
        },
        
        removeProduct: function(productId) {
            this.selectedProducts = this.selectedProducts.filter(p => p.id !== productId);
            this.updateStepCounts();
            this.updateSidebar();
        },
        
        extractPrice: function(priceText) {
            // Extract numeric value from price text
            var match = priceText.match(/[\d,]+\.?\d*/);
            if (match) {
                return parseFloat(match[0].replace(/,/g, ''));
            }
            return 0;
        },
        
        addToCart: function() {
            if (this.selectedProducts.length === 0) {
                alert('Please select at least one product');
                return;
            }
            
            var self = this;
            var button = $('.msbb-btn-add-cart');
            var originalText = button.text();
            
            button.prop('disabled', true).text('Adding...');
            
            $.ajax({
                url: msbbFrontend.ajax_url,
                type: 'POST',
                data: {
                    action: 'add_bundle_to_cart',
                    nonce: msbbFrontend.nonce,
                    products: JSON.stringify(this.selectedProducts)
                },
                success: function(response) {
                    if (response.success) {
                        alert('Products added to cart successfully!');
                        // Optionally redirect to cart
                        window.location.href = response.data.cart_url;
                    } else {
                        alert('Error: ' + response.data);
                        button.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    button.prop('disabled', false).text(originalText);
                }
            });
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        if ($('.msbb-bundle-builder').length > 0) {
            BundleBuilder.init();
        }
    });
    
})(jQuery);