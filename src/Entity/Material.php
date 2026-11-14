<?php

namespace App\Entity;

use App\Repository\MaterialRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MaterialRepository::class)]
class Material
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $code = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $unit = null;

    #[ORM\ManyToOne(inversedBy: 'materials')]
    #[ORM\JoinColumn(nullable: false)]
    private ?MaterialCategory $material_category = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    /**
     * @var Collection<int, EmissionFactor>
     */
    #[ORM\OneToMany(mappedBy: 'material', targetEntity: EmissionFactor::class)]
    private Collection $emissionFactors;

    /**
     * @var Collection<int, ServiceQuestion>
     */
    #[ORM\ManyToMany(targetEntity: ServiceQuestion::class, mappedBy: 'materials')]
    private Collection $serviceQuestions;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    public function __construct()
    {
        $this->emissionFactors = new ArrayCollection();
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

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function setUnit(?string $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    public function getMaterialCategory(): ?MaterialCategory
    {
        return $this->material_category;
    }

    public function setMaterialCategory(?MaterialCategory $material_category): static
    {
        $this->material_category = $material_category;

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
     * @return Collection<int, EmissionFactor>
     */
    public function getEmissionFactors(): Collection
    {
        return $this->emissionFactors;
    }

    public function addEmissionFactor(EmissionFactor $emissionFactor): static
    {
        if (!$this->emissionFactors->contains($emissionFactor)) {
            $this->emissionFactors->add($emissionFactor);
            $emissionFactor->setMaterial($this);
        }

        return $this;
    }

    public function removeEmissionFactor(EmissionFactor $emissionFactor): static
    {
        if ($this->emissionFactors->removeElement($emissionFactor)) {
            if ($emissionFactor->getMaterial() === $this) {
                $emissionFactor->setMaterial(null);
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
            $serviceQuestion->addMaterial($this);
        }

        return $this;
    }

    public function removeServiceQuestion(ServiceQuestion $serviceQuestion): static
    {
        if ($this->serviceQuestions->removeElement($serviceQuestion)) {
            $serviceQuestion->removeMaterial($this);
        }

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }
}
