<?php

namespace App\Entity;

use App\Repository\ApplicationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ApplicationRepository::class)]
#[ORM\Table(name: 'application')]
#[ORM\UniqueConstraint(name: 'UNIQ_APPLICATION_STUDENT_INTERNSHIP', fields: ['student', 'internship'])]
class Application
{
    public const STATUS_ENVOYEE = 'envoyee';
    public const STATUS_EN_EXAMEN = 'en_examen';
    public const STATUS_PRESELECTIONNEE = 'preselectionnee';
    public const STATUS_ENTRETIEN = 'entretien';
    public const STATUS_ACCEPTEE = 'acceptee';
    public const STATUS_REFUSEE = 'refusee';
    public const STATUS_RETIREE = 'retiree';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'applications', targetEntity: StudentProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?StudentProfile $student = null;

    #[ORM\ManyToOne(inversedBy: 'applications', targetEntity: Internship::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Internship $internship = null;

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_ENVOYEE;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $coverLetter = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $resumePath = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $companyNotes = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $interviewDate = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $interviewLocation = null;

    #[ORM\Column]
    private \DateTimeImmutable $appliedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->appliedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudent(): ?StudentProfile
    {
        return $this->student;
    }

    public function setStudent(?StudentProfile $student): static
    {
        $this->student = $student;

        return $this;
    }

    public function getInternship(): ?Internship
    {
        return $this->internship;
    }

    public function setInternship(?Internship $internship): static
    {
        $this->internship = $internship;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_ENVOYEE => 'Envoyée',
            self::STATUS_EN_EXAMEN => 'En cours d\'examen',
            self::STATUS_PRESELECTIONNEE => 'Présélectionnée',
            self::STATUS_ENTRETIEN => 'Entretien programmé',
            self::STATUS_ACCEPTEE => 'Acceptée',
            self::STATUS_REFUSEE => 'Refusée',
            self::STATUS_RETIREE => 'Retirée',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClass(): string
    {
        return match($this->status) {
            self::STATUS_ENVOYEE => 'badge-primary',
            self::STATUS_EN_EXAMEN => 'badge-warning',
            self::STATUS_PRESELECTIONNEE => 'badge-indigo',
            self::STATUS_ENTRETIEN => 'badge-purple',
            self::STATUS_ACCEPTEE => 'badge-success',
            self::STATUS_REFUSEE => 'badge-danger',
            self::STATUS_RETIREE => 'badge-neutral',
            default => 'badge-neutral',
        };
    }

    public function getCoverLetter(): ?string
    {
        return $this->coverLetter;
    }

    public function setCoverLetter(?string $coverLetter): static
    {
        $this->coverLetter = $coverLetter;

        return $this;
    }

    public function getResumePath(): ?string
    {
        return $this->resumePath;
    }

    public function setResumePath(?string $resumePath): static
    {
        $this->resumePath = $resumePath;

        return $this;
    }

    public function getCompanyNotes(): ?string
    {
        return $this->companyNotes;
    }

    public function setCompanyNotes(?string $companyNotes): static
    {
        $this->companyNotes = $companyNotes;

        return $this;
    }

    public function getInterviewDate(): ?\DateTimeInterface
    {
        return $this->interviewDate;
    }

    public function setInterviewDate(?\DateTimeInterface $interviewDate): static
    {
        $this->interviewDate = $interviewDate;

        return $this;
    }

    public function getInterviewLocation(): ?string
    {
        return $this->interviewLocation;
    }

    public function setInterviewLocation(?string $interviewLocation): static
    {
        $this->interviewLocation = $interviewLocation;

        return $this;
    }

    public function getAppliedAt(): \DateTimeImmutable
    {
        return $this->appliedAt;
    }

    public function setAppliedAt(\DateTimeImmutable $appliedAt): static
    {
        $this->appliedAt = $appliedAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
