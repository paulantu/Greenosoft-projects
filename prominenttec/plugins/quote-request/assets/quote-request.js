jQuery(document).ready(function($) {
    const QuoteManager = {
        storageKey: 'quote_list',
        
        init: function() {
            this.bindEvents();
            this.loadQuoteList();
        },
        
        bindEvents: function() {
            // Add to quote button - use multiple selectors to catch all possible buttons
            $(document).on('click', '.quote-btn, .elementor-quote-button', this.addToQuote.bind(this));
            
            // Remove from quote
            $(document).on('click', '.remove-quote-item', this.removeFromQuote.bind(this));
            
            // Submit quote request
            $(document).on('click', '#submit-quote-btn', this.openQuoteModal.bind(this));
            
            // Modal events
            $(document).on('click', '.quote-close, #cancel-quote', this.closeQuoteModal.bind(this));
            $(document).on('click', '.quote-modal', function(e) {
                if (e.target === this) {
                    QuoteManager.closeQuoteModal();
                }
            });
            
            // Form submission
            $(document).on('submit', '#quote-form', this.submitQuoteRequest.bind(this));
        },
        
        addToQuote: function(e) {
            e.preventDefault();
            const $btn = $(e.target);
            
            // Make sure we have the button element, not a child element
            const $button = $btn.hasClass('quote-btn') || $btn.hasClass('elementor-quote-button') ? $btn : $btn.closest('.quote-btn, .elementor-quote-button');
            
            const productId = $button.data('product-id');
            
            console.log('Adding to quote - Product ID:', productId);
            console.log('Button element:', $button);
            
            if (!productId) {
                console.error('No product ID found on button:', $button);
                this.showAlert('error', 'No product ID found. Please check the button configuration.');
                return;
            }
            
            // Check if already in quote
            const quoteList = this.getQuoteList();
            if (quoteList.some(item => item.id == productId)) {
                this.showAlert('warning', quote_ajax.messages.already_added);
                return;
            }
            
            // Disable button temporarily
            const originalText = $button.text();
            $button.prop('disabled', true).text('Adding...');
            
            console.log('AJAX URL:', quote_ajax.ajax_url);
            console.log('Nonce:', quote_ajax.nonce);
            
            $.ajax({
                url: quote_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'add_to_quote',
                    product_id: productId,
                    nonce: quote_ajax.nonce
                },
                success: function(response) {
                    console.log('AJAX Success Response:', response);
                    if (response.success) {
                        // Get product data
                        const productData = QuoteManager.getProductData($button);
                        
                        // Add to storage
                        quoteList.push(productData);
                        localStorage.setItem(QuoteManager.storageKey, JSON.stringify(quoteList));
                        
                        // Update UI
                        QuoteManager.loadQuoteList();
                        QuoteManager.showAlert('success', response.data.message);
                        
                        $button.text('Added to Quote').addClass('added');
                        setTimeout(() => {
                            $button.text(originalText).removeClass('added');
                        }, 3000);
                    } else {
                        console.error('AJAX Error Response:', response);
                        QuoteManager.showAlert('error', response.data.message || quote_ajax.messages.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Request Failed:', {
                        xhr: xhr,
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    QuoteManager.showAlert('error', 'Request failed: ' + error);
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        },
        
        removeFromQuote: function(e) {
            e.preventDefault();
            const productId = $(e.target).data('product-id');
            
            $.ajax({
                url: quote_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'remove_from_quote',
                    product_id: productId,
                    nonce: quote_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Remove from storage
                        let quoteList = QuoteManager.getQuoteList();
                        quoteList = quoteList.filter(item => item.id != productId);
                        localStorage.setItem(QuoteManager.storageKey, JSON.stringify(quoteList));
                        
                        // Update UI
                        QuoteManager.loadQuoteList();
                        QuoteManager.showAlert('info', response.data.message);
                    }
                }
            });
        },
        
        getProductData: function($btn) {
            // Find the actual button element if we were passed a child
            const $button = $btn.hasClass('quote-btn') || $btn.hasClass('elementor-quote-button') ? $btn : $btn.closest('.quote-btn, .elementor-quote-button');
            const productId = $button.data('product-id');
            
            // Try to find product container
            const $product = $button.closest('.product, .summary, article, .elementor-widget-container');
            
            // Try to get product name from various possible locations
            let productName = '';
            if ($product.find('.woocommerce-loop-product__title').length) {
                productName = $product.find('.woocommerce-loop-product__title').text();
            } else if ($product.find('.product_title').length) {
                productName = $product.find('.product_title').text();
            } else if ($product.find('.entry-title').length) {
                productName = $product.find('.entry-title').text();
            } else if ($('h1.product_title').length) {
                productName = $('h1.product_title').text();
            } else if ($('h1.entry-title').length) {
                productName = $('h1.entry-title').text();
            } else if ($('h1').length) {
                productName = $('h1').first().text();
            } else {
                productName = 'Product #' + productId;
            }
            
            // Try to get product URL
            let productUrl = '';
            if ($product.find('.woocommerce-loop-product__link').length) {
                productUrl = $product.find('.woocommerce-loop-product__link').attr('href');
            } else {
                productUrl = window.location.href;
            }
            
            // Try to get product image
            let productImage = '';
            if ($product.find('.wp-post-image').length) {
                productImage = $product.find('.wp-post-image').attr('src');
            } else if ($('.wp-post-image').length) {
                productImage = $('.wp-post-image').first().attr('src');
            }
            
            return {
                id: productId,
                name: productName.trim(),
                url: productUrl,
                image: productImage
            };
        },
        
        getQuoteList: function() {
            const stored = localStorage.getItem(this.storageKey);
            return stored ? JSON.parse(stored) : [];
        },
        
        loadQuoteList: function() {
            const $container = $('#quote-items');
            if (!$container.length) return;
            
            const quoteList = this.getQuoteList();
            
            if (quoteList.length === 0) {
                $container.html('<p class="no-quotes">No products in your quote list yet.</p>');
                $('#quote-actions').hide();
                return;
            }
            
            let html = '<div class="quote-items-list">';
            
            quoteList.forEach(function(item) {
                html += `
                    <div class="quote-item" data-product-id="${item.id}">
                        <div class="quote-item-content">
                            ${item.image ? `<div class="quote-item-image"><img src="${item.image}" alt="${item.name}"></div>` : ''}
                            <div class="quote-item-details">
                                <h4><a href="${item.url}" target="_blank">${item.name}</a></h4>
                                <p class="quote-item-url">${item.url}</p>
                            </div>
                            <div class="quote-item-actions">
                                <button type="button" class="remove-quote-item" data-product-id="${item.id}">×</button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            $container.html(html);
            $('#quote-actions').show();
        },
        
        openQuoteModal: function(e) {
            e.preventDefault();
            const quoteList = this.getQuoteList();
            
            if (quoteList.length === 0) {
                this.showAlert('warning', 'Please add some products to your quote list first.');
                return;
            }
            
            $('#quote-modal').show();
        },
        
        closeQuoteModal: function() {
            $('#quote-modal').hide();
            $('#quote-form')[0].reset();
        },
        
        submitQuoteRequest: function(e) {
            e.preventDefault();
            
            const $form = $('#quote-form');
            const $submitBtn = $form.find('button[type="submit"]');
            
            const formData = {
                name: $('#quote-name').val(),
                email: $('#quote-email').val(),
                message: $('#quote-message').val(),
                products: JSON.stringify(this.getQuoteList())
            };
            
            if (!formData.name || !formData.email) {
                this.showAlert('error', 'Please fill in all required fields.');
                return;
            }
            
            $submitBtn.prop('disabled', true).text('Sending...');
            
            $.ajax({
                url: quote_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'submit_quote_request',
                    nonce: quote_ajax.nonce,
                    ...formData
                },
                success: function(response) {
                    if (response.success) {
                        QuoteManager.showAlert('success', response.data.message);
                        QuoteManager.closeQuoteModal();
                        
                        // Clear quote list
                        localStorage.removeItem(QuoteManager.storageKey);
                        QuoteManager.loadQuoteList();
                    } else {
                        QuoteManager.showAlert('error', response.data.message || quote_ajax.messages.quote_error);
                    }
                },
                error: function() {
                    QuoteManager.showAlert('error', quote_ajax.messages.quote_error);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).text('Send Quote Request');
                }
            });
        },
        
        showAlert: function(type, message) {
            const $alertContainer = $('#quote-alerts');
            if (!$alertContainer.length) {
                $('body').append('<div id="quote-alerts"></div>');
            }
            
            const alertClass = 'quote-alert quote-alert-' + type;
            const alertHtml = `
                <div class="${alertClass}">
                    <span class="alert-message">${message}</span>
                    <button type="button" class="alert-close">×</button>
                </div>
            `;
            
            const $alert = $(alertHtml);
            $('#quote-alerts').append($alert);
            
            // Auto remove after 5 seconds
            setTimeout(function() {
                $alert.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
            
            // Manual close
            $alert.find('.alert-close').on('click', function() {
                $alert.fadeOut(function() {
                    $(this).remove();
                });
            });
        }
    };
    
    // Initialize the quote manager
    QuoteManager.init();
    
    // Update quote button states on page load
    $(window).on('load', function() {
        const quoteList = QuoteManager.getQuoteList();
        $('.quote-btn').each(function() {
            const productId = $(this).data('product-id');
            if (quoteList.some(item => item.id == productId)) {
                $(this).text('In Quote List').addClass('in-quote');
            }
        });
    });
});