<?php

namespace App\Entity;

use App\Repository\ServiceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ServiceRepository::class)]
class Service
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $code = null;

    #[ORM\ManyToOne(targetEntity: ServiceType::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?ServiceType $serviceType = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    /**
     * @var Collection<int, Region>
     */
    #[ORM\ManyToMany(targetEntity: Region::class, inversedBy: 'services')]
    private Collection $regions;

    /**
     * @var Collection<int, Study>
     */
    #[ORM\OneToMany(mappedBy: 'service', targetEntity: Study::class)]
    private Collection $studies;

    /**
     * @var Collection<int, ServiceQuestion>
     */
    #[ORM\OneToMany(mappedBy: 'service', targetEntity: ServiceQuestion::class)]
    private Collection $serviceQuestions;

    #[ORM\Column(nullable: true)]
    private ?bool $active = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cardPhoto = null;

    #[ORM\Column(nullable: true)]
    private ?bool $under_study = null;

    public function __construct()
    {
        $this->regions = new ArrayCollection();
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

    public function getServiceType(): ?ServiceType
    {
        return $this->serviceType;
    }

    public function setServiceType(?ServiceType $serviceType): static
    {
        $this->serviceType = $serviceType;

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
     * @return Collection<int, Region>
     */
    public function getRegions(): Collection
    {
        return $this->regions;
    }

    public function addRegion(Region $region): static
    {
        if (!$this->regions->contains($region)) {
            $this->regions->add($region);
            $region->addService($this);
        }

        return $this;
    }

    public function removeRegion(Region $region): static
    {
        if ($this->regions->removeElement($region)) {
            $region->removeService($this);
        }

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
            $study->setService($this);
        }

        return $this;
    }

    public function removeStudy(Study $study): static
    {
        if ($this->studies->removeElement($study)) {
            if ($study->getService() === $this) {
                $study->setService(null);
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
            $serviceQuestion->setService($this);
        }

        return $this;
    }

    public function removeServiceQuestion(ServiceQuestion $serviceQuestion): static
    {
        if ($this->serviceQuestions->removeElement($serviceQuestion)) {
            if ($serviceQuestion->getService() === $this) {
                $serviceQuestion->setService(null);
            }
        }

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(?bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function getCardPhoto(): ?string
    {
        return $this->cardPhoto;
    }

    public function setCardPhoto(?string $cardPhoto): static
    {
        $this->cardPhoto = $cardPhoto;

        return $this;
    }

    public function isUnderStudy(): ?bool
    {
        return $this->under_study;
    }

    public function setUnderStudy(?bool $under_study): static
    {
        $this->under_study = $under_study;

        return $this;
    }
}
