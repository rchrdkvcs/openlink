<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SidebarStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sidebar_is_open_until_the_visitor_collapses_it(): void
    {
        $this->get(route('register'))->assertInertia(fn (AssertableInertia $page) => $page->where('sidebarOpen', true));

        $this->withUnencryptedCookie('sidebar_state', 'false')
            ->get(route('register'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('sidebarOpen', false));
    }
}
