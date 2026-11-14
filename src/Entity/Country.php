<?php

namespace App\Entity;

use App\Repository\CountryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CountryRepository::class)]
class Country
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 2)]
    private ?string $country_iso2 = null;



    #[ORM\Column(length: 255, nullable: true)]
    private ?string $capital_string = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $continent = null;

    /**
     * @var Collection<int, Company>
     */
    #[ORM\OneToMany(mappedBy: 'country', targetEntity: Company::class)]
    private Collection $companies;

    /**
     * @var Collection<int, Region>
     */
    #[ORM\OneToMany(mappedBy: 'country', targetEntity: Region::class)]
    private Collection $regions;

    /**
     * @var Collection<int, EmissionFactor>
     */
    #[ORM\OneToMany(mappedBy: 'country', targetEntity: EmissionFactor::class)]
    private Collection $emissionFactors;

    public function __construct()
    {
        $this->companies = new ArrayCollection();
        $this->regions = new ArrayCollection();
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

    public function getCountryIso2(): ?string
    {
        return $this->country_iso2;
    }

    public function setCountryIso2(string $country_iso2): static
    {
        $this->country_iso2 = $country_iso2;

        return $this;
    }



    public function getCapitalString(): ?string
    {
        return $this->capital_string;
    }

    public function setCapitalString(string $capital_string): static
    {
        $this->capital_string = $capital_string;

        return $this;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(?string $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(?string $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getContinent(): ?string
    {
        return $this->continent;
    }

    public function setContinent(?string $continent): static
    {
        $this->continent = $continent;

        return $this;
    }

    /**
     * @return Collection<int, Company>
     */
    public function getCompanies(): Collection
    {
        return $this->companies;
    }

    public function addCompany(Company $company): static
    {
        if (!$this->companies->contains($company)) {
            $this->companies->add($company);
            $company->setCountry($this);
        }

        return $this;
    }

    public function removeCompany(Company $company): static
    {
        if ($this->companies->removeElement($company)) {
            // set the owning side to null (unless already changed)
            if ($company->getCountry() === $this) {
                $company->setCountry(null);
            }
        }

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
            $region->setCountry($this);
        }

        return $this;
    }

    public function removeRegion(Region $region): static
    {
        if ($this->regions->removeElement($region)) {
            // set the owning side to null (unless already changed)
            if ($region->getCountry() === $this) {
                $region->setCountry(null);
            }
        }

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
            $emissionFactor->setCountry($this);
        }

        return $this;
    }

    public function removeEmissionFactor(EmissionFactor $emissionFactor): static
    {
        if ($this->emissionFactors->removeElement($emissionFactor)) {
            if ($emissionFactor->getCountry() === $this) {
                $emissionFactor->setCountry(null);
            }
        }

        return $this;
    }
}
