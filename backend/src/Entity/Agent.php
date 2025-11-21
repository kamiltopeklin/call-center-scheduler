<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'agents')]
class Agent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    #[Groups(['agent'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Groups(['agent'])]
    private string $name;

    #[ORM\Column(type: 'string', length: 255)]
    #[Groups(['agent'])]
    private string $email;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    #[Groups(['agent'])]
    private bool $active = true;

    #[ORM\OneToMany(mappedBy: 'agent', targetEntity: AgentQueue::class, cascade: ['persist', 'remove'])]
    #[Groups(['agent_queues'])]
    private Collection $agentQueues;

    #[ORM\OneToMany(mappedBy: 'agent', targetEntity: Availability::class, cascade: ['persist', 'remove'])]
    private Collection $availabilities;

    #[ORM\OneToMany(mappedBy: 'agent', targetEntity: Schedule::class, cascade: ['persist', 'remove'])]
    private Collection $schedules;

    public function __construct()
    {
        $this->agentQueues = new ArrayCollection();
        $this->availabilities = new ArrayCollection();
        $this->schedules = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }

    /**
     * @return Collection<int, AgentQueue>
     */
    public function getAgentQueues(): Collection
    {
        return $this->agentQueues;
    }

    public function addAgentQueue(AgentQueue $agentQueue): self
    {
        if (!$this->agentQueues->contains($agentQueue)) {
            $this->agentQueues->add($agentQueue);
            $agentQueue->setAgent($this);
        }
        return $this;
    }

    /**
     * @return Collection<int, Availability>
     */
    public function getAvailabilities(): Collection
    {
        return $this->availabilities;
    }

    public function addAvailability(Availability $availability): self
    {
        if (!$this->availabilities->contains($availability)) {
            $this->availabilities->add($availability);
            $availability->setAgent($this);
        }
        return $this;
    }

    /**
     * @return Collection<int, Schedule>
     */
    public function getSchedules(): Collection
    {
        return $this->schedules;
    }

    public function getEfficiencyForQueue(Queue $queue): ?float
    {
        foreach ($this->agentQueues as $agentQueue) {
            if ($agentQueue->getQueue() === $queue) {
                return $agentQueue->getEfficiency();
            }
        }
        return null;
    }

    public function canHandleQueue(Queue $queue): bool
    {
        return $this->getEfficiencyForQueue($queue) !== null;
    }
}

