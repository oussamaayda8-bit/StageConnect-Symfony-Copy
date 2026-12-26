# StageConnect — Dossier de Conception & Documentation Technique Complète

> **Document de référence pour le développement, l'exploitation et la maintenance de la plateforme StageConnect.**  
> *Version : 1.0 — Date : Octobre 2026 — Statut : En Production*

---

## 1. EXECUTIVE SUMMARY & ARCHITECTURE OVERVIEW

### 1.1 Présentation du Projet
**StageConnect** est une plateforme SaaS moderne d'intermédiation professionnelle connectant les étudiants de l'enseignement supérieur à la recherche de stages (PFE, application, initiation) avec les entreprises et recruteurs au Maroc.  
La plateforme intègre un moteur de **Smart Matching transparent** (0 à 100%) basé sur la correspondance pondérée des compétences techniques, de la filière académique, de la localisation géographique et du niveau d'études.

### 1.2 Stack Technologique
- **Framework Backend** : Symfony 7.4.20 (PHP 8.2.12)
- **ORM & Base de Données** : Doctrine ORM 3.7 / MySQL (MariaDB 10.4.32 via XAMPP)
- **Moteur de Rendu** : Twig 3.0 avec mise en page responsive et composants réutilisables
- **Asset Management** : Symfony AssetMapper & ImportMap (sans dépendance Node/Webpack obligatoire)
- **Système de Design** : CSS Vanilla moderne avec tokens de design CSS, polices Google Fonts (*Plus Jakarta Sans* & *Inter*) et icônes vectorielles *Lucide*
- **Authentification & Sécurité** : Symfony Security Bundle, Authenticator personnalisé (`OussamaAuthenticator`), protection CSRF intégrée et contrôle d'accès basé sur les rôles (RBAC)
- **Suite de Tests** : PHPUnit 11 (Tests unitaires et fonctionnels `WebTestCase`)

---

### 1.3 Modèle de Données & Entités Doctrine

```mermaid
erDiagram
    User ||--o| StudentProfile : "possede (1:1)"
    User ||--o| CompanyProfile : "possede (1:1)"
    User ||--o{ Notification : "recoit (1:N)"

    StudentProfile ||--o{ StudentSkill : "maitrise (1:N)"
    StudentProfile ||--o{ Application : "soumet (1:N)"
    StudentProfile ||--o{ SavedInternship : "sauvegarde (1:N)"

    CompanyProfile ||--o{ Internship : "publie (1:N)"

    Internship ||--o{ InternshipSkill : "requiert (1:N)"
    Internship ||--o{ Application : "recoit (1:N)"
    Internship ||--o{ SavedInternship : "est sauvegarde (1:N)"

    Skill ||--o{ StudentSkill : "reference par"
    Skill ||--o{ InternshipSkill : "reference par"
```

#### Résumé des Entités et Relations :

| Entité | Table BD | Rôle & Attributs Majeurs | Relations Clés |
|---|---|---|---|
| **`User`** | `user` | Gestion du compte et identifiants (`email`, `roles`, `password`, `isVerified`, `createdAt`). | 1:1 vers `StudentProfile`, 1:1 vers `CompanyProfile`, 1:N vers `Notification`. |
| **`StudentProfile`** | `student_profile` | Fiche étudiante (`firstName`, `lastName`, `phone`, `university`, `speciality`, `educationLevel`, `location`, `cvPath`, `bio`, `githubUrl`, `linkedinUrl`). | N:1 vers `User`, 1:N vers `StudentSkill`, 1:N vers `Application`, 1:N vers `SavedInternship`. |
| **`CompanyProfile`** | `company_profile` | Fiche entreprise recruteuse (`companyName`, `sector`, `description`, `location`, `websiteUrl`, `logoPath`, `contactEmail`, `contactPhone`, `verificationStatus`). | N:1 vers `User`, 1:N vers `Internship`. |
| **`Internship`** | `internship` | Offre de stage (`title`, `speciality`, `description`, `missions`, `profileRequired`, `location`, `workArrangement`, `duration`, `educationLevel`, `compensation`, `positionsCount`, `status`, `deadline`). | N:1 vers `CompanyProfile`, 1:N vers `InternshipSkill`, 1:N vers `Application`, 1:N vers `SavedInternship`. |
| **`Skill`** | `skill` | Référentiel des compétences (`name`, `category` : *Technique, Data & IA, DevOps, Sécurité, Soft Skills, Langues*). | 1:N vers `StudentSkill`, 1:N vers `InternshipSkill`. |
| **`StudentSkill`** | `student_skill` | Compétence acquise avec niveau (`level` : *débutant, intermédiaire, avancé, expert*). | N:1 vers `StudentProfile`, N:1 vers `Skill` (Contrainte unique `student_id + skill_id`). |
| **`InternshipSkill`** | `internship_skill` | Compétence requise sur une offre (`isRequired` : *booléen*). | N:1 vers `Internship`, N:1 vers `Skill` (Contrainte unique `internship_id + skill_id`). |
| **`Application`** | `application` | Dossier de candidature (`status`, `coverLetter`, `resumePath`, `companyNotes`, `interviewDate`, `interviewLocation`, `appliedAt`). | N:1 vers `StudentProfile`, N:1 vers `Internship` (Contrainte unique `student_id + internship_id`). |
| **`SavedInternship`** | `saved_internship` | Signet / Favori (`createdAt`). | N:1 vers `StudentProfile`, N:1 vers `Internship` (Contrainte unique `student_id + internship_id`). |
| **`Notification`** | `notification` | Alerte interne (`type`, `title`, `message`, `link`, `isRead`, `createdAt`). | N:1 vers `User`. |

---

## 2. DETAILED PAGE-BY-PAGE BREAKDOWN

---

### Module 1 : Pages Publiques

