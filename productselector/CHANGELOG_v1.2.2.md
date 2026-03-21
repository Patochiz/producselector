# ProductSelector - Changelog v1.2.2

## 🔧 Version 1.2.2 - Correction du toggle dans les résultats de recherche

**Date :** 17 août 2025

### 🐛 Nouveau problème identifié et corrigé

**Symptôme :** Après la correction v1.2.1, le toggle des produits fonctionnait bien dans les catégories, MAIS :
- Dans les **résultats de recherche**, cliquer sur "▶" ne faisait rien
- Console d'erreur : `"Produit non trouvé pour toggle: 45"`

**Cause identifiée :**
Les produits des résultats de recherche n'étaient **pas stockés** dans `state.products[catId]`, donc `toggleProduct()` et `selectProduct()` ne les trouvaient pas.

```javascript
// ANCIEN CODE (recherche)
function search() {
    // ...
    // Produits affichés mais NON stockés dans l'état !
    content.innerHTML = renderProducts(data.products);
}

// ANCIEN CODE (toggle)
function toggleProduct(productId) {
    // Cherche SEULEMENT dans state.products[catId]
    for (var catId in state.products) {
        var found = state.products[catId].find(p => p.id == productId);
        // ❌ Ne trouve jamais les produits de recherche !
    }
}
```

### ✅ Solution implémentée v1.2.2

**1. Nouveau stockage des résultats de recherche**
```javascript
var state = {
    // ...
    searchResults: [], // NOUVEAU
    currentView: 'categories' // NOUVEAU : 'categories' ou 'search'
};
```

**2. Fonction universelle de recherche de produit**
```javascript
function findProductById(productId) {
    // Chercher dans les catégories
    for (var catId in state.products) {
        var found = state.products[catId].find(p => p.id == productId);
        if (found) return found;
    }
    
    // NOUVEAU : Chercher dans les résultats de recherche
    if (state.searchResults && state.searchResults.length > 0) {
        var found = state.searchResults.find(p => p.id == productId);
        if (found) return found;
    }
    
    return null;
}
```

**3. Fonctions corrigées**
- `search()` : Stocke les résultats dans `state.searchResults`
- `toggleProduct()` : Utilise `findProductById()` au lieu de chercher uniquement dans les catégories
- `selectProduct()` : Même correction pour la sélection

### 🎯 Améliorations apportées

✅ **Toggle fonctionnel partout** - Dans les catégories ET les résultats de recherche
✅ **Sélection universelle** - Tous les produits peuvent être sélectionnés
✅ **Gestion d'état cohérente** - Vue actuelle trackée (`categories` ou `search`)
✅ **Fallback intelligent** - Re-rendu adapté selon le contexte
✅ **Performance maintenue** - Toujours du rendu partiel

### 📁 Fichiers modifiés

- `js/productselector.js` - Correction complète pour recherche + toggle
- `CHANGELOG_v1.2.2.md` - Documentation de la correction

### 🧪 Test de vérification complet

**Test 1 : Catégories (doit toujours fonctionner)**
1. Ouvrir le sélecteur → Développer une catégorie
2. Cliquer sur "▶" d'un produit → ✅ Se développe immédiatement

**Test 2 : Recherche (maintenant corrigé)**
1. Ouvrir le sélecteur → Taper une recherche 
2. Voir les résultats → Cliquer sur "▶" d'un produit
3. **Résultat attendu :** ✅ Le produit se développe immédiatement
4. **Plus d'erreur console :** ✅ Aucune erreur "Produit non trouvé"

**Test 3 : Sélection depuis recherche**
1. Rechercher un produit → Le développer → Cliquer "Sélectionner"
2. **Résultat attendu :** ✅ Le produit est ajouté au document

### 📋 Compatibilité

- ✅ Compatible avec la correction v1.2.1 (toggle dans catégories)
- ✅ Compatible avec toutes les versions Dolibarr supportées
- ✅ Pas de régression sur les fonctionnalités existantes
- ✅ Fonctionne avec tous les navigateurs modernes

---

## 📜 Historique des versions

### v1.2.2 (17 août 2025)
- 🔧 **CORRIGÉ** : Toggle des produits dans les résultats de recherche
- 🔧 **CORRIGÉ** : Sélection des produits depuis la recherche
- ➕ **NOUVEAU** : Fonction `findProductById()` universelle
- ➕ **NOUVEAU** : Gestion d'état `currentView` (categories/search)

### v1.2.1 (17 août 2025)
- 🔧 **CORRIGÉ** : Toggle des produits dans les catégories (évite re-rendu complet)
- ➕ **NOUVEAU** : Fonction `renderSingleProduct()` pour rendu partiel
- ➕ **NOUVEAU** : IDs uniques pour ciblage précis des produits

### v1.2.0 (historique)
- 🔧 **CORRIGÉ** : Filtrage documents fournisseurs
- ➕ **NOUVEAU** : Test de filtrage automatique selon le type de document

---

**Note :** Ces corrections résolvent définitivement les problèmes d'ergonomie du module, tant pour la navigation dans les catégories que pour la recherche de produits.
