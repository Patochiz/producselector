# ProductSelector - Changelog v1.2.1

## 🔧 Version 1.2.1 - Correction critique du toggle des produits

**Date :** 17 août 2025

### 🐛 Problème corrigé

**Symptôme :** Lors du clic sur "développer une ligne" dans la liste de produits :
- L'utilisateur retournait en haut de la liste
- Le produit n'était visible développé qu'au prochain lancement
- Perte du contexte visuel et de la position de scroll

**Cause identifiée :**
La fonction `toggleProduct()` dans `js/productselector.js` faisait un re-rendu complet de toute la structure des catégories au lieu de ne mettre à jour que le produit concerné.

```javascript
// ANCIEN CODE (problématique)
function toggleProduct(productId) {
    state.expandedProducts[productId] = !state.expandedProducts[productId];
    renderCategories(); // ← Re-rend TOUT
}
```

### ✅ Solution implémentée

**1. Nouvelle fonction `renderSingleProduct()`**
- Génère le HTML pour un seul produit
- Gère l'état expandé/collapsé individuellement

**2. Fonction `toggleProduct()` corrigée**
- Met à jour l'état du produit
- **Re-rend SEULEMENT le produit concerné** (rendu partiel)
- Préserve la position de scroll et le contexte

**3. IDs uniques ajoutés**
- Chaque produit a un ID unique : `product-{id}`
- Permet le ciblage précis pour le re-rendu

```javascript
// NOUVEAU CODE (corrigé)
function toggleProduct(productId) {
    state.expandedProducts[productId] = !state.expandedProducts[productId];
    
    var product = findProductById(productId);
    var productElement = document.getElementById('product-' + productId);
    
    if (productElement) {
        // Re-rend SEULEMENT ce produit
        productElement.outerHTML = renderSingleProduct(product);
    }
}
```

### 🎯 Avantages de la correction

✅ **Plus de saut vers le haut** - L'utilisateur reste à sa position
✅ **Performance améliorée** - Re-rendu minimal et ciblé
✅ **Synchronisation fiable** - État maintenu correctement
✅ **Expérience utilisateur fluide** - Pas de "flash" de rechargement
✅ **Comportement prévisible** - Le toggle fonctionne immédiatement

### 📁 Fichiers modifiés

- `js/productselector.js` - Correction complète du mécanisme de toggle

### 🧪 Test de vérification

Pour tester la correction :
1. Ouvrir le sélecteur de produits
2. Développer une catégorie avec des produits ayant plusieurs prix
3. Cliquer sur "▶" pour développer un produit
4. **Résultat attendu :** Le produit se développe immédiatement sans retour en haut

### 📋 Compatibilité

- ✅ Compatible avec toutes les versions Dolibarr supportées
- ✅ Pas de changement d'API
- ✅ Fonctionne avec tous les navigateurs modernes
- ✅ Aucun impact sur les fonctionnalités existantes

---

**Note :** Cette correction résout un problème d'ergonomie critique qui affectait l'expérience utilisateur lors de la navigation dans les listes de produits avec plusieurs niveaux de prix.
