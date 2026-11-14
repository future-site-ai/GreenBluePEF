<?php

namespace App\Entity;

use App\Repository\ImpactCategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImpactCategoryRepository::class)]
class ImpactCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $unit = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $code = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /**
     * @var Collection<int, EmissionFactorValue>
     */
    #[ORM\OneToMany(mappedBy: 'impactCategory', targetEntity: EmissionFactorValue::class)]
    private Collection $emissionFactorValues;

    /**
     * @var Collection<int, StudyResult>
     */
    #[ORM\OneToMany(mappedBy: 'impactCategory', targetEntity: StudyResult::class)]
    private Collection $studyResults;

    /**
     * @var Collection<int, FormSubmissionImpactTotal>
     */
    #[ORM\OneToMany(mappedBy: 'impactCategory', targetEntity: FormSubmissionImpactTotal::class)]
    private Collection $formSubmissionImpactTotals;

    public function __construct()
    {
        $this->emissionFactorValues = new ArrayCollection();
        $this->studyResults = new ArrayCollection();
        $this->formSubmissionImpactTotals = new ArrayCollection();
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

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function setUnit(?string $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTime $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTime $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return Collection<int, EmissionFactorValue>
     */
    public function getEmissionFactorValues(): Collection
    {
        return $this->emissionFactorValues;
    }

    public function addEmissionFactorValue(EmissionFactorValue $emissionFactorValue): static
    {
        if (!$this->emissionFactorValues->contains($emissionFactorValue)) {
            $this->emissionFactorValues->add($emissionFactorValue);
            $emissionFactorValue->setImpactCategory($this);
        }

        return $this;
    }

    public function removeEmissionFactorValue(EmissionFactorValue $emissionFactorValue): static
    {
        if ($this->emissionFactorValues->removeElement($emissionFactorValue)) {
            if ($emissionFactorValue->getImpactCategory() === $this) {
                $emissionFactorValue->setImpactCategory(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, StudyResult>
     */
    public function getStudyResults(): Collection
    {
        return $this->studyResults;
    }

    public function addStudyResult(StudyResult $studyResult): static
    {
        if (!$this->studyResults->contains($studyResult)) {
            $this->studyResults->add($studyResult);
            $studyResult->setImpactCategory($this);
        }

        return $this;
    }

    public function removeStudyResult(StudyResult $studyResult): static
    {
        if ($this->studyResults->removeElement($studyResult)) {
            if ($studyResult->getImpactCategory() === $this) {
                $studyResult->setImpactCategory(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FormSubmissionImpactTotal>
     */
    public function getFormSubmissionImpactTotals(): Collection
    {
        return $this->formSubmissionImpactTotals;
    }

    public function addFormSubmissionImpactTotal(FormSubmissionImpactTotal $formSubmissionImpactTotal): static
    {
        if (!$this->formSubmissionImpactTotals->contains($formSubmissionImpactTotal)) {
            $this->formSubmissionImpactTotals->add($formSubmissionImpactTotal);
            $formSubmissionImpactTotal->setImpactCategory($this);
        }

        return $this;
    }

    public function removeFormSubmissionImpactTotal(FormSubmissionImpactTotal $formSubmissionImpactTotal): static
    {
        if ($this->formSubmissionImpactTotals->removeElement($formSubmissionImpactTotal)) {
            if ($formSubmissionImpactTotal->getImpactCategory() === $this) {
                $formSubmissionImpactTotal->setImpactCategory(null);
            }
        }

        return $this;
    }
}
