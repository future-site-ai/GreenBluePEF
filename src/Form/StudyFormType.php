<?php

namespace App\Form;

use App\Entity\Region;
use App\Entity\Service;
use App\Entity\Study;
use App\Entity\StudyStatus;
use App\Entity\StudyType as StudyTypeEntity;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StudyFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['required' => true])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('start_date', DateType::class, ['widget' => 'single_text', 'required' => true])
            ->add('end_date', DateType::class, ['widget' => 'single_text', 'required' => true])
            ->add('unit_number', NumberType::class, [
                'required' => false,
                'html5' => true,
                'attr' => ['step' => 'any', 'min' => 0],
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('region', EntityType::class, [
                'class' => Region::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => false,
            ])
            ->add('studyStatus', EntityType::class, [
                'class' => StudyStatus::class,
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
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Study::class,
        ]);
    }
}
