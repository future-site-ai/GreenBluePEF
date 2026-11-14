<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\QuestionRepository;
use Doctrine\DBAL\Types\Types;
use Knp\DoctrineBehaviors\Contract\Entity\TranslationInterface;
use Knp\DoctrineBehaviors\Model\Translatable\TranslationTrait;

#[ORM\Entity(repositoryClass: QuestionRepository::class)]
class QuestionTranslation implements TranslationInterface
{

    use TranslationTrait;


    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $translated_name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $translated_description = null;

    public function getId(): ?int
    {
        return $this->id;
    }



    public function getTranslatedName(): ?string
    {
        return $this->translated_name;
    }

    public function setTranslatedName(string $translated_name): static
    {
        $this->translated_name = $translated_name;

        return $this;
    }


    public function __toString()
    {
        return (string) $this->translated_name;
    }

    public function getTranslatedDescription(): ?string
    {
        return $this->translated_description;
    }

    public function setTranslatedDescription(?string $translated_description): static
    {
        $this->translated_description = $translated_description;

        return $this;
    }
}