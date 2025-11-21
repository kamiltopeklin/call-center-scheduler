<?php

namespace App\Controller;

use App\Entity\Queue;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/queues', name: 'api_queues_')]
class QueueController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $queues = $this->em->getRepository(Queue::class)->findBy(['active' => true]);
        
        $data = array_map(function(Queue $queue) {
            return [
                'id' => $queue->getId(),
                'name' => $queue->getName(),
                'code' => $queue->getCode(),
                'description' => $queue->getDescription(),
                'active' => $queue->isActive(),
            ];
        }, $queues);
        
        return new JsonResponse($data, Response::HTTP_OK);
    }
}


