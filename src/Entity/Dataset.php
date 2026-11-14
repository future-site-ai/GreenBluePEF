<?php

namespace App\Entity;

use App\Repository\DatasetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DatasetRepository::class)]
class Dataset
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /** Stable key, e.g. OPEN_2025. The active dataset is chosen with EMISSION_DATASET_CODE. */
    #[ORM\Column(length: 64, unique: true, nullable: true)]
    private ?string $code = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $version = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    /**
     * @var Collection<int, EmissionFactor>
     */
    #[ORM\OneToMany(mappedBy: 'dataset', targetEntity: EmissionFactor::class)]
    private Collection $emissionFactors;

    public function __construct()
    {
        $this->emissionFactors = new ArrayCollection();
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

    public function getVersion(): ?string
    {
        return $this->version;
    }

    public function setVersion(?string $version): static
    {
        $this->version = $version;

        return $this;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function setSource(?string $source): static
    {
        $this->source = $source;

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
            $emissionFactor->setDataset($this);
        }

        return $this;
    }

    public function removeEmissionFactor(EmissionFactor $emissionFactor): static
    {
        if ($this->emissionFactors->removeElement($emissionFactor)) {
            if ($emissionFactor->getDataset() === $this) {
                $emissionFactor->setDataset(null);
            }
        }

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
}
