<?php

namespace App\Controller;

use App\Entity\Agent;
use App\Entity\Availability;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/availability', name: 'api_availability_')]
class AvailabilityController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $agentId = $request->query->get('agent_id');
        $weekStart = $request->query->get('week_start');
        
        $criteria = [];
        if ($agentId) {
            $criteria['agent'] = $this->em->getRepository(Agent::class)->find($agentId);
        }
        if ($weekStart) {
            $criteria['weekStart'] = new \DateTime($weekStart);
        }
        
        $availabilities = $this->em->getRepository(Availability::class)->findBy($criteria);
        
        $data = array_map(function(Availability $avail) {
            return [
                'id' => $avail->getId(),
                'agent' => [
                    'id' => $avail->getAgent()->getId(),
                    'name' => $avail->getAgent()->getName(),
                ],
                'weekStart' => $avail->getWeekStart()->format('Y-m-d'),
                'dayOfWeek' => $avail->getDayOfWeek(),
                'hour' => $avail->getHour(),
                'available' => $avail->isAvailable(),
            ];
        }, $availabilities);
        
        return new JsonResponse($data, Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $agent = $this->em->getRepository(Agent::class)->find($data['agent_id'] ?? 0);
        if (!$agent) {
            return new JsonResponse(['error' => 'Agent not found'], Response::HTTP_BAD_REQUEST);
        }
        
        $weekStart = new \DateTime($data['week_start'] ?? 'now');
        // Normalize to Monday of the week
        $weekStart->modify('monday this week');
        
        $availabilities = [];
        
        // Handle bulk creation
        if (isset($data['slots']) && is_array($data['slots'])) {
            foreach ($data['slots'] as $slot) {
                $availability = $this->em->getRepository(Availability::class)->findOneBy([
                    'agent' => $agent,
                    'weekStart' => $weekStart,
                    'dayOfWeek' => $slot['day_of_week'],
                    'hour' => $slot['hour']
                ]);
                
                if (!$availability) {
                    $availability = new Availability();
                    $availability->setAgent($agent);
                    $availability->setWeekStart($weekStart);
                    $availability->setDayOfWeek($slot['day_of_week']);
                    $availability->setHour($slot['hour']);
                }
                
                $availability->setAvailable($slot['available'] ?? true);
                $this->em->persist($availability);
                $availabilities[] = $availability;
            }
        } else {
            // Single slot
            $availability = new Availability();
            $availability->setAgent($agent);
            $availability->setWeekStart($weekStart);
            $availability->setDayOfWeek($data['day_of_week']);
            $availability->setHour($data['hour']);
            $availability->setAvailable($data['available'] ?? true);
            $this->em->persist($availability);
            $availabilities[] = $availability;
        }
        
        $this->em->flush();
        
        $data = array_map(function(Availability $avail) {
            return [
                'id' => $avail->getId(),
                'agent' => [
                    'id' => $avail->getAgent()->getId(),
                    'name' => $avail->getAgent()->getName(),
                ],
                'weekStart' => $avail->getWeekStart()->format('Y-m-d'),
                'dayOfWeek' => $avail->getDayOfWeek(),
                'hour' => $avail->getHour(),
                'available' => $avail->isAvailable(),
            ];
        }, $availabilities);
        
        return new JsonResponse($data, Response::HTTP_CREATED);
    }
}


