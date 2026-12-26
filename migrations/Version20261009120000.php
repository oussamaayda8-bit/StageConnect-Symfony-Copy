<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for StageConnect entities:
 * Profiles, Internships, Applications, Skills, Saved Internships, Notifications.
 */
final class Version20261009120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'StageConnect platform schema: StudentProfile, CompanyProfile, Internship, Skills, Applications, Notifications';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS skill (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, category VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_5E3DE4775E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS student_profile (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, phone VARCHAR(30) DEFAULT NULL, university VARCHAR(150) DEFAULT NULL, speciality VARCHAR(100) DEFAULT NULL, education_level VARCHAR(50) DEFAULT NULL, location VARCHAR(100) DEFAULT NULL, bio LONGTEXT DEFAULT NULL, cv_path VARCHAR(255) DEFAULT NULL, portfolio_url VARCHAR(255) DEFAULT NULL, github_url VARCHAR(255) DEFAULT NULL, linkedin_url VARCHAR(255) DEFAULT NULL, is_available TINYINT NOT NULL, preferred_location VARCHAR(100) DEFAULT NULL, preferred_type VARCHAR(50) DEFAULT NULL, preferred_duration VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_6C611FF7A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS company_profile (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, company_name VARCHAR(150) NOT NULL, sector VARCHAR(100) DEFAULT NULL, description LONGTEXT DEFAULT NULL, location VARCHAR(100) DEFAULT NULL, website_url VARCHAR(255) DEFAULT NULL, logo_path VARCHAR(255) DEFAULT NULL, contact_email VARCHAR(180) DEFAULT NULL, contact_phone VARCHAR(30) DEFAULT NULL, company_size VARCHAR(50) DEFAULT NULL, verification_status VARCHAR(30) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_A105B0D8A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS internship (id INT AUTO_INCREMENT NOT NULL, company_id INT NOT NULL, title VARCHAR(200) NOT NULL, speciality VARCHAR(100) NOT NULL, description LONGTEXT NOT NULL, missions LONGTEXT DEFAULT NULL, profile_required LONGTEXT DEFAULT NULL, location VARCHAR(100) NOT NULL, work_arrangement VARCHAR(30) NOT NULL, duration VARCHAR(50) NOT NULL, education_level VARCHAR(50) NOT NULL, compensation VARCHAR(100) DEFAULT NULL, positions_count INT NOT NULL, start_date DATE DEFAULT NULL, deadline DATE DEFAULT NULL, status VARCHAR(30) NOT NULL, views_count INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, INDEX IDX_10D1B00C979B1AD6 (company_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS student_skill (id INT AUTO_INCREMENT NOT NULL, student_id INT NOT NULL, skill_id INT NOT NULL, level VARCHAR(30) NOT NULL, UNIQUE INDEX UNIQ_STUDENT_SKILL (student_id, skill_id), INDEX IDX_D60A9DEACB944F1A (student_id), INDEX IDX_D60A9DEA5585C142 (skill_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS internship_skill (id INT AUTO_INCREMENT NOT NULL, internship_id INT NOT NULL, skill_id INT NOT NULL, is_required TINYINT NOT NULL, UNIQUE INDEX UNIQ_INTERNSHIP_SKILL (internship_id, skill_id), INDEX IDX_31CEBD087A4A70BE (internship_id), INDEX IDX_31CEBD085585C142 (skill_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS application (id INT AUTO_INCREMENT NOT NULL, student_id INT NOT NULL, internship_id INT NOT NULL, status VARCHAR(30) NOT NULL, cover_letter LONGTEXT DEFAULT NULL, resume_path VARCHAR(255) DEFAULT NULL, company_notes LONGTEXT DEFAULT NULL, interview_date DATETIME DEFAULT NULL, interview_location VARCHAR(255) DEFAULT NULL, applied_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_APPLICATION_STUDENT_INTERNSHIP (student_id, internship_id), INDEX IDX_A45BDDC1CB944F1A (student_id), INDEX IDX_A45BDDC17A4A70BE (internship_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS saved_internship (id INT AUTO_INCREMENT NOT NULL, student_id INT NOT NULL, internship_id INT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_SAVED_STUDENT_INTERNSHIP (student_id, internship_id), INDEX IDX_D3E8E5E4CB944F1A (student_id), INDEX IDX_D3E8E5E47A4A70BE (internship_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE IF NOT EXISTS notification (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, type VARCHAR(50) NOT NULL, title VARCHAR(180) NOT NULL, message LONGTEXT NOT NULL, link VARCHAR(255) DEFAULT NULL, is_read TINYINT NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_BF5476CAA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS notification');
        $this->addSql('DROP TABLE IF EXISTS saved_internship');
        $this->addSql('DROP TABLE IF EXISTS application');
        $this->addSql('DROP TABLE IF EXISTS internship_skill');
        $this->addSql('DROP TABLE IF EXISTS student_skill');
        $this->addSql('DROP TABLE IF EXISTS internship');
        $this->addSql('DROP TABLE IF EXISTS company_profile');
        $this->addSql('DROP TABLE IF EXISTS student_profile');
        $this->addSql('DROP TABLE IF EXISTS skill');
    }
}
