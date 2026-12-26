<?php

namespace App\Entity;

use App\Repository\InternshipRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InternshipRepository::class)]
class Internship
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'internships', targetEntity: CompanyProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CompanyProfile $company = null;

    #[ORM\Column(length: 200)]
    private ?string $title = null;

    #[ORM\Column(length: 100)]
    private ?string $speciality = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $missions = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $profileRequired = null;

    #[ORM\Column(length: 100)]
    private ?string $location = null;

    #[ORM\Column(length: 30)]
    private string $workArrangement = 'sur_site'; // 'sur_site', 'hybride', 'teletravail'

    #[ORM\Column(length: 50)]
    private ?string $duration = null; // e.g. '2 mois', '3 mois', '6 mois'

    #[ORM\Column(length: 50)]
    private ?string $educationLevel = 'Bac+5'; // 'Bac+2', 'Bac+3', 'Bac+4', 'Bac+5'

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $compensation = null; // e.g. 'Rémunéré (3000 DH/mois)'

    #[ORM\Column]
    private int $positionsCount = 1;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $startDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $deadline = null;

    #[ORM\Column(length: 30)]
    private string $status = 'published'; // 'draft', 'published', 'closed'

    #[ORM\Column]
    private int $viewsCount = 0;

    /**
     * @var Collection<int, InternshipSkill>
     */
    #[ORM\OneToMany(mappedBy: 'internship', targetEntity: InternshipSkill::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $skills;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\OneToMany(mappedBy: 'internship', targetEntity: Application::class, cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['appliedAt' => 'DESC'])]
    private Collection $applications;

    /**
     * @var Collection<int, SavedInternship>
     */
    #[ORM\OneToMany(mappedBy: 'internship', targetEntity: SavedInternship::class, cascade: ['remove'], orphanRemoval: true)]
    private Collection $savedBy;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->skills = new ArrayCollection();
        $this->applications = new ArrayCollection();
        $this->savedBy = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCompany(): ?CompanyProfile
    {
        return $this->company;
    }

    public function setCompany(?CompanyProfile $company): static
    {
        $this->company = $company;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSpeciality(): ?string
    {
        return $this->speciality;
    }

    public function setSpeciality(string $speciality): static
    {
        $this->speciality = $speciality;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getMissions(): ?string
    {
        return $this->missions;
    }

    public function setMissions(?string $missions): static
    {
        $this->missions = $missions;

        return $this;
    }

    public function getProfileRequired(): ?string
    {
        return $this->profileRequired;
    }

    public function setProfileRequired(?string $profileRequired): static
    {
        $this->profileRequired = $profileRequired;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(string $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getWorkArrangement(): string
    {
        return $this->workArrangement;
    }

    public function setWorkArrangement(string $workArrangement): static
    {
        $this->workArrangement = $workArrangement;

        return $this;
    }

    public function getWorkArrangementLabel(): string
    {
        return match($this->workArrangement) {
            'teletravail' => 'Télétravail',
            'hybride' => 'Hybride',
            default => 'Sur site',
        };
    }

    public function getDuration(): ?string
    {
        return $this->duration;
    }

    public function setDuration(string $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getEducationLevel(): ?string
    {
        return $this->educationLevel;
    }

    public function setEducationLevel(string $educationLevel): static
    {
        $this->educationLevel = $educationLevel;

        return $this;
    }

    public function getCompensation(): ?string
    {
        return $this->compensation;
    }

    public function setCompensation(?string $compensation): static
    {
        $this->compensation = $compensation;

        return $this;
    }

    public function getPositionsCount(): int
    {
        return $this->positionsCount;
    }

    public function setPositionsCount(int $positionsCount): static
    {
        $this->positionsCount = $positionsCount;

        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function setStartDate(?\DateTimeInterface $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getDeadline(): ?\DateTimeInterface
    {
        return $this->deadline;
    }

    public function setDeadline(?\DateTimeInterface $deadline): static
    {
        $this->deadline = $deadline;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isExpired(): bool
    {
        if ($this->deadline !== null) {
            $today = new \DateTime('today');
            return $this->deadline < $today;
        }
        return false;
    }

    public function isOpen(): bool
    {
        return $this->status === 'published' && !$this->isExpired();
    }

    public function getViewsCount(): int
    {
        return $this->viewsCount;
    }

    public function incrementViews(): static
    {
        $this->viewsCount++;

        return $this;
    }

    public function setViewsCount(int $viewsCount): static
    {
        $this->viewsCount = $viewsCount;

        return $this;
    }

    /**
     * @return Collection<int, InternshipSkill>
     */
    public function getSkills(): Collection
    {
        return $this->skills;
    }

    public function addSkill(InternshipSkill $skill): static
    {
        if (!$this->skills->contains($skill)) {
            $this->skills->add($skill);
            $skill->setInternship($this);
        }

        return $this;
    }

    public function removeSkill(InternshipSkill $skill): static
    {
        if ($this->skills->removeElement($skill)) {
            if ($skill->getInternship() === $this) {
                $skill->setInternship(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Application>
     */
    public function getApplications(): Collection
    {
        return $this->applications;
    }

    /**
     * @return Collection<int, SavedInternship>
     */
    public function getSavedBy(): Collection
    {
        return $this->savedBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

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
