# ProductSelector Module - Guide Complet

## 🎯 Fonctionnalités

### ✅ **Fonctionnalités principales**
- ✅ Sélecteur de produits par catégories avec arborescence dépliable
- ✅ **NOUVEAU** : Accès aux produits non catégorisés
- ✅ **CORRIGÉ** : Filtrage automatique par type (vente/achat)
- ✅ Gestion des prix multiples (quantités, clients spécifiques, fournisseurs)
- ✅ Affichage du stock en temps réel
- ✅ Recherche rapide de produits
- ✅ Intégration native avec tous les documents Dolibarr
- ✅ Interface responsive et moderne

### 🔧 **Filtrage automatique par type de document**

Le module filtre maintenant automatiquement les produits selon le type de document :

**Documents clients** (vente) :
- ✅ Factures clients
- ✅ Devis / Propositions commerciales
- ✅ Commandes clients
- ✅ Contrats
- ✅ Interventions
→ **Affiche uniquement les produits avec `tosell = 1`**

**Documents fournisseurs** (achat) :
- ✅ Commandes fournisseurs
- ✅ Factures fournisseurs
- ✅ Propositions fournisseurs
→ **Affiche uniquement les produits avec `tobuy = 1`**

### 🆕 **Produits non catégorisés**

Le module affiche automatiquement une catégorie spéciale qui s'adapte au contexte :

- **Documents clients** : `📂 Produits non catégorisés`
- **Documents fournisseurs** : `📂 Produits d'achat non catégorisés`

Cette catégorie contient tous les produits du bon type (vente/achat) qui ne sont assignés à aucune catégorie.

**Avantages** :
- ✅ Aucun produit n'est "perdu" ou invisible
- ✅ Filtrage intelligent selon le contexte
- ✅ Facilite l'identification des produits à catégoriser
- ✅ Interface claire avec icône distinctive
- ✅ Comptage automatique des produits non catégorisés

## 🚀 Installation

1. **Déplacez le module** dans `/doli/custom/productselector/`

2. **Activez le module** :
   - Configuration > Modules
   - Cherchez "ProductSelector" 
   - Cliquez sur "Activer"

3. **Vérifiez les dépendances** :
   - Module "Produits et Services" ✅
   - Module "Catégories" ✅

## 🔧 Configuration

### Paramètres disponibles
Allez dans **Configuration > ProductSelector > Paramètres** :

- **Afficher le stock** : Affiche les informations de stock en temps réel
- **Afficher les prix** : Affiche les prix des produits dans le sélecteur  
- **Déplier le premier niveau** : Déploie automatiquement les catégories principales

### Pages supportées
Le module s'active automatiquement sur :
- ✅ **Factures clients** → Produits en vente
- ✅ **Devis / Propositions commerciales** → Produits en vente
- ✅ **Commandes clients** → Produits en vente
- ✅ **Commandes fournisseurs** → Produits en achat
- ✅ **Factures fournisseurs** → Produits en achat
- ✅ **Contrats** → Produits en vente
- ✅ **Interventions** → Produits en vente
- ✅ **Propositions fournisseurs** → Produits en achat

## 🎮 Utilisation

### 1. **Bouton de sélection**
Un bouton 📋 apparaît automatiquement à côté de chaque sélecteur de produits.

### 2. **Interface du sélecteur**
- **Filtrage automatique** : Seuls les produits compatibles avec le document s'affichent
- **Catégories dépliables** : Cliquez sur ▶ pour déplier
- **Produits non catégorisés** : Section spéciale en haut de liste
- **Prix multiples** : Les produits avec plusieurs prix affichent ▶ pour voir les options
- **Recherche** : Tapez dans la barre de recherche pour filtrer

### 3. **Sélection d'un produit**
- Cliquez sur **"Sélectionner"** pour ajouter le produit au document
- Les quantités minimales et remises sont automatiquement appliquées

## 🛠️ Diagnostics et tests

### Tests de diagnostic automatique
```
https://votre-dolibarr.com/custom/productselector/ajax/test_filtering.php
```

Ce test vérifie :
- ✅ Nombre de produits en vente (`tosell = 1`)
- ✅ Nombre de produits en achat (`tobuy = 1`)
- ✅ Produits non catégorisés par type
- ✅ Exemples de produits avec leur statut

### Autres tests disponibles
```
https://votre-dolibarr.com/custom/productselector/ajax/test_minimal.php
https://votre-dolibarr.com/custom/productselector/ajax/test_debug.php
```

## 🎨 Interface

