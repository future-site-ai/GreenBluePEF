<?php

namespace App\Form;

use App\Entity\FormSubmission;
use App\Entity\FormSubmissionAnswer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormSubmissionAnswerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('formSubmission', EntityType::class, [
                'class' => FormSubmission::class,
                'choice_label' => 'id',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('field_code', TextType::class, ['required' => true])
            ->add('value', TextType::class, ['required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FormSubmissionAnswer::class,
        ]);
    }
}
