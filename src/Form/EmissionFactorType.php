<?php

namespace App\Form;

use App\Entity\Country;
use App\Entity\Dataset;
use App\Entity\EmissionFactor;
use App\Entity\Material;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmissionFactorType extends AbstractType
{
    public const QUALITY = ['DESNZ', 'EMBER', 'IPCC', 'OWID', 'DERIVED', 'ILLUSTRATIVE', 'OWN DATA'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('material', EntityType::class, [
                'class' => Material::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('dataset', EntityType::class, [
                'class' => Dataset::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => true,
            ])
            ->add('country', EntityType::class, [
                'class' => Country::class,
                'choice_label' => 'name',
                'placeholder' => 'Generic (used for every country without its own factor)',
                'required' => false,
            ])
            ->add('year', IntegerType::class, ['required' => true])
            ->add('quality', ChoiceType::class, [
                'required' => false,
                'placeholder' => 'Not set',
                'choices' => array_combine(self::QUALITY, self::QUALITY),
                'help' => 'Where the value comes from. ILLUSTRATIVE = assumption, replace with your own data for real studies.',
            ])
            ->add('source', TextareaType::class, ['required' => false, 'help' => 'Publication and table or row ID.'])
            ->add('licence', TextType::class, ['required' => false])
            ->add('notes', TextareaType::class, ['required' => false, 'help' => 'Assumptions and conversions.'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EmissionFactor::class,
        ]);
    }
}
