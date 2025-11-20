/**
 * Admin JavaScript
 * Save this as: assets/admin-script.js
 */

(function($) {
    'use strict';
    
    var stepIndex = $('.step-row').length;
    var discountIndex = $('.discount-row').length;
    
    // Add new step
    $('#add-step').on('click', function() {
        var html = `
            <div class="step-row" data-index="${stepIndex}">
                <div class="step-header">
                    <span class="dashicons dashicons-move"></span>
                    <strong>Step ${stepIndex + 1}</strong>
                    <button type="button" class="button-link delete-step" style="color: #b32d2e;">Remove</button>
                </div>
                <div class="step-content">
                    <div class="step-field">
                        <label>Step Name:</label>
                        <input type="text" name="steps[${stepIndex}][name]" value="" required />
                    </div>
                    <div class="step-field">
                        <label>Category/Product IDs (comma-separated):</label>
                        <input type="text" name="steps[${stepIndex}][product_ids]" value="" placeholder="e.g., 123,456,789" />
                    </div>
                    <div class="step-field">
                        <label>
                            <input type="checkbox" name="steps[${stepIndex}][required]" value="1" />
                            Required Step
                        </label>
                    </div>
                    <div class="step-field">
                        <label>Min Products:</label>
                        <input type="number" name="steps[${stepIndex}][min_products]" value="0" min="0" />
                    </div>
                    <div class="step-field">
                        <label>Max Products:</label>
                        <input type="number" name="steps[${stepIndex}][max_products]" value="1" min="1" />
                    </div>
                </div>
            </div>
        `;
        
        $('#steps-container').append(html);
        stepIndex++;
        updateStepNumbers();
    });
    
    // Delete step
    $(document).on('click', '.delete-step', function() {
        if (confirm('Are you sure you want to remove this step?')) {
            $(this).closest('.step-row').remove();
            updateStepNumbers();
        }
    });
    
    // Add new discount
    $('#add-discount').on('click', function() {
        var html = `
            <div class="discount-row">
                <label>When</label>
                <input type="number" name="discounts[${discountIndex}][products]" value="" min="1" required />
                <label>products selected, discount:</label>
                <input type="number" name="discounts[${discountIndex}][discount]" value="" min="0" max="100" step="0.01" required />
                <label>%</label>
                <button type="button" class="button-link delete-discount" style="color: #b32d2e;">Remove</button>
            </div>
        `;
        
        $('#discounts-container').append(html);
        discountIndex++;
    });
    
    // Delete discount
    $(document).on('click', '.delete-discount', function() {
        if (confirm('Are you sure you want to remove this discount tier?')) {
            $(this).closest('.discount-row').remove();
        }
    });
    
    // Update step numbers
    function updateStepNumbers() {
        $('.step-row').each(function(index) {
            $(this).attr('data-index', index);
            $(this).find('.step-header strong').text('Step ' + (index + 1));
            
            // Update input names
            $(this).find('input').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    var newName = name.replace(/steps\[\d+\]/, 'steps[' + index + ']');
                    $(this).attr('name', newName);
                }
            });
        });
        
        stepIndex = $('.step-row').length;
    }
    
    // Save settings
    $('#msbb-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var formData = form.serialize();
        
        // Add action and nonce
        formData += '&action=save_bundle_settings&nonce=' + msbbAdmin.nonce;
        
        // Show loading state
        form.addClass('msbb-loading');
        
        $.ajax({
            url: msbbAdmin.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                form.removeClass('msbb-loading');
                
                if (response.success) {
                    showMessage('Settings saved successfully!', 'success');
                } else {
                    showMessage('Error: ' + response.data, 'error');
                }
            },
            error: function() {
                form.removeClass('msbb-loading');
                showMessage('An error occurred. Please try again.', 'error');
            }
        });
    });
    
    // Show message
    function showMessage(message, type) {
        var messageHtml = '<div class="msbb-message ' + type + '">' + message + '</div>';
        
        // Remove existing messages
        $('.msbb-message').remove();
        
        // Add new message
        $('.msbb-admin-wrap h1').after(messageHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $('.msbb-message').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    // Make steps sortable (if jQuery UI is available)
    if ($.fn.sortable) {
        $('#steps-container').sortable({
            handle: '.dashicons-move',
            placeholder: 'step-placeholder',
            update: function() {
                updateStepNumbers();
            }
        });
    }
    
})(jQuery);