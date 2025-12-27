# Client Dashboard Plugin - Guide de Mise à Jour

## 🚀 NOUVEAU : Mises à jour automatiques via GitHub !

**✅ Plus besoin de remplacer manuellement les fichiers !**

Le plugin se met à jour maintenant comme n'importe quel plugin WordPress officiel :
1. Vous publiez une release sur GitHub
2. La mise à jour apparaît dans **Extensions**
3. Clic sur **"Mettre à jour"**
4. ✅ **Terminé !** Réglages conservés, plugin actif

---

## 📖 Guide complet

Consultez **GUIDE-MISES-A-JOUR-GITHUB.md** pour :
- Configuration initiale (5 minutes, une seule fois)
- Comment publier une nouvelle version
- Dépannage
- Workflow pour gérer plusieurs sites

---

## ⚡ Démarrage rapide

### Configuration initiale (une fois)

1. **Créez un dépôt GitHub**
   - Nom : `client-dashboard`
   - Public ou Privé

2. **Dans WordPress : Dashboard Client > Réglages**
   - Username GitHub : `votre-username`
   - Dépôt : `client-dashboard`
   - Enregistrer

✅ **C'est tout !** Vous n'aurez plus à le refaire.

---

### Publier une mise à jour

1. **Sur GitHub** : `github.com/votre-username/client-dashboard`
2. **Releases** → **Create new release**
3. **Tag** : `v1.3.3` (version du plugin)
4. **Uploadez le ZIP** en pièce jointe
5. **Publish release**

✅ **Dans les 12h**, tous vos sites WordPress verront la notification de mise à jour !

---

## 🔄 Pour mettre à jour plusieurs sites en même temps

### Utilisez MainWP (gratuit)

- Installez MainWP Dashboard sur un site central
- Installez MainWP Child sur chaque site client
- **Mise à jour de tous les sites en 1 clic !**

Site : https://mainwp.com

---

## 📋 Changelog

### v1.3.2
- Correction affichage des articles (titres, espacement)
- Ajout CSS frontend pour articles créés via dashboard
- Meilleure compatibilité avec tous les thèmes

### v1.3.1
- Correction modal formulaires (scroll, fermeture)
- Touche Échap fonctionnelle

### v1.3.0
- Ajout panneau admin WP
- Onglet Formulaires (Formidable Forms)
- Réglages par onglet

### v1.2.0
- Onglet Statistiques complet
- Intégration WP Statistics

### v1.1.0
- Gestion des Flyers
- Upload PNG/JPG/PDF

### v1.0.0
- Version initiale
- Création/gestion d'articles