### Structure visuelle (Document client)
```
📂 Produits non catégorisés (12 produits)
  ├── Produit A - 15,50 € [Stock: 25] (Vente)
  ├── Produit B - 8,90 € [Stock: 0] (Vente)
  └── ...

📁 Catégorie 1
  ├── 📁 Sous-catégorie 1.1
  │   ├── Produit C ▶ (prix multiples)
  │   └── Produit D - 12,00 €
  └── 📁 Sous-catégorie 1.2
      └── ...
```

### Structure visuelle (Document fournisseur)
```
📂 Produits d'achat non catégorisés (8 produits)
  ├── Produit E - 25,00 € [Ref fourn: ABC123]
  ├── Produit F - 18,50 € [Ref fourn: DEF456]
  └── ...

📁 Catégorie 1
  └── (Seuls les produits avec tobuy=1 s'affichent)
```

### Codes couleur
- **Stock disponible** : Badge vert 
- **Stock épuisé** : Badge rouge
- **Prix client spécifique** : Mis en évidence
- **Prix fournisseur** : Avec référence fournisseur
- **Remises quantitatives** : Badge orange avec pourcentage

## 🔍 Configuration des produits

### Types de produits dans Dolibarr

Pour qu'un produit apparaisse dans le sélecteur, vérifiez sa configuration :

**Documents clients** (`tosell = 1`) :
- Fiche produit > Onglet "Vente"
- ✅ Cochez "Ce produit est en vente"

**Documents fournisseurs** (`tobuy = 1`) :
- Fiche produit > Onglet "Achat"  
- ✅ Cochez "Ce produit est en achat"

**Produits mixtes** :
- Un produit peut être à la fois en vente ET en achat
- Il apparaîtra dans les deux contextes

### Résolution des problèmes courants

#### ❌ **"Des produits n'apparaissent pas dans les commandes fournisseurs"**
**Cause** : Le produit n'est pas configuré pour l'achat
**Solution** :
1. Allez dans la fiche du produit
2. Onglet "Achat"
3. ✅ Cochez "Ce produit est en achat"

#### ❌ **"Un produit apparaît dans les mauvais documents"**
**Cause** : Configuration incorrecte du produit
**Solution** : Vérifiez les cases cochées dans les onglets "Vente" et "Achat"

#### ✅ **Test rapide**
Utilisez le test de filtrage :
```
https://votre-dolibarr.com/custom/productselector/ajax/test_filtering.php
```

## 🔍 Recherche avancée

### Fonctionnalités de recherche
- **Recherche par référence** : Tapez la référence produit
- **Recherche par nom** : Tapez le nom ou une partie du nom
- **Filtrage automatique** : Seuls les produits du bon type s'affichent
- **Recherche instantanée** : Résultats dès 2 caractères
- **Limitation intelligente** : Maximum 50 résultats pour les performances

### Conseils de recherche
- Utilisez des mots-clés courts
- La recherche ignore la casse
- Recherche dans les références ET les noms
- Les produits non catégorisés apparaissent aussi dans les résultats
- Le filtrage vente/achat s'applique aussi à la recherche

## 💰 Gestion des prix

### Types de prix supportés
1. **Prix standard** : Prix de base du produit
2. **Prix client spécifique** : Prix négocié pour ce client
3. **Prix par quantités** : Dégressif selon les quantités
4. **Prix fournisseur** : Pour les documents fournisseurs (avec ref. fournisseur)
5. **Prix multi-niveaux** : Selon le niveau de prix du client

### Affichage des prix
- **Prix HT** et **Prix TTC** 
- **Remises** affichées en pourcentage
- **Quantités minimales** automatiquement appliquées
- **Références fournisseur** pour les prix fournisseurs
- **Filtrage contextuel** : Prix clients pour documents clients, prix fournisseurs pour documents fournisseurs

## 🛠️ Dépannage

### Problèmes courants

#### ❌ **Erreur 500**
1. Vérifiez les logs d'erreurs PHP
2. Testez les fichiers de diagnostic
3. Vérifiez les permissions des fichiers

#### ❌ **Bouton n'apparaît pas**
1. Module activé ? Configuration > Modules
2. Permissions produits ? Droits utilisateur
3. Page supportée ? Voir liste ci-dessus
4. Cache vidé ? `/documents/admin/temp/`

#### ❌ **Produits manquants dans documents fournisseurs**
1. **NOUVEAU** : Testez le filtrage avec `test_filtering.php`
2. Vérifiez la configuration produit : Onglet "Achat" > "Ce produit est en achat"
3. Consultez le résultat du test pour voir les comptages

#### ❌ **Produits non catégorisés vides**
C'est normal si tous vos produits sont dans des catégories ! La section n'apparaît que s'il y a des produits non catégorisés du bon type (vente/achat).

#### ❌ **Performances lentes**
1. Limitez les catégories trop larges
2. Utilisez la recherche pour les gros catalogues
3. Vérifiez l'indexation de votre base de données