#### 1. Page d'Accueil (Landing Page)
- **Titre Public** : StageConnect — Le stage qui correspond à votre avenir
- **Route URL** : `/` (`app_home`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/HomeController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/HomeController.php) (`index()`)
  - *Vue Twig* : [`templates/home/index.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/home/index.html.twig)
  - *Composant Carte* : [`templates/components/_internship_card.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/components/_internship_card.html.twig)
- **Accès & Rôle** : Public (Tous visiteurs, anonymes ou authentifiés)
- **Description & Rôle de la Page** : Vitrine officielle de StageConnect valorisant la proposition de valeur, les statistiques réelles de la plateforme, les offres les plus récentes et la pédagogie du Smart Matching.
- **Fonctionnalités & Éléments Interactifs** :
  - Hero section avec badges visuels et boutons d'appel à l'action (*Trouver mon stage* / *Recruter un stagiaire*).
  - Barre de recherche rapide à 3 champs (Mots-clés, Spécialité, Ville) dirigeant vers le Job Board avec paramètres GET.
  - Statistiques en direct connectées à la base de données : nombre d'offres actives, entreprises partenaires et étudiants inscrits.
  - Grille des filières & spécialités avec comptage dynamique d'offres associées.
  - Grille des 6 dernières offres publiées avec badges d'organisation du travail (Sur site, Hybride, Télétravail).
  - Présentation explicative du moteur de Smart Matching avec exemple interactif.
  - Section en 3 étapes *« Comment fonctionne StageConnect ? »*.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `Internship` (comptage et sélection des 6 dernières offres), `CompanyProfile` (comptage), `StudentProfile` (comptage).

---

#### 2. Comment ça marche ?
- **Titre Public** : Comment ça marche ? — StageConnect
- **Route URL** : `/comment-ca-marche` (`app_how_it_works`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/HomeController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/HomeController.php) (`howItWorks()`)
  - *Vue Twig* : [`templates/home/how_it_works.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/home/how_it_works.html.twig)
- **Accès & Rôle** : Public
- **Description & Rôle de la Page** : Guide détaillé décrivant l'ensemble des parcours utilisateurs, de l'inscription à la signature de convention de stage.
- **Fonctionnalités & Éléments Interactifs** :
  - Parcours détaillé en 4 étapes pour les étudiants (Profil, Matching, Candidature en direct, Suivi).
  - Parcours détaillé en 4 étapes pour les recruteurs (Profil marque employeur, Diffusion d'offres, Pipeline de recrutement, Entretiens).
  - Liens directs de conversion vers l'inscription Étudiant ou Entreprise.
- **Opérations Base de Données (CRUD)** : Aucune (statique).

---

#### 3. Répertoire des Stages (Job Board)
- **Titre Public** : Trouver un stage — StageConnect
- **Route URL** : `/stages` (`internship_index`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/InternshipController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/InternshipController.php) (`index()`)
  - *Vue Twig* : [`templates/internship/index.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/internship/index.html.twig)
  - *Services Associés* : [`src/Service/MatchingService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/MatchingService.php), [`src/Repository/InternshipRepository.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Repository/InternshipRepository.php)
- **Accès & Rôle** : Public (enrichi si connecté avec `ROLE_STUDENT`)
- **Description & Rôle de la Page** : Moteur d'exploration centralisé de toutes les offres de stages publiées au Maroc.
- **Fonctionnalités & Éléments Interactifs** :
  - Barre latérale de filtres persistants :
    * Mot-clé textuel (titre, description, entreprise)
    * Spécialité (Développement Web, Data & IA, Cybersécurité, DevOps, UI/UX, etc.)
    * Ville
    * Mode de travail (Sur site, Hybride, Télétravail)
    * Niveau d'études requis (Bac+2, Bac+3, Bac+4, Bac+5)
    * Durée (2 mois, 3 mois, 4 à 6 mois PFE)
  - Menu de tri : *Plus récentes*, *Date limite proche*, *Vues (popularité)*, et **Score de compatibilité** (actif si étudiant connecté).
  - Badges de Smart Matching affichant le pourcentage calculé pour chaque offre pour l'étudiant connecté.
  - Bouton favori/signet instantané pour sauvegarder une offre.
  - Pagination dynamique (9 offres par page).
  - État vide avec bouton de réinitialisation si aucun stage ne correspond aux critères.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `Internship` (`searchWithFilters()`, `countWithFilters()`), `StudentProfile`, `StudentSkill` (pour le calcul du score).

---

#### 4. Fiche Détaillée d'une Offre
- **Titre Public** : [Titre du Stage] chez [Nom Entreprise] — StageConnect
- **Route URL** : `/stages/{id}` (`internship_show`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/InternshipController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/InternshipController.php) (`show()`)
  - *Vue Twig* : [`templates/internship/show.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/internship/show.html.twig)
  - *Services Associés* : [`src/Service/MatchingService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/MatchingService.php)
- **Accès & Rôle** : Public
- **Description & Rôle de la Page** : Présentation exhaustive d'une offre de stage comprenant le contexte, les missions, les compétences, l'adéquation au profil et le module de candidature.
- **Fonctionnalités & Éléments Interactifs** :
  - Compteur de vues incrémenté automatiquement à chaque visite.
  - En-tête avec logo entreprise, badge entreprise vérifiée, rémunération, niveau, durée et localisation.
  - **Widget Smart Matching transparent** (pour les étudiants connectés) détaillant :
    * Score global pondéré (ex. 92%)
    * Score compétences (50%) avec liste des compétences maîtrisées vs manquantes
    * Score spécialité (25%)
    * Score localisation/télétravail (15%)
    * Score niveau d'études (10%)
  - Blocs détaillés : *Description du poste*, *Missions et responsabilités*, *Profil recherché*, *Compétences attendues (Requises vs Souhaitées)*.
  - Carte récapitulative des caractéristiques de stage (date de début, date limite, places ouvertes).
  - Carte entreprise avec description et lien vers le site institutionnel.
  - Recommandation de 3 offres similaires.
  - Bouton de sauvegarde en favoris.
  - **Modal de candidature interactive** (si étudiant non encore postulé) avec saisie de lettre de motivation et choix d'utiliser le CV existant ou de téléverser un fichier spécifique.
  - Détection automatique si l'étudiant a déjà postulé (affichage du badge d'état actuel).
