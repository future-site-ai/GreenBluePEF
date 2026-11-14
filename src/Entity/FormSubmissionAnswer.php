<?php

namespace App\Entity;

use App\Repository\FormSubmissionAnswerRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormSubmissionAnswerRepository::class)]
class FormSubmissionAnswer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'formSubmissionAnswers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?FormSubmission $formSubmission = null;

    #[ORM\Column(length: 255)]
    private ?string $field_code = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $value = null;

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

    public function getFieldCode(): ?string
    {
        return $this->field_code;
    }

    public function setFieldCode(string $field_code): static
    {
        $this->field_code = $field_code;

        return $this;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): static
    {
        $this->value = $value;

        return $this;
    }
}
