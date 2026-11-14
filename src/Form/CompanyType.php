<?php

namespace App\Form;

use App\Entity\City;
use App\Entity\Company;
use App\Entity\Country;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CompanyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('company_name')
            ->add('address')
            ->add('phone_number')
            ->add('country', EntityType::class, [
                'class' => Country::class,
                'mapped' => true,
                'required'=> true,
                'placeholder' => 'Select one',
                'choice_label' => 'name',
            ])
            /*->add('city', EntityType::class, [
                'class' => City::class,
                'mapped' => true,
                'required'=> true,
                'placeholder' => 'Select one',
                'choice_label' => 'city',
            ])*/
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Company::class,
        ]);
    }
}
