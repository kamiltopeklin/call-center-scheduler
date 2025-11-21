<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'queues')]
class Queue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    #[Groups(['queue'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Groups(['queue'])]
    private string $name;

    #[ORM\Column(type: 'string', length: 50)]
    #[Groups(['queue'])]
    private string $code;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['queue'])]
    private ?string $description = null;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    #[Groups(['queue'])]
    private bool $active = true;

    #[ORM\OneToMany(mappedBy: 'queue', targetEntity: AgentQueue::class, cascade: ['persist', 'remove'])]
    private Collection $agentQueues;

    #[ORM\OneToMany(mappedBy: 'queue', targetEntity: CallForecast::class, cascade: ['persist', 'remove'])]
    private Collection $callForecasts;

    #[ORM\OneToMany(mappedBy: 'queue', targetEntity: Schedule::class, cascade: ['persist', 'remove'])]
    private Collection $schedules;

    public function __construct()
    {
        $this->agentQueues = new ArrayCollection();
        $this->callForecasts = new ArrayCollection();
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

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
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

    /**
     * @return Collection<int, CallForecast>
     */
    public function getCallForecasts(): Collection
    {
        return $this->callForecasts;
    }

    /**
     * @return Collection<int, Schedule>
     */
    public function getSchedules(): Collection
    {
        return $this->schedules;
    }
}

