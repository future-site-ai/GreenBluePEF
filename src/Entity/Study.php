<?php

namespace App\Entity;

use App\Repository\StudyRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudyRepository::class)]
class Study
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'studies')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    #[ORM\ManyToOne(inversedBy: 'studies')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Service $service = null;

    #[ORM\ManyToOne(inversedBy: 'studies')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Region $region = null;

    #[ORM\Column]
    private ?\DateTime $start_date = null;

    #[ORM\Column]
    private ?\DateTime $end_date = null;

    #[ORM\Column(nullable: true)]
    private ?float $unit_number = null;

    #[ORM\ManyToOne(inversedBy: 'studies')]
    #[ORM\JoinColumn(nullable: false)]
    private ?StudyStatus $studyStatus = null;

    #[ORM\ManyToOne(inversedBy: 'studies')]
    #[ORM\JoinColumn(nullable: false)]
    private ?StudyType $studyType = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $submitted_at = null;

    /**
     * @var \Doctrine\Common\Collections\Collection<int, FormSubmission>
     */
    #[ORM\OneToMany(mappedBy: 'study', targetEntity: FormSubmission::class)]
    private \Doctrine\Common\Collections\Collection $formSubmissions;

    /**
     * @var \Doctrine\Common\Collections\Collection<int, StudyResult>
     */
    #[ORM\OneToMany(mappedBy: 'study', targetEntity: StudyResult::class)]
    private \Doctrine\Common\Collections\Collection $studyResults;

    public function __construct()
    {
        $this->formSubmissions = new \Doctrine\Common\Collections\ArrayCollection();
        $this->studyResults = new \Doctrine\Common\Collections\ArrayCollection();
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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

    public function getService(): ?Service
    {
        return $this->service;
    }

    public function setService(?Service $service): static
    {
        $this->service = $service;

        return $this;
    }

    public function getRegion(): ?Region
    {
        return $this->region;
    }

    public function setRegion(?Region $region): static
    {
        $this->region = $region;

        return $this;
    }

    public function getStartDate(): ?\DateTime
    {
        return $this->start_date;
    }

    public function setStartDate(\DateTime $start_date): static
    {
        $this->start_date = $start_date;

        return $this;
    }

    public function getEndDate(): ?\DateTime
    {
        return $this->end_date;
    }

    public function setEndDate(\DateTime $end_date): static
    {
        $this->end_date = $end_date;

        return $this;
    }

    public function getUnitNumber(): ?float
    {
        return $this->unit_number;
    }

    public function setUnitNumber(?float $unit_number): static
    {
        $this->unit_number = $unit_number;

        return $this;
    }

    public function getStudyStatus(): ?StudyStatus
    {
        return $this->studyStatus;
    }

    public function setStudyStatus(?StudyStatus $studyStatus): static
    {
        $this->studyStatus = $studyStatus;

        return $this;
    }

    /**
     * Submitted studies are read-only: form values must not be changed (see user study process UI).
     */
    public function isSubmitted(): bool
    {
        $code = $this->studyStatus?->getCode();
        if ($code === null || $code === '') {
            return false;
        }

        $normalized = strtoupper(trim($code));

        return \in_array($normalized, ['SUBMITTED', 'SUBMITED'], true);
    }

    public function getStudyType(): ?StudyType
    {
        return $this->studyType;
    }

    public function setStudyType(?StudyType $studyType): static
    {
        $this->studyType = $studyType;

        return $this;
    }

    public function getSubmittedAt(): ?\DateTime
    {
        return $this->submitted_at;
    }

    public function setSubmittedAt(?\DateTime $submitted_at): static
    {
        $this->submitted_at = $submitted_at;

        return $this;
    }

    /**
     * @return \Doctrine\Common\Collections\Collection<int, FormSubmission>
     */
    public function getFormSubmissions(): \Doctrine\Common\Collections\Collection
    {
        return $this->formSubmissions;
    }

    public function addFormSubmission(FormSubmission $formSubmission): static
    {
        if (!$this->formSubmissions->contains($formSubmission)) {
            $this->formSubmissions->add($formSubmission);
            $formSubmission->setStudy($this);
        }

        return $this;
    }

    public function removeFormSubmission(FormSubmission $formSubmission): static
    {
        if ($this->formSubmissions->removeElement($formSubmission)) {
            if ($formSubmission->getStudy() === $this) {
                $formSubmission->setStudy(null);
            }
        }

        return $this;
    }

    /**
     * @return \Doctrine\Common\Collections\Collection<int, StudyResult>
     */
    public function getStudyResults(): \Doctrine\Common\Collections\Collection
    {
        return $this->studyResults;
    }

    public function addStudyResult(StudyResult $studyResult): static
    {
        if (!$this->studyResults->contains($studyResult)) {
            $this->studyResults->add($studyResult);
            $studyResult->setStudy($this);
        }

        return $this;
    }

    public function removeStudyResult(StudyResult $studyResult): static
    {
        if ($this->studyResults->removeElement($studyResult)) {
            if ($studyResult->getStudy() === $this) {
                $studyResult->setStudy(null);
            }
        }

        return $this;
    }
}
