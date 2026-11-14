<?php

namespace App\Entity;

use App\Repository\StudyResultRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudyResultRepository::class)]
class StudyResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'studyResults')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Study $study = null;

    #[ORM\ManyToOne(inversedBy: 'studyResults')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ImpactCategory $impactCategory = null;

    #[ORM\Column]
    private ?float $total_value = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStudy(): ?Study
    {
        return $this->study;
    }

    public function setStudy(?Study $study): static
    {
        $this->study = $study;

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

    public function getTotalValue(): ?float
    {
        return $this->total_value;
    }

    public function setTotalValue(float $total_value): static
    {
        $this->total_value = $total_value;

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
