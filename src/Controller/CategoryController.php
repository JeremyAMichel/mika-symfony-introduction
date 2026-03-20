<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CategoryController extends AbstractController
{
    #[Route('/category', name: 'app_category', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        $categories = $categoryRepository->findAll();

        return $this->render('category/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/category/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $formCategory = $this->createForm(CategoryType::class, $category);
        $formCategory->handleRequest($request);

        if ($formCategory->isSubmitted() && $formCategory->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();
            return $this->redirectToRoute("app_category");
        }

        return $this->render('category/new.html.twig', [
            'formCategory' => $formCategory
        ]);
    }

    #[Route('/category/edit/{id}', name: 'app_category_edit', methods: ['GET', 'POST'])]
    public function edit(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        $formCategory = $this->createForm(CategoryType::class, $category);
        $formCategory->handleRequest($request);

        if ($formCategory->isSubmitted() && $formCategory->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();
            return $this->redirectToRoute("app_category");
        }

        return $this->render('category/edit.html.twig', [
            'formCategory' => $formCategory,
        ]);
    }

    #[Route('/category/delete/{id}', name: 'app_category_delete', methods: ['GET'])]
    public function delete(Category $category, EntityManagerInterface $entityManager): Response
    {

        $entityManager->remove($category);
        $entityManager->flush();
        
        return $this->redirectToRoute("app_category");
    }
}