- **Opérations Base de Données (CRUD)** :
  - *READ* : `Internship`, `CompanyProfile`, `InternshipSkill`, `StudentProfile`, `Application`.
  - *UPDATE* : `Internship.viewsCount` (+1).

---

#### 5. Soumission de Candidature & Bascule de Favoris
- **Routes URL** :
  - `POST /stages/{id}/postuler` (`internship_apply`)
  - `POST /stages/{id}/sauvegarder` (`internship_save_toggle`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/InternshipController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/InternshipController.php) (`apply()`, `toggleSave()`)
  - *Services Associés* : [`src/Service/FileUploaderService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/FileUploaderService.php), [`src/Service/NotificationService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/NotificationService.php)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description & Rôle** : Actions POST pour enregistrer une candidature ou ajouter/retirer une offre des favoris.
- **Fonctionnalités & Éléments Interactifs** :
  - Vérification de l'ouverture de l'offre (ni clôturée ni expirée).
  - Contrôle anti-doublon strict (interdiction de postuler deux fois à la même offre).
  - Gestion du téléversement optionnel d'un CV ciblé avec validation de type (PDF/DOCX) et de taille (max 5 Mo).
  - Création de la candidature (`status = 'envoyee'`).
  - Notification automatique temps réel envoyée au recruteur.
  - Message flash de succès et redirection vers `/etudiant/candidatures`.
- **Opérations Base de Données (CRUD)** :
  - *CREATE* : `Application`, `Notification`, ou `SavedInternship`.
  - *DELETE* : `SavedInternship` (si déjà présente).

---

### Module 2 : Authentification & Sécurité

#### 1. Choix du Type de Compte
- **Titre Public** : Créer un compte — StageConnect
- **Route URL** : `/register` (`app_register`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/RegistrationController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/RegistrationController.php) (`registerChoice()`)
  - *Vue Twig* : [`templates/registration/choice.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/registration/choice.html.twig)
- **Accès & Rôle** : Public
- **Description** : Écran d'orientation clair invitant l'utilisateur à choisir entre un compte Candidat Étudiant ou un compte Recruteur Entreprise.

---

#### 2. Inscription Étudiant
- **Titre Public** : Inscription Étudiant — StageConnect
- **Route URL** : `GET|POST /register/etudiant` (`app_register_student`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/RegistrationController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/RegistrationController.php) (`registerStudent()`)
  - *Vue Twig* : [`templates/registration/register_student.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/registration/register_student.html.twig)
- **Accès & Rôle** : Public (visiteurs non connectés)
- **Description & Rôle** : Formulaire d'inscription créant à la fois le compte d'authentification et le profil académique.
- **Fonctionnalités & Champs** :
  - Prénom, Nom, Email, Mot de passe (min. 6 caractères), Téléphone, Ville, Établissement (école/université), Spécialité, Niveau d'études.
  - Validation serveur d'unicité d'email et de robustesse du mot de passe.
  - Hachage cryptographique du mot de passe avec l'algorithme Symfony PasswordHasher (Bcrypt/Argon2i).
- **Opérations Base de Données (CRUD)** :
  - *CREATE* : `User` (avec rôle `ROLE_STUDENT`, `isVerified = true`), `StudentProfile`.

---

#### 3. Inscription Entreprise
- **Titre Public** : Inscription Entreprise — StageConnect
- **Route URL** : `GET|POST /register/entreprise` (`app_register_company`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/RegistrationController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/RegistrationController.php) (`registerCompany()`)
  - *Vue Twig* : [`templates/registration/register_company.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/registration/register_company.html.twig)
- **Accès & Rôle** : Public
- **Description & Rôle** : Formulaire d'inscription créant le compte recruteur et le profil d'organisation.
- **Fonctionnalités & Champs** :
  - Raison sociale, Email RH, Mot de passe, Secteur d'activité, Ville, Site web, Téléphone.
  - Statut de vérification initial fixé à `'pending'`.
- **Opérations Base de Données (CRUD)** :
  - *CREATE* : `User` (avec rôle `ROLE_COMPANY`, `isVerified = true`), `CompanyProfile`.

---

#### 4. Connexion & Déconnexion
- **Titre Public** : Connexion — StageConnect
- **Routes URL** :
  - `/login` (`app_login`)
  - `/logout` (`app_logout`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/OussController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/OussController.php) (`login()`, `logout()`)
  - *Authentificateur* : [`src/Security/OussamaAuthenticator.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Security/OussamaAuthenticator.php)
  - *Vue Twig* : [`templates/security/login.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/security/login.html.twig)
- **Accès & Rôle** : Public pour `/login`, Authentifié pour `/logout`
- **Description & Rôle** : Point d'accès unique sécurisé avec aiguillage automatique.
- **Fonctionnalités Clés** :
  - Protection CSRF native avec `CsrfTokenBadge('authenticate')`.
  - Option Remember Me (`_remember_me`).
  - **Aiguillage dynamique après connexion réussie** :
    * `ROLE_ADMIN` &rarr; `/admin/dashboard`
    * `ROLE_COMPANY` &rarr; `/entreprise/dashboard`
    * `ROLE_STUDENT` &rarr; `/etudiant/dashboard`
    * Fallback &rarr; `/`
  - Encadré d'assistance avec identifiants de démonstration pour tests immédiats.
  - Déconnexion interceptée par le pare-feu Symfony invalidant la session.

---

### Module 3 : Espace Étudiant (`ROLE_STUDENT`)

#### 1. Vue d'Ensemble (Dashboard Étudiant)
- **Titre Public** : Tableau de bord Étudiant — StageConnect
- **Route URL** : `/etudiant/dashboard` (`student_dashboard`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/StudentDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/StudentDashboardController.php) (`dashboard()`)
  - *Vue Twig* : [`templates/student/dashboard.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/dashboard.html.twig)
  - *Sidebar* : [`templates/student/_sidebar.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/_sidebar.html.twig)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description & Rôle** : Synthèse de progression du candidat, suivi chiffré des démarches et recommandations personnalisées.
- **Fonctionnalités & Éléments Interactifs** :
  - Message de bienvenue avec prénom et avatar généré dynamiquement.
  - Jauge de complétion du profil (pourcentage sur 7 dimensions clés : nom, téléphone, école, filière, bio, CV, compétences) avec lien direct vers les éléments manquants.
  - 4 métriques réelles issues de la base :
    * Candidatures soumises
    * En cours d'examen
    * Entretiens programmés
    * Propositions acceptées
  - Section *« Stages recommandés pour vous »* affichant les offres ayant le plus fort score de Smart Matching pour le profil.
  - Historique chronologique des 5 dernières candidatures avec date, statut et alertes d'entretien.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `StudentProfile`, `Application`, `Internship`, `StudentSkill`.

---

#### 2. Suivi des Candidatures
- **Titre Public** : Mes Candidatures — StageConnect
- **Routes URL** :
  - `GET /etudiant/candidatures` (`student_applications`)
  - `POST /etudiant/candidatures/{id}/retirer` (`student_application_withdraw`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/StudentDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/StudentDashboardController.php) (`applications()`, `withdrawApplication()`)
  - *Vue Twig* : [`templates/student/applications.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/applications.html.twig)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description & Rôle** : Tableau de bord de suivi du cycle de vie de chaque candidature soumise.
