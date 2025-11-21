<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'availability')]
#[ORM\UniqueConstraint(name: 'agent_week_day_hour_unique', columns: ['agent_id', 'week_start', 'day_of_week', 'hour'])]
class Availability
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    #[Groups(['availability'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Agent::class, inversedBy: 'availabilities')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['availability'])]
    private Agent $agent;

    #[ORM\Column(type: 'date')]
    #[Groups(['availability'])]
    private \DateTimeInterface $weekStart;

    #[ORM\Column(type: 'integer')]
    #[Groups(['availability'])]
    private int $dayOfWeek; // 0 = Sunday, 1 = Monday, ..., 6 = Saturday

    #[ORM\Column(type: 'integer')]
    #[Groups(['availability'])]
    private int $hour; // 0-23

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    #[Groups(['availability'])]
    private bool $available = true;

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

    public function getWeekStart(): \DateTimeInterface
    {
        return $this->weekStart;
    }

    public function setWeekStart(\DateTimeInterface $weekStart): self
    {
        $this->weekStart = $weekStart;
        return $this;
    }

    public function getDayOfWeek(): int
    {
        return $this->dayOfWeek;
    }

    public function setDayOfWeek(int $dayOfWeek): self
    {
        $this->dayOfWeek = $dayOfWeek;
        return $this;
    }

    public function getHour(): int
    {
        return $this->hour;
    }

    public function setHour(int $hour): self
    {
        $this->hour = $hour;
        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function setAvailable(bool $available): self
    {
        $this->available = $available;
        return $this;
    }
}

