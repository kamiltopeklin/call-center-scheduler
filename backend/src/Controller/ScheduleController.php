<?php

namespace App\Controller;

use App\Service\SchedulingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/schedules', name: 'api_schedules_')]
class ScheduleController extends AbstractController
{
    public function __construct(
        private SchedulingService $schedulingService
    ) {
    }

    #[Route('/generate', name: 'generate', methods: ['POST'])]
    public function generate(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $weekStart = new \DateTime($data['week_start'] ?? 'now');
        
        $result = $this->schedulingService->generateSchedule($weekStart);
        
        return new JsonResponse($result, Response::HTTP_OK);
    }

    #[Route('/coverage', name: 'coverage', methods: ['GET'])]
    public function coverage(Request $request): JsonResponse
    {
        $weekStart = new \DateTime($request->query->get('week_start', 'now'));
        
        $analysis = $this->schedulingService->getCoverageAnalysis($weekStart);
        
        return new JsonResponse($analysis, Response::HTTP_OK);
    }
}


