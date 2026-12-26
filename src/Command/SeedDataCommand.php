<?php

namespace App\Command;

use App\Entity\Application;
use App\Entity\CompanyProfile;
use App\Entity\Internship;
use App\Entity\InternshipSkill;
use App\Entity\Notification;
use App\Entity\Skill;
use App\Entity\StudentProfile;
use App\Entity\StudentSkill;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed-data',
    description: 'Seed the database with realistic demo data for StageConnect',
)]
class SeedDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('StageConnect Database Seeder');

        // 1. Create or ensure Skills
        $skillsData = [
            // Tech Web & Dev
            ['PHP', 'Technique'],
            ['Symfony', 'Technique'],
            ['JavaScript', 'Technique'],
            ['TypeScript', 'Technique'],
            ['React', 'Technique'],
            ['Vue.js', 'Technique'],
            ['Node.js', 'Technique'],
            ['Python', 'Technique'],
            ['Django', 'Technique'],
            ['Java', 'Technique'],
            ['Spring Boot', 'Technique'],
            ['Flutter', 'Technique'],
            ['HTML5 & CSS3', 'Technique'],
            // Data & AI
            ['SQL & MySQL', 'Technique'],
            ['Machine Learning', 'Data & IA'],
            ['Deep Learning', 'Data & IA'],
            ['Pandas & NumPy', 'Data & IA'],
            ['Power BI', 'Data & IA'],
            ['Big Data', 'Data & IA'],
            // DevOps & Cloud & Security
            ['Docker', 'DevOps & Cloud'],
            ['Kubernetes', 'DevOps & Cloud'],
            ['AWS', 'DevOps & Cloud'],
            ['CI/CD & Git', 'DevOps & Cloud'],
            ['Cybersécurité', 'Sécurité'],
            ['Linux & Réseaux', 'Systèmes & Réseaux'],
            // Design & Soft Skills
            ['Figma / UI/UX', 'Design'],
            ['Gestion de projet Agile / Scrum', 'Management'],
            ['Communication', 'Soft Skills'],
            ['Travail en équipe', 'Soft Skills'],
            ['Anglais professionnel', 'Langues'],
            ['Français professionnel', 'Langues'],
        ];

        $skillsMap = [];
        $skillRepo = $this->em->getRepository(Skill::class);

        foreach ($skillsData as [$sName, $sCat]) {
            $skill = $skillRepo->findOneBy(['name' => $sName]);
            if (!$skill) {
                $skill = new Skill();
                $skill->setName($sName);
                $skill->setCategory($sCat);
                $this->em->persist($skill);
            }
            $skillsMap[$sName] = $skill;
        }
        $this->em->flush();
        $io->note('Skills created / verified.');

        // 2. Admin User
        $userRepo = $this->em->getRepository(User::class);
        $admin = $userRepo->findOneBy(['email' => 'admin@stageconnect.ma']);
        if (!$admin) {
            $admin = new User();
            $admin->setEmail('admin@stageconnect.ma');
            $admin->setRoles(['ROLE_ADMIN']);
            $admin->setIsVerified(true);
            $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
            $this->em->persist($admin);
        }

        // 3. Companies
        $companiesData = [
            [
                'email' => 'recrutement@capgemini.ma',
                'password' => 'capgemini123',
                'name' => 'Capgemini Maroc',
                'sector' => 'Technologies & Conseil IT',
                'location' => 'Casablanca',
                'size' => '500+',
                'website' => 'https://www.capgemini.com/ma-fr',
                'desc' => 'Leader mondial du conseil, des services informatiques et de la transformation numérique, implanté à Casanearshore Casablanca et Rabat.',
                'status' => 'verified',
            ],
            [
                'email' => 'carrieres@ocpgroup.ma',
                'password' => 'ocp123456',
                'name' => 'OCP Digital Lab',
                'sector' => 'Industrie & Innovation Digitale',
                'location' => 'Casablanca',
                'size' => '500+',
                'website' => 'https://www.ocpgroup.ma',
                'desc' => 'Entité d\'accélération digitale du Groupe OCP dédiée à l\'Industrie 4.0, l\'IoT et la transition technologique.',
                'status' => 'verified',
            ],
            [
                'email' => 'jobs@leyton.ma',
                'password' => 'leyton123',
                'name' => 'Leyton Maroc',
                'sector' => 'Conseil & R&D',
                'location' => 'Casablanca',
                'size' => '201-500',
                'website' => 'https://www.leyton.com',
                'desc' => 'Cabinet international de conseil en innovation, développement logiciel et financement de la recherche.',
                'status' => 'verified',
            ],
            [
                'email' => 'rh@inetum.ma',
                'password' => 'inetum123',
                'name' => 'Inetum Maroc',
                'sector' => 'Services Numériques (ESN)',
                'location' => 'Rabat',
                'size' => '201-500',
                'website' => 'https://www.inetum.com',
                'desc' => 'Entreprise de services numériques agile qui aide les entreprises et institutions à tirer le meilleur parti du flux digital.',
                'status' => 'verified',
            ],
            [
                'email' => 'contact@fintechlab.ma',
                'password' => 'fintech123',
                'name' => 'NeoPay Solutions',
                'sector' => 'Fintech & Paiement Mobile',
                'location' => 'Casablanca',
                'size' => '11-50',
                'website' => 'https://www.neopay.ma',
                'desc' => 'Startup marocaine en forte croissance développant des passerelles de paiement nouvelle génération et des micro-crédits digitaux.',
                'status' => 'pending',
            ],
        ];

        $companyProfilesMap = [];
        foreach ($companiesData as $c) {
            $user = $userRepo->findOneBy(['email' => $c['email']]);
            if (!$user) {
                $user = new User();
                $user->setEmail($c['email']);
                $user->setRoles(['ROLE_COMPANY']);
                $user->setIsVerified(true);
                $user->setPassword($this->hasher->hashPassword($user, $c['password']));
                $this->em->persist($user);
            }

            $cp = $user->getCompanyProfile();
            if (!$cp) {
                $cp = new CompanyProfile();
                $cp->setUser($user);
                $user->setCompanyProfile($cp);
                $this->em->persist($cp);
            }
            $cp->setCompanyName($c['name']);
            $cp->setSector($c['sector']);
            $cp->setLocation($c['location']);
            $cp->setCompanySize($c['size']);
            $cp->setWebsiteUrl($c['website']);
            $cp->setDescription($c['desc']);
            $cp->setContactEmail($c['email']);
            $cp->setVerificationStatus($c['status']);

            $companyProfilesMap[$c['name']] = $cp;
        }
        $this->em->flush();
        $io->note('Companies created / verified.');

        // 4. Students (including existing users oussamaayda38@gmail.com and achraf.s.2001@gmail.com)
        $studentsData = [
            [
                'email' => 'oussamaayda38@gmail.com',
                'password' => 'oussama123',
                'firstName' => 'Oussama',
                'lastName' => 'Ayda',
                'phone' => '+212 6 12 34 56 78',
                'university' => 'EMSI Casablanca',
                'speciality' => 'Développement Web & Mobile',
                'educationLevel' => 'Bac+5',
                'location' => 'Casablanca',
                'preferredLocation' => 'Casablanca',
                'preferredType' => 'hybride',
                'preferredDuration' => '3 à 6 mois',
                'bio' => 'Élève ingénieur en 5ème année à l\'EMSI passionné par le développement d\'applications web full-stack modernes avec Symfony, React et les architectures cloud.',
                'github' => 'https://github.com/oussamaayda',
                'linkedin' => 'https://linkedin.com/in/oussama-ayda',
                'skills' => [
                    'PHP' => 'avancé',
                    'Symfony' => 'avancé',
                    'JavaScript' => 'avancé',
                    'React' => 'intermédiaire',
                    'SQL & MySQL' => 'avancé',
                    'Docker' => 'intermédiaire',
                    'CI/CD & Git' => 'avancé',
                ],
            ],
            [
                'email' => 'achraf.s.2001@gmail.com',
                'password' => 'achraf123',
                'firstName' => 'Achraf',
                'lastName' => 'Sadiki',
                'phone' => '+212 6 98 76 54 32',
                'university' => 'ENSIAS Rabat',
                'speciality' => 'Data Science & IA',
                'educationLevel' => 'Bac+5',
                'location' => 'Rabat',
                'preferredLocation' => 'Rabat',
                'preferredType' => 'sur_site',
                'preferredDuration' => '6 mois',
                'bio' => 'Futur ingénieur ENSIAS spécialisé en Data Engineering, Machine Learning et analyse de données massives.',
                'github' => 'https://github.com/achrafsadiki',
                'linkedin' => 'https://linkedin.com/in/achraf-sadiki',
                'skills' => [
                    'Python' => 'expert',
                    'Pandas & NumPy' => 'expert',
                    'Machine Learning' => 'avancé',
                    'SQL & MySQL' => 'avancé',
                    'Power BI' => 'intermédiaire',
                    'Docker' => 'intermédiaire',
                ],
            ],
            [
                'email' => 'salma.bennani@stageconnect.ma',
                'password' => 'salma123',
                'firstName' => 'Salma',
                'lastName' => 'Bennani',
                'phone' => '+212 6 45 67 89 01',
                'university' => 'INPT Rabat',
                'speciality' => 'Cybersécurité & Cloud',
                'educationLevel' => 'Bac+5',
                'location' => 'Rabat',
                'preferredLocation' => 'Casablanca',
                'preferredType' => 'hybride',
                'preferredDuration' => '4 à 6 mois',
                'bio' => 'Étudiante ingénieure à l\'INPT passionnée par la sécurité offensive, l\'audit de conformité et l\'infrastructure cloud sécurisée.',
                'github' => 'https://github.com/salmabennani',
                'linkedin' => 'https://linkedin.com/in/salma-bennani',
                'skills' => [
                    'Cybersécurité' => 'avancé',
                    'Linux & Réseaux' => 'expert',
                    'Docker' => 'intermédiaire',
                    'Python' => 'intermédiaire',
                    'Anglais professionnel' => 'avancé',
                ],
            ],
            [
                'email' => 'youssef.elamrani@stageconnect.ma',
                'password' => 'youssef123',
                'firstName' => 'Youssef',
                'lastName' => 'El Amrani',
                'phone' => '+212 6 22 33 44 55',
                'university' => '1337 Coding School',
                'speciality' => 'Développement Logiciel',
                'educationLevel' => 'Bac+3',
                'location' => 'Casablanca',
                'preferredLocation' => 'Casablanca',
                'preferredType' => 'teletravail',
                'preferredDuration' => '6 mois',
                'bio' => 'Développeur passionné issu du cursus 1337 (42 Network), autonome, orienté résolution de problèmes et architectures performantes.',
                'github' => 'https://github.com/yelamrani',
                'linkedin' => 'https://linkedin.com/in/youssef-elamrani',
                'skills' => [
                    'JavaScript' => 'expert',
                    'TypeScript' => 'avancé',
                    'Node.js' => 'expert',
                    'React' => 'avancé',
                    'Docker' => 'avancé',
                ],
            ],
        ];

        $studentProfilesMap = [];
        foreach ($studentsData as $s) {
            $user = $userRepo->findOneBy(['email' => $s['email']]);
            if (!$user) {
                $user = new User();
                $user->setEmail($s['email']);
                $user->setPassword($this->hasher->hashPassword($user, $s['password']));
                $this->em->persist($user);
            }
            $user->setRoles(['ROLE_STUDENT']);
            $user->setIsVerified(true);

            $sp = $user->getStudentProfile();
            if (!$sp) {
                $sp = new StudentProfile();
                $sp->setUser($user);
                $user->setStudentProfile($sp);
                $this->em->persist($sp);
            }

            $sp->setFirstName($s['firstName']);
            $sp->setLastName($s['lastName']);
            $sp->setPhone($s['phone']);
            $sp->setUniversity($s['university']);
            $sp->setSpeciality($s['speciality']);
            $sp->setEducationLevel($s['educationLevel']);
            $sp->setLocation($s['location']);
            $sp->setPreferredLocation($s['preferredLocation']);
            $sp->setPreferredType($s['preferredType']);
            $sp->setPreferredDuration($s['preferredDuration']);
            $sp->setBio($s['bio']);
            $sp->setGithubUrl($s['github']);
            $sp->setLinkedinUrl($s['linkedin']);

            // Student skills
            foreach ($s['skills'] as $skillName => $level) {
                if (isset($skillsMap[$skillName])) {
                    $existingSkill = null;
                    foreach ($sp->getSkills() as $curr) {
                        if ($curr->getSkill() && $curr->getSkill()->getName() === $skillName) {
                            $existingSkill = $curr;
                            break;
                        }
                    }
                    if (!$existingSkill) {
                        $stSkill = new StudentSkill();
                        $stSkill->setStudent($sp);
                        $stSkill->setSkill($skillsMap[$skillName]);
                        $stSkill->setLevel($level);
                        $sp->addSkill($stSkill);
                        $this->em->persist($stSkill);
                    } else {
                        $existingSkill->setLevel($level);
                    }
                }
            }

            $studentProfilesMap[$s['email']] = $sp;
        }
        $this->em->flush();
        $io->note('Students created / updated.');

        // 5. Internships
        $internshipsData = [
            [
                'company' => 'Capgemini Maroc',
                'title' => 'Stage PFE — Développeur Full-Stack Symfony & React',
                'speciality' => 'Développement Web',
                'location' => 'Casablanca',
                'arrangement' => 'hybride',
                'duration' => '6 mois',
                'level' => 'Bac+5',
                'compensation' => 'Rémunéré (3 500 DH / mois)',
                'positions' => 3,
                'deadline' => (new \DateTime('+45 days'))->format('Y-m-d'),
                'startDate' => (new \DateTime('+60 days'))->format('Y-m-d'),
                'desc' => "Au sein de notre centre d'excellence digital à Casanearshore, vous participerez à la conception et au développement d'une plateforme web critique pour l'un de nos clients grands comptes bancaires européens.",
                'missions' => "• Concevoir et implémenter des API RESTful robustes avec Symfony 7 et API Platform.\n• Développer des interfaces utilisateur réactives et modulaires en React et TypeScript.\n• Participer aux revues de code, tests unitaires et intégration continue via GitLab CI.\n• Contribuer aux cérémonies agiles (Scrum) aux côtés de nos Tech Leads.",
                'profile' => "• Étudiant en dernière année d'école d'ingénieur ou Master 2 en informatique.\n• Bonne maîtrise de PHP 8+, Symfony, JavaScript/TypeScript.\n• Esprit d'équipe, rigueur technique et curiosité intellectuelle.",
                'skills' => [
                    ['Symfony', true],
                    ['PHP', true],
                    ['React', true],
                    ['SQL & MySQL', true],
                    ['Docker', false],
                    ['CI/CD & Git', false],
                ],
            ],
            [
                'company' => 'OCP Digital Lab',
                'title' => 'Stage PFE — Ingénieur Data & Machine Learning',
                'speciality' => 'Data & IA',
                'location' => 'Casablanca',
                'arrangement' => 'sur_site',
                'duration' => '6 mois',
                'level' => 'Bac+5',
                'compensation' => 'Rémunéré (4 500 DH / mois)',
                'positions' => 2,
                'deadline' => (new \DateTime('+30 days'))->format('Y-m-d'),
                'startDate' => (new \DateTime('+45 days'))->format('Y-m-d'),
                'desc' => "Rejoignez l'équipe Data & AI de l'OCP Digital Lab pour concevoir des modèles prédictifs d'optimisation de rendement industriel et de maintenance prédictive.",
                'missions' => "• Nettoyer, analyser et modéliser des séries temporelles de données de capteurs IoT industriels.\n• Développer des algorithmes de Machine Learning (régression, classification, détection d'anomalies).\n• Déployer des pipelines de données automatisés et des dashboards de restitution Power BI.",
                'profile' => "• Étudiant ingénieur Bac+5 en Data Science, Génie Informatique ou Mathématiques Appliquées.\n• Forte maîtrise de Python, Pandas, Scikit-Learn et SQL.\n• Excellentes capacités d'analyse et de communication des insights métiers.",
                'skills' => [
                    ['Python', true],
                    ['Machine Learning', true],
                    ['Pandas & NumPy', true],
                    ['SQL & MySQL', true],
                    ['Power BI', false],
                    ['Docker', false],
                ],
            ],
            [
                'company' => 'Leyton Maroc',
                'title' => 'Stage PFE — Développeur Backend PHP / Symfony',
                'speciality' => 'Développement Web',
                'location' => 'Casablanca',
                'arrangement' => 'hybride',
                'duration' => '4 à 6 mois',
                'level' => 'Bac+5',
                'compensation' => 'Rémunéré (3 000 DH / mois)',
                'positions' => 2,
                'deadline' => (new \DateTime('+60 days'))->format('Y-m-d'),
                'startDate' => (new \DateTime('+75 days'))->format('Y-m-d'),
                'desc' => "Au sein de notre département R&D, vous intégrerez une équipe dynamique dédiée au développement d'outils SaaS de gestion des crédits d'impôt recherche et d'optimisation énergétique.",
                'missions' => "• Participer à l'architecture et au refactoring de microservices PHP / Symfony.\n• Optimiser les requêtes Doctrine et bases relationnelles.\n• Mettre en œuvre des tests automatisés avec PHPUnit.\n• Rédiger la documentation technique OpenAPI.",
                'profile' => "• Formation universitaire ou école d'ingénieur en génie informatique (Bac+4 / Bac+5).\n• Solides bases en programmation orientée objet et design patterns.\n• Connaissance de Symfony et MySQL.",
                'skills' => [
                    ['PHP', true],
                    ['Symfony', true],
                    ['SQL & MySQL', true],
                    ['CI/CD & Git', true],
                    ['Docker', false],
                ],
            ],
            [
                'company' => 'Inetum Maroc',
                'title' => 'Stage — Analyste Sécurité & Audit Cloud',
                'speciality' => 'Cybersécurité',
                'location' => 'Rabat',
                'arrangement' => 'sur_site',
                'duration' => '5 mois',
                'level' => 'Bac+5',
                'compensation' => 'Rémunéré (3 200 DH / mois)',
                'positions' => 1,
                'deadline' => (new \DateTime('+40 days'))->format('Y-m-d'),
                'startDate' => (new \DateTime('+50 days'))->format('Y-m-d'),
                'desc' => "Intégrez le pôle Cybersécurité d'Inetum Rabat pour réaliser des audits de sécurité de configurations Cloud (AWS/Azure) et participer à la surveillance des menaces.",
                'missions' => "• Évaluer la posture de sécurité d'infrastructures cloud hébergées.\n• Identifier les vulnérabilités et proposer des plans de remédiation techniques.\n• Rédiger des rapports d'audit détaillés à destination des directions SI.",
                'profile' => "• Étudiant en dernière année Bac+5 spécialisé en Cybersécurité, Réseaux ou Systèmes.\n• Connaissance des standards ISO 27001, OWASP et outils de scanning.\n• Bonnes qualités rédactionnelles en français et anglais.",
                'skills' => [
                    ['Cybersécurité', true],
                    ['Linux & Réseaux', true],
                    ['AWS', false],
                    ['Python', false],
                ],
            ],
            [
                'company' => 'NeoPay Solutions',
                'title' => 'Stage — Développeur Frontend React & UI/UX',
                'speciality' => 'Développement Web',
                'location' => 'Casablanca',
                'arrangement' => 'teletravail',
                'duration' => '3 à 6 mois',
                'level' => 'Bac+3',
                'compensation' => 'Rémunéré (2 500 DH / mois)',
                'positions' => 1,
                'deadline' => (new \DateTime('+20 days'))->format('Y-m-d'),
                'startDate' => (new \DateTime('+30 days'))->format('Y-m-d'),
                'desc' => "NeoPay recrute un(e) stagiaire passionné(e) par le design web et l'expérience utilisateur pour refondre le tableau de bord marchand de notre solution de paiement.",
                'missions' => "• Intégrer les maquettes Figma sous React avec un design soigné et responsive.\n• Travailler sur l'accessibilité, la vitesse de chargement et le confort utilisateur.\n• Interfacer les écrans avec les API REST du backend.",
                'profile' => "• Profil Bac+3 à Bac+5 avec une sensibilité prononcée pour l'UX et le design UI.\n• Maîtrise de React, HTML5/CSS3 moderne, Tailwind ou CSS propre.\n• Maîtrise de Figma appréciée.",
                'skills' => [
                    ['React', true],
                    ['JavaScript', true],
                    ['HTML5 & CSS3', true],
                    ['Figma / UI/UX', true],
                ],
            ],
            [
                'company' => 'Capgemini Maroc',
                'title' => 'Stage — Ingénieur DevOps & Automatisation Cloud',
                'speciality' => 'DevOps & Cloud',
                'location' => 'Casablanca',
                'arrangement' => 'hybride',
                'duration' => '6 mois',
                'level' => 'Bac+5',
                'compensation' => 'Rémunéré (3 800 DH / mois)',
                'positions' => 2,
                'deadline' => (new \DateTime('+50 days'))->format('Y-m-d'),
                'startDate' => (new \DateTime('+65 days'))->format('Y-m-d'),
                'desc' => "Participez au déploiement des pratiques DevOps, à la conteneurisation des services et à la mise en place d'observabilité sur des clusters Kubernetes.",
                'missions' => "• Industrialiser les pipelines d'intégration et de livraison continue (CI/CD).\n• Déployer des clusters conteneurisés avec Docker et Kubernetes.\n• Automatiser les infrastructures avec Terraform et Ansible.",
                'profile' => "• Étudiant ingénieur Bac+5 avec une appétence forte pour le Cloud et l'administration système.\n• Bonnes connaissances de Docker, Linux et scripting (Bash/Python).",
                'skills' => [
                    ['Docker', true],
                    ['Kubernetes', true],
                    ['CI/CD & Git', true],
                    ['Linux & Réseaux', true],
                    ['AWS', false],
                ],
            ],
        ];

        $internshipRepo = $this->em->getRepository(Internship::class);
        $internshipsList = [];

        foreach ($internshipsData as $iData) {
            $company = $companyProfilesMap[$iData['company']] ?? null;
            if (!$company) continue;

            $existing = $internshipRepo->findOneBy(['title' => $iData['title'], 'company' => $company]);
            if (!$existing) {
                $internship = new Internship();
                $internship->setCompany($company);
                $internship->setTitle($iData['title']);
                $internship->setSpeciality($iData['speciality']);
                $internship->setLocation($iData['location']);
                $internship->setWorkArrangement($iData['arrangement']);
                $internship->setDuration($iData['duration']);
                $internship->setEducationLevel($iData['level']);
                $internship->setCompensation($iData['compensation']);
                $internship->setPositionsCount($iData['positions']);
                $internship->setDescription($iData['desc']);
                $internship->setMissions($iData['missions']);
                $internship->setProfileRequired($iData['profile']);
                $internship->setDeadline(new \DateTime($iData['deadline']));
                $internship->setStartDate(new \DateTime($iData['startDate']));
                $internship->setStatus('published');
                $internship->setViewsCount(rand(25, 320));

                $this->em->persist($internship);

                foreach ($iData['skills'] as [$sName, $isRequired]) {
                    if (isset($skillsMap[$sName])) {
                        $iSkill = new InternshipSkill();
                        $iSkill->setInternship($internship);
                        $iSkill->setSkill($skillsMap[$sName]);
                        $iSkill->setIsRequired($isRequired);
                        $internship->addSkill($iSkill);
                        $this->em->persist($iSkill);
                    }
                }

                $internshipsList[] = $internship;
            } else {
                $internshipsList[] = $existing;
            }
        }
        $this->em->flush();
        $io->note('Internships created / verified.');

        // 6. Sample Applications
        $appRepo = $this->em->getRepository(Application::class);
        $oussama = $studentProfilesMap['oussamaayda38@gmail.com'] ?? null;
        $achraf = $studentProfilesMap['achraf.s.2001@gmail.com'] ?? null;

        if ($oussama && count($internshipsList) > 0) {
            $intern1 = $internshipsList[0]; // Capgemini Symfony & React
            if (!$appRepo->findOneBy(['student' => $oussama, 'internship' => $intern1])) {
                $app1 = new Application();
                $app1->setStudent($oussama);
                $app1->setInternship($intern1);
                $app1->setStatus(Application::STATUS_PRESELECTIONNEE);
                $app1->setCoverLetter("Madame, Monsieur,\n\nActuellement en 5ème année à l'EMSI, je suis passionné par l'écosystème Symfony et les architectures web modernes. Je souhaite vivement intégrer Capgemini pour mon stage de fin d'études.");
                $app1->setCompanyNotes("Profil très prometteur. Excellente maîtrise de Symfony 7 et motivation démontrée.");
                $this->em->persist($app1);

                // Notification for Oussama
                $notif1 = new Notification();
                $notif1->setUser($oussama->getUser());
                $notif1->setType('application_status');
                $notif1->setTitle('Candidature présélectionnée !');
                $notif1->setMessage('Votre candidature pour l\'offre "' . $intern1->getTitle() . '" chez Capgemini Maroc a été présélectionnée.');
                $notif1->setLink('/etudiant/candidatures');
                $this->em->persist($notif1);
            }

            if (count($internshipsList) > 2) {
                $intern3 = $internshipsList[2]; // Leyton Backend
                if (!$appRepo->findOneBy(['student' => $oussama, 'internship' => $intern3])) {
                    $app2 = new Application();
                    $app2->setStudent($oussama);
                    $app2->setInternship($intern3);
                    $app2->setStatus(Application::STATUS_ENTRETIEN);
                    $app2->setCoverLetter("Bonjour,\n\nJe postule avec enthousiasme à votre offre de stage PHP/Symfony au sein de votre pôle R&D.");
                    $app2->setInterviewDate(new \DateTime('+3 days 14:00'));
                    $app2->setInterviewLocation('https://meet.google.com/abc-defg-hij');
                    $this->em->persist($app2);

                    $notif2 = new Notification();
                    $notif2->setUser($oussama->getUser());
                    $notif2->setType('interview_scheduled');
                    $notif2->setTitle('Entretien programmé');
                    $notif2->setMessage('Un entretien en visioconférence a été fixé avec Leyton Maroc le ' . (new \DateTime('+3 days 14:00'))->format('d/m/Y à H:i') . '.');
                    $notif2->setLink('/etudiant/candidatures');
                    $this->em->persist($notif2);
                }
            }
        }

        if ($achraf && count($internshipsList) > 1) {
            $intern2 = $internshipsList[1]; // OCP Data & ML
            if (!$appRepo->findOneBy(['student' => $achraf, 'internship' => $intern2])) {
                $app3 = new Application();
                $app3->setStudent($achraf);
                $app3->setInternship($intern2);
                $app3->setStatus(Application::STATUS_EN_EXAMEN);
                $app3->setCoverLetter("Madame, Monsieur,\n\nÉlève ingénieur à l'ENSIAS en Data Science, je souhaite mettre mes compétences en modélisation Machine Learning au service des projets d'innovation de l'OCP Digital Lab.");
                $this->em->persist($app3);
            }
        }

        $this->em->flush();
        $io->success('StageConnect database seeded successfully with rich demo data!');
        return Command::SUCCESS;
    }
}
