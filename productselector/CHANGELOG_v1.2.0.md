# ProductSelector v1.2.0 - Corrections Filtrage Vente/Achat

## 🔧 **Problème résolu**

**Problème initial** : Des produits n'apparaissaient pas dans les commandes fournisseurs

**Cause** : Le module ne distinguait pas correctement les produits en vente (`tosell=1`) des produits en achat (`tobuy=1`)

**Solution** : Filtrage automatique intelligent selon le type de document

---

## ✅ **Corrections apportées**

### 🎯 **Filtrage automatique par type de document**

**Documents CLIENTS** (vente) → Affiche seulement `tosell = 1` :
- ✅ Factures clients
- ✅ Devis / Propositions commerciales  
- ✅ Commandes clients
- ✅ Contrats
- ✅ Interventions

**Documents FOURNISSEURS** (achat) → Affiche seulement `tobuy = 1` :
- ✅ Commandes fournisseurs
- ✅ Factures fournisseurs
- ✅ Propositions fournisseurs

### 🔍 **Produits non catégorisés adaptés**

- **Documents clients** : `📂 Produits non catégorisés`
- **Documents fournisseurs** : `📂 Produits d'achat non catégorisés`

### 🛠️ **Nouveau test de diagnostic**

Fichier : `ajax/test_filtering.php`
- Comptage des produits en vente
- Comptage des produits en achat  
- Produits non catégorisés par type
- Exemples avec statut détaillé

---

## 🚀 **Comment tester**

### 1. **Test automatique**
```
https://votre-dolibarr.com/custom/productselector/ajax/test_filtering.php
```

### 2. **Test manuel**
1. Allez sur une **commande fournisseur**
2. Cliquez sur le bouton 📋 du sélecteur de produits
3. Vérifiez que seuls les produits en achat s'affichent
4. Testez la même chose sur une **commande client**

### 3. **Configuration produit**

Si un produit n'apparaît pas :

**Pour documents fournisseurs** :
1. Fiche produit > Onglet "Achat"
2. ✅ Cochez "Ce produit est en achat"

**Pour documents clients** :
1. Fiche produit > Onglet "Vente"
2. ✅ Cochez "Ce produit est en vente"

---

## 📊 **Exemple de résultat du test**

```json
{
    "success": true,
    "results": {
        "products_for_sale": 150,
        "products_for_purchase": 75,
        "uncategorized_for_sale": 12,
        "uncategorized_for_purchase": 8,
        "sample_products": [
            {
                "ref": "PROD001",
                "label": "Produit mixte",
                "tosell": 1,
                "tobuy": 1,
                "status": "Vente et Achat"
            },
            {
                "ref": "PROD002", 
                "label": "Produit vente uniquement",
                "tosell": 1,
                "tobuy": 0,
                "status": "Vente seulement"
            }
        ]
    }
}
```

---

## 📝 **Fichiers modifiés**

### Principaux changements :
- ✅ `ajax/get_products.php` - Logique de filtrage corrigée
- ✅ `langs/*/productselector.lang` - Nouvelles traductions
- ➕ `ajax/test_filtering.php` - Nouveau test de diagnostic
- ✅ `README.md` - Documentation mise à jour
- ✅ `admin/about.php` - Informations sur la nouvelle version

### Nouveautés techniques :
- Fonction `isProductValidForType($productId, $type)`
- Paramètre `$type` passé à toutes les fonctions de filtrage
- Requêtes SQL adaptées selon le contexte
- Compteurs séparés pour chaque type de produit

---

## 🎯 **Résultats attendus**

**AVANT v1.2.0** :
- ❌ Tous les produits s'affichaient partout
- ❌ Produits en vente dans les commandes fournisseurs
- ❌ Confusion pour les utilisateurs

**APRÈS v1.2.0** :
- ✅ Filtrage intelligent par contexte
- ✅ Seuls les bons produits s'affichent
- ✅ Interface cohérente et logique
- ✅ Diagnostic facile avec le test

---

## 🔧 **Dépannage**

### Problème : "Mes produits n'apparaissent toujours pas"

**Solution 1** - Vérifiez la configuration :
```
Fiche produit > Onglet "Achat" > ✅ "Ce produit est en achat"
```

**Solution 2** - Testez le filtrage :
```
https://votre-dolibarr.com/custom/productselector/ajax/test_filtering.php
```

**Solution 3** - Vérifiez les logs :
```
Consultez les logs d'erreurs PHP de votre serveur
```

### Problème : "Le test de filtrage ne fonctionne pas"

**Cause probable** : Problème d'inclusion de Dolibarr
**Solution** : Vérifiez que le module est dans `/custom/productselector/`

---

## 📞 **Support**

Si le problème persiste après v1.2.0 :

1. ✅ Lancez le test de filtrage
2. ✅ Vérifiez la configuration de vos produits  
3. ✅ Consultez les logs d'erreurs
4. 📧 Contactez le support avec ces informations

---

**Développé par Patrick** - ProductSelector v1.2.0

*Cette version corrige définitivement le problème de filtrage et garantit que les bons produits s'affichent dans les bons contextes.*
