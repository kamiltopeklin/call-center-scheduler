<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'agent_queues')]
#[ORM\UniqueConstraint(name: 'agent_queue_unique', columns: ['agent_id', 'queue_id'])]
class AgentQueue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Agent::class, inversedBy: 'agentQueues')]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $agent;

    #[ORM\ManyToOne(targetEntity: Queue::class, inversedBy: 'agentQueues')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['agent_queues'])]
    private Queue $queue;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    #[Groups(['agent_queues'])]
    private float $efficiency;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }

    public function setAgent(Agent $agent): self
    {
        $this->agent = $agent;
        return $this;
    }

    public function getQueue(): Queue
    {
        return $this->queue;
    }

    public function setQueue(Queue $queue): self
    {
        $this->queue = $queue;
        return $this;
    }

    public function getEfficiency(): float
    {
        return $this->efficiency;
    }

    public function setEfficiency(float $efficiency): self
    {
        $this->efficiency = $efficiency;
        return $this;
    }
}

