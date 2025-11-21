<?php

namespace App\DataFixtures;

use App\Entity\Agent;
use App\Entity\AgentQueue;
use App\Entity\Availability;
use App\Entity\CallForecast;
use App\Entity\Queue;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Create Queues
        $queues = [
            ['name' => 'Sales', 'code' => 'SALES', 'description' => 'Sales inquiries and orders'],
            ['name' => 'Technical Support', 'code' => 'TECH', 'description' => 'Technical support and troubleshooting'],
            ['name' => 'Complaints', 'code' => 'COMPLAINTS', 'description' => 'Customer complaints'],
            ['name' => 'Billing', 'code' => 'BILLING', 'description' => 'Billing and payment inquiries'],
            ['name' => 'General', 'code' => 'GENERAL', 'description' => 'General inquiries'],
        ];

        $queueEntities = [];
        foreach ($queues as $queueData) {
            $queue = new Queue();
            $queue->setName($queueData['name']);
            $queue->setCode($queueData['code']);
            $queue->setDescription($queueData['description']);
            $queue->setActive(true);
            $manager->persist($queue);
            $queueEntities[] = $queue;
        }

        // Create Agents
        $agentNames = [
            'John Smith', 'Sarah Johnson', 'Michael Brown', 'Emily Davis', 'David Wilson',
            'Jessica Martinez', 'Christopher Anderson', 'Amanda Taylor', 'Matthew Thomas', 'Lauren Jackson',
            'Daniel White', 'Ashley Harris', 'James Martin', 'Nicole Thompson', 'Robert Garcia',
            'Michelle Martinez', 'William Rodriguez', 'Stephanie Lewis', 'Joseph Lee', 'Kimberly Walker'
        ];

        $agentEntities = [];
        foreach ($agentNames as $name) {
            $agent = new Agent();
            $agent->setName($name);
            $agent->setEmail(strtolower(str_replace(' ', '.', $name)) . '@callcenter.com');
            $agent->setActive(true);
            $manager->persist($agent);
            $agentEntities[] = $agent;
        }

        // Assign skills to agents (each agent can handle 1-4 queues with varying efficiency)
        foreach ($agentEntities as $index => $agent) {
            $numQueues = rand(1, 4);
            $selectedQueues = array_rand($queueEntities, $numQueues);
            if (!is_array($selectedQueues)) {
                $selectedQueues = [$selectedQueues];
            }

            foreach ($selectedQueues as $queueIndex) {
                $queue = $queueEntities[$queueIndex];
                $agentQueue = new AgentQueue();
                $agentQueue->setAgent($agent);
                $agentQueue->setQueue($queue);
                // Efficiency between 60-100%
                $agentQueue->setEfficiency(rand(60, 100));
                $manager->persist($agentQueue);
            }
        }

        // Create availability for next week (Monday to Sunday)
        $nextMonday = new \DateTime('next monday');
        $nextMonday->setTime(0, 0);

        foreach ($agentEntities as $agent) {
            // Each agent is available for 30-40 hours per week
            $hoursPerWeek = rand(30, 40);
            $slotsCreated = 0;

            for ($day = 1; $day <= 7; $day++) {
                $dayOfWeek = $day === 7 ? 0 : $day; // Sunday = 0
                
                // Business hours: 8 AM to 8 PM (8-20)
                $startHour = 8;
                $endHour = 20;
                
                for ($hour = $startHour; $hour < $endHour && $slotsCreated < $hoursPerWeek; $hour++) {
                    // 70% chance of being available in each slot
                    if (rand(1, 100) <= 70) {
                        $availability = new Availability();
                        $availability->setAgent($agent);
                        $availability->setWeekStart($nextMonday);
                        $availability->setDayOfWeek($dayOfWeek);
                        $availability->setHour($hour);
                        $availability->setAvailable(true);
                        $manager->persist($availability);
                        $slotsCreated++;
                    }
                }
            }
        }

        // Create call forecasts for next week
        // Generate realistic patterns: higher during business hours, lower on weekends
        foreach ($queueEntities as $queue) {
            for ($day = 0; $day < 7; $day++) {
                $isWeekend = $day === 0 || $day === 6; // Sunday or Saturday
                
                for ($hour = 0; $hour < 24; $hour++) {
                    $forecast = new CallForecast();
                    $forecast->setQueue($queue);
                    $forecast->setWeekStart($nextMonday);
                    $forecast->setDayOfWeek($day);
                    $forecast->setHour($hour);
                    
                    // Base forecast on hour and day
                    $baseCalls = 0;
                    if ($hour >= 9 && $hour <= 17) {
                        // Business hours: 20-50 calls per hour
                        $baseCalls = rand(20, 50);
                    } elseif ($hour >= 8 && $hour <= 20) {
                        // Extended hours: 10-30 calls per hour
                        $baseCalls = rand(10, 30);
                    } else {
                        // Off hours: 0-10 calls per hour
                        $baseCalls = rand(0, 10);
                    }
                    
                    // Reduce by 50% on weekends
                    if ($isWeekend) {
                        $baseCalls = (int)($baseCalls * 0.5);
                    }
                    
                    // Adjust by queue type
                    $queueMultiplier = match($queue->getCode()) {
                        'SALES' => 1.2,
                        'TECH' => 1.0,
                        'COMPLAINTS' => 0.8,
                        'BILLING' => 0.9,
                        'GENERAL' => 1.1,
                        default => 1.0
                    };
                    
                    $forecast->setForecastedCalls((int)($baseCalls * $queueMultiplier));
                    $forecast->setAverageHandleTime(rand(5, 15)); // 5-15 minutes average
                    $manager->persist($forecast);
                }
            }
        }

        $manager->flush();
    }
}


