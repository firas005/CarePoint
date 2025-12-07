<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251207AddMedicalSpecialties extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add all medical specialties to the database';
    }

    public function up(Schema $schema): void
    {
        $specialties = [
            'Cardiology',
            'Dermatology',
            'Orthopedics',
            'Neurology',
            'Psychiatry',
            'Oncology',
            'Urology',
            'Gynecology',
            'Pediatrics',
            'Gastroenterology',
            'Pulmonology',
            'Nephrology',
            'Rheumatology',
            'Endocrinology',
            'Ophthalmology',
            'Otolaryngology',
            'Dentistry',
            'Anesthesiology',
            'Radiology',
            'Pathology',
            'Immunology',
            'Infectiology',
            'Hematology',
            'General Surgery',
            'Thoracic Surgery',
            'Vascular Surgery',
            'Neurosurgery',
            'Cardiac Surgery',
            'Plastic Surgery',
            'Orthopedic Surgery',
            'Trauma Surgery',
            'Pediatric Surgery',
            'Urology Surgery',
            'Gynecological Surgery',
            'Internal Medicine',
            'Family Medicine',
            'Emergency Medicine',
            'Physical Medicine and Rehabilitation',
            'Sports Medicine',
            'Occupational Medicine',
            'Nuclear Medicine',
            'Psychiatry and Mental Health',
            'Addiction Medicine',
            'Palliative Care',
            'Geriatrics',
            'Neonatology',
            'Pediatric Cardiology',
            'Pediatric Neurology',
            'Pediatric Oncology',
            'Pediatric Gastroenterology',
            'Pediatric Orthopedics',
        ];

        foreach ($specialties as $name) {
            $this->addSql(
                "INSERT INTO speciality (name) VALUES (?)",
                [$name]
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM speciality WHERE name IN (
            "Cardiology", "Dermatology", "Orthopedics", "Neurology", "Psychiatry", 
            "Oncology", "Urology", "Gynecology", "Pediatrics", "Gastroenterology", 
            "Pulmonology", "Nephrology", "Rheumatology", "Endocrinology", "Ophthalmology", 
            "Otolaryngology", "Dentistry", "Anesthesiology", "Radiology", "Pathology", 
            "Immunology", "Infectiology", "Hematology", "General Surgery", "Thoracic Surgery", 
            "Vascular Surgery", "Neurosurgery", "Cardiac Surgery", "Plastic Surgery", 
            "Orthopedic Surgery", "Trauma Surgery", "Pediatric Surgery", "Urology Surgery", 
            "Gynecological Surgery", "Internal Medicine", "Family Medicine", "Emergency Medicine", 
            "Physical Medicine and Rehabilitation", "Sports Medicine", "Occupational Medicine", 
            "Nuclear Medicine", "Psychiatry and Mental Health", "Addiction Medicine", 
            "Palliative Care", "Geriatrics", "Neonatology", "Pediatric Cardiology", 
            "Pediatric Neurology", "Pediatric Oncology", "Pediatric Gastroenterology", 
            "Pediatric Orthopedics"
        )');
    }
}
