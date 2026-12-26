<?php

namespace App\Entity;

use App\Repository\StudentProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudentProfileRepository::class)]
class StudentProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'studentProfile', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $university = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $speciality = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $educationLevel = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $portfolioUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $githubUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $linkedinUrl = null;

    #[ORM\Column]
    private bool $isAvailable = true;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $preferredLocation = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $preferredType = 'indifferent';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $preferredDuration = null;

    /**
     * @var Collection<int, StudentSkill>
     */
    #[ORM\OneToMany(mappedBy: 'student', targetEntity: StudentSkill::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $skills;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\OneToMany(mappedBy: 'student', targetEntity: Application::class, cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['appliedAt' => 'DESC'])]
    private Collection $applications;

    /**
     * @var Collection<int, SavedInternship>
     */
    #[ORM\OneToMany(mappedBy: 'student', targetEntity: SavedInternship::class, cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $savedInternships;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->skills = new ArrayCollection();
        $this->applications = new ArrayCollection();
        $this->savedInternships = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getUniversity(): ?string
    {
        return $this->university;
    }

    public function setUniversity(?string $university): static
    {
        $this->university = $university;

        return $this;
    }

    public function getSpeciality(): ?string
    {
        return $this->speciality;
    }

    public function setSpeciality(?string $speciality): static
    {
        $this->speciality = $speciality;

        return $this;
    }

    public function getEducationLevel(): ?string
    {
        return $this->educationLevel;
    }

    public function setEducationLevel(?string $educationLevel): static
    {
        $this->educationLevel = $educationLevel;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getCvPath(): ?string
    {
        return $this->cvPath;
    }

    public function setCvPath(?string $cvPath): static
    {
        $this->cvPath = $cvPath;

        return $this;
    }

    public function getPortfolioUrl(): ?string
    {
        return $this->portfolioUrl;
    }

    public function setPortfolioUrl(?string $portfolioUrl): static
    {
        $this->portfolioUrl = $portfolioUrl;

        return $this;
    }

    public function getGithubUrl(): ?string
    {
        return $this->githubUrl;
    }

    public function setGithubUrl(?string $githubUrl): static
    {
        $this->githubUrl = $githubUrl;

        return $this;
    }

    public function getLinkedinUrl(): ?string
    {
        return $this->linkedinUrl;
    }

    public function setLinkedinUrl(?string $linkedinUrl): static
    {
        $this->linkedinUrl = $linkedinUrl;

        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;

        return $this;
    }

    public function getPreferredLocation(): ?string
    {
        return $this->preferredLocation;
    }

    public function setPreferredLocation(?string $preferredLocation): static
    {
        $this->preferredLocation = $preferredLocation;

        return $this;
    }

    public function getPreferredType(): ?string
    {
        return $this->preferredType;
    }

    public function setPreferredType(?string $preferredType): static
    {
        $this->preferredType = $preferredType;

        return $this;
    }

    public function getPreferredDuration(): ?string
    {
        return $this->preferredDuration;
    }

    public function setPreferredDuration(?string $preferredDuration): static
    {
        $this->preferredDuration = $preferredDuration;

        return $this;
    }

    /**
     * @return Collection<int, StudentSkill>
     */
    public function getSkills(): Collection
    {
        return $this->skills;
    }

    public function addSkill(StudentSkill $skill): static
    {
        if (!$this->skills->contains($skill)) {
            $this->skills->add($skill);
            $skill->setStudent($this);
        }

        return $this;
    }

    public function removeSkill(StudentSkill $skill): static
    {
        if ($this->skills->removeElement($skill)) {
            if ($skill->getStudent() === $this) {
                $skill->setStudent(null);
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
    public function getSavedInternships(): Collection
    {
        return $this->savedInternships;
    }

    public function isInternshipSaved(Internship $internship): bool
    {
        foreach ($this->savedInternships as $saved) {
            if ($saved->getInternship() && $saved->getInternship()->getId() === $internship->getId()) {
                return true;
            }
        }
        return false;
    }

    public function hasAppliedTo(Internship $internship): bool
    {
        foreach ($this->applications as $app) {
            if ($app->getInternship() && $app->getInternship()->getId() === $internship->getId()) {
                return true;
            }
        }
        return false;
    }

    public function getApplicationFor(Internship $internship): ?Application
    {
        foreach ($this->applications as $app) {
            if ($app->getInternship() && $app->getInternship()->getId() === $internship->getId()) {
                return $app;
            }
        }
        return null;
    }

    public function getProfileCompletionPercentage(): int
    {
        $points = 0;
        $total = 7;
        if ($this->firstName && $this->lastName) $points++;
        if ($this->phone) $points++;
        if ($this->university && $this->educationLevel) $points++;
        if ($this->speciality) $points++;
        if ($this->bio) $points++;
        if ($this->cvPath) $points++;
        if ($this->skills->count() > 0) $points++;

        return (int) round(($points / $total) * 100);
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
