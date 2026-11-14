<?php

namespace App\Entity;

use App\Repository\FormSubmissionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormSubmissionRepository::class)]
class FormSubmission
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'formSubmissions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ServiceQuestion $serviceQuestion = null;

    #[ORM\ManyToOne(inversedBy: 'formSubmissions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Study $study = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    /**
     * @var Collection<int, FormSubmissionAnswer>
     */
    #[ORM\OneToMany(mappedBy: 'formSubmission', targetEntity: FormSubmissionAnswer::class, cascade: ['persist', 'remove'])]
    private Collection $formSubmissionAnswers;

    /**
     * @var Collection<int, FormSubmissionImpactTotal>
     */
    #[ORM\OneToMany(mappedBy: 'formSubmission', targetEntity: FormSubmissionImpactTotal::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $formSubmissionImpactTotals;

    public function __construct()
    {
        $this->formSubmissionAnswers = new ArrayCollection();
        $this->formSubmissionImpactTotals = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getServiceQuestion(): ?ServiceQuestion
    {
        return $this->serviceQuestion;
    }

    public function setServiceQuestion(?ServiceQuestion $serviceQuestion): static
    {
        $this->serviceQuestion = $serviceQuestion;

        return $this;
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

    /**
     * Sum of all per–impact-category totals (e.g. for admin listing). Null when no rows stored.
     */
    public function getTotalEmissionsSum(): ?float
    {
        if ($this->formSubmissionImpactTotals->isEmpty()) {
            return null;
        }

        $sum = 0.0;
        foreach ($this->formSubmissionImpactTotals as $row) {
            $sum += $row->getTotalValue() ?? 0.0;
        }

        return $sum;
    }

    /**
     * @return Collection<int, FormSubmissionAnswer>
     */
    public function getFormSubmissionAnswers(): Collection
    {
        return $this->formSubmissionAnswers;
    }

    public function addFormSubmissionAnswer(FormSubmissionAnswer $formSubmissionAnswer): static
    {
        if (!$this->formSubmissionAnswers->contains($formSubmissionAnswer)) {
            $this->formSubmissionAnswers->add($formSubmissionAnswer);
            $formSubmissionAnswer->setFormSubmission($this);
        }

        return $this;
    }

    public function removeFormSubmissionAnswer(FormSubmissionAnswer $formSubmissionAnswer): static
    {
        if ($this->formSubmissionAnswers->removeElement($formSubmissionAnswer)) {
            if ($formSubmissionAnswer->getFormSubmission() === $this) {
                $formSubmissionAnswer->setFormSubmission(null);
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
            $formSubmissionImpactTotal->setFormSubmission($this);
        }

        return $this;
    }

    public function removeFormSubmissionImpactTotal(FormSubmissionImpactTotal $formSubmissionImpactTotal): static
    {
        if ($this->formSubmissionImpactTotals->removeElement($formSubmissionImpactTotal)) {
            if ($formSubmissionImpactTotal->getFormSubmission() === $this) {
                $formSubmissionImpactTotal->setFormSubmission(null);
            }
        }

        return $this;
    }
}
