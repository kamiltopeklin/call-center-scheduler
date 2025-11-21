<?php

namespace App\Controller;

use App\Entity\Agent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/agents', name: 'api_agents_')]
class AgentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $agents = $this->em->getRepository(Agent::class)->findBy(['active' => true]);
        
        $data = array_map(function(Agent $agent) {
            return [
                'id' => $agent->getId(),
                'name' => $agent->getName(),
                'email' => $agent->getEmail(),
                'active' => $agent->isActive(),
            ];
        }, $agents);
        
        return new JsonResponse($data, Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $agent = new Agent();
        $agent->setName($data['name'] ?? '');
        $agent->setEmail($data['email'] ?? '');
        $agent->setActive($data['active'] ?? true);
        
        $this->em->persist($agent);
        $this->em->flush();
        
        $data = [
            'id' => $agent->getId(),
            'name' => $agent->getName(),
            'email' => $agent->getEmail(),
            'active' => $agent->isActive(),
        ];
        
        return new JsonResponse($data, Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $agent = $this->em->getRepository(Agent::class)->find($id);
        
        if (!$agent) {
            return new JsonResponse(['error' => 'Agent not found'], Response::HTTP_NOT_FOUND);
        }
        
        $data = [
            'id' => $agent->getId(),
            'name' => $agent->getName(),
            'email' => $agent->getEmail(),
            'active' => $agent->isActive(),
        ];
        
        return new JsonResponse($data, Response::HTTP_OK);
    }
}


