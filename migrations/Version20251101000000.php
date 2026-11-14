<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema of the open-source release.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE airport (id INT AUTO_INCREMENT NOT NULL, country_iso2 VARCHAR(3) NOT NULL, country VARCHAR(255) NOT NULL, airport_name VARCHAR(255) NOT NULL, latitude VARCHAR(255) NOT NULL, longitude VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(255) NOT NULL, sort_order INT DEFAULT 0 NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE category_translation (id INT AUTO_INCREMENT NOT NULL, translatable_id INT DEFAULT NULL, translated_name VARCHAR(255) DEFAULT NULL, translated_description LONGTEXT DEFAULT NULL, locale VARCHAR(5) NOT NULL, INDEX IDX_3F207042C2AC5D3 (translatable_id), UNIQUE INDEX category_translation_unique_translation (translatable_id, locale), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE city (id INT AUTO_INCREMENT NOT NULL, country_iso2 VARCHAR(3) NOT NULL, country VARCHAR(255) NOT NULL, city VARCHAR(255) NOT NULL, latitude VARCHAR(255) NOT NULL, longitude VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE company (id INT AUTO_INCREMENT NOT NULL, country_id INT DEFAULT NULL, city_id INT DEFAULT NULL, company_name VARCHAR(255) NOT NULL, address VARCHAR(255) DEFAULT NULL, phone_number VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_4FBF094FF92F3E70 (country_id), INDEX IDX_4FBF094F8BAC62AF (city_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE continent (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE country (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, country_iso2 VARCHAR(2) NOT NULL, capital_string VARCHAR(255) DEFAULT NULL, latitude VARCHAR(255) DEFAULT NULL, longitude VARCHAR(255) DEFAULT NULL, continent VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE dataset (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(64) DEFAULT NULL, version VARCHAR(255) DEFAULT NULL, source VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_B7A041D077153098 (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE emission_factor (id INT AUTO_INCREMENT NOT NULL, material_id INT NOT NULL, dataset_id INT NOT NULL, country_id INT DEFAULT NULL, year INT NOT NULL, source LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, quality VARCHAR(32) DEFAULT NULL, licence VARCHAR(255) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, INDEX IDX_C211B706E308AC6F (material_id), INDEX IDX_C211B706D47C2D1B (dataset_id), INDEX IDX_C211B706F92F3E70 (country_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE emission_factor_value (id INT AUTO_INCREMENT NOT NULL, emission_factor_id INT NOT NULL, impact_category_id INT NOT NULL, value DOUBLE PRECISION NOT NULL, unit VARCHAR(255) DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_997FF165A3F8A1CD (emission_factor_id), INDEX IDX_997FF16580F4936D (impact_category_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE form (id INT AUTO_INCREMENT NOT NULL, question_id INT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, code VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_5288FD4F1E27F6BF (question_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE form_submission (id INT AUTO_INCREMENT NOT NULL, service_question_id INT NOT NULL, study_id INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_D2C21667D2BDD013 (service_question_id), INDEX IDX_D2C21667E7B003E9 (study_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE form_submission_answer (id INT AUTO_INCREMENT NOT NULL, form_submission_id INT NOT NULL, field_code VARCHAR(255) NOT NULL, value LONGTEXT DEFAULT NULL, INDEX IDX_A7F8F4E2422B0E0C (form_submission_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE form_submission_impact_total (id INT AUTO_INCREMENT NOT NULL, form_submission_id INT NOT NULL, impact_category_id INT NOT NULL, total_value DOUBLE PRECISION NOT NULL, INDEX IDX_3F7698C1422B0E0C (form_submission_id), INDEX IDX_3F7698C180F4936D (impact_category_id), UNIQUE INDEX uniq_form_submission_impact_category (form_submission_id, impact_category_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE impact_category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, unit VARCHAR(255) DEFAULT NULL, code VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, description LONGTEXT DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE log_transaction (id INT AUTO_INCREMENT NOT NULL, message LONGTEXT DEFAULT NULL, datecreation DATETIME DEFAULT NULL, user_id INT DEFAULT NULL, code VARCHAR(255) DEFAULT NULL, file LONGTEXT DEFAULT NULL, line VARCHAR(255) DEFAULT NULL, user_ip VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE material (id INT AUTO_INCREMENT NOT NULL, material_category_id INT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) DEFAULT NULL, unit VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, photo VARCHAR(255) DEFAULT NULL, INDEX IDX_7CBE7595B15AAFEA (material_category_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE material_category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE question (id INT AUTO_INCREMENT NOT NULL, category_id INT NOT NULL, code VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_B6F7494E12469DE2 (category_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE question_translation (id INT AUTO_INCREMENT NOT NULL, translatable_id INT DEFAULT NULL, translated_name VARCHAR(255) DEFAULT NULL, translated_description LONGTEXT DEFAULT NULL, locale VARCHAR(5) NOT NULL, INDEX IDX_576D9AE22C2AC5D3 (translatable_id), UNIQUE INDEX question_translation_unique_translation (translatable_id, locale), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE region (id INT AUTO_INCREMENT NOT NULL, country_id INT NOT NULL, city_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, card_photo VARCHAR(255) DEFAULT NULL, INDEX IDX_F62F176F92F3E70 (country_id), INDEX IDX_F62F1768BAC62AF (city_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reset_password_request (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', expires_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_7CE748AA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE service (id INT AUTO_INCREMENT NOT NULL, service_type_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, active TINYINT(1) DEFAULT NULL, card_photo VARCHAR(255) DEFAULT NULL, under_study TINYINT(1) DEFAULT NULL, INDEX IDX_E19D9AD2AC8DE0F (service_type_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE service_region (service_id INT NOT NULL, region_id INT NOT NULL, INDEX IDX_31A5F440ED5CA9E6 (service_id), INDEX IDX_31A5F44098260155 (region_id), PRIMARY KEY(service_id, region_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE service_question (id INT AUTO_INCREMENT NOT NULL, service_id INT NOT NULL, study_type_id INT NOT NULL, question_id INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_4F811273ED5CA9E6 (service_id), INDEX IDX_4F811273F05971F1 (study_type_id), INDEX IDX_4F8112731E27F6BF (question_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE service_question_material (service_question_id INT NOT NULL, material_id INT NOT NULL, INDEX IDX_75A1A04CD2BDD013 (service_question_id), INDEX IDX_75A1A04CE308AC6F (material_id), PRIMARY KEY(service_question_id, material_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE service_type (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE study (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, service_id INT NOT NULL, region_id INT DEFAULT NULL, study_status_id INT NOT NULL, study_type_id INT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, start_date DATETIME NOT NULL, end_date DATETIME NOT NULL, unit_number DOUBLE PRECISION DEFAULT NULL, submitted_at DATETIME DEFAULT NULL, INDEX IDX_E67F9749A76ED395 (user_id), INDEX IDX_E67F9749ED5CA9E6 (service_id), INDEX IDX_E67F974998260155 (region_id), INDEX IDX_E67F9749FF30B22C (study_status_id), INDEX IDX_E67F9749F05971F1 (study_type_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE study_result (id INT AUTO_INCREMENT NOT NULL, study_id INT NOT NULL, impact_category_id INT NOT NULL, total_value DOUBLE PRECISION NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, INDEX IDX_B33F593BE7B003E9 (study_id), INDEX IDX_B33F593B80F4936D (impact_category_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE study_status (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE study_type (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, company_id INT DEFAULT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, first_name VARCHAR(255) DEFAULT NULL, last_name VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, last_login DATETIME DEFAULT NULL, full_name VARCHAR(255) DEFAULT NULL, is_verified TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), INDEX IDX_8D93D649979B1AD6 (company_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE category_translation ADD CONSTRAINT FK_3F207042C2AC5D3 FOREIGN KEY (translatable_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE company ADD CONSTRAINT FK_4FBF094FF92F3E70 FOREIGN KEY (country_id) REFERENCES country (id)');
        $this->addSql('ALTER TABLE company ADD CONSTRAINT FK_4FBF094F8BAC62AF FOREIGN KEY (city_id) REFERENCES city (id)');
        $this->addSql('ALTER TABLE emission_factor ADD CONSTRAINT FK_C211B706E308AC6F FOREIGN KEY (material_id) REFERENCES material (id)');
        $this->addSql('ALTER TABLE emission_factor ADD CONSTRAINT FK_C211B706D47C2D1B FOREIGN KEY (dataset_id) REFERENCES dataset (id)');
        $this->addSql('ALTER TABLE emission_factor ADD CONSTRAINT FK_C211B706F92F3E70 FOREIGN KEY (country_id) REFERENCES country (id)');
        $this->addSql('ALTER TABLE emission_factor_value ADD CONSTRAINT FK_997FF165A3F8A1CD FOREIGN KEY (emission_factor_id) REFERENCES emission_factor (id)');
        $this->addSql('ALTER TABLE emission_factor_value ADD CONSTRAINT FK_997FF16580F4936D FOREIGN KEY (impact_category_id) REFERENCES impact_category (id)');
        $this->addSql('ALTER TABLE form ADD CONSTRAINT FK_5288FD4F1E27F6BF FOREIGN KEY (question_id) REFERENCES question (id)');
        $this->addSql('ALTER TABLE form_submission ADD CONSTRAINT FK_D2C21667D2BDD013 FOREIGN KEY (service_question_id) REFERENCES service_question (id)');
        $this->addSql('ALTER TABLE form_submission ADD CONSTRAINT FK_D2C21667E7B003E9 FOREIGN KEY (study_id) REFERENCES study (id)');
        $this->addSql('ALTER TABLE form_submission_answer ADD CONSTRAINT FK_A7F8F4E2422B0E0C FOREIGN KEY (form_submission_id) REFERENCES form_submission (id)');
        $this->addSql('ALTER TABLE form_submission_impact_total ADD CONSTRAINT FK_3F7698C1422B0E0C FOREIGN KEY (form_submission_id) REFERENCES form_submission (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE form_submission_impact_total ADD CONSTRAINT FK_3F7698C180F4936D FOREIGN KEY (impact_category_id) REFERENCES impact_category (id)');
        $this->addSql('ALTER TABLE material ADD CONSTRAINT FK_7CBE7595B15AAFEA FOREIGN KEY (material_category_id) REFERENCES material_category (id)');
        $this->addSql('ALTER TABLE question ADD CONSTRAINT FK_B6F7494E12469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
        $this->addSql('ALTER TABLE question_translation ADD CONSTRAINT FK_576D9AE22C2AC5D3 FOREIGN KEY (translatable_id) REFERENCES question (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE region ADD CONSTRAINT FK_F62F176F92F3E70 FOREIGN KEY (country_id) REFERENCES country (id)');
        $this->addSql('ALTER TABLE region ADD CONSTRAINT FK_F62F1768BAC62AF FOREIGN KEY (city_id) REFERENCES city (id)');
        $this->addSql('ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE service ADD CONSTRAINT FK_E19D9AD2AC8DE0F FOREIGN KEY (service_type_id) REFERENCES service_type (id)');
        $this->addSql('ALTER TABLE service_region ADD CONSTRAINT FK_31A5F440ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE service_region ADD CONSTRAINT FK_31A5F44098260155 FOREIGN KEY (region_id) REFERENCES region (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE service_question ADD CONSTRAINT FK_4F811273ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE service_question ADD CONSTRAINT FK_4F811273F05971F1 FOREIGN KEY (study_type_id) REFERENCES study_type (id)');
        $this->addSql('ALTER TABLE service_question ADD CONSTRAINT FK_4F8112731E27F6BF FOREIGN KEY (question_id) REFERENCES question (id)');
        $this->addSql('ALTER TABLE service_question_material ADD CONSTRAINT FK_75A1A04CD2BDD013 FOREIGN KEY (service_question_id) REFERENCES service_question (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE service_question_material ADD CONSTRAINT FK_75A1A04CE308AC6F FOREIGN KEY (material_id) REFERENCES material (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE study ADD CONSTRAINT FK_E67F9749A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE study ADD CONSTRAINT FK_E67F9749ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE study ADD CONSTRAINT FK_E67F974998260155 FOREIGN KEY (region_id) REFERENCES region (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE study ADD CONSTRAINT FK_E67F9749FF30B22C FOREIGN KEY (study_status_id) REFERENCES study_status (id)');
        $this->addSql('ALTER TABLE study ADD CONSTRAINT FK_E67F9749F05971F1 FOREIGN KEY (study_type_id) REFERENCES study_type (id)');
        $this->addSql('ALTER TABLE study_result ADD CONSTRAINT FK_B33F593BE7B003E9 FOREIGN KEY (study_id) REFERENCES study (id)');
        $this->addSql('ALTER TABLE study_result ADD CONSTRAINT FK_B33F593B80F4936D FOREIGN KEY (impact_category_id) REFERENCES impact_category (id)');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE category_translation DROP FOREIGN KEY FK_3F207042C2AC5D3');
        $this->addSql('ALTER TABLE company DROP FOREIGN KEY FK_4FBF094FF92F3E70');
        $this->addSql('ALTER TABLE company DROP FOREIGN KEY FK_4FBF094F8BAC62AF');
        $this->addSql('ALTER TABLE emission_factor DROP FOREIGN KEY FK_C211B706E308AC6F');
        $this->addSql('ALTER TABLE emission_factor DROP FOREIGN KEY FK_C211B706D47C2D1B');
        $this->addSql('ALTER TABLE emission_factor DROP FOREIGN KEY FK_C211B706F92F3E70');
        $this->addSql('ALTER TABLE emission_factor_value DROP FOREIGN KEY FK_997FF165A3F8A1CD');
        $this->addSql('ALTER TABLE emission_factor_value DROP FOREIGN KEY FK_997FF16580F4936D');
        $this->addSql('ALTER TABLE form DROP FOREIGN KEY FK_5288FD4F1E27F6BF');
        $this->addSql('ALTER TABLE form_submission DROP FOREIGN KEY FK_D2C21667D2BDD013');
        $this->addSql('ALTER TABLE form_submission DROP FOREIGN KEY FK_D2C21667E7B003E9');
        $this->addSql('ALTER TABLE form_submission_answer DROP FOREIGN KEY FK_A7F8F4E2422B0E0C');
        $this->addSql('ALTER TABLE form_submission_impact_total DROP FOREIGN KEY FK_3F7698C1422B0E0C');
        $this->addSql('ALTER TABLE form_submission_impact_total DROP FOREIGN KEY FK_3F7698C180F4936D');
        $this->addSql('ALTER TABLE material DROP FOREIGN KEY FK_7CBE7595B15AAFEA');
        $this->addSql('ALTER TABLE question DROP FOREIGN KEY FK_B6F7494E12469DE2');
        $this->addSql('ALTER TABLE question_translation DROP FOREIGN KEY FK_576D9AE22C2AC5D3');
        $this->addSql('ALTER TABLE region DROP FOREIGN KEY FK_F62F176F92F3E70');
        $this->addSql('ALTER TABLE region DROP FOREIGN KEY FK_F62F1768BAC62AF');
        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql('ALTER TABLE service DROP FOREIGN KEY FK_E19D9AD2AC8DE0F');
        $this->addSql('ALTER TABLE service_region DROP FOREIGN KEY FK_31A5F440ED5CA9E6');
        $this->addSql('ALTER TABLE service_region DROP FOREIGN KEY FK_31A5F44098260155');
        $this->addSql('ALTER TABLE service_question DROP FOREIGN KEY FK_4F811273ED5CA9E6');
        $this->addSql('ALTER TABLE service_question DROP FOREIGN KEY FK_4F811273F05971F1');
        $this->addSql('ALTER TABLE service_question DROP FOREIGN KEY FK_4F8112731E27F6BF');
        $this->addSql('ALTER TABLE service_question_material DROP FOREIGN KEY FK_75A1A04CD2BDD013');
        $this->addSql('ALTER TABLE service_question_material DROP FOREIGN KEY FK_75A1A04CE308AC6F');
        $this->addSql('ALTER TABLE study DROP FOREIGN KEY FK_E67F9749A76ED395');
        $this->addSql('ALTER TABLE study DROP FOREIGN KEY FK_E67F9749ED5CA9E6');
        $this->addSql('ALTER TABLE study DROP FOREIGN KEY FK_E67F974998260155');
        $this->addSql('ALTER TABLE study DROP FOREIGN KEY FK_E67F9749FF30B22C');
        $this->addSql('ALTER TABLE study DROP FOREIGN KEY FK_E67F9749F05971F1');
        $this->addSql('ALTER TABLE study_result DROP FOREIGN KEY FK_B33F593BE7B003E9');
        $this->addSql('ALTER TABLE study_result DROP FOREIGN KEY FK_B33F593B80F4936D');
        $this->addSql('ALTER TABLE user DROP FOREIGN KEY FK_8D93D649979B1AD6');
        $this->addSql('DROP TABLE airport');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE category_translation');
        $this->addSql('DROP TABLE city');
        $this->addSql('DROP TABLE company');
        $this->addSql('DROP TABLE continent');
        $this->addSql('DROP TABLE country');
        $this->addSql('DROP TABLE dataset');
        $this->addSql('DROP TABLE emission_factor');
        $this->addSql('DROP TABLE emission_factor_value');
        $this->addSql('DROP TABLE form');
        $this->addSql('DROP TABLE form_submission');
        $this->addSql('DROP TABLE form_submission_answer');
        $this->addSql('DROP TABLE form_submission_impact_total');
        $this->addSql('DROP TABLE impact_category');
        $this->addSql('DROP TABLE log_transaction');
        $this->addSql('DROP TABLE material');
        $this->addSql('DROP TABLE material_category');
        $this->addSql('DROP TABLE question');
        $this->addSql('DROP TABLE question_translation');
        $this->addSql('DROP TABLE region');
        $this->addSql('DROP TABLE reset_password_request');
        $this->addSql('DROP TABLE service');
        $this->addSql('DROP TABLE service_region');
        $this->addSql('DROP TABLE service_question');
        $this->addSql('DROP TABLE service_question_material');
        $this->addSql('DROP TABLE service_type');
        $this->addSql('DROP TABLE study');
        $this->addSql('DROP TABLE study_result');
        $this->addSql('DROP TABLE study_status');
        $this->addSql('DROP TABLE study_type');
        $this->addSql('DROP TABLE user');
    }
}
