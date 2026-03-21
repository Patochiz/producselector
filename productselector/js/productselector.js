/**
 * ProductSelector JavaScript Module - VERSION AMÉLIORÉE AVEC TRI PAR PRIX
 * Copyright (C) 2024 Patrick
 * 
 * Amélioration : Indicateurs visuels pour les produits avec prix
 */

var ProductSelector = (function() {
    'use strict';
    
    var config = {
        moduleUrl: '/custom/productselector',
        ajaxUrl: '/custom/productselector/ajax/get_products.php',
        showStock: true,
        showPrices: true,
        expandFirstLevel: false,
        showLegend: true // NOUVEAU : Afficher la légende des indicateurs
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
        currentView: 'categories'
    };
    
    /**
     * Initialize the module
     */
    function init() {
        // Load configuration from DOM if available
        if (window.PRODUCTSELECTOR_CONFIG) {
            Object.assign(config, window.PRODUCTSELECTOR_CONFIG);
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
        header.innerHTML = `
            <h3>Sélection de produit</h3>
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
     * NOUVELLE FONCTION : Créer la légende des indicateurs
     */
    function createLegend() {
        if (!config.showLegend) return '';
        
        return `
            <div class="productselector-legend">
                <div class="productselector-legend-item">
                    <span class="productselector-legend-color has-price"></span>
                    <span>Produits avec prix (en priorité)</span>
                </div>
                <div class="productselector-legend-item">
                    <span class="productselector-legend-color no-price"></span>
                    <span>Produits sans prix</span>
                </div>
                <div class="productselector-legend-item">
                    <span>💰</span>
                    <span style="margin-left: 5px;">Produit avec prix</span>
                </div>
            </div>
        `;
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
        
        // Marquer que nous sommes dans la vue catégories
        state.currentView = 'categories';
        
        var html = createLegend(); // NOUVEAU : Ajouter la légende
        html += '<div class="productselector-tree">';
        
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
     * FONCTION AMÉLIORÉE : Vérifier si un produit a un prix valide
     */
    function hasValidPrice(product) {
        if (!product.prices || !Array.isArray(product.prices)) {
            return false;
        }
        
        return product.prices.some(function(price) {
            return price && typeof price.price === 'number' && price.price > 0;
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
     * FONCTION AMÉLIORÉE : Rendre un seul produit avec indicateurs visuels
     * @param {Object} product - Données du produit
     */
    function renderSingleProduct(product) {
        var isExpanded = state.expandedProducts[product.id] || false;
        var hasPrices = product.prices && product.prices.length > 1;
        var hasPrice = hasValidPrice(product);
        
        // NOUVEAU : Classes CSS pour distinguer les produits avec/sans prix
        var priceClass = hasPrice ? 'has-price' : 'no-price';
        
        var html = '<li class="productselector-product ' + priceClass + (isExpanded ? ' expanded' : '') + '" id="product-' + product.id + '">';
        html += '<div class="productselector-product-header">';
        
        // Expand button if multiple prices
        if (hasPrices) {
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
        
        // Action button or price for simple product
        if (!hasPrices && product.prices && product.prices.length > 0) {
            var price = product.prices[0];
            html += '<div class="productselector-product-action">';
            
            if (config.showPrices && hasPrice) {
                html += '<span class="productselector-product-price">' + formatPrice(price.price) + ' €</span>';
            }
            
            // NOUVEAU : Texte différent selon la disponibilité du prix
            var buttonText = hasPrice ? 'Sélectionner' : 'Sélectionner (sans prix)';
            var buttonClass = 'button productselector-select-btn';
            if (!hasPrice) {
                buttonClass += ' button-secondary'; // Style différent pour les produits sans prix
            }
            
            html += '<button type="button" class="' + buttonClass + '" ';
            html += 'onclick="ProductSelector.selectProduct(' + product.id + ', \'' + escapeHtml(product.ref) + '\', 0)">';
            html += buttonText + '</button>';
            html += '</div>';
        }
        
        html += '</div>';
        
        // Expanded price list
        if (hasPrices && isExpanded) {
            html += '<div class="productselector-price-list" id="price-list-' + product.id + '">';
            
            product.prices.forEach(function(price, index) {
                html += '<div class="productselector-price-item">';
                
                // Price label
                html += '<div class="productselector-price-info">';
                html += '<span class="productselector-price-label">' + escapeHtml(price.label) + '</span>';
                
                if (price.discount > 0) {
                    html += '<span class="productselector-price-discount">-' + price.discount + '%</span>';
                }
                
                if (config.showPrices && price.price > 0) {
                    html += '<span class="productselector-price-value">' + formatPrice(price.price) + ' € HT</span>';
                    html += '<span class="productselector-price-ttc">' + formatPrice(price.price_ttc) + ' € TTC</span>';
                } else if (price.price <= 0) {
                    html += '<span class="productselector-price-value" style="color: #dc3545;">Prix non défini</span>';
                }
                
                html += '</div>';
                
                // Select button
                var priceButtonText = (price.price > 0) ? 'Sélectionner' : 'Sélectionner (sans prix)';
                var priceButtonClass = 'button button-small productselector-select-btn';
                if (price.price <= 0) {
                    priceButtonClass += ' button-secondary';
                }
                
                html += '<button type="button" class="' + priceButtonClass + '" ';
                html += 'onclick="ProductSelector.selectProduct(' + product.id + ', \'' + escapeHtml(product.ref) + '\', ' + index + ')">';
                html += priceButtonText + '</button>';
                
                html += '</div>';
            });
            
            html += '</div>';
        }
        
        html += '</li>';
        
        return html;
    }
    
    /**
     * Trouver un produit par ID
     */
    function findProductById(productId) {
        // Chercher d'abord dans les catégories
        for (var catId in state.products) {
            var found = state.products[catId].find(p => p.id == productId);
            if (found) {
                return found;
            }
        }
        
        // Puis chercher dans les résultats de recherche
        if (state.searchResults && state.searchResults.length > 0) {
            var found = state.searchResults.find(p => p.id == productId);
            if (found) {
                return found;
            }
        }
        
        return null;
    }
    
    /**
     * Toggle product expansion (pour multiple prices)
     */
    function toggleProduct(productId) {
        // Mettre à jour l'état
        state.expandedProducts[productId] = !state.expandedProducts[productId];
        
        var product = findProductById(productId);
        
        if (!product) {
            console.error('Produit non trouvé pour toggle:', productId);
            return;
        }
        
        // Re-rendre seulement ce produit
        var productElement = document.getElementById('product-' + productId);
        if (productElement) {
            productElement.outerHTML = renderSingleProduct(product);
        } else {
            console.warn('Élément produit non trouvé dans le DOM, fallback vers re-rendu complet');
            if (state.currentView === 'search') {
                var content = document.getElementById('productselector-content');
                var searchTerm = document.getElementById('productselector-search').value;
                content.innerHTML = createLegend() + 
                                  '<div class="productselector-search-results">' + 
                                  '<h4>Résultats de recherche pour "' + escapeHtml(searchTerm) + '"</h4>' +
                                  renderProducts(state.searchResults) + 
                                  '</div>';
            } else {
                renderCategories();
            }
        }
    }
    
    /**
     * Select a product and fill the form
     */
    function selectProduct(productId, productRef, priceIndex) {
        var product = findProductById(productId);
        
        if (!product) {
            showError('Produit non trouvé');
            return;
        }
        
        // Get the selected price
        var selectedPrice = product.prices[priceIndex] || product.prices[0];
        
        // Fill the product selector
        if (state.targetSelector) {
            // If it's a select2 or similar
            if ($(state.targetSelector).hasClass('select2-hidden-accessible')) {
                $(state.targetSelector).val(productId).trigger('change');
            } else {
                // Standard select
                $(state.targetSelector).val(productId);
                
                // Trigger change event for Dolibarr's JS
                $(state.targetSelector).trigger('change');
            }
            
            // If there's a quantity field and we have a minimum quantity
            if (selectedPrice.qty_min > 1) {
                var qtyField = $('input[name="qty"]').first();
                if (qtyField.length && qtyField.val() < selectedPrice.qty_min) {
                    qtyField.val(selectedPrice.qty_min);
                }
            }
            
            // If there's a discount field and we have a discount
            if (selectedPrice.discount > 0) {
                var discountField = $('input[name="remise_percent"]').first();
                if (discountField.length) {
                    discountField.val(selectedPrice.discount);
                }
            }
        }
        
        // Close the popup
        close();
    }
    
    /**
     * FONCTION AMÉLIORÉE : Search products avec légende
     */
    function search() {
        var searchTerm = document.getElementById('productselector-search').value;
        
        if (searchTerm.length < 2) {
            // Revenir à la vue catégories si recherche vide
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
                state.searchResults = data.products || [];
                state.currentView = 'search';
                
                if (state.searchResults.length === 0) {
                    content.innerHTML = createLegend() + '<div class="productselector-no-products">Aucun produit trouvé</div>';
                } else {
                    content.innerHTML = createLegend() + 
                                      '<div class="productselector-search-results">' + 
                                      '<h4>Résultats de recherche pour "' + escapeHtml(searchTerm) + '"</h4>' +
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
        search: search
    };
})();

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ProductSelector.init);
} else {
    ProductSelector.init();
}