- **Fonctionnalités & Éléments Interactifs** :
  - Liste exhaustive de toutes les candidatures avec statut visuel harmonisé :
    * Envoyée (`badge-primary`)
    * En cours d'examen (`badge-warning`)
    * Présélectionnée (`badge-indigo`)
    * Entretien programmé (`badge-purple`)
    * Acceptée (`badge-success`)
    * Refusée (`badge-danger`)
    * Retirée (`badge-neutral`)
  - Bloc d'information d'entretien avec date, heure et bouton d'accès direct au lien de visioconférence (Google Meet, Teams...).
  - Accordéon dépliable pour relire la lettre de motivation soumise.
  - Action sécurisée *« Retirer »* avec confirmation pour se désister proprement d'un processus.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `Application`, `Internship`, `CompanyProfile`.
  - *UPDATE* : `Application.status` &rarr; `'retiree'`.

---

#### 3. Stages Sauvegardés
- **Titre Public** : Mes Stages Sauvegardés — StageConnect
- **Route URL** : `/etudiant/favoris` (`student_saved`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/StudentDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/StudentDashboardController.php) (`savedInternships()`)
  - *Vue Twig* : [`templates/student/saved.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/saved.html.twig)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description** : Répertoire personnel des offres mises de côté par l'étudiant avec possibilité de postuler ou de retirer le signet.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `SavedInternship`, `Internship`.

---

#### 4. Mon Profil Étudiant
- **Titre Public** : Mon Profil Étudiant — StageConnect
- **Route URL** : `GET|POST /etudiant/profil` (`student_profile`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/StudentDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/StudentDashboardController.php) (`profile()`)
  - *Vue Twig* : [`templates/student/profile.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/profile.html.twig)
  - *Service Associé* : [`src/Service/FileUploaderService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/FileUploaderService.php)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description & Rôle** : Édition des informations personnelles, académiques et professionnelles partagées avec les recruteurs.
- **Fonctionnalités & Éléments Interactifs** :
  - Informations générales : Prénom, Nom, Téléphone, Ville de résidence, Bio.
  - Cursus académique : Établissement, Filière, Niveau d'études.
  - Liens web : GitHub, LinkedIn, Portfolio.
  - Préférences de stage : Ville souhaitée, Modalité (*Sur site, Hybride, Télétravail*), Durée recherchée, Interrupteur de disponibilité immédiate.
  - Téléversement sécurisé de CV : Envoi de fichier PDF/DOCX (max 5 Mo), renommé avec slug sécurisé et horodatage unique sous `public/uploads/cvs/`, avec lien de téléchargement direct du CV actif.
- **Opérations Base de Données (CRUD)** :
  - *READ / UPDATE* : `StudentProfile`.

---

#### 5. Mes Compétences
- **Titre Public** : Mes Compétences — StageConnect
- **Route URL** : `GET|POST /etudiant/competences` (`student_skills`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/StudentDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/StudentDashboardController.php) (`skills()`)
  - *Vue Twig* : [`templates/student/skills.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/skills.html.twig)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description & Rôle** : Gestionnaire précis des compétences techniques et comportementales qui alimente le moteur de Smart Matching.
- **Fonctionnalités & Éléments Interactifs** :
  - Liste des compétences enregistrées avec catégorie et niveau de maîtrise (*Débutant, Intermédiaire, Avancé, Expert*).
  - Formulaire d'ajout rapide avec champ autocomplété (`<datalist>`) relié à la table des compétences du catalogue.
  - Création automatique d'une nouvelle compétence dans `Skill` si elle n'existait pas encore.
  - Bouton de suppression individuelle d'une compétence.
- **Opérations Base de Données (CRUD)** :
  - *READ / CREATE / DELETE* : `StudentSkill`, `Skill`.

---

