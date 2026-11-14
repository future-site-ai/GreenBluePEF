<?php

namespace App\Form;

use App\Entity\Region;
use App\Entity\Service;
use App\Entity\ServiceType as ServiceTypeEntity;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['required' => true])
            ->add('code', TextType::class, ['required' => false])
            ->add('serviceType', EntityType::class, [
                'class' => ServiceTypeEntity::class,
                'choice_label' => 'name',
                'placeholder' => 'Select one',
                'required' => false,
            ])
            ->add('regions', EntityType::class, [
                'class' => Region::class,
                'choice_label' => 'name',
                'required' => false,
                'multiple' => true,
            ])
            ->add('active', CheckboxType::class, ['required' => false])
            ->add('under_study', CheckboxType::class, ['required' => false])
            ->add('cardPhoto', FileType::class, [
                'label' => 'Card photo',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                        'mimeTypesMessage' => 'Please upload a valid image (JPEG, PNG, GIF or WebP).',
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
        ]);
    }
}
