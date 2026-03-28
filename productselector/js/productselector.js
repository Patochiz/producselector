/**
 * ProductSelector JavaScript Module — Optimized
 * Copyright (C) 2024 Patrick
 *
 * Targeted DOM updates, product index, token cache, search debounce, memory-safe event handling
 */

var ProductSelector = (function() {
    'use strict';

    var config = {
        moduleUrl: '/custom/productselector',
        ajaxUrl: '/custom/productselector/ajax/get_products.php',
        showStock: true,
        showPrices: true,
        expandFirstLevel: false,
        showLegend: true,
        debug: false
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
        selectedCategoryId: null,
        activeTags: [],       // array of {id, label} for multi-tag filtering
        // Optimization: indexes
        childrenMap: {},      // parentId => [category, ...]
        productIndex: {},     // productId => product object
        loadingCategories: {} // catId => true while loading
    };

    var _cachedToken = null;
    var _searchDebounceTimer = null;

    /**
     * Initialize the module
     */
    function init() {
        if (window.PRODUCTSELECTOR_CONFIG) {
            Object.assign(config, window.PRODUCTSELECTOR_CONFIG);
        }
    }

    /**
     * Open the product selector popup
     */
    function open(options) {
        if (state.isOpen) return;

        state.targetSelector = options.targetSelector || null;
        state.socid = options.socid || 0;
        state.type = options.type || 'customer';
        state.context = options.context || '';

        createPopup();
        loadCategories();

        state.isOpen = true;
    }

    /**
     * Close the popup — clean up all references
     */
    function close() {
        if (!state.isOpen) return;

        var popup = document.getElementById('productselector-popup');
        if (popup) {
            popup.remove();
        }

        // Clear debounce timer
        if (_searchDebounceTimer) {
            clearTimeout(_searchDebounceTimer);
            _searchDebounceTimer = null;
        }

        state.isOpen = false;
        state.expandedCategories = {};
        state.expandedProducts = {};
        state.searchResults = [];
        state.currentView = 'categories';
        state.selectedCategoryId = null;
        state.activeTags = [];
        state.loadingCategories = {};
    }

    /**
     * Create the popup HTML structure — uses event delegation (no per-element listeners to leak)
     */
    function createPopup() {
        var popup = document.createElement('div');
        popup.id = 'productselector-popup';
        popup.className = 'productselector-popup';

        var overlay = document.createElement('div');
        overlay.className = 'productselector-overlay';

        var modal = document.createElement('div');
        modal.className = 'productselector-modal';

        var header = document.createElement('div');
        header.className = 'productselector-header';
        header.innerHTML = '<h3>Sélection de produit</h3>' +
            '<div class="productselector-search">' +
            '<input type="text" id="productselector-search" placeholder="Rechercher un produit..." />' +
            '<button type="button" class="button" data-action="search">' +
            '<i class="fa fa-search"></i>' +
            '</button>' +
            '</div>' +
            '<button type="button" class="productselector-close" data-action="close">' +
            '<i class="fa fa-times"></i>' +
            '</button>';

        var contentWrapper = document.createElement('div');
        contentWrapper.className = 'productselector-content-wrapper';

        var panelLeft = document.createElement('div');
        panelLeft.className = 'productselector-panel-left';
        panelLeft.id = 'productselector-panel-left';
        panelLeft.innerHTML = '<div class="productselector-loading">Chargement...</div>';

        var panelRight = document.createElement('div');
        panelRight.className = 'productselector-panel-right';
        panelRight.id = 'productselector-panel-right';
        panelRight.innerHTML = '<div class="productselector-placeholder">Sélectionnez une catégorie pour afficher les produits</div>';

        contentWrapper.appendChild(panelLeft);
        contentWrapper.appendChild(panelRight);

        modal.appendChild(header);
        modal.appendChild(contentWrapper);
        popup.appendChild(overlay);
        popup.appendChild(modal);
        document.body.appendChild(popup);

        // Single delegated event handler for the whole popup
        popup.addEventListener('click', handlePopupClick);

        // Search input: Enter key + debounced input
        var searchInput = document.getElementById('productselector-search');
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                if (_searchDebounceTimer) clearTimeout(_searchDebounceTimer);
                search();
            }
        });
        searchInput.addEventListener('input', function() {
            if (_searchDebounceTimer) clearTimeout(_searchDebounceTimer);
            var val = searchInput.value;
            if (val.length < 2) {
                // If cleared, restore category view in right panel
                _searchDebounceTimer = setTimeout(function() {
                    if (state.currentView === 'search') {
                        state.searchResults = [];
                        state.currentView = 'categories';
                        if (state.selectedCategoryId && state.products[state.selectedCategoryId]) {
                            renderProductPanel(state.selectedCategoryId);
                        } else {
                            var panelRight = document.getElementById('productselector-panel-right');
                            if (panelRight) {
                                panelRight.innerHTML = '<div class="productselector-placeholder">Sélectionnez une catégorie pour afficher les produits</div>';
                            }
                        }
                    }
                }, 300);
            } else {
                _searchDebounceTimer = setTimeout(search, 300);
            }
        });
    }

    /**
     * Delegated click handler for the popup — replaces all inline onclick handlers
     */
    function handlePopupClick(e) {
        var target = e.target;

        // Walk up to find actionable element
        var actionEl = target.closest('[data-action]');
        if (actionEl) {
            var action = actionEl.getAttribute('data-action');
            if (action === 'close') {
                close();
                return;
            }
            if (action === 'search') {
                if (_searchDebounceTimer) clearTimeout(_searchDebounceTimer);
                search();
                return;
            }
            if (action === 'select-category') {
                selectCategory(parseInt(actionEl.getAttribute('data-catid'), 10));
                return;
            }
            if (action === 'add-tag') {
                addTag(parseInt(actionEl.getAttribute('data-catid'), 10));
                return;
            }
            if (action === 'remove-tag') {
                removeTag(parseInt(actionEl.getAttribute('data-catid'), 10));
                return;
            }
            if (action === 'clear-tags') {
                clearTags();
                return;
            }
            if (action === 'toggle-category') {
                toggleCategory(parseInt(actionEl.getAttribute('data-catid'), 10));
                return;
            }
            if (action === 'toggle-product') {
                toggleProduct(parseInt(actionEl.getAttribute('data-productid'), 10));
                return;
            }
            if (action === 'select-product') {
                selectProduct(
                    parseInt(actionEl.getAttribute('data-productid'), 10),
                    actionEl.getAttribute('data-productref'),
                    parseInt(actionEl.getAttribute('data-priceindex'), 10)
                );
                return;
            }
        }

        // Overlay click = close
        if (target.classList.contains('productselector-overlay')) {
            close();
        }
    }

    /**
     * Create the legend HTML
     */
    function createLegend() {
        if (!config.showLegend) return '';

        return '<div class="productselector-legend">' +
            '<div class="productselector-legend-item">' +
            '<span class="productselector-legend-color has-price"></span>' +
            '<span>Produits avec prix (en priorité)</span>' +
            '</div>' +
            '<div class="productselector-legend-item">' +
            '<span class="productselector-legend-color no-price"></span>' +
            '<span>Produits sans prix</span>' +
            '</div>' +
            '</div>';
    }

    // -----------------------------------------------------------------------
    // Category index helpers
    // -----------------------------------------------------------------------

    /**
     * Build children map from flat category array — O(n) once, then O(1) lookups
     */
    function buildCategoryIndex() {
        state.childrenMap = {};
        state.categories.forEach(function(cat) {
            if (cat.is_special) return;
            var pid = cat.parent_id || 0;
            if (!state.childrenMap[pid]) {
                state.childrenMap[pid] = [];
            }
            state.childrenMap[pid].push(cat);
        });
    }

    /**
     * Index a product for O(1) lookup by ID
     */
    function indexProducts(products) {
        products.forEach(function(p) {
            state.productIndex[p.id] = p;
        });
    }

    /**
     * Find product by ID — O(1)
     */
    function findProductById(productId) {
        if (state.productIndex[productId]) {
            return state.productIndex[productId];
        }
        // Fallback: search results
        if (state.searchResults && state.searchResults.length > 0) {
            for (var i = 0; i < state.searchResults.length; i++) {
                if (state.searchResults[i].id == productId) return state.searchResults[i];
            }
        }
        return null;
    }

    // -----------------------------------------------------------------------
    // Data loading
    // -----------------------------------------------------------------------

    function loadCategories() {
        var formData = new FormData();
        formData.append('action', 'getcategories');
        formData.append('token', getToken());

        fetch(config.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                state.categories = data.categories;
                buildCategoryIndex();
                renderCategories();
            } else {
                showError(data.error || 'Erreur lors du chargement des catégories');
            }
        })
        .catch(function(error) {
            showError('Erreur réseau: ' + error.message);
        });
    }

    /**
     * Load products for a category — with double-click protection
     */
    function loadProducts(catId) {
        if (state.loadingCategories[catId]) return;
        state.loadingCategories[catId] = true;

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
        .then(function(response) { return response.json(); })
        .then(function(data) {
            delete state.loadingCategories[catId];
            if (data.success) {
                state.products[catId] = data.products;
                indexProducts(data.products);
                // Render in right panel if this category is still selected
                if (state.selectedCategoryId === catId) {
                    renderProductPanel(catId);
                }
            } else {
                showError(data.error || 'Erreur lors du chargement des produits');
            }
        })
        .catch(function(error) {
            delete state.loadingCategories[catId];
            showError('Erreur réseau: ' + error.message);
        });
    }

    // -----------------------------------------------------------------------
    // Rendering
    // -----------------------------------------------------------------------

    /**
     * Full render — only called on initial load or view switch
     */
    function renderCategories() {
        var panelLeft = document.getElementById('productselector-panel-left');
        if (!panelLeft) return;

        state.currentView = 'categories';

        var html = '<div class="productselector-tree">';

        // Special categories
        var specialCategories = state.categories.filter(function(cat) { return cat.is_special; });
        specialCategories.forEach(function(cat) {
            html += renderSpecialCategory(cat);
        });

        // Regular tree
        html += renderCategoryLevel(0, 0);
        html += '</div>';

        panelLeft.innerHTML = html;

        // Auto-expand first level if configured
        if (config.expandFirstLevel) {
            var firstSelected = false;
            state.categories.forEach(function(cat) {
                if ((cat.level === 0 || cat.is_special) && cat.has_products) {
                    state.expandedCategories[cat.id] = true;
                    if (!firstSelected) {
                        selectCategory(cat.id);
                        firstSelected = true;
                    }
                }
            });
            // Re-render tree with expanded state
            html = '<div class="productselector-tree">';
            specialCategories.forEach(function(cat) {
                html += renderSpecialCategory(cat);
            });
            html += renderCategoryLevel(0, 0);
            html += '</div>';
            panelLeft.innerHTML = html;
        }
    }

    function renderSpecialCategory(cat) {
        var isSelected = state.selectedCategoryId === cat.id;
        var html = '';

        html += '<ul class="productselector-level-special">';
        html += '<li class="productselector-category special' + (isSelected ? ' selected' : '') + '" data-catid="' + cat.id + '">';
        html += '<div class="productselector-category-header">';

        html += '<span class="productselector-toggle-empty"></span>';

        html += '<span class="productselector-category-label" data-action="select-category" data-catid="' + cat.id + '">';
        html += escapeHtml(cat.label);
        html += '</span>';

        html += '</div>';

        html += '</li></ul>';
        return html;
    }

    /**
     * Render category level — uses childrenMap for O(1) lookups instead of filter
     */
    function renderCategoryLevel(parentId, level) {
        var children = state.childrenMap[parentId];
        if (!children || children.length === 0) return '';

        var html = '<ul class="productselector-level-' + level + '">';

        children.forEach(function(cat) {
            var hasChildren = !!state.childrenMap[cat.id];
            var isExpanded = state.expandedCategories[cat.id] || false;
            var isSelected = state.selectedCategoryId === cat.id;
            var isTagged = isTagActive(cat.id);

            var classes = 'productselector-category';
            if (isExpanded) classes += ' expanded';
            if (isSelected) classes += ' selected';
            if (isTagged) classes += ' tagged';

            html += '<li class="' + classes + '" data-catid="' + cat.id + '">';
            html += '<div class="productselector-category-header">';

            if (hasChildren) {
                html += '<span class="productselector-toggle" data-action="toggle-category" data-catid="' + cat.id + '">';
                html += isExpanded ? '▼' : '▶';
                html += '</span>';
            } else {
                html += '<span class="productselector-toggle-empty"></span>';
            }

            html += '<span class="productselector-category-label" data-action="select-category" data-catid="' + cat.id + '">';
            html += escapeHtml(cat.label);
            html += '</span>';

            // Add tag button (+)
            html += '<button type="button" class="productselector-add-tag-btn' + (isTagged ? ' active' : '') + '" data-action="add-tag" data-catid="' + cat.id + '" title="Ajouter ce tag au filtre">+</button>';

            html += '</div>';

            if (isExpanded && hasChildren) {
                html += '<div class="productselector-category-body" id="cat-body-' + cat.id + '">';
                html += renderCategoryLevel(cat.id, level + 1);
                html += '</div>';
            }

            html += '</li>';
        });

        html += '</ul>';
        return html;
    }

    /**
     * Targeted update: re-render only the subcategories of a specific category
     */
    function updateCategoryContent(catId) {
        var catBody = document.getElementById('cat-body-' + catId);
        if (!catBody) {
            renderCategories();
            return;
        }

        var html = '';
        if (state.childrenMap[catId]) {
            html += renderCategoryLevel(catId, getCategoryLevel(catId) + 1);
        }

        catBody.innerHTML = html;
    }

    function findCategory(catId) {
        for (var i = 0; i < state.categories.length; i++) {
            if (state.categories[i].id == catId) return state.categories[i];
        }
        return null;
    }

    function getCategoryLevel(catId) {
        var cat = findCategory(catId);
        return cat ? (cat.level || 0) : 0;
    }

    // -----------------------------------------------------------------------
    // Category selection — loads products in right panel
    // -----------------------------------------------------------------------

    function selectCategory(catId) {
        if (catId === state.selectedCategoryId) return;

        state.selectedCategoryId = catId;

        // Update visual highlight in tree
        var prev = document.querySelector('.productselector-category.selected');
        if (prev) prev.classList.remove('selected');

        var curr = document.querySelector('[data-catid="' + catId + '"].productselector-category');
        if (curr) curr.classList.add('selected');

        // Clear search input if text present
        var searchInput = document.getElementById('productselector-search');
        if (searchInput && searchInput.value.length > 0) {
            searchInput.value = '';
            state.searchResults = [];
            state.currentView = 'categories';
        }

        // If multi-tag mode is active, don't override — keep multi-tag results
        if (state.activeTags.length > 0) return;

        // Load or render products in right panel
        var panelRight = document.getElementById('productselector-panel-right');
        if (state.products[catId]) {
            renderProductPanel(catId);
        } else {
            if (panelRight) {
                panelRight.innerHTML = '<div class="productselector-loading">Chargement des produits...</div>';
            }
            loadProducts(catId);
        }
    }

    /**
     * Render products for the selected category in the right panel
     */
    function renderProductPanel(catId) {
        var panelRight = document.getElementById('productselector-panel-right');
        if (!panelRight) return;

        var products = state.products[catId];
        var cat = findCategory(catId);
        var catLabel = cat ? escapeHtml(cat.label) : 'Catégorie';

        var html = '<h3 class="productselector-panel-header">' + catLabel + '</h3>';
        html += createLegend();

        if (cat && cat.id === -1) {
            html += '<div class="productselector-uncategorized-info">Ces produits ne sont assignés à aucune catégorie.</div>';
        }

        if (products && products.length > 0) {
            html += renderProducts(products, catId);
        } else {
            html += '<div class="productselector-no-products">Aucun produit dans cette catégorie</div>';
        }

        panelRight.innerHTML = html;
    }

    // -----------------------------------------------------------------------
    // Multi-tag filtering
    // -----------------------------------------------------------------------

    function isTagActive(catId) {
        for (var i = 0; i < state.activeTags.length; i++) {
            if (state.activeTags[i].id === catId) return true;
        }
        return false;
    }

    function addTag(catId) {
        // If already active, remove it (toggle behavior)
        if (isTagActive(catId)) {
            removeTag(catId);
            return;
        }

        var cat = findCategory(catId);
        if (!cat) return;

        state.activeTags.push({ id: cat.id, label: cat.label });

        // Update button visual in tree
        updateTagButtonState(catId, true);

        // Update category highlight
        var catLi = document.querySelector('[data-catid="' + catId + '"].productselector-category');
        if (catLi) catLi.classList.add('tagged');

        // Load products matching all active tags
        loadProductsByTags();
    }

    function removeTag(catId) {
        state.activeTags = state.activeTags.filter(function(t) { return t.id !== catId; });

        // Update button visual in tree
        updateTagButtonState(catId, false);

        // Update category highlight
        var catLi = document.querySelector('[data-catid="' + catId + '"].productselector-category');
        if (catLi) catLi.classList.remove('tagged');

        if (state.activeTags.length === 0) {
            // Back to single-category mode
            if (state.selectedCategoryId && state.products[state.selectedCategoryId]) {
                renderProductPanel(state.selectedCategoryId);
            } else if (state.selectedCategoryId) {
                loadProducts(state.selectedCategoryId);
            } else {
                var panelRight = document.getElementById('productselector-panel-right');
                if (panelRight) {
                    panelRight.innerHTML = '<div class="productselector-placeholder">Sélectionnez une catégorie pour afficher les produits</div>';
                }
            }
        } else {
            loadProductsByTags();
        }
    }

    function clearTags() {
        // Remove all tag highlights
        state.activeTags.forEach(function(tag) {
            updateTagButtonState(tag.id, false);
            var catLi = document.querySelector('[data-catid="' + tag.id + '"].productselector-category');
            if (catLi) catLi.classList.remove('tagged');
        });

        state.activeTags = [];

        // Restore single-category view
        if (state.selectedCategoryId && state.products[state.selectedCategoryId]) {
            renderProductPanel(state.selectedCategoryId);
        } else if (state.selectedCategoryId) {
            loadProducts(state.selectedCategoryId);
        } else {
            var panelRight = document.getElementById('productselector-panel-right');
            if (panelRight) {
                panelRight.innerHTML = '<div class="productselector-placeholder">Sélectionnez une catégorie pour afficher les produits</div>';
            }
        }
    }

    function updateTagButtonState(catId, active) {
        var btn = document.querySelector('.productselector-add-tag-btn[data-catid="' + catId + '"]');
        if (btn) {
            if (active) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        }
    }

    function loadProductsByTags() {
        var catIds = state.activeTags.map(function(t) { return t.id; });
        if (catIds.length === 0) return;

        var panelRight = document.getElementById('productselector-panel-right');
        if (panelRight) {
            panelRight.innerHTML = '<div class="productselector-loading">Chargement des produits...</div>';
        }

        var formData = new FormData();
        formData.append('action', 'getproductsbytags');
        formData.append('catids', catIds.join(','));
        formData.append('socid', state.socid);
        formData.append('type', state.type);
        formData.append('token', getToken());

        fetch(config.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                indexProducts(data.products);
                renderMultiTagPanel(data.products);
            } else {
                showError(data.error || 'Erreur lors du chargement des produits');
            }
        })
        .catch(function(error) {
            showError('Erreur réseau: ' + error.message);
        });
    }

    function renderActiveTagsBar() {
        var html = '<div class="productselector-active-tags">';
        html += '<span class="productselector-active-tags-label">Filtres actifs :</span>';

        state.activeTags.forEach(function(tag) {
            html += '<span class="productselector-tag-badge">';
            html += escapeHtml(tag.label);
            html += ' <span class="productselector-tag-remove" data-action="remove-tag" data-catid="' + tag.id + '">&times;</span>';
            html += '</span>';
        });

        html += '<button type="button" class="productselector-clear-tags" data-action="clear-tags">Tout effacer</button>';
        html += '</div>';
        return html;
    }

    function renderMultiTagPanel(products) {
        var panelRight = document.getElementById('productselector-panel-right');
        if (!panelRight) return;

        var tagLabels = state.activeTags.map(function(t) { return escapeHtml(t.label); });
        var html = '<h3 class="productselector-panel-header">Produits correspondant à ' + state.activeTags.length + ' tag(s)</h3>';
        html += renderActiveTagsBar();
        html += createLegend();

        if (products && products.length > 0) {
            html += renderProducts(products);
        } else {
            html += '<div class="productselector-no-products">Aucun produit ne correspond à tous les tags sélectionnés</div>';
        }

        panelRight.innerHTML = html;
    }

    // -----------------------------------------------------------------------
    // Category toggle — targeted DOM manipulation
    // -----------------------------------------------------------------------

    function toggleCategory(catId) {
        var isExpanded = state.expandedCategories[catId] || false;

        if (!isExpanded) {
            // Expand subtree
            state.expandedCategories[catId] = true;

            var catLi = document.querySelector('[data-catid="' + catId + '"].productselector-category');
            if (catLi) {
                catLi.classList.add('expanded');

                var toggle = catLi.querySelector(':scope > .productselector-category-header > .productselector-toggle');
                if (toggle) toggle.textContent = '▼';

                // Create category body for subcategories only
                if (state.childrenMap[catId]) {
                    var body = document.createElement('div');
                    body.className = 'productselector-category-body';
                    body.id = 'cat-body-' + catId;
                    body.innerHTML = renderCategoryLevel(catId, getCategoryLevel(catId) + 1);
                    catLi.appendChild(body);
                }
            } else {
                renderCategories();
            }

            // Also select this category to show products in right panel
            selectCategory(catId);
        } else {
            // Collapse subtree
            state.expandedCategories[catId] = false;

            var catLi = document.querySelector('[data-catid="' + catId + '"].productselector-category');
            if (catLi) {
                catLi.classList.remove('expanded');

                var toggle = catLi.querySelector(':scope > .productselector-category-header > .productselector-toggle');
                if (toggle) toggle.textContent = '▶';

                var body = document.getElementById('cat-body-' + catId);
                if (body) body.remove();
            } else {
                renderCategories();
            }
        }
    }

    // -----------------------------------------------------------------------
    // Product rendering
    // -----------------------------------------------------------------------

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

    function hasValidPrice(product) {
        if (!product.prices || !Array.isArray(product.prices)) return false;
        for (var i = 0; i < product.prices.length; i++) {
            var p = product.prices[i];
            if (p && typeof p.price === 'number' && p.price > 0) return true;
        }
        return false;
    }

    function renderSingleProduct(product) {
        var isExpanded = state.expandedProducts[product.id] || false;
        var hasPrices = product.prices && product.prices.length > 1;
        var hasPrice = hasValidPrice(product);
        var priceClass = hasPrice ? 'has-price' : 'no-price';
        var escapedRef = escapeHtml(product.ref);
        var escapedLabel = escapeHtml(product.label);

        var html = '<li class="productselector-product ' + priceClass + (isExpanded ? ' expanded' : '') + '" id="product-' + product.id + '">';
        html += '<div class="productselector-product-header">';

        // Expand toggle for multiple prices
        if (hasPrices) {
            html += '<span class="productselector-product-toggle" data-action="toggle-product" data-productid="' + product.id + '">';
            html += isExpanded ? '▼' : '▶';
            html += '</span>';
        } else {
            html += '<span class="productselector-toggle-empty"></span>';
        }

        // Product info
        html += '<div class="productselector-product-info">';
        html += '<span class="productselector-product-ref">' + escapedRef + '</span>';
        html += '<span class="productselector-product-label">' + escapedLabel + '</span>';

        if (product.unit) {
            html += '<span class="productselector-product-unit">(' + escapeHtml(product.unit) + ')</span>';
        }

        if (config.showStock && product.stock !== null) {
            var stockClass = product.stock > 0 ? 'stock-ok' : 'stock-ko';
            html += '<span class="productselector-product-stock ' + stockClass + '">Stock: ' + product.stock + '</span>';
        }

        html += '</div>';

        // Action button for single-price product
        if (!hasPrices && product.prices && product.prices.length > 0) {
            var price = product.prices[0];
            html += '<div class="productselector-product-action">';

            if (config.showPrices && hasPrice) {
                html += '<span class="productselector-product-price">' + formatPrice(price.price) + ' €</span>';
            }

            var buttonText = hasPrice ? 'Sélectionner' : 'Sélectionner (sans prix)';
            var buttonClass = 'button productselector-select-btn';
            if (!hasPrice) buttonClass += ' button-secondary';

            html += '<button type="button" class="' + buttonClass + '" ';
            html += 'data-action="select-product" data-productid="' + product.id + '" data-productref="' + escapedRef + '" data-priceindex="0">';
            html += buttonText + '</button>';
            html += '</div>';
        }

        html += '</div>';

        // Expanded price list
        if (hasPrices && isExpanded) {
            html += '<div class="productselector-price-list" id="price-list-' + product.id + '">';

            product.prices.forEach(function(price, index) {
                html += '<div class="productselector-price-item">';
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

                var priceButtonText = (price.price > 0) ? 'Sélectionner' : 'Sélectionner (sans prix)';
                var priceButtonClass = 'button button-small productselector-select-btn';
                if (price.price <= 0) priceButtonClass += ' button-secondary';

                html += '<button type="button" class="' + priceButtonClass + '" ';
                html += 'data-action="select-product" data-productid="' + product.id + '" data-productref="' + escapeHtml(product.ref) + '" data-priceindex="' + index + '">';
                html += priceButtonText + '</button>';
                html += '</div>';
            });

            html += '</div>';
        }

        html += '</li>';
        return html;
    }

    // -----------------------------------------------------------------------
    // Product toggle — targeted DOM update
    // -----------------------------------------------------------------------

    function toggleProduct(productId) {
        state.expandedProducts[productId] = !state.expandedProducts[productId];

        var product = findProductById(productId);
        if (!product) {
            if (config.debug) console.error('Product not found for toggle:', productId);
            return;
        }

        var productElement = document.getElementById('product-' + productId);
        if (productElement) {
            productElement.outerHTML = renderSingleProduct(product);
        } else {
            // Fallback
            if (state.currentView === 'search') {
                renderSearchResults();
            } else if (state.selectedCategoryId) {
                renderProductPanel(state.selectedCategoryId);
            }
        }
    }

    // -----------------------------------------------------------------------
    // Product selection
    // -----------------------------------------------------------------------

    function selectProduct(productId, productRef, priceIndex) {
        var product = findProductById(productId);

        if (!product) {
            showError('Produit non trouvé');
            return;
        }

        var selectedPrice = product.prices[priceIndex] || product.prices[0];

        if (state.targetSelector) {
            if ($(state.targetSelector).hasClass('select2-hidden-accessible')) {
                $(state.targetSelector).val(productId).trigger('change');
            } else {
                $(state.targetSelector).val(productId);
                $(state.targetSelector).trigger('change');
            }

            if (selectedPrice.qty_min > 1) {
                var qtyField = $('input[name="qty"]').first();
                if (qtyField.length && qtyField.val() < selectedPrice.qty_min) {
                    qtyField.val(selectedPrice.qty_min);
                }
            }

            if (selectedPrice.discount > 0) {
                var discountField = $('input[name="remise_percent"]').first();
                if (discountField.length) {
                    discountField.val(selectedPrice.discount);
                }
            }
        }

        close();
    }

    // -----------------------------------------------------------------------
    // Search
    // -----------------------------------------------------------------------

    function search() {
        var searchInput = document.getElementById('productselector-search');
        if (!searchInput) return;
        var searchTerm = searchInput.value;

        if (searchTerm.length < 2) {
            state.searchResults = [];
            state.currentView = 'categories';
            // Restore selected category products or show placeholder
            if (state.selectedCategoryId && state.products[state.selectedCategoryId]) {
                renderProductPanel(state.selectedCategoryId);
            } else {
                var panelRight = document.getElementById('productselector-panel-right');
                if (panelRight) {
                    panelRight.innerHTML = '<div class="productselector-placeholder">Sélectionnez une catégorie pour afficher les produits</div>';
                }
            }
            return;
        }

        var formData = new FormData();
        formData.append('action', 'search');
        formData.append('search', searchTerm);
        formData.append('socid', state.socid);
        formData.append('type', state.type);
        formData.append('token', getToken());

        var panelRight = document.getElementById('productselector-panel-right');
        if (panelRight) {
            panelRight.innerHTML = '<div class="productselector-loading">Recherche...</div>';
        }

        fetch(config.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                state.searchResults = data.products || [];
                indexProducts(state.searchResults);
                state.currentView = 'search';
                renderSearchResults();
            } else {
                showError(data.error || 'Erreur lors de la recherche');
            }
        })
        .catch(function(error) {
            showError('Erreur réseau: ' + error.message);
        });
    }

    function renderSearchResults() {
        var panelRight = document.getElementById('productselector-panel-right');
        if (!panelRight) return;

        var searchInput = document.getElementById('productselector-search');
        var searchTerm = searchInput ? searchInput.value : '';

        if (state.searchResults.length === 0) {
            panelRight.innerHTML = createLegend() + '<div class="productselector-no-products">Aucun produit trouvé</div>';
        } else {
            panelRight.innerHTML = createLegend() +
                '<div class="productselector-search-results">' +
                '<h4>Résultats de recherche pour "' + escapeHtml(searchTerm) + '"</h4>' +
                renderProducts(state.searchResults) +
                '</div>';
        }
    }

    // -----------------------------------------------------------------------
    // Utilities
    // -----------------------------------------------------------------------

    /**
     * Get CSRF token — cached after first call
     */
    function getToken() {
        if (_cachedToken) return _cachedToken;

        var token = '';

        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            token = meta.getAttribute('content');
        }

        if (!token) {
            var input = document.querySelector('input[name="token"]');
            if (input) {
                token = input.value;
            }
        }

        if (!token && window.token) {
            token = window.token;
        }

        if (token) _cachedToken = token;
        return token;
    }

    function showError(message) {
        var panelRight = document.getElementById('productselector-panel-right');
        if (panelRight) {
            panelRight.innerHTML = '<div class="productselector-error">' + escapeHtml(message) + '</div>';
        } else {
            alert(message);
        }
    }

    function formatPrice(price) {
        return parseFloat(price).toFixed(2).replace('.', ',');
    }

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
