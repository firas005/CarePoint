<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251207151000AddSubSpecialties extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add additional medical sub-specialties to the database';
    }

    public function up(Schema $schema): void
    {
        $specialties = [
            'Interventional Cardiology',
            'Cardiac Electrophysiology',
            'Heart Failure and Transplant',
            'Vascular Neurology (Stroke)',
            'Movement Disorders Neurology',
            'Epilepsy and Seizure Disorders',
            'Neurocritical Care',
            'Sleep Medicine',
            'Pain Medicine',
            'Pediatric Endocrinology',
            'Pediatric Nephrology',
            'Pediatric Pulmonology',
            'Maternal-Fetal Medicine',
            'Reproductive Endocrinology and Infertility',
            'Hepatology',
            'Infectious Disease',
            'Critical Care Medicine',
            'Hospital Medicine',
            'Geriatric Psychiatry',
            'Child and Adolescent Psychiatry',
            'Hand Surgery',
            'Spine Surgery',
            'Foot and Ankle Surgery',
            'Bariatric Surgery',
            'Interventional Radiology',
            'Dermatologic Surgery (Mohs)'
        ];

        foreach ($specialties as $name) {
            $this->addSql('INSERT INTO speciality (name) VALUES (?)', [$name]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM speciality WHERE name IN (
            "Interventional Cardiology",
            "Cardiac Electrophysiology",
            "Heart Failure and Transplant",
            "Vascular Neurology (Stroke)",
            "Movement Disorders Neurology",
            "Epilepsy and Seizure Disorders",
            "Neurocritical Care",
            "Sleep Medicine",
            "Pain Medicine",
            "Pediatric Endocrinology",
            "Pediatric Nephrology",
            "Pediatric Pulmonology",
            "Maternal-Fetal Medicine",
            "Reproductive Endocrinology and Infertility",
            "Hepatology",
            "Infectious Disease",
            "Critical Care Medicine",
            "Hospital Medicine",
            "Geriatric Psychiatry",
            "Child and Adolescent Psychiatry",
            "Hand Surgery",
            "Spine Surgery",
            "Foot and Ankle Surgery",
            "Bariatric Surgery",
            "Interventional Radiology",
            "Dermatologic Surgery (Mohs)"
        )');
    }
}