#### 6. Générateur de CV (CV Builder)
- **Titre Public** : Générateur de CV — StageConnect
- **Route URL** : `/etudiant/cv-builder` (`student_cv_builder`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/StudentDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/StudentDashboardController.php) (`cvBuilder()`)
  - *Vue Twig* : [`templates/student/cv_builder.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/student/cv_builder.html.twig)
- **Accès & Rôle** : `ROLE_STUDENT`
- **Description & Rôle** : Visualisation en direct d'un CV normalisé généré automatiquement à partir des données réelles du profil étudiant.
- **Fonctionnalités & Éléments Interactifs** :
  - Mise en page professionnelle : En-tête avec coordonnées, biographie/objectifs, formation détaillée, grille des compétences avec niveaux, critères de recherche.
  - Bouton *« Imprimer / Exporter en PDF »* exploitant l'impression navigateur avec règles `@media print` dédiées (masquage de la navigation et de la barre latérale pour un document PDF parfait).
- **Opérations Base de Données (CRUD)** :
  - *READ* : `StudentProfile`, `StudentSkill`.

---

### Module 4 : Espace Entreprise (`ROLE_COMPANY`)

#### 1. Tableau de bord Recruteur
- **Titre Public** : Espace Entreprise — StageConnect
- **Route URL** : `/entreprise/dashboard` (`company_dashboard`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/CompanyDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/CompanyDashboardController.php) (`dashboard()`)
  - *Vue Twig* : [`templates/company/dashboard.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/company/dashboard.html.twig)
  - *Sidebar* : [`templates/company/_sidebar.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/company/_sidebar.html.twig)
- **Accès & Rôle** : `ROLE_COMPANY`
- **Description & Rôle** : Centre de contrôle du recruteur.
- **Fonctionnalités & Éléments Interactifs** :
  - Bannière d'état de vérification de l'organisation (*En attente* ou *Vérifiée*).
  - 4 indicateurs de performance clés : Total des offres, Offres actives, Total des candidatures reçues, Entretiens programmés.
  - Flux des dernières candidatures reçues avec identité de l'étudiant, établissement, offre ciblée, statut et accès direct au CV téléversé.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `CompanyProfile`, `Internship`, `Application`, `StudentProfile`.

---

#### 2. Mes Offres de Stage
- **Titre Public** : Mes Offres de Stage — StageConnect
- **Route URL** : `/entreprise/offres` (`company_internships`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/CompanyDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/CompanyDashboardController.php) (`internships()`)
  - *Vue Twig* : [`templates/company/internships.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/company/internships.html.twig)
- **Accès & Rôle** : `ROLE_COMPANY`
- **Description & Rôle** : Tableau de gestion de l'ensemble des offres déposées par l'entreprise avec isolation stricte des données.
- **Fonctionnalités & Éléments Interactifs** :
  - Tableau récapitulatif : Titre, Spécialité, Nombre de candidatures reçues, Date limite, Statut (*Publiée, Brouillon, Clôturée*).
  - Actions rapides par ligne :
    * Bascule de statut (Publier &harr; Clôturer)
    * Modifier l'offre
    * Prévisualiser l'annonce publique
    * Supprimer définitivement avec dialogue de confirmation
- **Opérations Base de Données (CRUD)** :
  - *READ* : `Internship` (filtrées par `company = currentCompany`).

---

#### 3. Création & Édition d'Offre
- **Routes URL** :
  - `GET|POST /entreprise/offres/nouvelle` (`company_internship_new`)
  - `GET|POST /entreprise/offres/{id}/editer` (`company_internship_edit`)
  - `POST /entreprise/offres/{id}/statut` (`company_internship_toggle_status`)
  - `POST /entreprise/offres/{id}/supprimer` (`company_internship_delete`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/CompanyDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/CompanyDashboardController.php)
  - *Vue Twig* : [`templates/company/internship_form.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/company/internship_form.html.twig)
- **Accès & Rôle** : `ROLE_COMPANY`
- **Description & Rôle** : Formulaire multi-sections permettant de publier et modifier des offres de stage hautement qualifiées.
- **Champs & Paramètres** :
  - Intitulé du poste, Spécialité, Ville, Description globale, Missions, Profil attendu.
  - Saisie des compétences ciblées par tags séparés par des virgules avec boutons d'ajout rapide (Symfony, React, Python, Docker...).
  - Modalité (*Sur site, Hybride, Télétravail*), Durée (*2 mois, 3 mois, 4 à 6 mois PFE*), Niveau requis (*Bac+2 à Bac+5*), Indemnité de stage, Nombre de postes ouverts.
  - Date de démarrage souhaitée, Date limite des candidatures, Statut de diffusion (*Publiée, Brouillon, Clôturée*).
- **Opérations Base de Données (CRUD)** :
  - *CREATE / UPDATE / DELETE* : `Internship`, `InternshipSkill`.

---

#### 4. Pipeline Candidats & Planification d'Entretiens
- **Routes URL** :
  - `GET /entreprise/candidatures` (`company_applications`)
  - `POST /entreprise/candidatures/{id}/statut` (`company_application_update_status`)
  - `POST /entreprise/candidatures/{id}/entretien` (`company_application_schedule_interview`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/CompanyDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/CompanyDashboardController.php)
  - *Vue Twig* : [`templates/company/applications.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/company/applications.html.twig)
  - *Services Associés* : [`src/Service/MatchingService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/MatchingService.php), [`src/Service/NotificationService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/NotificationService.php)
