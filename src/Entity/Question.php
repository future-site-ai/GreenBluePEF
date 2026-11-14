<?php

namespace App\Entity;

use App\Repository\QuestionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

use Knp\DoctrineBehaviors\Contract\Entity\TranslatableInterface;
use Knp\DoctrineBehaviors\Model\Translatable\TranslatableTrait;

#[ORM\Entity(repositoryClass: QuestionRepository::class)]
class Question implements TranslatableInterface
{
    use TranslatableTrait;
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $code = null;

    #[ORM\ManyToOne(inversedBy: 'questions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $updated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $deleted_at = null;

    /**
     * @var Collection<int, Form>
     */
    #[ORM\OneToMany(mappedBy: 'question', targetEntity: Form::class)]
    private Collection $forms;

    /**
     * @var Collection<int, ServiceQuestion>
     */
    #[ORM\OneToMany(mappedBy: 'question', targetEntity: ServiceQuestion::class)]
    private Collection $serviceQuestions;

    public function __construct()
    {
        $this->forms = new ArrayCollection();
        $this->serviceQuestions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function __call($method, $arguments)
    {
        return $this->proxyCurrentLocaleTranslation($method, $arguments);
    }

    public function __toString()
    {
        return (string) $this->proxyCurrentLocaleTranslation("__toString", array());
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTime $created_at): static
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
     * @return Collection<int, Form>
     */
    public function getForms(): Collection
    {
        return $this->forms;
    }

    public function addForm(Form $form): static
    {
        if (!$this->forms->contains($form)) {
            $this->forms->add($form);
            $form->setQuestion($this);
        }

        return $this;
    }

    public function removeForm(Form $form): static
    {
        if ($this->forms->removeElement($form)) {
            if ($form->getQuestion() === $this) {
                $form->setQuestion(null);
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
            $serviceQuestion->setQuestion($this);
        }

        return $this;
    }

    public function removeServiceQuestion(ServiceQuestion $serviceQuestion): static
    {
        if ($this->serviceQuestions->removeElement($serviceQuestion)) {
            if ($serviceQuestion->getQuestion() === $this) {
                $serviceQuestion->setQuestion(null);
            }
        }

        return $this;
    }
}
