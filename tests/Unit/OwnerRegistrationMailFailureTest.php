<?php

namespace Tests\Unit;

use App\Http\Controllers\Owner\AuthController;
use App\Http\Requests\Owner\RegistrationRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class OwnerRegistrationMailFailureTest extends TestCase
{
    public function test_registration_succeeds_when_mail_server_is_down(): void
    {
        // shortcut: alias mocks replace User for the whole PHPUnit process, use a test database once other tests need the real model.
        $user = Mockery::mock('alias:App\Models\User');
        $user->id = 1;
        $user->email = 'owner@example.com';
        $user->shouldReceive('create')->once()->andReturn($user);
        $user->shouldReceive('assignRole')->once();
        Mockery::mock('alias:App\Models\UserInformation')->shouldReceive('create')->once();
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Connection timed out'));
        Log::shouldReceive('error')->once();

        $response = (new AuthController)->registerStore(new RegistrationRequest(['password' => 'secret']));

        $this->assertSame(200, $response->getData()->status);
    }
}
