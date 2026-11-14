<?php

namespace App\Entity;

use App\Repository\StudyTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StudyTypeRepository::class)]
class StudyType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $code = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    /**
     * @var Collection<int, Study>
     */
    #[ORM\OneToMany(mappedBy: 'studyType', targetEntity: Study::class)]
    private Collection $studies;

    /**
     * @var Collection<int, ServiceQuestion>
     */
    #[ORM\OneToMany(mappedBy: 'studyType', targetEntity: ServiceQuestion::class)]
    private Collection $serviceQuestions;

    public function __construct()
    {
        $this->studies = new ArrayCollection();
        $this->serviceQuestions = new ArrayCollection();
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

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = $code;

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

    /**
     * @return Collection<int, Study>
     */
    public function getStudies(): Collection
    {
        return $this->studies;
    }

    public function addStudy(Study $study): static
    {
        if (!$this->studies->contains($study)) {
            $this->studies->add($study);
            $study->setStudyType($this);
        }

        return $this;
    }

    public function removeStudy(Study $study): static
    {
        if ($this->studies->removeElement($study)) {
            if ($study->getStudyType() === $this) {
                $study->setStudyType(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ServiceQuestion>
     */
    public function getServiceQuestions(): Collection
    {
        return $this->serviceQuestions;
    }

    public function addServiceQuestion(ServiceQuestion $serviceQuestion): static
    {
        if (!$this->serviceQuestions->contains($serviceQuestion)) {
            $this->serviceQuestions->add($serviceQuestion);
            $serviceQuestion->setStudyType($this);
        }

        return $this;
    }

    public function removeServiceQuestion(ServiceQuestion $serviceQuestion): static
    {
        if ($this->serviceQuestions->removeElement($serviceQuestion)) {
            if ($serviceQuestion->getStudyType() === $this) {
                $serviceQuestion->setStudyType(null);
            }
        }

        return $this;
    }
}
