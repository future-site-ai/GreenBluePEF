<?php

namespace App\Entity;

use App\Repository\EmissionFactorValueRepository;
use App\Validator\UniqueEmissionFactorImpactCategory;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmissionFactorValueRepository::class)]
#[UniqueEmissionFactorImpactCategory]
class EmissionFactorValue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'emissionFactorValues')]
    #[ORM\JoinColumn(nullable: false)]
    private ?EmissionFactor $emissionFactor = null;

    #[ORM\Column]
    private ?float $value = null;

    #[ORM\ManyToOne(inversedBy: 'emissionFactorValues')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ImpactCategory $impactCategory = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $unit = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmissionFactor(): ?EmissionFactor
    {
        return $this->emissionFactor;
    }

    public function setEmissionFactor(?EmissionFactor $emissionFactor): static
    {
        $this->emissionFactor = $emissionFactor;

        return $this;
    }

    public function getValue(): ?float
    {
        return $this->value;
    }

    public function setValue(float $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function getImpactCategory(): ?ImpactCategory
    {
        return $this->impactCategory;
    }

    public function setImpactCategory(?ImpactCategory $impactCategory): static
    {
        $this->impactCategory = $impactCategory;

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

    public function getDeletedAt(): ?\DateTime
    {
        return $this->deleted_at;
    }

    public function setDeletedAt(?\DateTime $deleted_at): static
    {
        $this->deleted_at = $deleted_at;

        return $this;
    }
}
