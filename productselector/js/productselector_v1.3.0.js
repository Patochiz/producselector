/**
 * ProductSelector JavaScript Module - VERSION CORRIGÉE v1.3.0
 * Copyright (C) 2024 Patrick
 * 
 * CORRECTIONS v1.3.0 :
 * - Support produits sans prix (affichage "aucun prix configuré")
 * - Amélioration affichage prix fournisseurs (nom, référence, délai)
 * - Priorisation visuelle du fournisseur du document
 * - Gestion intelligente des sélecteurs multiples (select + input)
 * - Interface plus claire avec messages explicites
 */

var ProductSelector = (function() {
    'use strict';
    
    var config = {
        moduleUrl: '/custom/productselector',
        ajaxUrl: '/custom/productselector/ajax/get_products.php',
        showStock: true,
        showPrices: true,
        expandFirstLevel: false,
        version: '1.3.0'
    };
    
    var state = {
        isOpen: false,
        categories: [],
        products: {},
        searchResults: [],
        expandedCategories: {},
        expandedProducts: {},
        targetSelector: null,
        socid: 0,
        type: 'customer',
        context: '',
        currentView: 'categories',
        selectorType: 'unknown'  // NOUVEAU v1.3.0
    };
    
    /**
     * Initialize the module
     */
    function init() {
        // Load configuration from DOM if available
        if (window.PRODUCTSELECTOR_CONFIG) {
            Object.assign(config, window.PRODUCTSELECTOR_CONFIG);
        }
        
        if (config.debug) {
            console.log('ProductSelector v1.3.0 initialized');
        }
    }
    
    /**
     * Open the product selector popup
     */
    function open(options) {
        if (state.isOpen) return;
        
        // Update state with options
        state.targetSelector = options.targetSelector || null;
        state.socid = options.socid || 0;
        state.type = options.type || 'customer';
        state.context = options.context || '';
        state.selectorType = options.selectorType || 'unknown';  // NOUVEAU v1.3.0
        
        if (config.debug) {
            console.log('ProductSelector v1.3.0: Opening with options:', options);
        }
        
        // Create popup
        createPopup();
        
        // Load categories
        loadCategories();
        
        state.isOpen = true;
    }
    
    /**
     * Close the popup
     */
    function close() {
        if (!state.isOpen) return;
        
        var popup = document.getElementById('productselector-popup');
        if (popup) {
            popup.remove();
        }
        
        state.isOpen = false;
        state.expandedCategories = {};
        state.expandedProducts = {};
        state.searchResults = [];
        state.currentView = 'categories';
    }
    
    /**
     * Create the popup HTML structure
     */
    function createPopup() {
        var popup = document.createElement('div');
        popup.id = 'productselector-popup';
        popup.className = 'productselector-popup';
        
        var overlay = document.createElement('div');
        overlay.className = 'productselector-overlay';
        overlay.onclick = close;
        
        var modal = document.createElement('div');
        modal.className = 'productselector-modal';
        
        var header = document.createElement('div');
        header.className = 'productselector-header';
        
        // AMÉLIORATION v1.3.0: Titre adapté selon le type
        var title = 'Sélection de produit';
        if (state.type === 'supplier') {
            title = 'Sélection de produit - Achat';
        }
        
        header.innerHTML = `
            <h3>${title}</h3>
            <div class="productselector-search">
                <input type="text" id="productselector-search" placeholder="Rechercher un produit..." />
                <button type="button" class="button" onclick="ProductSelector.search()">
                    <i class="fa fa-search"></i>
                </button>
            </div>
            <button type="button" class="productselector-close" onclick="ProductSelector.close()">
                <i class="fa fa-times"></i>
            </button>
        `;
        
        var content = document.createElement('div');
        content.className = 'productselector-content';
        content.id = 'productselector-content';
        content.innerHTML = '<div class="productselector-loading">Chargement...</div>';
        
        modal.appendChild(header);
        modal.appendChild(content);
        popup.appendChild(overlay);
        popup.appendChild(modal);
        
        document.body.appendChild(popup);
        
        // Add event listener for search on Enter key
        document.getElementById('productselector-search').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                search();
            }
        });
    }
    
    /**
     * Load categories from server
     */
    function loadCategories() {
        var formData = new FormData();
        formData.append('action', 'getcategories');
        formData.append('token', getToken());
        
        fetch(config.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                state.categories = data.categories;
                renderCategories();
            } else {
                showError(data.error || 'Erreur lors du chargement des catégories');
            }
        })
        .catch(error => {
            showError('Erreur réseau: ' + error.message);
        });
    }
    
    /**
     * Render categories tree
     */
    function renderCategories() {
        var content = document.getElementById('productselector-content');
        if (!content) return;
        
        state.currentView = 'categories';
        
        var html = '<div class="productselector-tree">';
        
        // First render special categories (uncategorized products)
        var specialCategories = state.categories.filter(cat => cat.is_special);
        specialCategories.forEach(function(cat) {
            html += renderSpecialCategory(cat);
        });
        
        // Then render regular categories tree
        html += renderCategoryLevel(0);
        html += '</div>';
        
        content.innerHTML = html;
        
        // Expand first level if configured
        if (config.expandFirstLevel) {
            state.categories.forEach(function(cat) {
                if ((cat.level === 0 || cat.is_special) && cat.has_products) {
                    toggleCategory(cat.id);
                }
            });
        }
    }
    
    /**
     * Render a special category (like uncategorized products)
     */
    function renderSpecialCategory(cat) {
        var isExpanded = state.expandedCategories[cat.id] || false;
        var html = '';
        
        html += '<ul class="productselector-level-special">';
        html += '<li class="productselector-category special' + (isExpanded ? ' expanded' : '') + '">';
        html += '<div class="productselector-category-header">';
        
        if (cat.has_products) {
            html += '<span class="productselector-toggle" onclick="ProductSelector.toggleCategory(' + cat.id + ')">';
            html += isExpanded ? '▼' : '▶';
            html += '</span>';
        } else {
            html += '<span class="productselector-toggle-empty"></span>';
        }
        
        html += '<span class="productselector-category-label" onclick="ProductSelector.toggleCategory(' + cat.id + ')">';
        html += escapeHtml(cat.label);
        html += '</span>';
        html += '</div>';
        
        if (isExpanded) {
            // Add info message for uncategorized products
            if (cat.id === -1) {
                html += '<div class="productselector-uncategorized-info">';
                html += 'Ces produits ne sont assignés à aucune catégorie.';
                html += '</div>';
            }
            
            // Render products if loaded
            if (state.products[cat.id]) {
                html += renderProducts(state.products[cat.id], cat.id);
            }
        }
        
        html += '</li>';
        html += '</ul>';
        
        return html;
    }
    
    /**
     * Render a category level recursively
     */
    function renderCategoryLevel(parentId, level = 0) {
        var html = '';
        var categories = state.categories.filter(cat => cat.parent_id == parentId && !cat.is_special);
        
        if (categories.length === 0) return '';
        
        html += '<ul class="productselector-level-' + level + '">';
        
        categories.forEach(function(cat) {
            var hasChildren = state.categories.some(c => c.parent_id == cat.id && !c.is_special);
            var isExpanded = state.expandedCategories[cat.id] || false;
            
            html += '<li class="productselector-category' + (isExpanded ? ' expanded' : '') + '">';
            html += '<div class="productselector-category-header">';
            
            if (hasChildren || cat.has_products) {
                html += '<span class="productselector-toggle" onclick="ProductSelector.toggleCategory(' + cat.id + ')">';
                html += isExpanded ? '▼' : '▶';
                html += '</span>';
            } else {
                html += '<span class="productselector-toggle-empty"></span>';
            }
            
            html += '<span class="productselector-category-label" onclick="ProductSelector.toggleCategory(' + cat.id + ')">';
            html += escapeHtml(cat.label);
            html += '</span>';
            html += '</div>';
            
            if (isExpanded) {
                // Render subcategories
                var subHtml = renderCategoryLevel(cat.id, level + 1);
                if (subHtml) {
                    html += subHtml;
                }
                
                // Render products if loaded
                if (state.products[cat.id]) {
                    html += renderProducts(state.products[cat.id], cat.id);
                }
            }
            
            html += '</li>';
        });
        
        html += '</ul>';
        
        return html;
    }
    
    /**
     * Toggle category expansion
     */
    function toggleCategory(catId) {
        var isExpanded = state.expandedCategories[catId] || false;
        
        if (!isExpanded) {
            // Expand category
            state.expandedCategories[catId] = true;
            
            // Load products if not already loaded
            if (!state.products[catId]) {
                loadProducts(catId);
            } else {
                renderCategories();
            }
        } else {
            // Collapse category
            state.expandedCategories[catId] = false;
            renderCategories();
        }
    }
    
    /**
     * Load products for a category
     */
    function loadProducts(catId) {
        var formData = new FormData();
        formData.append('action', 'getproducts');
        formData.append('catid', catId);
        formData.append('socid', state.socid);
        formData.append('type', state.type);
        formData.append('token', getToken());
        
        fetch(config.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                state.products[catId] = data.products;
                renderCategories();
            } else {
                showError(data.error || 'Erreur lors du chargement des produits');
            }
        })
        .catch(error => {
            showError('Erreur réseau: ' + error.message);
        });
    }
    
    /**
     * Render products list
     * @param {Array} products - Liste des produits
     * @param {Number} catId - ID de la catégorie (optionnel, pour identifier le conteneur)
     */
    function renderProducts(products, catId) {
        if (!products || products.length === 0) {
            return '<div class="productselector-no-products">Aucun produit dans cette catégorie</div>';
        }
        
        var containerId = catId ? 'products-container-' + catId : 'products-container';
        var html = '<ul class="productselector-products" id="' + containerId + '">';
        
        products.forEach(function(product) {
            html += renderSingleProduct(product);
        });
        
        html += '</ul>';
        
        return html;
    }
    
    /**
     * FONCTION CORRIGÉE v1.3.0: Rendre un seul produit avec gestion améliorée des prix
     */
    function renderSingleProduct(product) {
        var isExpanded = state.expandedProducts[product.id] || false;
        var hasPrices = product.prices && product.prices.length > 1;
        var hasValidPrices = product.has_price && product.prices && 
                            product.prices.some(p => !p.is_no_price);
        
        var html = '<li class="productselector-product' + (isExpanded ? ' expanded' : '') + 
                   (hasValidPrices ? '' : ' no-price') + '" id="product-' + product.id + '">';
        html += '<div class="productselector-product-header">';
        
        // CORRECTION v1.3.0: Expand button seulement si plusieurs prix valides
        if (hasPrices && hasValidPrices) {
            html += '<span class="productselector-product-toggle" onclick="ProductSelector.toggleProduct(' + product.id + ')">';
            html += isExpanded ? '▼' : '▶';
            html += '</span>';
        } else {
            html += '<span class="productselector-toggle-empty"></span>';
        }
        
        // Product info
        html += '<div class="productselector-product-info">';
        html += '<span class="productselector-product-ref">' + escapeHtml(product.ref) + '</span>';
        html += '<span class="productselector-product-label">' + escapeHtml(product.label) + '</span>';
        
        if (product.unit) {
            html += '<span class="productselector-product-unit">(' + escapeHtml(product.unit) + ')</span>';
        }
        
        if (config.showStock && product.stock !== null) {
            var stockClass = product.stock > 0 ? 'stock-ok' : 'stock-ko';
            html += '<span class="productselector-product-stock ' + stockClass + '">Stock: ' + product.stock + '</span>';
        }
        
        html += '</div>';
        
        // CORRECTION v1.3.0: Action selon le type de prix
        if (!hasValidPrices) {
            // Cas aucun prix : afficher message et bouton de sélection quand même
            var noPriceMsg = product.prices && product.prices[0] ? 
                            product.prices[0].label : 
                            'Aucun prix configuré';
            
            html += '<div class="productselector-product-action no-price">';
            html += '<span class="productselector-no-price-msg">' + escapeHtml(noPriceMsg) + '</span>';
            html += '<button type="button" class="button productselector-select-btn no-price-btn" ';
            html += 'onclick="ProductSelector.selectProduct(' + product.id + ', \'' + escapeHtml(product.ref) + '\', 0)">';
            html += 'Sélectionner quand même</button>';
            html += '</div>';
            
        } else if (!hasPrices && product.prices && product.prices.length > 0) {
            // Cas prix unique
            var price = product.prices[0];
            html += '<div class="productselector-product-action">';
            
            if (config.showPrices && !price.is_no_price) {
                html += '<span class="productselector-product-price">' + formatPrice(price.price) + ' €</span>';
            }
            
            // NOUVEAU v1.3.0: Afficher le fournisseur pour les prix fournisseurs
            if (price.supplier_name && state.type === 'supplier') {
                var supplierClass = price.is_document_supplier ? 'document-supplier' : '';
                html += '<span class="productselector-supplier-name ' + supplierClass + '">';
                html += '(' + escapeHtml(price.supplier_name);
                if (price.is_document_supplier) {
                    html += ' ★';
                }
                html += ')</span>';
            }
            
            html += '<button type="button" class="button productselector-select-btn" ';
            html += 'onclick="ProductSelector.selectProduct(' + product.id + ', \'' + escapeHtml(product.ref) + '\', 0)">';
            html += 'Sélectionner</button>';
            html += '</div>';
        }
        
        html += '</div>';
        
        // CORRECTION v1.3.0: Liste de prix étendue avec meilleur affichage
        if (hasPrices && hasValidPrices && isExpanded) {
            html += '<div class="productselector-price-list" id="price-list-' + product.id + '">';
            
            product.prices.forEach(function(price, index) {
                if (price.is_no_price) return; // Skip no-price entries in expanded view
                
                html += '<div class="productselector-price-item';
                if (price.is_document_supplier) {
                    html += ' document-supplier';
                }
                html += '">';
                
                // Price info
                html += '<div class="productselector-price-info">';
                html += '<div class="productselector-price-main">';
                html += '<span class="productselector-price-label">' + escapeHtml(price.label) + '</span>';
                
                if (price.discount > 0) {
                    html += '<span class="productselector-price-discount">-' + price.discount + '%</span>';
                }
                html += '</div>';
                
                // NOUVEAU v1.3.0: Référence fournisseur si disponible
                if (price.ref_fourn && state.type === 'supplier') {
                    html += '<div class="productselector-price-details">';
                    html += '<span class="productselector-ref-fourn">Réf: ' + escapeHtml(price.ref_fourn) + '</span>';
                    
                    // NOUVEAU v1.3.0: Délai de livraison si disponible
                    if (price.delivery_time_days && price.delivery_time_days > 0) {
                        html += '<span class="productselector-delivery-time">Délai: ' + price.delivery_time_days + ' jours</span>';
                    }
                    html += '</div>';
                }
                
                if (config.showPrices) {
                    html += '<div class="productselector-price-values">';
                    html += '<span class="productselector-price-value">' + formatPrice(price.price) + ' € HT</span>';
                    html += '<span class="productselector-price-ttc">' + formatPrice(price.price_ttc) + ' € TTC</span>';
                    html += '</div>';
                }
                
                html += '</div>';
                
                // Select button
                html += '<button type="button" class="button button-small productselector-select-btn" ';
                html += 'onclick="ProductSelector.selectProduct(' + product.id + ', \'' + escapeHtml(product.ref) + '\', ' + index + ')">';
                html += 'Sélectionner</button>';
                
                html += '</div>';
            });
            
            html += '</div>';
        }
        
        html += '</li>';
        
        return html;
    }
    
    /**
     * Find a product by ID (searches in categories AND search results)
     */
    function findProductById(productId) {
        // Search in categories first
        for (var catId in state.products) {
            var found = state.products[catId].find(p => p.id == productId);
            if (found) {
                return found;
            }
        }
        
        // Then search in search results
        if (state.searchResults && state.searchResults.length > 0) {
            var found = state.searchResults.find(p => p.id == productId);
            if (found) {
                return found;
            }
        }
        
        return null;
    }
    
    /**
     * Toggle product expansion (for multiple prices)
     */
    function toggleProduct(productId) {
        // Update state
        state.expandedProducts[productId] = !state.expandedProducts[productId];
        
        // Find product using enhanced function
        var product = findProductById(productId);
        
        if (!product) {
            console.error('ProductSelector v1.3.0: Produit non trouvé pour toggle:', productId);
            return;
        }
        
        // Re-render only this product
        var productElement = document.getElementById('product-' + productId);
        if (productElement) {
            // Replace product HTML
            productElement.outerHTML = renderSingleProduct(product);
        } else {
            console.warn('ProductSelector v1.3.0: Élément produit non trouvé dans le DOM, fallback vers re-rendu complet');
            // Fallback: according to current view
            if (state.currentView === 'search') {
                // Re-render search results
                var content = document.getElementById('productselector-content');
                var searchTerm = document.getElementById('productselector-search').value;
                content.innerHTML = '<div class="productselector-search-results">' + 
                                  '<h4>Résultats de recherche pour "' + escapeHtml(searchTerm) + '"</h4>' +
                                  renderProducts(state.searchResults) + 
                                  '</div>';
            } else {
                // Re-render categories
                renderCategories();
            }
        }
    }
    
    /**
     * FONCTION AMÉLIORÉE v1.3.0: Select a product and fill the form
     */
    function selectProduct(productId, productRef, priceIndex) {
        // Find product using enhanced function
        var product = findProductById(productId);
        
        if (!product) {
            showError('Produit non trouvé');
            return;
        }
        
        // Get the selected price (or default if no valid prices)
        var selectedPrice = null;
        if (product.prices && product.prices.length > 0) {
            selectedPrice = product.prices[priceIndex] || product.prices[0];
        }
        
        // AMÉLIORATION v1.3.0: Gestion adaptée selon le type de sélecteur
        if (state.targetSelector) {
            try {
                if (state.selectorType === 'select') {
                    // Standard select or select2
                    if ($(state.targetSelector).hasClass('select2-hidden-accessible')) {
                        $(state.targetSelector).val(productId).trigger('change');
                    } else {
                        $(state.targetSelector).val(productId);
                        $(state.targetSelector).trigger('change');
                    }
                } else if (state.selectorType === 'input' || state.selectorType === 'textarea') {
                    // Input text or textarea - fill with product reference or label
                    var fillValue = product.ref || product.label;
                    $(state.targetSelector).val(fillValue);
                    $(state.targetSelector).trigger('change');
                    
                    // Try to fill additional fields if they exist
                    fillAdditionalFields(product, selectedPrice);
                } else {
                    // Placeholder or unknown - try to find and fill best available field
                    fillGenericProductFields(product, selectedPrice);
                }
                
                // NOUVEAU v1.3.0: Gérer les champs liés (quantité, remise)
                if (selectedPrice && !selectedPrice.is_no_price) {
                    // Quantité minimum
                    if (selectedPrice.qty_min > 1) {
                        var qtyField = $('input[name="qty"], input[name="quantity"]').first();
                        if (qtyField.length && (!qtyField.val() || qtyField.val() < selectedPrice.qty_min)) {
                            qtyField.val(selectedPrice.qty_min);
                        }
                    }
                    
                    // Remise
                    if (selectedPrice.discount > 0) {
                        var discountField = $('input[name="remise_percent"], input[name="discount"]').first();
                        if (discountField.length) {
                            discountField.val(selectedPrice.discount);
                        }
                    }
                    
                    // Référence fournisseur (pour les documents fournisseurs)
                    if (selectedPrice.ref_fourn && state.type === 'supplier') {
                        var refFournField = $('input[name="ref_fourn"], input[name="supplier_ref"]').first();
                        if (refFournField.length) {
                            refFournField.val(selectedPrice.ref_fourn);
                        }
                    }
                }
                
            } catch (error) {
                console.error('ProductSelector v1.3.0: Erreur lors de la sélection:', error);
                showError('Erreur lors de la sélection du produit');
                return;
            }
        }
        
        if (config.debug) {
            console.log('ProductSelector v1.3.0: Produit sélectionné:', {
                product: product,
                selectedPrice: selectedPrice,
                selectorType: state.selectorType
            });
        }
        
        // Close the popup
        close();
    }
    
    /**
     * NOUVELLE FONCTION v1.3.0: Fill additional fields based on product data
     */
    function fillAdditionalFields(product, selectedPrice) {
        // Try to fill product label field
        var labelFields = $('input[name="product_label"], textarea[name="np_desc"]');
        if (labelFields.length && product.label) {
            labelFields.first().val(product.label);
        }
        
        // Try to fill description field
        var descFields = $('textarea[name="desc"], textarea[name="description"]');
        if (descFields.length && product.description) {
            descFields.first().val(product.description);
        }
        
        // Try to fill price fields
        if (selectedPrice && !selectedPrice.is_no_price && config.showPrices) {
            var priceFields = $('input[name="price"], input[name="pu_ht"]');
            if (priceFields.length) {
                priceFields.first().val(selectedPrice.price);
            }
        }
    }
    
    /**
     * NOUVELLE FONCTION v1.3.0: Fill generic product fields when no specific target
     */
    function fillGenericProductFields(product, selectedPrice) {
        // Try to find and fill any product-related field
        var productFields = [
            'input[name*="prod"]',
            'input[name*="product"]',
            'select[name*="prod"]',
            'select[name*="product"]'
        ];
        
        for (var i = 0; i < productFields.length; i++) {
            var field = $(productFields[i]).first();
            if (field.length) {
                if (field.is('select')) {
                    field.val(product.id).trigger('change');
                } else {
                    field.val(product.ref || product.label).trigger('change');
                }
                break;
            }
        }
    }
    
    /**
     * Search products
     */
    function search() {
        var searchTerm = document.getElementById('productselector-search').value;
        
        if (searchTerm.length < 2) {
            // Return to categories view if search is empty
            state.searchResults = [];
            state.currentView = 'categories';
            renderCategories();
            return;
        }
        
        var formData = new FormData();
        formData.append('action', 'search');
        formData.append('search', searchTerm);
        formData.append('socid', state.socid);
        formData.append('type', state.type);
        formData.append('token', getToken());
        
        var content = document.getElementById('productselector-content');
        content.innerHTML = '<div class="productselector-loading">Recherche...</div>';
        
        fetch(config.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Store search results
                state.searchResults = data.products || [];
                state.currentView = 'search';
                
                if (state.searchResults.length === 0) {
                    content.innerHTML = '<div class="productselector-no-products">Aucun produit trouvé</div>';
                } else {
                    // AMÉLIORATION v1.3.0: Affichage des résultats avec compteur
                    var resultHeader = '<h4>Résultats de recherche pour "' + escapeHtml(searchTerm) + '"</h4>';
                    resultHeader += '<p class="productselector-search-count">' + state.searchResults.length + ' produit(s) trouvé(s)</p>';
                    
                    content.innerHTML = '<div class="productselector-search-results">' + 
                                      resultHeader +
                                      renderProducts(state.searchResults) + 
                                      '</div>';
                }
            } else {
                showError(data.error || 'Erreur lors de la recherche');
            }
        })
        .catch(error => {
            showError('Erreur réseau: ' + error.message);
        });
    }
    
    /**
     * Get CSRF token
     */
    function getToken() {
        // Try to get token from different possible sources
        var token = '';
        
        // From meta tag
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            token = meta.getAttribute('content');
        }
        
        // From hidden input
        if (!token) {
            var input = document.querySelector('input[name="token"]');
            if (input) {
                token = input.value;
            }
        }
        
        // From global variable
        if (!token && window.token) {
            token = window.token;
        }
        
        return token;
    }
    
    /**
     * Show error message
     */
    function showError(message) {
        var content = document.getElementById('productselector-content');
        if (content) {
            content.innerHTML = '<div class="productselector-error">' + escapeHtml(message) + '</div>';
        } else {
            alert(message);
        }
    }
    
    /**
     * Format price
     */
    function formatPrice(price) {
        return parseFloat(price).toFixed(2).replace('.', ',');
    }
    
    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Public API
    return {
        init: init,
        open: open,
        close: close,
        toggleCategory: toggleCategory,
        toggleProduct: toggleProduct,
        selectProduct: selectProduct,
        search: search,
        version: config.version
    };
})();

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ProductSelector.init);
} else {
    ProductSelector.init();
}