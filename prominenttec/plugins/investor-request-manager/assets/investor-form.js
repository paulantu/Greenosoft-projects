// Investor Form JavaScript - assets/investor-form.js

jQuery(document).ready(function($) {
    'use strict';

    const InvestorForm = {
        init: function() {
            this.bindEvents();
            this.initValidation();
        },

        bindEvents: function() {
            $('#investor-form').on('submit', this.handleSubmit.bind(this));
            $('.investor-form input, .investor-form select, .investor-form textarea').on('blur', this.validateField.bind(this));
            $('.investor-form input, .investor-form select, .investor-form textarea').on('input', this.clearFieldError.bind(this));
            $('.investor-form input[type="tel"]').on('input', this.formatPhoneNumber.bind(this));
        },

        initValidation: function() {
            // Add real-time validation indicators
            $('.investor-form input, .investor-form select, .investor-form textarea').each(function() {
                $(this).on('focus', function() {
                    $(this).closest('.form-group').addClass('focused');
                }).on('blur', function() {
                    $(this).closest('.form-group').removeClass('focused');
                });
            });
        },

        validateField: function(e) {
            const $field = $(e.target);
            const $formGroup = $field.closest('.form-group');
            const fieldName = $field.attr('name');
            const fieldValue = $field.val().trim();

            this.clearFieldError($field);

            let isValid = true;
            let errorMessage = '';

            switch (fieldName) {
                case 'name':
                    if (!fieldValue) {
                        errorMessage = 'Full name is required.';
                        isValid = false;
                    } else if (fieldValue.length < 2) {
                        errorMessage = 'Name must be at least 2 characters long.';
                        isValid = false;
                    } else if (!/^[a-zA-Z\s'-]+$/.test(fieldValue)) {
                        errorMessage = 'Name can only contain letters, spaces, hyphens, and apostrophes.';
                        isValid = false;
                    }
                    break;

                case 'email':
                    if (!fieldValue) {
                        errorMessage = 'Email address is required.';
                        isValid = false;
                    } else if (!this.isValidEmail(fieldValue)) {
                        errorMessage = 'Please enter a valid email address.';
                        isValid = false;
                    }
                    break;

                case 'phone':
                    if (!fieldValue) {
                        errorMessage = 'Phone number is required.';
                        isValid = false;
                    } else if (!this.isValidPhone(fieldValue)) {
                        errorMessage = 'Please enter a valid phone number.';
                        isValid = false;
                    }
                    break;

                case 'subject':
                    if (!fieldValue) {
                        errorMessage = 'Please select an investment type.';
                        isValid = false;
                    }
                    break;

                case 'message':
                    if (!fieldValue) {
                        errorMessage = 'Investment details are required.';
                        isValid = false;
                    } else if (fieldValue.length < 20) {
                        errorMessage = 'Please provide at least 20 characters describing your investment needs.';
                        isValid = false;
                    } else if (fieldValue.length > 2000) {
                        errorMessage = 'Message must be less than 2000 characters.';
                        isValid = false;
                    }
                    break;

                case 'consent':
                    if (!$field.is(':checked')) {
                        errorMessage = 'You must agree to the privacy policy to proceed.';
                        isValid = false;
                    }
                    break;
            }

            if (!isValid) {
                this.showFieldError($formGroup, errorMessage);
            } else {
                this.showFieldSuccess($formGroup);
            }

            return isValid;
        },

        validateForm: function() {
            let isFormValid = true;
            const $form = $('#investor-form');

            // Validate all required fields
            $form.find('input[required], select[required], textarea[required]').each((index, field) => {
                const $field = $(field);
                if (!this.validateField({ target: field })) {
                    isFormValid = false;
                }
            });

            // Check consent checkbox separately
            const $consent = $('#investor-consent');
            if (!$consent.is(':checked')) {
                this.showFieldError($consent.closest('.form-group'), 'You must agree to the privacy policy to proceed.');
                isFormValid = false;
            }

            return isFormValid;
        },

        handleSubmit: function(e) {
            e.preventDefault();
            
            this.clearGeneralMessages();

            if (!this.validateForm()) {
                this.showGeneralError('Please correct the errors above before submitting.');
                this.scrollToFirstError();
                return;
            }

            this.submitForm();
        },

        submitForm: function() {
            const $form = $('#investor-form');
            const $submitBtn = $('.investor-submit-btn');
            const formData = this.getFormData();

            // Show loading state
            $submitBtn.addClass('loading').prop('disabled', true);

            $.ajax({
                url: investor_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'submit_investment_request',
                    nonce: investor_ajax.nonce,
                    ...formData
                },
                success: (response) => {
                    if (response.success) {
                        this.showSuccess(response.data.message || investor_ajax.messages.success);
                        $form[0].reset();
                        this.clearAllErrors();
                    } else {
                        this.showGeneralError(response.data.message || investor_ajax.messages.error);
                    }
                },
                error: () => {
                    this.showGeneralError(investor_ajax.messages.error);
                },
                complete: () => {
                    $submitBtn.removeClass('loading').prop('disabled', false);
                }
            });
        },

        getFormData: function() {
            const $form = $('#investor-form');
            return {
                name: $('#investor-name').val().trim(),
                email: $('#investor-email').val().trim(),
                phone: $('#investor-phone').val().trim(),
                subject: $('#investor-subject').val(),
                message: $('#investor-message').val().trim(),
                consent: $('#investor-consent').is(':checked') ? 1 : 0
            };
        },

        showFieldError: function($formGroup, message) {
            $formGroup.addClass('has-error');
            $formGroup.find('.error-message').text(message).show();
        },

        showFieldSuccess: function($formGroup) {
            $formGroup.removeClass('has-error');
            $formGroup.find('.error-message').hide();
        },

        clearFieldError: function(field) {
            const $field = $(field.target || field);
            const $formGroup = $field.closest('.form-group');
            $formGroup.removeClass('has-error');
            $formGroup.find('.error-message').hide();
        },

        clearAllErrors: function() {
            $('.form-group').removeClass('has-error');
            $('.error-message').hide();
        },

        showSuccess: function(message) {
            const $successMsg = $('.success-message');
            $successMsg.text(message).show();
            this.scrollToMessage($successMsg);
        },

        showGeneralError: function(message) {
            const $errorMsg = $('.error-message-general');
            $errorMsg.text(message).show();
            this.scrollToMessage($errorMsg);
        },

        clearGeneralMessages: function() {
            $('.success-message, .error-message-general').hide();
        },

        scrollToFirstError: function() {
            const $firstError = $('.form-group.has-error').first();
            if ($firstError.length) {
                $('html, body').animate({
                    scrollTop: $firstError.offset().top - 100
                }, 500);
                $firstError.find('input, select, textarea').first().focus();
            }
        },

        scrollToMessage: function($element) {
            if ($element.length) {
                $('html, body').animate({
                    scrollTop: $element.offset().top - 100
                }, 500);
            }
        },

        isValidEmail: function(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        },

        isValidPhone: function(phone) {
            // Remove all non-digit characters for validation
            const cleanPhone = phone.replace(/\D/g, '');
            // Accept phone numbers with 10-15 digits
            return cleanPhone.length >= 10 && cleanPhone.length <= 15;
        },

        formatPhoneNumber: function(e) {
            const $field = $(e.target);
            let value = $field.val().replace(/\D/g, '');
            
            // Limit to 15 digits
            if (value.length > 15) {
                value = value.substr(0, 15);
            }
            
            // Format US phone numbers
            if (value.length >= 10) {
                if (value.length === 10) {
                    value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
                } else if (value.length === 11 && value.startsWith('1')) {
                    value = value.replace(/(\d{1})(\d{3})(\d{3})(\d{4})/, '+$1 ($2) $3-$4');
                } else {
                    // International format
                    value = '+' + value;
                }
            }
            
            $field.val(value);
        }
    };

    // Initialize the form when DOM is ready
    InvestorForm.init();

    // Handle Elementor popup integration
    $(document).on('elementor/popup/show', function() {
        // Reinitialize form if it's in a popup
        if ($('#investor-form').length) {
            InvestorForm.init();
        }
    });

    // Accessibility improvements
    $(document).on('keydown', function(e) {
        // ESC key closes error messages
        if (e.keyCode === 27) {
            $('.success-message, .error-message-general').fadeOut();
        }
    });

    // Auto-resize textarea
    $(document).on('input', '#investor-message', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });

    // Character counter for message field
    $('#investor-message').on('input', function() {
        const maxLength = 2000;
        const currentLength = $(this).val().length;
        const remaining = maxLength - currentLength;
        
        let $counter = $(this).siblings('.char-counter');
        if (!$counter.length) {
            $counter = $('<div class="char-counter"></div>');
            $(this).after($counter);
        }
        
        $counter.text(`${currentLength}/${maxLength} characters`);
        
        if (remaining < 100) {
            $counter.css('color', remaining < 0 ? '#ef4444' : '#f59e0b');
        } else {
            $counter.css('color', '#6b7280');
        }
    });
});

// Add CSS for character counter
jQuery(document).ready(function($) {
    if (!$('#investor-char-counter-style').length) {
        $('<style id="investor-char-counter-style">')
            .text(`
                .char-counter {
                    font-size: 12px;
                    color: #6b7280;
                    text-align: right;
                    margin-top: 5px;
                    font-weight: 500;
                }
            `)
            .appendTo('head');
    }
});