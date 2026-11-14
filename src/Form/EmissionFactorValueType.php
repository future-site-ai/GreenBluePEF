<?php

namespace App\Form;

use App\Entity\EmissionFactor;
use App\Entity\EmissionFactorValue;
use App\Entity\ImpactCategory;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmissionFactorValueType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('emissionFactor', EntityType::class, [
                'class' => EmissionFactor::class,
                'choice_label' => function (EmissionFactor $ef): string {
                    $material = $ef->getMaterial();
                    $name = $material?->getName() ?? '';
                    $unit = $material?->getUnit();
                    return $unit ? sprintf('%s (%s)', $name, $unit) : $name;
                },
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('impactCategory', EntityType::class, [
                'class' => ImpactCategory::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('value', NumberType::class, ['required' => true])
            ->add('unit', TextType::class, ['required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EmissionFactorValue::class,
        ]);
    }
}
