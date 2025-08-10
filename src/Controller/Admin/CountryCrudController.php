<?php
declare(strict_types = 1);

namespace App\Controller\Admin;

use App\Entity\AggregateTeam;
use App\Entity\Country;
use App\Repository\AggregateTeamRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\SearchMode;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use Symfony\Contracts\Cache\CacheInterface;

class CountryCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Country::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Country')
            ->setEntityLabelInPlural('Страны')
            ->setEntityPermission('ROLE_ADMIN')
            ->setSearchFields(['name', 'nameEng'])
            ->setAutofocusSearch()
            ->setPaginatorPageSize(300)
            ->setSearchMode(SearchMode::ALL_TERMS)
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        if ($pageName !== Crud::PAGE_NEW) {
            yield IntegerField::new('id', 'ID')
                ->setFormTypeOption('disabled', true);
        }
        yield TextField::new('name', 'Название');
        yield TextField::new('nameEng', 'Название(англ.)');
        yield TextField::new('alpha2Code', 'Alpha2Code');
        yield ImageField::new('imageUrl', 'Изображение')
            ->setBasePath('images/countries/4x3')
            ->setUploadDir('public/images/countries/4x3')
            ->setUploadedFileNamePattern('[slug]-[timestamp].[extension]');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('id')
            ->add('name')
            ->add('nameEng')
            ->add('alpha2Code');
    }

    /**
     * @param EntityManagerInterface $entityManager
     * @param                        $entityInstance
     */
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::persistEntity($entityManager, $entityInstance);
    }

    /**
     * @param EntityManagerInterface $entityManager
     * @param                        $entityInstance
     */
    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::updateEntity($entityManager, $entityInstance);
    }
}
