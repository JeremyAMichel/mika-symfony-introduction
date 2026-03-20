<?php

namespace App\Controller;

use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/task')]
final class TaskController extends AbstractController
{
    public function __construct(private readonly CsrfTokenManagerInterface $csrfTokenManager) {}

    /**
     * Page principale : rendu serveur initial + formulaire de création embarqué.
     */
    #[Route('', name: 'app_task_index', methods: ['GET'])]
    public function index(TaskRepository $taskRepository): Response
    {
        $createForm = $this->createForm(TaskType::class, new Task(), [
            'action' => $this->generateUrl('app_task_create'),
        ]);

        return $this->render('task/index.html.twig', [
            'tasks'      => $taskRepository->findAll(),
            'createForm' => $createForm,
        ]);
    }

    /**
     * Création Ajax — reçoit du FormData, retourne la tâche créée en JSON (201)
     * ou les erreurs de validation (422).
     */
    #[Route('/new', name: 'app_task_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $task = new Task();
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($task);
            $em->flush();

            return $this->json($this->serializeTask($task), Response::HTTP_CREATED);
        }

        return $this->json(
            ['errors' => $this->collectFormErrors($form)],
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    /**
     * Lecture d'une tâche en JSON — utilisé par le JS pour pré-remplir
     * le formulaire d'édition dans la modale.
     */
    #[Route('/{id<\d+>}', name: 'app_task_show', methods: ['GET'])]
    public function show(Task $task): JsonResponse
    {
        return $this->json($this->serializeTask($task));
    }

    /**
     * Mise à jour Ajax — mêmes règles que la création.
     */
    #[Route('/{id<\d+>}', name: 'app_task_update', methods: ['POST'])]
    public function update(Request $request, Task $task, EntityManagerInterface $em): JsonResponse
    {
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->json($this->serializeTask($task));
        }

        return $this->json(
            ['errors' => $this->collectFormErrors($form)],
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    /**
     * Suppression Ajax — le token CSRF est attendu dans le header X-CSRF-Token
     * (ou dans le body JSON en fallback). Retourne 204 No Content on success.
     */
    #[Route('/{id<\d+>}', name: 'app_task_delete', methods: ['DELETE'])]
    public function delete(Request $request, Task $task, EntityManagerInterface $em): JsonResponse
    {
        $token = $request->headers->get('X-CSRF-Token')
            ?? $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('delete_task_' . $task->getId(), $token)) {
            return $this->json(['error' => 'Token CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        $em->remove($task);
        $em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    // -------------------------------------------------------------------------
    // Helpers privés
    // -------------------------------------------------------------------------

    /**
     * Sérialise une tâche en tableau pour les réponses JSON.
     * On inclut le token CSRF de suppression afin que le JS puisse
     * muter les lignes du tableau sans rechargement de page.
     */
    private function serializeTask(Task $task): array
    {
        return [
            'id'              => $task->getId(),
            'title'           => $task->getTitle(),
            'description'     => $task->getDescription(),
            'isDone'          => $task->isDone(),
            'createdAt'       => $task->getCreatedAt()->format('d/m/Y H:i'),
            'csrfDeleteToken' => $this->csrfTokenManager
                ->getToken('delete_task_' . $task->getId())
                ->getValue(),
        ];
    }

    /** Collecte toutes les erreurs de formulaire en tableau associatif. */
    private function collectFormErrors(FormInterface $form): array
    {
        $errors = [];
        foreach ($form->getErrors(deep: true) as $error) {
            $field = $error->getOrigin()?->getName() ?? 'global';
            $errors[$field][] = $error->getMessage();
        }

        return $errors;
    }
}
