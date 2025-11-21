<?php

namespace App\Service;

use App\Entity\Agent;
use App\Entity\Availability;
use App\Entity\CallForecast;
use App\Entity\Queue;
use App\Entity\Schedule;
use Doctrine\ORM\EntityManagerInterface;

class SchedulingService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    /**
     * Generate optimal schedule for a given week
     */
    public function generateSchedule(\DateTimeInterface $weekStart): array
    {
        // Normalize to Monday
        $weekStart = clone $weekStart;
        $weekStart->modify('monday this week');
        
        // Clear existing schedule for this week
        $this->clearSchedule($weekStart);
        
        // Get all active queues
        $queues = $this->em->getRepository(Queue::class)->findBy(['active' => true]);
        
        // Get all active agents
        $agents = $this->em->getRepository(Agent::class)->findBy(['active' => true]);
        
        $schedule = [];
        $coverage = [];
        
        // Process each day of the week (Monday = 1 to Sunday = 0)
        for ($dayOfWeek = 1; $dayOfWeek <= 7; $dayOfWeek++) {
            $dayOfWeekNormalized = $dayOfWeek === 7 ? 0 : $dayOfWeek; // Sunday = 0
            
            // Process each hour
            for ($hour = 0; $hour < 24; $hour++) {
                // Track agents assigned in this time slot to prevent double-booking
                $assignedAgentsInSlot = [];
                
                // Process each queue
                foreach ($queues as $queue) {
                    $forecast = $this->em->getRepository(CallForecast::class)->findOneBy([
                        'queue' => $queue,
                        'weekStart' => $weekStart,
                        'dayOfWeek' => $dayOfWeekNormalized,
                        'hour' => $hour
                    ]);
                    
                    if (!$forecast || $forecast->getForecastedCalls() <= 0) {
                        continue;
                    }
                    
                    $requiredCapacity = $forecast->getRequiredCapacity();
                    $assignedCapacity = 0;
                    
                    // Find available agents who can handle this queue and aren't already assigned
                    $availableAgents = $this->getAvailableAgents(
                        $agents, 
                        $weekStart, 
                        $dayOfWeekNormalized, 
                        $hour, 
                        $queue,
                        $assignedAgentsInSlot
                    );
                    
                    // Sort by efficiency (descending)
                    usort($availableAgents, function($a, $b) use ($queue) {
                        $effA = $a['agent']->getEfficiencyForQueue($queue) ?? 0;
                        $effB = $b['agent']->getEfficiencyForQueue($queue) ?? 0;
                        return $effB <=> $effA;
                    });
                    
                    // Assign agents until we meet the required capacity
                    $assignedAgents = [];
                    foreach ($availableAgents as $agentData) {
                        if ($assignedCapacity >= $requiredCapacity * 1.1) {
                            break; // Stop if we exceed 110% (overstaffing threshold)
                        }
                        
                        $agent = $agentData['agent'];
                        $efficiency = $agent->getEfficiencyForQueue($queue);
                        
                        // Create schedule entry
                        $scheduleEntry = new Schedule();
                        $scheduleEntry->setAgent($agent);
                        $scheduleEntry->setQueue($queue);
                        $scheduleEntry->setWeekStart($weekStart);
                        $scheduleEntry->setDayOfWeek($dayOfWeekNormalized);
                        $scheduleEntry->setHour($hour);
                        $scheduleEntry->setUpdatedAt(new \DateTime());
                        
                        $this->em->persist($scheduleEntry);
                        
                        // Track this agent as assigned in this time slot
                        $assignedAgentsInSlot[] = $agent->getId();
                        
                        $assignedAgents[] = [
                            'agent_id' => $agent->getId(),
                            'agent_name' => $agent->getName(),
                            'efficiency' => $efficiency
                        ];
                        
                        $assignedCapacity += $efficiency;
                    }
                    
                    $coveragePercentage = $requiredCapacity > 0 
                        ? ($assignedCapacity / $requiredCapacity) * 100 
                        : 0;
                    
                    $coverage[] = [
                        'queue_id' => $queue->getId(),
                        'queue_name' => $queue->getName(),
                        'day_of_week' => $dayOfWeekNormalized,
                        'hour' => $hour,
                        'required_capacity' => round($requiredCapacity, 2),
                        'assigned_capacity' => round($assignedCapacity, 2),
                        'coverage_percentage' => round($coveragePercentage, 2),
                        'status' => $this->getCoverageStatus($coveragePercentage),
                        'assigned_agents' => $assignedAgents
                    ];
                }
            }
        }
        
        $this->em->flush();
        
        return [
            'week_start' => $weekStart->format('Y-m-d'),
            'coverage' => $coverage,
            'summary' => $this->generateSummary($coverage)
        ];
    }

    /**
     * Get agents available for a specific time slot who can handle the queue
     */
    private function getAvailableAgents(
        array $agents, 
        \DateTimeInterface $weekStart, 
        int $dayOfWeek, 
        int $hour, 
        Queue $queue,
        array $alreadyAssignedInSlot = []
    ): array {
        $availableAgents = [];
        
        foreach ($agents as $agent) {
            // Skip if agent is already assigned in this time slot
            if (in_array($agent->getId(), $alreadyAssignedInSlot)) {
                continue;
            }
            
            // Check if agent can handle this queue
            if (!$agent->canHandleQueue($queue)) {
                continue;
            }
            
            // Check availability
            $availability = $this->em->getRepository(Availability::class)->findOneBy([
                'agent' => $agent,
                'weekStart' => $weekStart,
                'dayOfWeek' => $dayOfWeek,
                'hour' => $hour
            ]);
            
            if ($availability && $availability->isAvailable()) {
                $availableAgents[] = [
                    'agent' => $agent,
                    'efficiency' => $agent->getEfficiencyForQueue($queue)
                ];
            }
        }
        
        return $availableAgents;
    }

    /**
     * Get coverage status based on percentage
     */
    private function getCoverageStatus(float $percentage): string
    {
        if ($percentage < 90) {
            return 'critical'; // Understaffed
        } elseif ($percentage > 110) {
            return 'overstaffed'; // Overstaffed
        } else {
            return 'optimal'; // Good coverage
        }
    }

    /**
     * Generate summary statistics
     */
    private function generateSummary(array $coverage): array
    {
        $total = count($coverage);
        $optimal = 0;
        $critical = 0;
        $overstaffed = 0;
        
        foreach ($coverage as $entry) {
            switch ($entry['status']) {
                case 'optimal':
                    $optimal++;
                    break;
                case 'critical':
                    $critical++;
                    break;
                case 'overstaffed':
                    $overstaffed++;
                    break;
            }
        }
        
        return [
            'total_slots' => $total,
            'optimal' => $optimal,
            'critical' => $critical,
            'overstaffed' => $overstaffed,
            'optimal_percentage' => $total > 0 ? round(($optimal / $total) * 100, 2) : 0
        ];
    }

    /**
     * Clear existing schedule for a week
     */
    private function clearSchedule(\DateTimeInterface $weekStart): void
    {
        $schedules = $this->em->getRepository(Schedule::class)->createQueryBuilder('s')
            ->where('s.weekStart = :weekStart')
            ->setParameter('weekStart', $weekStart)
            ->getQuery()
            ->getResult();
        
        foreach ($schedules as $schedule) {
            $this->em->remove($schedule);
        }
        
        $this->em->flush();
    }

    /**
     * Get coverage analysis for a week
     */
    public function getCoverageAnalysis(\DateTimeInterface $weekStart): array
    {
        $weekStart = clone $weekStart;
        $weekStart->modify('monday this week');
        
        $queues = $this->em->getRepository(Queue::class)->findBy(['active' => true]);
        $analysis = [];
        
        foreach ($queues as $queue) {
            $queueAnalysis = [
                'queue_id' => $queue->getId(),
                'queue_name' => $queue->getName(),
                'hours' => []
            ];
            
            for ($dayOfWeek = 0; $dayOfWeek < 7; $dayOfWeek++) {
                for ($hour = 0; $hour < 24; $hour++) {
                    $forecast = $this->em->getRepository(CallForecast::class)->findOneBy([
                        'queue' => $queue,
                        'weekStart' => $weekStart,
                        'dayOfWeek' => $dayOfWeek,
                        'hour' => $hour
                    ]);
                    
                    $schedules = $this->em->getRepository(Schedule::class)->findBy([
                        'queue' => $queue,
                        'weekStart' => $weekStart,
                        'dayOfWeek' => $dayOfWeek,
                        'hour' => $hour
                    ]);
                    
                    $requiredCapacity = $forecast ? $forecast->getRequiredCapacity() : 0;
                    $assignedCapacity = 0;
                    
                    foreach ($schedules as $schedule) {
                        $efficiency = $schedule->getAgent()->getEfficiencyForQueue($queue) ?? 0;
                        $assignedCapacity += $efficiency;
                    }
                    
                    $coveragePercentage = $requiredCapacity > 0 
                        ? ($assignedCapacity / $requiredCapacity) * 100 
                        : 0;
                    
                    $queueAnalysis['hours'][] = [
                        'day_of_week' => $dayOfWeek,
                        'hour' => $hour,
                        'required_capacity' => round($requiredCapacity, 2),
                        'assigned_capacity' => round($assignedCapacity, 2),
                        'coverage_percentage' => round($coveragePercentage, 2),
                        'status' => $this->getCoverageStatus($coveragePercentage),
                        'assigned_agents_count' => count($schedules)
                    ];
                }
            }
            
            $analysis[] = $queueAnalysis;
        }
        
        return $analysis;
    }
}


