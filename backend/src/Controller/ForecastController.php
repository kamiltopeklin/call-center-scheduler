<?php

namespace App\Controller;

use App\Entity\CallForecast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/forecasts', name: 'api_forecasts_')]
class ForecastController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $queueId = $request->query->get('queue_id');
        $weekStart = $request->query->get('week_start');
        
        $criteria = [];
        if ($queueId) {
            $criteria['queue'] = $this->em->getRepository(\App\Entity\Queue::class)->find($queueId);
        }
        if ($weekStart) {
            $criteria['weekStart'] = new \DateTime($weekStart);
        }
        
        $forecasts = $this->em->getRepository(CallForecast::class)->findBy($criteria);
        
        $data = array_map(function(CallForecast $forecast) {
            return [
                'id' => $forecast->getId(),
                'queue' => [
                    'id' => $forecast->getQueue()->getId(),
                    'name' => $forecast->getQueue()->getName(),
                ],
                'weekStart' => $forecast->getWeekStart()->format('Y-m-d'),
                'dayOfWeek' => $forecast->getDayOfWeek(),
                'hour' => $forecast->getHour(),
                'forecastedCalls' => $forecast->getForecastedCalls(),
                'averageHandleTime' => $forecast->getAverageHandleTime(),
            ];
        }, $forecasts);
        
        return new JsonResponse($data, Response::HTTP_OK);
    }
}


