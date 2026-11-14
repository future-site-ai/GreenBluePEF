<?php

namespace App\Form;

use App\Entity\Question;
use App\Entity\Service;
use App\Entity\ServiceQuestion;
use App\Entity\StudyType as StudyTypeEntity;
use App\Entity\Material;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Doctrine\ORM\EntityRepository;

class ServiceQuestionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('studyType', EntityType::class, [
                'class' => StudyTypeEntity::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('question', EntityType::class, [
                'class' => Question::class,
                'choice_label' => fn(Question $question) => $question->getTranslatedName() ?? (string) $question,
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('materials', EntityType::class, [
                'class' => Material::class,
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('m')
                        ->where('m.deleted_at IS NULL');
                },
                'choice_label' => fn(Material $material) => $material->getName() ?? (string) $material->getId(),
                'multiple' => true,
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ServiceQuestion::class,
        ]);
    }
}
