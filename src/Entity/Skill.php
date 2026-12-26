<?php

namespace App\Entity;

use App\Repository\SkillRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SkillRepository::class)]
class Skill
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    private ?string $category = 'Technique';

    /**
     * @var Collection<int, StudentSkill>
     */
    #[ORM\OneToMany(mappedBy: 'skill', targetEntity: StudentSkill::class, cascade: ['remove'], orphanRemoval: true)]
    private Collection $studentSkills;

    /**
     * @var Collection<int, InternshipSkill>
     */
    #[ORM\OneToMany(mappedBy: 'skill', targetEntity: InternshipSkill::class, cascade: ['remove'], orphanRemoval: true)]
    private Collection $internshipSkills;

    public function __construct()
    {
        $this->studentSkills = new ArrayCollection();
        $this->internshipSkills = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, StudentSkill>
     */
    public function getStudentSkills(): Collection
    {
        return $this->studentSkills;
    }

    /**
     * @return Collection<int, InternshipSkill>
     */
    public function getInternshipSkills(): Collection
    {
        return $this->internshipSkills;
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
