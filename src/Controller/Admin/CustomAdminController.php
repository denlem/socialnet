<?php
declare(strict_types = 1);

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CustomAdminController extends AbstractController
{
    #[Route(
        path: '/admin/custom',
        name: 'admin_custom',
        methods: ['GET']
    )]
    public function customAction(): Response
    {
        return new Response('test admin_custom');
    }
}
