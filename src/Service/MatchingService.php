<?php

namespace App\Service;

use App\Entity\Internship;
use App\Entity\StudentProfile;

class MatchingService
{
    private const WEIGHT_SKILLS = 50;
    private const WEIGHT_SPECIALITY = 25;
    private const WEIGHT_LOCATION = 15;
    private const WEIGHT_EDUCATION = 10;

    /**
     * Calculate transparent matching score (0-100) between a student and an internship
     *
     * @return array{
     *     score: int,
     *     skills_score: int,
     *     speciality_score: int,
     *     location_score: int,
     *     education_score: int,
     *     matched_skills: list<string>,
     *     missing_skills: list<string>,
     *     color: string,
     *     summary: string
     * }
     */
    public function calculateMatch(StudentProfile $student, Internship $internship): array
    {
        // 1. Skills score (50%)
        $studentSkillNames = [];
        $studentSkillLevels = [];
        foreach ($student->getSkills() as $studentSkill) {
            if ($studentSkill->getSkill()) {
                $name = strtolower(trim((string) $studentSkill->getSkill()->getName()));
                $studentSkillNames[] = $name;
                $studentSkillLevels[$name] = $studentSkill->getLevel();
            }
        }

        $internshipSkills = $internship->getSkills();
        $matchedSkills = [];
        $missingSkills = [];

        if ($internshipSkills->count() === 0) {
            $skillsScore = 80; // No strict skills required
        } else {
            $totalPoints = 0;
            $earnedPoints = 0;

            foreach ($internshipSkills as $iSkill) {
                $skill = $iSkill->getSkill();
                if (!$skill) continue;

                $sName = strtolower(trim((string) $skill->getName()));
                $weight = $iSkill->isRequired() ? 2.0 : 1.0;
                $totalPoints += $weight;

                if (in_array($sName, $studentSkillNames, true)) {
                    $matchedSkills[] = $skill->getName();
                    $level = $studentSkillLevels[$sName] ?? 'intermédiaire';
                    $levelMultiplier = match ($level) {
                        'expert' => 1.0,
                        'avancé' => 0.9,
                        'intermédiaire' => 0.75,
                        'débutant' => 0.5,
                        default => 0.75,
                    };
                    $earnedPoints += ($weight * $levelMultiplier);
                } else {
                    $missingSkills[] = $skill->getName();
                }
            }

            $skillsScore = $totalPoints > 0 ? (int) round(($earnedPoints / $totalPoints) * 100) : 80;
        }

        // 2. Speciality score (25%)
        $studentSpec = strtolower(trim((string) $student->getSpeciality()));
        $internSpec = strtolower(trim((string) $internship->getSpeciality()));

        if (empty($studentSpec)) {
            $specialityScore = 50;
        } elseif ($studentSpec === $internSpec) {
            $specialityScore = 100;
        } elseif (
            str_contains($studentSpec, $internSpec) || 
            str_contains($internSpec, $studentSpec) ||
            ($this->areRelatedSpecialities($studentSpec, $internSpec))
        ) {
            $specialityScore = 80;
        } else {
            $specialityScore = 30;
        }

        // 3. Location score (15%)
        if ($internship->getWorkArrangement() === 'teletravail') {
            $locationScore = 100;
        } else {
            $studentCity = strtolower(trim((string) $student->getLocation()));
            $studentPrefCity = strtolower(trim((string) $student->getPreferredLocation()));
            $internCity = strtolower(trim((string) $internship->getLocation()));

            if ($studentPrefCity && (str_contains($internCity, $studentPrefCity) || str_contains($studentPrefCity, $internCity))) {
                $locationScore = 100;
            } elseif ($studentCity && (str_contains($internCity, $studentCity) || str_contains($studentCity, $internCity))) {
                $locationScore = 90;
            } elseif ($internship->getWorkArrangement() === 'hybride') {
                $locationScore = 65;
            } else {
                $locationScore = 35;
            }
        }

        // 4. Education level score (10%)
        $educationScore = $this->compareEducationLevels($student->getEducationLevel(), $internship->getEducationLevel());

        // Total weighted score
        $finalScore = (int) round(
            ($skillsScore * (self::WEIGHT_SKILLS / 100)) +
            ($specialityScore * (self::WEIGHT_SPECIALITY / 100)) +
            ($locationScore * (self::WEIGHT_LOCATION / 100)) +
            ($educationScore * (self::WEIGHT_EDUCATION / 100))
        );

        $finalScore = max(0, min(100, $finalScore));

        $color = match (true) {
            $finalScore >= 75 => 'emerald',
            $finalScore >= 55 => 'blue',
            $finalScore >= 35 => 'amber',
            default => 'slate',
        };

        $summary = match (true) {
            $finalScore >= 80 => 'Excellente adéquation avec votre profil !',
            $finalScore >= 60 => 'Bonne correspondance de compétences et domaine.',
            $finalScore >= 40 => 'Correspondance modérée, opportunité à explorer.',
            default => 'Correspondance partielle avec vos critères.',
        };

        return [
            'score' => $finalScore,
            'skills_score' => $skillsScore,
            'speciality_score' => $specialityScore,
            'location_score' => $locationScore,
            'education_score' => $educationScore,
            'matched_skills' => $matchedSkills,
            'missing_skills' => $missingSkills,
            'color' => $color,
            'summary' => $summary,
        ];
    }

    private function areRelatedSpecialities(string $spec1, string $spec2): bool
    {
        $itKeywords = ['web', 'informatique', 'logiciel', 'développement', 'software', 'data', 'cloud', 'ia', 'intelligence artificielle', 'réseaux', 'sécurité'];
        $hasIt1 = false;
        $hasIt2 = false;

        foreach ($itKeywords as $k) {
            if (str_contains($spec1, $k)) $hasIt1 = true;
            if (str_contains($spec2, $k)) $hasIt2 = true;
        }

        return $hasIt1 && $hasIt2;
    }

    private function compareEducationLevels(?string $studentLevel, ?string $requiredLevel): int
    {
        $hierarchy = [
            'Bac' => 0,
            'Bac+1' => 1,
            'Bac+2' => 2,
            'Bac+3' => 3,
            'Licence' => 3,
            'Bac+4' => 4,
            'Master 1' => 4,
            'Bac+5' => 5,
            'Master 2' => 5,
            'Ingénieur' => 5,
            'Doctorat' => 8,
        ];

        $sVal = $studentLevel ? ($hierarchy[$studentLevel] ?? 3) : 3;
        $rVal = $requiredLevel ? ($hierarchy[$requiredLevel] ?? 3) : 3;

        if ($sVal >= $rVal) {
            return 100;
        }
        if ($sVal === $rVal - 1) {
            return 70;
        }
        return 40;
    }
}
