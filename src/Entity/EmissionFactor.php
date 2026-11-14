<?php

namespace App\Entity;

use App\Repository\EmissionFactorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmissionFactorRepository::class)]
class EmissionFactor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'emissionFactors')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Material $material = null;

    #[ORM\ManyToOne(inversedBy: 'emissionFactors')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Dataset $dataset = null;

    #[ORM\Column]
    private ?int $year = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $source = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    /** Null = generic factor, used when the study country has no own factor. */
    #[ORM\ManyToOne(inversedBy: 'emissionFactors')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Country $country = null;

    /** DESNZ, EMBER, IPCC, OWID, DERIVED, ILLUSTRATIVE or your own label. */
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $quality = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $licence = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * @var Collection<int, EmissionFactorValue>
     */
    #[ORM\OneToMany(mappedBy: 'emissionFactor', targetEntity: EmissionFactorValue::class, cascade: ['persist', 'remove'])]
    private Collection $emissionFactorValues;

    public function __construct()
    {
        $this->emissionFactorValues = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMaterial(): ?Material
    {
        return $this->material;
    }

    public function setMaterial(?Material $material): static
    {
        $this->material = $material;

        return $this;
    }

    public function getDataset(): ?Dataset
    {
        return $this->dataset;
    }

    public function setDataset(?Dataset $dataset): static
    {
        $this->dataset = $dataset;

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;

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

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): static
    {
        $this->country = $country;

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
            $emissionFactorValue->setEmissionFactor($this);
        }

        return $this;
    }

    public function removeEmissionFactorValue(EmissionFactorValue $emissionFactorValue): static
    {
        if ($this->emissionFactorValues->removeElement($emissionFactorValue)) {
            if ($emissionFactorValue->getEmissionFactor() === $this) {
                $emissionFactorValue->setEmissionFactor(null);
            }
        }

        return $this;
    }

    public function getQuality(): ?string
    {
        return $this->quality;
    }

    public function setQuality(?string $quality): static
    {
        $this->quality = $quality;

        return $this;
    }

    public function getLicence(): ?string
    {
        return $this->licence;
    }

    public function setLicence(?string $licence): static
    {
        $this->licence = $licence;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }
}
