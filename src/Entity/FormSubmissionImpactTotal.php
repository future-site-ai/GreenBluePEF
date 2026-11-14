<?php

namespace App\Entity;

use App\Repository\FormSubmissionImpactTotalRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormSubmissionImpactTotalRepository::class)]
#[ORM\Table(name: 'form_submission_impact_total')]
#[ORM\UniqueConstraint(name: 'uniq_form_submission_impact_category', columns: ['form_submission_id', 'impact_category_id'])]
class FormSubmissionImpactTotal
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'formSubmissionImpactTotals')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?FormSubmission $formSubmission = null;

    #[ORM\ManyToOne(inversedBy: 'formSubmissionImpactTotals')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ImpactCategory $impactCategory = null;

    #[ORM\Column]
    private ?float $total_value = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFormSubmission(): ?FormSubmission
    {
        return $this->formSubmission;
    }

    public function setFormSubmission(?FormSubmission $formSubmission): static
    {
        $this->formSubmission = $formSubmission;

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
}
