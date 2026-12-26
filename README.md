# StageConnect – Plateforme de Gestion des Stages

## Présentation

StageConnect est une application web développée avec Symfony permettant de faciliter la recherche, la publication et la gestion des offres de stage.

La plateforme met en relation les étudiants et les entreprises dans un espace numérique simple et organisé.

## Fonctionnalités principales

### Espace Étudiant
- Création et gestion du profil.
- Consultation des offres de stage.
- Recherche de stages.
- Gestion des candidatures.

### Espace Entreprise
- Gestion du profil entreprise.
- Publication des offres de stage.
- Gestion des candidatures reçues.

### Espace Administrateur
- Gestion des utilisateurs.
- Gestion des entreprises et étudiants.
- Gestion des offres de stage.
- Administration de la plateforme.

### Assistant intelligent
- Assistant conversationnel intégré.
- Accompagnement des utilisateurs.
- Réponses aux questions liées à la plateforme.

## Technologies utilisées

- **Backend :** PHP, Symfony 7.4
- **Frontend :** HTML, CSS, JavaScript
- **Base de données :** MySQL
- **Outils :** Git, GitHub, Composer
- **Architecture :** MVC

## Installation

### 1. Cloner le projet

```bash
git clone https://github.com/oussamaayda8-bit/StageConnect-Symfony-Copy.git
```

### 2. Accéder au dossier

```bash
cd StageConnect-Symfony-Copy
```

### 3. Installer les dépendances

```bash
composer install
```

### 4. Configurer l'environnement

Créer un fichier `.env.local` et configurer les informations de connexion à la base de données.

### 5. Créer la base de données

```bash
php bin/console doctrine:database:create
```

### 6. Lancer les migrations

```bash
php bin/console doctrine:migrations:migrate
```

### 7. Démarrer le serveur

```bash
symfony server:start
```

## Auteur

**Oussama Ayda**

Développeur Informatique – Bac+3

GitHub : https://github.com/oussamaayda8-bit

---

*StageConnect – Connecting Students with Opportunities.*