### Mode debug
Dans `conf.php`, ajoutez temporairement :
```php
$dolibarr_main_prod = 0;  // Active le mode debug
```

## 📊 Informations techniques

### Prérequis
- **Dolibarr** : 14.0+ recommandé
- **PHP** : 7.0+ minimum, 8.0+ recommandé
- **Base de données** : MySQL/MariaDB ou PostgreSQL
- **JavaScript** : jQuery (inclus dans Dolibarr)

### Logique de filtrage

**Requêtes SQL utilisées** :

Documents clients :
```sql
SELECT * FROM llx_product WHERE tosell = 1
```

Documents fournisseurs :
```sql
SELECT * FROM llx_product WHERE tobuy = 1
```

Produits non catégorisés (exemple pour vente) :
```sql
SELECT * FROM llx_product p 
WHERE p.tosell = 1 
AND p.rowid NOT IN (
    SELECT DISTINCT cp.fk_product 
    FROM llx_categorie_product cp
    INNER JOIN llx_categorie c ON c.rowid = cp.fk_categorie 
    WHERE c.type = 0
)
```

### Structure des fichiers
```
productselector/
├── admin/          # Pages d'administration
├── ajax/           # Scripts AJAX + tests
│   ├── get_products.php      # Script principal (CORRIGÉ)
│   ├── test_filtering.php    # Test du filtrage (NOUVEAU)
│   ├── test_minimal.php      # Test de base
│   └── test_debug.php        # Test complet
├── class/          # Classes PHP (hooks)
├── core/modules/   # Descripteur du module
├── css/            # Styles CSS
├── js/             # JavaScript
├── langs/          # Traductions (FR/EN) - MISES À JOUR
├── lib/            # Bibliothèques
├── sql/            # Scripts SQL
└── index.php       # Page d'accueil du module
```

### Hooks utilisés
- `doActions` : Injection des assets
- `formAddObjectLine` : Ajout du bouton sélecteur
- `addMoreActionsButtons` : Hook alternatif
- `printCommonFooter` : Scripts de fin de page

### Base de données
Le module utilise les tables Dolibarr existantes :
- `llx_product` : Produits (avec `tosell` et `tobuy`)
- `llx_categorie` : Catégories  
- `llx_categorie_product` : Liens produits-catégories
- `llx_product_price_by_qty` : Prix par quantités
- `llx_product_customer_price` : Prix clients spécifiques
- `llx_product_fournisseur_price` : Prix fournisseurs

## 🎯 Roadmap

### Prochaines fonctionnalités
- [ ] Favoris produits par utilisateur
- [ ] Historique des derniers produits sélectionnés
- [ ] Export/Import de sélections
- [ ] Intégration avec codes-barres
- [ ] API REST pour intégrations tierces

### Améliorations prévues
- [ ] Performance optimisée pour gros catalogues
- [ ] Mode compact pour écrans petits
- [ ] Personnalisation des colonnes affichées
- [ ] Filtres avancés (stock, prix, fournisseur)

## 📞 Support

### Avant de contacter le support
1. ✅ Testez les URLs de diagnostic
2. ✅ Utilisez le nouveau test de filtrage
3. ✅ Consultez les logs d'erreurs
4. ✅ Vérifiez la documentation ci-dessus
5. ✅ Testez avec un autre utilisateur/navigateur

### Informations à fournir
- Version de Dolibarr
- Version de PHP  
- Résultat des tests de diagnostic (surtout `test_filtering.php`)
- Logs d'erreurs éventuels
- Description précise du problème
- Type de document concerné (client/fournisseur)

---

## 📝 Changelog

### Version 1.2.0 - 2024
- ✅ **CORRIGÉ** : Filtrage automatique par type de document (vente/achat)
- ✅ **NOUVEAU** : Support complet des produits fournisseurs
- ✅ **NOUVEAU** : Catégories spéciales adaptées au contexte
- ✅ **NOUVEAU** : Test de filtrage intégré
- ✅ Optimisation des requêtes SQL
- ✅ Documentation complète du filtrage

### Version 1.1.0 - 2024
- ✅ **NOUVEAU** : Gestion des produits non catégorisés
- ✅ Interface améliorée avec distinction visuelle
- ✅ Optimisation des performances
- ✅ Tests de diagnostic étendus

### Version 1.0.0 - 2024  
- ✅ Version initiale
- ✅ Sélecteur par catégories
- ✅ Gestion prix multiples
- ✅ Affichage stock temps réel
- ✅ Recherche intégrée

---

**Développé par Patrick** - Module sous licence GPL v3.0

*Le module ProductSelector rend la sélection de produits plus intuitive et efficace dans Dolibarr, avec un filtrage intelligent selon le type de document et un accès complet à tous les produits, catégorisés ou non.*
