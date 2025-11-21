<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'call_forecasts')]
#[ORM\UniqueConstraint(name: 'queue_week_day_hour_unique', columns: ['queue_id', 'week_start', 'day_of_week', 'hour'])]
class CallForecast
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    #[Groups(['forecast'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Queue::class, inversedBy: 'callForecasts')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['forecast'])]
    private Queue $queue;

    #[ORM\Column(type: 'date')]
    #[Groups(['forecast'])]
    private \DateTimeInterface $weekStart;

    #[ORM\Column(type: 'integer')]
    #[Groups(['forecast'])]
    private int $dayOfWeek; // 0 = Sunday, 1 = Monday, ..., 6 = Saturday

    #[ORM\Column(type: 'integer')]
    #[Groups(['forecast'])]
    private int $hour; // 0-23

    #[ORM\Column(type: 'integer')]
    #[Groups(['forecast'])]
    private int $forecastedCalls;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    #[Groups(['forecast'])]
    private ?float $averageHandleTime = null; // in minutes

    public function getId(): ?int
    {
        return $this->id;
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

    public function getForecastedCalls(): int
    {
        return $this->forecastedCalls;
    }

    public function setForecastedCalls(int $forecastedCalls): self
    {
        $this->forecastedCalls = $forecastedCalls;
        return $this;
    }

    public function getAverageHandleTime(): ?float
    {
        return $this->averageHandleTime;
    }

    public function setAverageHandleTime(?float $averageHandleTime): self
    {
        $this->averageHandleTime = $averageHandleTime;
        return $this;
    }

    public function getRequiredCapacity(): float
    {
        if ($this->averageHandleTime === null || $this->averageHandleTime === 0) {
            return $this->forecastedCalls; // Fallback: 1 call = 1 capacity unit
        }
        // Capacity = (Calls * Handle Time) / 60 minutes
        return ($this->forecastedCalls * $this->averageHandleTime) / 60.0;
    }
}

