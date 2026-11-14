<?php

namespace App\Form;

use App\Entity\FormSubmission;
use App\Entity\ServiceQuestion;
use App\Entity\Study;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormSubmissionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('serviceQuestion', EntityType::class, [
                'class' => ServiceQuestion::class,
                'choice_label' => 'id',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('study', EntityType::class, [
                'class' => Study::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FormSubmission::class,
        ]);
    }
}
