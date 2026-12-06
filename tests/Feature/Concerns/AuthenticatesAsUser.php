<?php

namespace Tests\Feature\Concerns;

use App\Models\User;

trait AuthenticatesAsUser
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }
}
