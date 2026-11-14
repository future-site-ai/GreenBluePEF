<?php

namespace App\Form;

use App\Entity\ImpactCategory;
use App\Entity\Study;
use App\Entity\StudyResult;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StudyResultType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('study', EntityType::class, [
                'class' => Study::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('impactCategory', EntityType::class, [
                'class' => ImpactCategory::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('total_value', NumberType::class, ['required' => true])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => StudyResult::class,
        ]);
    }
}
