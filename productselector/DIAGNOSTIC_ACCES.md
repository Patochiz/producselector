# 🚨 Guide de Diagnostic - Erreur "Access to..." 

## ❌ **Problème identifié**

Votre erreur `"Unexpected token 'A', \"Access to \"... is not valid JSON"` indique que :
- Le serveur retourne du **HTML** au lieu de **JSON**
- Très probablement une page d'erreur Dolibarr qui commence par "Access to..."
- Cela suggère un problème d'**authentification** ou d'**accès**

---

## 🔍 **Diagnostic étape par étape**

### **Étape 1 : Test d'accès de base**
```
https://diamant-industrie.com/doli/custom/productselector/ajax/test_access_json.php
```

### **Étape 2 : Test d'accès direct (si Étape 1 échoue)**  
```
https://diamant-industrie.com/doli/custom/productselector/ajax/test_access.php
```

### **Étape 3 : Interface de diagnostic complète**
```
https://diamant-industrie.com/doli/custom/productselector/ajax/test_direct.html
```

---

## 🎯 **Causes probables et solutions**

### **🔐 Problème 1 : Utilisateur non connecté**
**Symptôme** : Page "Access forbidden" ou redirection vers login
**Solution** :
1. Connectez-vous à Dolibarr dans le même navigateur
2. Allez sur Configuration > Modules > ProductSelector > Activé
3. Retestez les URLs ci-dessus

### **📁 Problème 2 : Mauvais emplacement du module**
**Symptôme** : Erreur 404 ou "file not found"
**Solution** :
1. Vérifiez que le module est dans : `/home/diamanti/www/doli/custom/productselector/`
2. Vérifiez les permissions des fichiers (lecture pour le serveur web)

### **⚙️ Problème 3 : Module non activé**
**Symptôme** : "Module not enabled"
**Solution** :
1. Dolibarr > Configuration > Modules
2. Cherchez "ProductSelector" 
3. Cliquez "Activer"

### **👤 Problème 4 : Permissions insuffisantes**
**Symptôme** : "Insufficient permissions"
**Solution** :
1. Votre utilisateur doit avoir les droits "Produits - Lecture"
2. Ou "Services - Lecture"

### **🔧 Problème 5 : Configuration serveur**
**Symptôme** : Erreur 500 serveur
**Solution** :
1. Vérifiez les logs d'erreurs PHP de votre hébergeur
2. Vérifiez que PHP peut exécuter les scripts dans `/custom/`

---

## 📋 **Procédure de diagnostic**

### **1. Tests d'accès**
Ouvrez ces URLs dans votre navigateur **où vous êtes connecté à Dolibarr** :

```bash
# Test 1 - Base
https://diamant-industrie.com/doli/custom/productselector/ajax/test_access_json.php

# Test 2 - Direct  
https://diamant-industrie.com/doli/custom/productselector/ajax/test_access.php

# Test 3 - Interface
https://diamant-industrie.com/doli/custom/productselector/ajax/test_direct.html
```

### **2. Analyse des résultats**

**✅ Si Test 1 fonctionne** :
```json
{
  "success": true,
  "steps": {
    "dolibarr_loaded": true,
    "user_info": { "connected": true },
    "permissions": { "product_read": true }
  }
}
```
→ Le problème est ailleurs, continuez avec les tests AJAX

**❌ Si Test 1 échoue** :
- Erreur de parsing JSON → Problème d'accès
- Vérifiez que vous êtes connecté à Dolibarr
- Vérifiez l'emplacement du module

### **3. Solutions par type d'erreur**

**Erreur "Access forbidden"** :
```bash
# Vérifiez la connexion
https://diamant-industrie.com/doli/user/index.php

# Vérifiez les permissions
https://diamant-industrie.com/doli/admin/modules.php
```

**Erreur "Module not enabled"** :
```bash
# Activez le module
https://diamant-industrie.com/doli/admin/modules.php?search_keyword=productselector
```

**Erreur de fichiers manquants** :
```bash
# Vérifiez la structure :
/home/diamanti/www/doli/custom/productselector/
├── ajax/
│   ├── get_products.php
│   ├── test_access.php
│   └── test_access_json.php
├── class/
├── core/modules/
└── ...
```

---

## 🛠️ **Actions immédiates**

### **Action 1 : Vérification rapide**
1. **Êtes-vous connecté à Dolibarr ?**
   ```
   https://diamant-industrie.com/doli/user/index.php
   ```

2. **Le module est-il activé ?**
   ```
   https://diamant-industrie.com/doli/admin/modules.php
   ```

3. **Testez l'accès de base :**
   ```
   https://diamant-industrie.com/doli/custom/productselector/ajax/test_access.php
   ```

### **Action 2 : Si tout semble OK mais ça ne fonctionne pas**
1. Videz le cache Dolibarr : `/documents/admin/temp/`
2. Redémarrez Apache/Nginx si possible
3. Vérifiez les logs d'erreurs PHP

### **Action 3 : Test depuis une commande fournisseur**
1. Allez sur une commande fournisseur existante
2. Ouvrez la console développeur (F12)
3. Cliquez sur le bouton ProductSelector 📋
4. Regardez les erreurs dans l'onglet Console/Network

---

## 📞 **Informations à fournir si le problème persiste**

Si après tous ces tests le problème persiste, fournissez :

1. **Résultat du test d'accès JSON** :
   ```
   https://diamant-industrie.com/doli/custom/productselector/ajax/test_access_json.php
   ```

2. **Résultat du test d'accès texte** :
   ```
   https://diamant-industrie.com/doli/custom/productselector/ajax/test_access.php
   ```

3. **Version de Dolibarr** :
   ```
   https://diamant-industrie.com/doli/admin/system/dolibarr.php
   ```

4. **Logs d'erreurs PHP** (depuis votre hébergeur)

5. **Structure de fichiers** dans `/custom/productselector/`

---

## 🎯 **Résolution attendue**

Une fois le problème d'accès résolu, vous devriez obtenir :

```json
{
  "success": true,
  "categories": [
    {
      "id": -1,
      "label": "📂 Produits d'achat non catégorisés",
      "is_special": true
    },
    {
      "id": 1,
      "label": "Catégorie 1",
      "has_products": true
    }
  ],
  "type": "supplier"
}
```

**Lancez d'abord le test d'accès de base et dites-moi le résultat !** 🚀