- **Accès & Rôle** : `ROLE_COMPANY`
- **Description & Rôle** : Outil ATS (Applicant Tracking System) complet pour qualifier, filtrer et gérer les candidatures reçues.
- **Fonctionnalités & Éléments Interactifs** :
  - Filtre combiné par offre et par statut de candidature.
  - Fiche synthétique candidat : Nom, École, Niveau, Spécialité, Ville, Tags des compétences avec niveau.
  - **Badge de score Smart Matching** calculé spécifiquement pour chaque candidat par rapport à l'offre à laquelle il a postulé.
  - Bouton de téléchargement immédiat du CV de l'étudiant.
  - Accordéon de lecture de la lettre de motivation.
  - Formulaire de mise à jour de statut (*En examen, Présélectionnée, Acceptée, Refusée*) avec saisie de notes internes recruteur.
  - **Modal de planification d'entretien** : sélection de date/heure et saisie du lien de visioconférence (Google Meet, Teams...).
  - Déclenchement automatique de notifications internes persistantes adressées à l'étudiant à chaque mise à jour.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `Application`, `StudentProfile`, `Internship`, `StudentSkill`.
  - *UPDATE* : `Application.status`, `Application.interviewDate`, `Application.interviewLocation`, `Application.companyNotes`.
  - *CREATE* : `Notification` (pour l'étudiant).

---

#### 5. Profil Entreprise
- **Titre Public** : Profil Entreprise — StageConnect
- **Route URL** : `GET|POST /entreprise/profil` (`company_profile`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/CompanyDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/CompanyDashboardController.php) (`profile()`)
  - *Vue Twig* : [`templates/company/profile.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/company/profile.html.twig)
  - *Service Associé* : [`src/Service/FileUploaderService.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Service/FileUploaderService.php)
- **Accès & Rôle** : `ROLE_COMPANY`
- **Description & Rôle** : Configuration de l'identité de l'entreprise et de sa marque employeur.
- **Fonctionnalités & Éléments Interactifs** :
  - Raison sociale, Secteur, Ville, Effectif (*1-10, 11-50, 51-200, 201-500, 500+*), Site web officiel, Coordonnées RH (email et téléphone), Description d'activité.
  - Téléversement du logo officiel (PNG, JPG, SVG, WEBP max 3 Mo) stocké sous `public/uploads/logos/`.
- **Opérations Base de Données (CRUD)** :
  - *READ / UPDATE* : `CompanyProfile`.

---

### Module 5 : Espace Administrateur (`ROLE_ADMIN`)

#### 1. Vue Globale (Dashboard Admin)
- **Titre Public** : Administration — StageConnect
- **Route URL** : `/admin/dashboard` (`admin_dashboard`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/AdminDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/AdminDashboardController.php) (`dashboard()`)
  - *Vue Twig* : [`templates/admin/dashboard.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/admin/dashboard.html.twig)
  - *Sidebar* : [`templates/admin/_sidebar.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/admin/_sidebar.html.twig)
- **Accès & Rôle** : `ROLE_ADMIN`
- **Description & Rôle** : Tour de contrôle de la plateforme pour superviser la conformité, l'activité et valider les partenaires.
- **Fonctionnalités & Indicateurs** :
  - Indicateurs globaux réels : Comptes totaux, Étudiants, Entreprises, Offres actives vs Offres totales.
  - File d'attente des entreprises en attente de validation avec boutons d'approbation ou de rejet directs.
  - Tableau des dernières inscriptions sur la plateforme avec badges de rôle.
  - Tableau des dernières offres publiées avec accès direct à la modération.
- **Opérations Base de Données (CRUD)** :
  - *READ* : `User`, `StudentProfile`, `CompanyProfile`, `Internship`, `Application`.

---

#### 2. Gestion des Utilisateurs
- **Titre Public** : Gestion des Utilisateurs — Administration
- **Routes URL** :
  - `GET /admin/utilisateurs` (`admin_users`)
  - `POST /admin/utilisateurs/{id}/supprimer` (`admin_user_delete`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/AdminDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/AdminDashboardController.php)
  - *Vue Twig* : [`templates/admin/users.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/admin/users.html.twig)
- **Accès & Rôle** : `ROLE_ADMIN`
- **Description & Rôle** : Annuaire de l'ensemble des comptes créés. Permet la consultation des détails et la suppression définitive (avec protection bloquant l'auto-suppression du compte administrateur en cours d'utilisation).
- **Opérations Base de Données (CRUD)** :
  - *READ / DELETE* : `User` (et cascade de ses profils associés).

---

#### 3. Vérification des Entreprises
- **Titre Public** : Vérification des Entreprises — Administration
- **Routes URL** :
  - `GET /admin/entreprises` (`admin_companies`)
  - `POST /admin/entreprises/{id}/statut` (`admin_company_status`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/AdminDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/AdminDashboardController.php)
  - *Vue Twig* : [`templates/admin/companies.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/admin/companies.html.twig)
- **Accès & Rôle** : `ROLE_ADMIN`
- **Description & Rôle** : Supervision des organisations recruteuses pour attribuer ou révoquer le badge de confiance *« Entreprise Vérifiée »*.
- **Opérations Base de Données (CRUD)** :
  - *READ / UPDATE* : `CompanyProfile.verificationStatus` (`'verified'`, `'rejected'`, `'pending'`).

---

#### 4. Modération des Offres de Stage
- **Titre Public** : Modération des Offres — Administration
- **Routes URL** :
  - `GET /admin/offres` (`admin_internships`)
  - `POST /admin/offres/{id}/statut` (`admin_internship_status`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/AdminDashboardController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/AdminDashboardController.php)
  - *Vue Twig* : [`templates/admin/internships.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/admin/internships.html.twig)
- **Accès & Rôle** : `ROLE_ADMIN`
- **Description & Rôle** : Contrôle éditorial de toutes les offres de stage de la plateforme. Permet de forcer la clôture ou de supprimer définitivement une offre non conforme.
- **Opérations Base de Données (CRUD)** :
  - *READ / UPDATE / DELETE* : `Internship`.

---

### Module 6 : Notifications

- **Titre Public** : Centre de Notifications — StageConnect
- **Routes URL** :
  - `GET /notifications` (`app_notifications`)
  - `POST /notifications/{id}/lire` (`app_notification_read`)
  - `POST /notifications/tout-lire` (`app_notifications_read_all`)
- **Emplacements des Fichiers** :
  - *Contrôleur* : [`src/Controller/NotificationController.php`](file:///c:/xampp/htdocs/ouss_ggggg_directory/src/Controller/NotificationController.php)
  - *Vue Twig* : [`templates/notification/index.html.twig`](file:///c:/xampp/htdocs/ouss_ggggg_directory/templates/notification/index.html.twig)
- **Accès & Rôle** : `ROLE_USER` (tout utilisateur authentifié)
- **Description & Rôle** : Boîte de réception interne alertant en temps réel les étudiants et les recruteurs lors de chaque événement clé (statut de candidature modifié, convocation à un entretien, nouvelle candidature reçue).
- **Opérations Base de Données (CRUD)** :
  - *READ / UPDATE* : `Notification.isRead`.

---

## 3. USER WORKFLOWS & NAVIGATION MAP

### 3.1 Parcours Étudiant (De l'Inscription au Stage)

```mermaid
sequenceDiagram
    autonumber
    actor Etudiant as Étudiant
    participant Web as StageConnect
    actor Recruteur as Entreprise

    Etudiant->>Web: 1. Inscription (/register/etudiant)
    Web-->>Etudiant: Compte créé (ROLE_STUDENT)
    Etudiant->>Web: 2. Complétion du Profil & CV (/etudiant/profil)
    Etudiant->>Web: 3. Déclaration des Compétences (/etudiant/competences)
    Etudiant->>Web: 4. Recherche de Stages (/stages)
    Web-->>Etudiant: 5. Affichage des Scores Smart Matching (0-100%)
    Etudiant->>Web: 6. Consultation fiche & Postuler (/stages/{id}/postuler)
    Web->>Recruteur: 7. Notification nouvelle candidature
    Recruteur->>Web: 8. Examen du dossier & Présélection (/entreprise/candidatures)
    Web->>Etudiant: 9. Notification changement de statut
    Recruteur->>Web: 10. Planification d'entretien avec lien visio
    Web->>Etudiant: 11. Notification convocation à l'entretien
    Recruteur->>Web: 12. Décision finale : Statut Acceptée
    Web->>Etudiant: 13. Notification félicitations & validation du stage
```

---

### 3.2 Parcours Entreprise (De l'Inscription au Recrutement)

```mermaid
sequenceDiagram
    autonumber
    actor Recruteur as Entreprise
    participant Web as StageConnect
    actor Admin as Administrateur

    Recruteur->>Web: 1. Inscription (/register/entreprise)
    Web-->>Recruteur: Compte créé (ROLE_COMPANY, en attente)
    Admin->>Web: 2. Validation du compte (/admin/entreprises)
    Web-->>Recruteur: Badge "Entreprise Vérifiée" activé
    Recruteur->>Web: 3. Configuration du profil & logo (/entreprise/profil)
    Recruteur->>Web: 4. Rédaction & publication d'une offre (/entreprise/offres/nouvelle)
    Web-->>Recruteur: Offre diffusée sur le Job Board (/stages)
    Recruteur->>Web: 5. Consultation des candidatures & CVs (/entreprise/candidatures)
    Recruteur->>Web: 6. Tri par score de matching & passage en présélection
    Recruteur->>Web: 7. Planification de l'entretien (date, heure, lien Meet/Teams)
    Recruteur->>Web: 8. Confirmation finale de l'offre acceptée
```

---

### 3.3 Cycle de Vie des Statuts de Candidature

```mermaid
stateDiagram-v2
    [*] --> envoyee : Candidat postule (/stages/{id}/postuler)
    envoyee --> en_examen : Recruteur examine la candidature
    envoyee --> retiree : Étudiant retire sa candidature
    en_examen --> preselectionnee : Candidat retenu en shortlist
    en_examen --> refusee : Profil non retenu
    preselectionnee --> entretien : Entretien programmé (date & lien Meet)
    preselectionnee --> refusee : Écart de compétences
    entretien --> acceptee : Proposition de stage retenue
    entretien --> refusee : Échec à l'entretien
    acceptee --> [*]
    refusee --> [*]
    retiree --> [*]
```

---

## 4. DIRECTORY & FILE STRUCTURE TREE

```text
c:\xampp\htdocs\ouss_ggggg_directory\
│
├── assets/
│   ├── app.js                         # Point d'entrée AssetMapper
│   ├── stimulus_bootstrap.js          # Loader Stimulus
│   └── styles/
│       └── app.css                    # Design System SaaS StageConnect complet (tokens, boutons, cartes, CV print)
│
├── config/
│   ├── packages/
│   │   ├── doctrine.yaml              # Configuration Doctrine ORM
│   │   ├── doctrine_migrations.yaml   # Configuration des migrations et longueur de clé version
│   │   └── security.yaml              # Hiérarchie des rôles (RBAC) et pare-feux
│   └── services.yaml                  # Configuration des services et binding $projectDir
│
├── migrations/
│   ├── Version20261005133534.php      # Migration initiale (table user & messenger)
│   └── Version20261009120000.php      # Migration StageConnect (profils, offres, compétences, candidatures)
│
├── public/
│   ├── index.php                      # Point d'entrée HTTP
│   └── uploads/
│       ├── cvs/                       # Répertoire sécurisé des CV étudiants téléversés
│       └── logos/                     # Répertoire des logos d'entreprises
│
├── src/
│   ├── Command/
│   │   └── SeedDataCommand.php        # Commande app:seed-data (génération des données de démonstration réelles)
│   │
│   ├── Controller/
│   │   ├── AdminDashboardController.php     # Back-Office Admin (KPIs, modération, vérification)
│   │   ├── CompanyDashboardController.php   # Espace Entreprise (offres CRUD, pipeline candidats, profil)
│   │   ├── HomeController.php               # Accueil vitrine & page explicative
│   │   ├── InternshipController.php         # Job board, recherche, détail d'offre, candidature, favoris
│   │   ├── NotificationController.php       # Centre de notifications
│   │   ├── OussController.php               # Gestion login, logout et redirection intelligente
│   │   ├── RegistrationController.php       # Inscription ciblée Étudiant et Entreprise
│   │   └── StudentDashboardController.php   # Espace Étudiant (dashboard, candidatures, profil, CV builder)
│   │
│   ├── Entity/
│   │   ├── Application.php            # Candidature et cycle de vie des statuts
│   │   ├── CompanyProfile.php         # Profil entreprise
│   │   ├── Internship.php             # Offre de stage
│   │   ├── InternshipSkill.php        # Compétence requise sur un stage
│   │   ├── Notification.php           # Notifications internes
│   │   ├── SavedInternship.php        # Stages favoris / sauvegardés
│   │   ├── Skill.php                  # Référentiel des compétences
│   │   ├── StudentProfile.php         # Profil étudiant
│   │   ├── StudentSkill.php           # Compétence déclarée par un étudiant
│   │   └── User.php                   # Compte utilisateur racine et rôles
│   │
│   ├── Repository/
│   │   ├── ApplicationRepository.php
│   │   ├── CompanyProfileRepository.php
│   │   ├── InternshipRepository.php   # Méthodes searchWithFilters(), countWithFilters(), getPopularSpecialitiesWithCount()
│   │   ├── InternshipSkillRepository.php
│   │   ├── NotificationRepository.php
│   │   ├── SavedInternshipRepository.php
│   │   ├── SkillRepository.php
│   │   ├── StudentProfileRepository.php
│   │   ├── StudentSkillRepository.php
│   │   └── UserRepository.php
│   │
│   ├── Security/
│   │   └── OussamaAuthenticator.php   # Authentificateur Symfony LoginForm avec redirection par rôle
│   │
│   └── Service/
│       ├── FileUploaderService.php    # Gestion sécurisée du téléversement de fichiers (MIME, taille, slug)
│       ├── MatchingService.php        # Algorithme explicable de Smart Matching (0-100%)
│       └── NotificationService.php    # Service d'envoi et persistance de notifications
│
├── templates/
│   ├── base.html.twig                 # Template racine (Navigation SaaS, Lucide, Flashes, Footer)
│   ├── admin/
│   │   ├── _sidebar.html.twig         # Barre latérale Admin
│   │   ├── companies.html.twig        # Vérification des entreprises
│   │   ├── dashboard.html.twig        # Dashboard général
│   │   ├── internships.html.twig      # Modération des offres
│   │   └── users.html.twig            # Supervision des utilisateurs
│   │
│   ├── company/
│   │   ├── _sidebar.html.twig         # Barre latérale Entreprise
│   │   ├── applications.html.twig     # Pipeline des candidatures & modal d'entretien
│   │   ├── dashboard.html.twig        # Dashboard recruteur
│   │   ├── internship_form.html.twig  # Formulaire création/édition d'offre
│   │   ├── internships.html.twig      # Liste des offres
│   │   └── profile.html.twig          # Fiche entreprise et logo
│   │
│   ├── components/
│   │   └── _internship_card.html.twig # Composant carte de stage réutilisable
│   │
│   ├── home/
│   │   ├── how_it_works.html.twig     # Page Comment ça marche
│   │   └── index.html.twig            # Page d'accueil publique
│   │
│   ├── internship/
│   │   ├── index.html.twig            # Liste des offres avec filtres latéraux et tri
│   │   └── show.html.twig             # Fiche détaillée de stage et modal de candidature
│   │
│   ├── notification/
│   │   └── index.html.twig            # Centre de notifications
│   │
│   ├── registration/
│   │   ├── choice.html.twig           # Choix Étudiant vs Entreprise
│   │   ├── register_company.html.twig # Inscription Recruteur
│   │   └── register_student.html.twig # Inscription Étudiant
│   │
│   ├── security/
│   │   └── login.html.twig            # Page de connexion moderne
│   │
│   └── student/
│       ├── _sidebar.html.twig         # Barre latérale Étudiant
│       ├── applications.html.twig     # Suivi des candidatures et retraits
│       ├── cv_builder.html.twig       # Générateur de CV avec mise en page print/PDF
│       ├── dashboard.html.twig        # Dashboard candidat et recommandations
│       ├── profile.html.twig          # Édition du profil et téléversement de CV
│       ├── saved.html.twig            # Stages en favoris
│       └── skills.html.twig           # Gestionnaire de compétences
│
└── tests/
    ├── Controller/
    │   └── OussControllerTest.php     # Test de la page d'accueil et des redirections
    ├── DashboardSecurityTest.php      # Tests fonctionnels des accès par rôle (Étudiant, Recruteur, Admin)
    └── RegistrationControllerTest.php # Tests fonctionnels des inscriptions
```

---

## 5. GUIDE DE DÉPLOIEMENT, EXÉCUTION & TESTS

### 5.1 Démarrage du Serveur Local
Dans le répertoire racine du projet :
```bash
symfony server:start
# Ou via le serveur interne PHP :
# php -S 127.0.0.1:8000 -t public
```
L'application est immédiatement accessible à l'adresse : **`http://127.0.0.1:8000`**

### 5.2 Synchronisation de la Base de Données & Données de Démonstration
Pour initialiser ou rafraîchir les tables et le catalogue d'exemples réalistes (entreprises marocaines, étudiants, offres et candidatures) :
```bash
php bin/console doctrine:schema:update --force
php bin/console app:seed-data
```

### 5.3 Exécution de la Suite de Tests Automatisée
La suite de tests PHPUnit valide l'intégrité de la sécurité, des contrôleurs et des formulaires :
```bash
php bin/phpunit
```
**Résultat attendu :**  
`OK (11 tests, 46 assertions)` — 100% de réussite.

### 5.4 Comptes de Test Préconfigurés

| Rôle | Adresse Email | Mot de passe | Espace Accessible |
|---|---|---|---|
| **Étudiant (Candidat)** | `oussamaayda38@gmail.com` | `oussama123` | [Mon Espace Étudiant](http://127.0.0.1:8000/etudiant/dashboard) |
| **Entreprise (Recruteur)** | `recrutement@capgemini.ma` | `capgemini123` | [Espace Entreprise](http://127.0.0.1:8000/entreprise/dashboard) |
| **Administrateur** | `admin@stageconnect.ma` | `admin123` | [Administration Back-Office](http://127.0.0.1:8000/admin/dashboard) |
