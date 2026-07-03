/**
 * WC Product Popup Pro - Frontend JavaScript
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 *
 * Uses vanilla JavaScript - no jQuery dependency.
 */
(function () {
    'use strict';

    // =========================================================================
    // DOM References
    // =========================================================================
    const doc = document;
    const body = doc.body;
    const params = window.wcppp_params || {};

    // Cache these on first open.
    let overlay = null;
    let container = null;
    let closeBtn = null;
    let contentEl = null;
    let loaderTemplate = null;
    let isOpen = false;
    let currentProductId = null;
    let lastFocusedEl = null;

    // =========================================================================
    // Utility Functions
    // =========================================================================

    /**
     * Get or create DOM references.
     */
    function getElements() {
        if (!overlay) {
            overlay = doc.getElementById('wcppp-popup-overlay');
            container = doc.getElementById('wcppp-popup-container');
            closeBtn = doc.getElementById('wcppp-close-popup');
            contentEl = doc.getElementById('wcppp-popup-content');
            loaderTemplate = doc.getElementById('wcppp-loader-template');
        }
    }

    /**
     * Escape HTML to prevent XSS.
     */
    function escapeHtml(str) {
        const div = doc.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    /**
     * Show loading spinner.
     */
    function showLoader() {
        getElements();
        if (!contentEl || !loaderTemplate) {
            return;
        }
        const clone = loaderTemplate.content.cloneNode(true);
        contentEl.innerHTML = '';
        contentEl.appendChild(clone);
    }

    /**
     * Show a message in the cart message area.
     */
    function showCartMessage(message, type) {
        const msgEl = doc.querySelector('.wcppp-cart-message');
        if (!msgEl) {
            return;
        }
        msgEl.textContent = message;
        msgEl.className = 'wcppp-cart-message ' + type;
    }

    // =========================================================================
    // Popup Open / Close
    // =========================================================================

    /**
     * Open the popup.
     */
    function openPopup(productId) {
        getElements();

        if (!overlay || !productId) {
            return;
        }

        // Save last focused element for focus trap.
        lastFocusedEl = doc.activeElement;

        currentProductId = productId;
        isOpen = true;

        // Show overlay.
        overlay.style.display = '';
        overlay.setAttribute('aria-hidden', 'false');
        body.classList.add('wcppp-popup-open');

        // Show loader.
        showLoader();

        // Focus the container for keyboard navigation.
        if (container) {
            container.focus();
        }

        // Fetch product data.
        fetchProduct(productId);
    }

    /**
     * Close the popup.
     */
    function closePopup() {
        getElements();

        if (!overlay) {
            return;
        }

        isOpen = false;
        currentProductId = null;
        overlay.style.display = 'none';
        overlay.setAttribute('aria-hidden', 'true');
        body.classList.remove('wcppp-popup-open');

        // Clear content after animation.
        if (contentEl) {
            contentEl.innerHTML = '';
        }

        // Restore focus.
        if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
            lastFocusedEl.focus();
        }

        // Dispatch custom event.
        doc.dispatchEvent(new CustomEvent('wcppp_popup_closed'));
    }

    // =========================================================================
    // AJAX Requests
    // =========================================================================

    /**
     * Make an AJAX request.
     */
    function ajaxRequest(action, data) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('nonce', params.nonce || '');

        for (const key in data) {
            if (data.hasOwnProperty(key)) {
                formData.append(key, data[key]);
            }
        }

        return fetch(params.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Network error: ' + response.status);
            }
            return response.json();
        });
    }

    /**
     * Fetch product data and render popup content.
     */
    function fetchProduct(productId) {
        ajaxRequest('wcppp_get_product', {
            product_id: productId
        }).then(function (response) {
            if (!response.success || !response.data) {
                throw new Error(response.data?.message || params.i18n?.error || 'Error loading product.');
            }

            renderProduct(response.data);
        }).catch(function (error) {
            if (contentEl) {
                contentEl.innerHTML =
                    '<div class="wcppp-loader-wrapper">' +
                    '<p style="color: var(--wcppp-error-color, #dc3232);">' +
                    escapeHtml(error.message || params.i18n?.error || 'Something went wrong.') +
                    '</p></div>';
            }
        });
    }

    /**
     * Render product content in the popup.
     */
    function renderProduct(data) {
        if (!contentEl) {
            return;
        }

        var html = data.product_html || '';

        // Append upsells.
        if (data.upsells_html) {
            html += data.upsells_html;
        }

        // Append FBT.
        if (data.fbt_html) {
            html += data.fbt_html;
        }

        // Append related if no upsells/FBT.
        if (!data.upsells_html && !data.fbt_html && data.related_html) {
            html += data.related_html;
        }

        contentEl.innerHTML = html;
        contentEl.scrollTop = 0;

        // Bind events for the new content.
        bindProductEvents(data);

        // Dispatch custom event.
        doc.dispatchEvent(new CustomEvent('wcppp_product_loaded', {
            detail: { productId: data.product_id }
        }));
    }

    // =========================================================================
    // Product Interaction Events
    // =========================================================================

    /**
     * Bind events for product content inside the popup.
     */
    function bindProductEvents(data) {
        // Gallery thumbnail switching.
        bindGalleryEvents();

        // Quantity +/- buttons.
        bindQuantityEvents();

        // Variation selects for variable products.
        bindVariationEvents(data);

        // Add to cart button.
        bindAddToCartEvent();

        // Card-level add to cart buttons (upsells/FBT/related).
        bindCardAddToCartEvents();
    }

    /**
     * Bind gallery thumbnail clicks.
     */
    function bindGalleryEvents() {
        var thumbs = contentEl.querySelectorAll('.wcppp-thumb');
        var mainImg = contentEl.querySelector('.wcppp-main-image-img');

        if (!thumbs.length || !mainImg) {
            return;
        }

        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                var fullSrc = this.getAttribute('data-full-src');

                if (fullSrc) {
                    // Add switching class for transition.
                    mainImg.classList.add('switching');

                    // Update main image.
                    setTimeout(function () {
                        mainImg.src = fullSrc;
                        mainImg.classList.remove('switching');
                    }, 150);
                }

                // Update active class.
                thumbs.forEach(function (t) {
                    t.classList.remove('active');
                });
                this.classList.add('active');
            });

            // Keyboard accessibility.
            thumb.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        });
    }

    /**
     * Bind quantity +/- buttons.
     */
    function bindQuantityEvents() {
        var qtyInput = contentEl.querySelector('.wcppp-quantity');
        var minusBtn = contentEl.querySelector('.wcppp-qty-minus');
        var plusBtn = contentEl.querySelector('.wcppp-qty-plus');

        if (!qtyInput) {
            return;
        }

        var min = parseInt(qtyInput.getAttribute('min') || 1, 10);
        var max = parseInt(qtyInput.getAttribute('max') || 9999, 10);
        var step = parseInt(qtyInput.getAttribute('step') || 1, 10);

        if (minusBtn) {
            minusBtn.addEventListener('click', function () {
                var current = parseInt(qtyInput.value, 10) || min;
                var newVal = Math.max(current - step, min);
                qtyInput.value = newVal;
                qtyInput.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        if (plusBtn) {
            plusBtn.addEventListener('click', function () {
                var current = parseInt(qtyInput.value, 10) || min;
                var newVal = Math.min(current + step, max);
                qtyInput.value = newVal;
                qtyInput.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    }

    /**
     * Bind variation select events for variable products.
     */
    function bindVariationEvents(data) {
        var variationSelects = contentEl.querySelectorAll('.wcppp-variation-select');
        if (!variationSelects.length) {
            return;
        }

        // Get variation data from inline script.
        var scriptEl = contentEl.querySelector('[id^="wcppp-variation-data-"]');
        var variationData = {};
        if (scriptEl) {
            try {
                variationData = JSON.parse(scriptEl.textContent);
            } catch (e) {
                variationData = {};
            }
        }

        var variationIdInput = contentEl.querySelector('input[name="wcppp_variation_id"]');
        var priceEl = contentEl.querySelector('.wcppp-variation-price');
        var availabilityEl = contentEl.querySelector('.wcppp-variation-availability');
        var addToCartBtn = contentEl.querySelector('.wcppp-add-to-cart-btn');
        var mainImg = contentEl.querySelector('.wcppp-main-image-img');

        function updateVariation() {
            // Build attributes key.
            var attrs = {};
            variationSelects.forEach(function (select) {
                if (select.value) {
                    attrs[select.getAttribute('data-attribute_name')] = select.value;
                }
            });

            // Find matching variation.
            var found = false;
            for (var varId in variationData) {
                if (!variationData.hasOwnProperty(varId)) {
                    continue;
                }

                var varAttrs = variationData[varId].attributes;
                var match = true;
                for (var key in varAttrs) {
                    if (varAttrs.hasOwnProperty(key) && attrs[key] !== varAttrs[key]) {
                        match = false;
                        break;
                    }
                }

                if (match) {
                    found = true;
                    var varInfo = variationData[varId];

                    // Update price.
                    if (priceEl) {
                        priceEl.innerHTML = varInfo.price_html;
                    }

                    // Update availability.
                    if (availabilityEl) {
                        availabilityEl.innerHTML = varInfo.availability_html;
                    }

                    // Update add to cart button.
                    if (addToCartBtn) {
                        if (varInfo.is_in_stock && varInfo.is_purchasable) {
                            addToCartBtn.disabled = false;
                            addToCartBtn.textContent = addToCartBtn.getAttribute('data-original-text') ||
                                (params.settings?.add_to_cart_text || 'Add to Cart');
                        } else {
                            addToCartBtn.disabled = true;
                            addToCartBtn.textContent = params.i18n?.out_of_stock || 'Out of stock';
                        }
                    }

                    // Update variation ID hidden input.
                    if (variationIdInput) {
                        variationIdInput.value = varId;
                    }

                    // Update main image if variation has one.
                    if (varInfo.image && mainImg) {
                        mainImg.classList.add('switching');
                        setTimeout(function () {
                            mainImg.src = varInfo.image;
                            mainImg.classList.remove('switching');
                        }, 150);
                    }

                    break;
                }
            }

            if (!found && addToCartBtn) {
                addToCartBtn.disabled = true;
            }
        }

        // Bind change event to all variation selects.
        variationSelects.forEach(function (select) {
            select.addEventListener('change', updateVariation);
        });

        // Store original button text.
        if (addToCartBtn) {
            addToCartBtn.setAttribute('data-original-text', addToCartBtn.textContent.trim());
        }

        // Initial update.
        updateVariation();
    }

    /**
     * Bind Add to Cart form submission.
     */
    function bindAddToCartEvent() {
        var form = contentEl.querySelector('.wcppp-cart-form');
        var addToCartBtn = contentEl.querySelector('.wcppp-add-to-cart-btn');

        if (!form || !addToCartBtn) {
            return;
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var productId = parseInt(addToCartBtn.getAttribute('data-product-id'), 10);
            var quantity = 1;
            var variationId = 0;
            var variation = {};

            // Get quantity.
            var qtyInput = form.querySelector('.wcppp-quantity');
            if (qtyInput) {
                quantity = parseInt(qtyInput.value, 10) || 1;
            }

            // Get variation data.
            var varIdInput = form.querySelector('input[name="wcppp_variation_id"]');
            if (varIdInput) {
                variationId = parseInt(varIdInput.value, 10) || 0;
            }

            var varSelects = form.querySelectorAll('.wcppp-variation-select');
            varSelects.forEach(function (select) {
                if (select.value) {
                    variation[select.getAttribute('data-attribute_name')] = select.value;
                }
            });

            // For variable products, check selection.
            if (varSelects.length > 0 && !variationId) {
                showCartMessage(params.i18n?.select_options || 'Please select product options.', 'error');
                return;
            }

            // Disable button, show loading.
            addToCartBtn.disabled = true;
            addToCartBtn.classList.add('loading');
            var originalText = addToCartBtn.textContent;
            addToCartBtn.textContent = params.i18n?.adding || 'Adding...';

            // AJAX add to cart.
            ajaxRequest('wcppp_add_to_cart', {
                product_id: productId,
                quantity: quantity,
                variation_id: variationId,
                variation: JSON.stringify(variation)
            }).then(function (response) {
                if (!response.success) {
                    throw new Error(response.data?.message || params.i18n?.error || 'Could not add to cart.');
                }

                // Show toast notification.
                var toastMsg = (response.data.product_name || params.i18n?.product || 'Product')
                    + ' — ' + (params.i18n?.added_to_cart || 'Added to cart!');
                showToast(toastMsg, 'success');

                // Restore button state.
                addToCartBtn.disabled = false;
                addToCartBtn.classList.remove('loading');
                addToCartBtn.textContent = originalText;

                // Update cart fragments.
                updateCartFragments(response.data.fragments || {});

                // Redirect if setting enabled.
                if (params.settings?.redirect_after_cart === 'yes') {
                    window.location.href = params.cart_url;
                    return;
                }

                // Dispatch custom event for other scripts.
                doc.body.dispatchEvent(new CustomEvent('wcppp_added_to_cart', {
                    detail: response.data,
                    bubbles: true
                }));

                // Trigger WooCommerce native event if available.
                if (typeof doc.body.dispatchEvent === 'function') {
                    doc.body.dispatchEvent(new CustomEvent('added_to_cart', {
                        detail: { fragments: response.data.fragments || {} },
                        bubbles: true
                    }));
                }

            }).catch(function (error) {
                showCartMessage(error.message, 'error');
                addToCartBtn.disabled = false;
                addToCartBtn.classList.remove('loading');
                addToCartBtn.textContent = originalText;
            });
        });
    }

    // Track active toast timeout for cleanup.
    var toastTimer = null;

    /**
     * Show an auto-dismiss toast notification.
     */
    function showToast(message, type) {
        // Remove existing toast.
        dismissToast();

        var toast = doc.createElement('div');
        toast.className = 'wcppp-toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');

        var icon = type === 'error' ?
            '<svg class="wcppp-toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' :
            '<svg class="wcppp-toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';

        toast.innerHTML = icon +
            '<span class="wcppp-toast-text">' + escapeHtml(message) + '</span>' +
            '<button class="wcppp-toast-close" aria-label="' + (params.i18n?.close || 'Close') + '" type="button">&times;</button>';

        doc.body.appendChild(toast);

        // Trigger reflow for animation.
        toast.offsetHeight;
        toast.classList.add('wcppp-toast--visible');

        // Close button.
        var closeBtn = toast.querySelector('.wcppp-toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', dismissToast);
        }

        // Auto-dismiss.
        toastTimer = setTimeout(dismissToast, 2500);

        return toast;
    }

    /**
     * Dismiss the current toast.
     */
    function dismissToast() {
        if (toastTimer) {
            clearTimeout(toastTimer);
            toastTimer = null;
        }
        var toast = doc.querySelector('.wcppp-toast');
        if (toast) {
            toast.classList.remove('wcppp-toast--visible');
            setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 350);
        }
    }

    /**
     * Update cart fragments on the page.
     *
     * Supports three fragment value types:
     *   1. Plain string — treated as innerHTML replacement (legacy / standard).
     *   2. Object {selector, type:"attribute", name, value} — sets a single attribute.
     *   3. Object {selector, type:"text", value} — sets textContent only.
     */
    function updateCartFragments(fragments) {
        if (!fragments || typeof fragments !== 'object') {
            return;
        }

        var keys = Object.keys(fragments);
        if (!keys.length) {
            return;
        }

        keys.forEach(function (key) {
            var fragment = fragments[key];

            // --- Structured fragment (object) ---
            if (fragment && typeof fragment === 'object' && fragment.selector && fragment.type) {
                try {
                    var els = doc.querySelectorAll(fragment.selector);
                    els.forEach(function (el) {
                        if (fragment.type === 'attribute') {
                            // Set just the attribute; preserve all other attributes.
                            if (fragment.name) {
                                el.setAttribute(fragment.name, fragment.value);
                            }
                        } else if (fragment.type === 'text') {
                            // Update textContent only; preserve child elements.
                            el.textContent = fragment.value;
                        }
                    });
                } catch (e) {
                    // Silently skip invalid selectors.
                }
                return;
            }

            // --- Legacy string fragment ---
            if (typeof fragment !== 'string' || !fragment) {
                return;
            }

            try {
                var elements = doc.querySelectorAll(key);
                elements.forEach(function (el) {
                    var tempDiv = doc.createElement('div');
                    tempDiv.innerHTML = fragment;
                    var newEl = tempDiv.firstElementChild;

                    if (!newEl) {
                        // Plain text content — update textContent only.
                        el.textContent = tempDiv.textContent;
                        return;
                    }

                    if (newEl.tagName && el.tagName === newEl.tagName) {
                        el.innerHTML = newEl.innerHTML;

                        // Copy ONLY non-data attributes that the plugin owns,
                        // preserving any existing data-* attributes set by
                        // other plugins (Elementor, etc.).
                        Array.from(newEl.attributes).forEach(function (attr) {
                            // Skip data-* attributes from other plugins.
                            if (attr.name.indexOf('data-elementor') === 0 ||
                                attr.name.indexOf('data-widget_type') === 0 ||
                                attr.name.indexOf('data-id') === 0) {
                                return;
                            }
                            el.setAttribute(attr.name, attr.value);
                        });
                    }
                });
            } catch (e) {
                // Silently fail for invalid selectors.
            }
        });

        // Trigger WooCommerce's native fragment refresh event so that
        // other plugins (including Elementor) can react to the cart update
        // using their own handlers. We deliberately do NOT fire a generic
        // 'added_to_cart' event here — that event should only be dispatched
        // by the specific add-to-cart handler with the proper detail payload.
        if (typeof doc.body.dispatchEvent === 'function') {
            doc.body.dispatchEvent(new Event('wc_fragment_refresh'));
        }
    }

    /**
     * Bind Add to Cart for upsell/FBT/related product cards.
     */
    function bindCardAddToCartEvents() {
        var cardButtons = contentEl.querySelectorAll('.wcppp-card-add-to-cart');

        cardButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var productId = parseInt(this.getAttribute('data-product-id'), 10);
                if (!productId) {
                    return;
                }

                var originalText = this.textContent;
                this.disabled = true;
                this.textContent = params.i18n?.adding || 'Adding...';

                ajaxRequest('wcppp_add_to_cart', {
                    product_id: productId,
                    quantity: 1,
                    variation_id: 0,
                    variation: JSON.stringify({})
                }).then(function (response) {
                    if (response.success) {
                        var cardOriginalText = this.textContent;
                        this.textContent = params.i18n?.added || 'Added!';
                        this.classList.add('added');

                        // Show toast.
                        var cardToastMsg = (response.data.product_name || params.i18n?.product || 'Product')
                            + ' — ' + (params.i18n?.added_to_cart || 'Added to cart!');
                        showToast(cardToastMsg, 'success');

                        // Update cart fragments.
                        updateCartFragments(response.data.fragments || {});

                        // Dispatch events.
                        doc.body.dispatchEvent(new CustomEvent('wcppp_added_to_cart', {
                            detail: response.data,
                            bubbles: true
                        }));
                        doc.body.dispatchEvent(new CustomEvent('added_to_cart', {
                            detail: { fragments: response.data.fragments || {} },
                            bubbles: true
                        }));

                        setTimeout(function () {
                            this.textContent = originalText;
                            this.disabled = false;
                            this.classList.remove('added');
                        }.bind(this), 1500);

                    } else {
                        throw new Error(response.data?.message || 'Error');
                    }
                }.bind(this)).catch(function (error) {
                    this.textContent = originalText;
                    this.disabled = false;
                    // Silently handle error for card buttons.
                }.bind(this));
            });
        });
    }

    // =========================================================================
    // Event Listeners
    // =========================================================================

    /**
     * Initialize all event listeners.
     */
    function init() {
        // Delegate click on trigger buttons.
        doc.addEventListener('click', function (e) {
            var trigger = e.target.closest('.wcppp-trigger');
            if (!trigger) {
                return;
            }

            e.preventDefault();

            var productId = parseInt(trigger.getAttribute('data-product-id'), 10);
            if (productId) {
                openPopup(productId);
            }
        });

        // Close on overlay click.
        doc.addEventListener('click', function (e) {
            if (!isOpen) {
                return;
            }

            if (params.settings?.close_on_overlay === 'no') {
                return;
            }

            getElements();
            if (e.target === overlay) {
                closePopup();
            }
        });

        // Close on close button.
        doc.addEventListener('click', function (e) {
            var closeEl = e.target.closest('.wcppp-close');
            if (closeEl) {
                closePopup();
            }
        });

        // Close on ESC key.
        doc.addEventListener('keydown', function (e) {
            if (!isOpen) {
                return;
            }

            if (params.settings?.close_on_esc === 'no') {
                return;
            }

            if (e.key === 'Escape') {
                e.preventDefault();
                closePopup();
            }

            // Focus trap.
            if (e.key === 'Tab' && container) {
                trapFocus(e);
            }
        });
    }

    /**
     * Focus trap inside popup.
     */
    function trapFocus(e) {
        if (!container) {
            return;
        }

        var focusableSelectors = [
            'a[href]',
            'button:not([disabled])',
            'textarea:not([disabled])',
            'input:not([disabled]):not([type="hidden"])',
            'select:not([disabled])',
            '[tabindex]:not([tabindex="-1"])'
        ].join(', ');

        var focusable = container.querySelectorAll(focusableSelectors);
        var firstFocusable = focusable[0];
        var lastFocusable = focusable[focusable.length - 1];

        if (!firstFocusable) {
            e.preventDefault();
            return;
        }

        if (e.shiftKey) {
            // Shift + Tab.
            if (doc.activeElement === firstFocusable) {
                e.preventDefault();
                lastFocusable.focus();
            }
        } else {
            // Tab.
            if (doc.activeElement === lastFocusable) {
                e.preventDefault();
                firstFocusable.focus();
            }
        }
    }

    // =========================================================================
    // Initialize on DOM ready
    // =========================================================================
    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
