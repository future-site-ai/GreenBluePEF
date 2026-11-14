<?php

namespace App\Form;

use App\Entity\Form as FormEntity;
use App\Entity\Question;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['required' => true])
            ->add('code', TextType::class, ['required' => false])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('question', EntityType::class, [
                'class' => Question::class,
                'choice_label' => 'code',
                'placeholder' => 'Select one',
                'required' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FormEntity::class,
        ]);
    }
}
