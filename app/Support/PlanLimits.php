<?php

namespace App\Support;

use App\Models\User;

class PlanLimits
{
    /** @param  array<string, int|null>  $limits */
    public function __construct(private array $limits) {}

    public static function for(User $user): self
    {
        $plans = config('plans.plans');
        $plan = $plans[$user->plan] ?? $plans[config('plans.default')] ?? [];

        return new self($plan);
    }

    /** null means unlimited. */
    public function get(string $key): ?int
    {
        return $this->limits[$key] ?? null;
    }

    public function allows(string $key, int $current): bool
    {
        $limit = $this->get($key);

        return $limit === null || $current < $limit;
    }
}
