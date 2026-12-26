<?php

namespace App\Entity;

use App\Repository\InternshipSkillRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InternshipSkillRepository::class)]
#[ORM\Table(name: 'internship_skill')]
#[ORM\UniqueConstraint(name: 'UNIQ_INTERNSHIP_SKILL', fields: ['internship', 'skill'])]
class InternshipSkill
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'skills', targetEntity: Internship::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Internship $internship = null;

    #[ORM\ManyToOne(inversedBy: 'internshipSkills', targetEntity: Skill::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Skill $skill = null;

    #[ORM\Column]
    private bool $isRequired = true;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getSkill(): ?Skill
    {
        return $this->skill;
    }

    public function setSkill(?Skill $skill): static
    {
        $this->skill = $skill;

        return $this;
    }

    public function isRequired(): bool
    {
        return $this->isRequired;
    }

    public function setIsRequired(bool $isRequired): static
    {
        $this->isRequired = $isRequired;

        return $this;
    }
}
