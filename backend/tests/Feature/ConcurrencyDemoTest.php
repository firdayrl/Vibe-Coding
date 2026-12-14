<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ConcurrencyDemoService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConcurrencyDemoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function ($table): void {
            $table->id();
            $table->string('nim', 20)->nullable()->unique();
            $table->string('username', 50)->nullable()->unique();
            $table->string('name', 100);
            $table->string('password');
            $table->string('role', 20);
            $table->timestamps();
        });

        Schema::create('events', function ($table): void {
            $table->id();
            $table->string('name', 150);
            $table->text('description');
            $table->string('organizer', 150);
            $table->string('location', 200);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('quota');
            $table->unsignedInteger('remaining_quota');
            $table->string('status', 20);
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('registrations', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('user_id');
            $table->dateTime('registered_at');
            $table->timestamps();
            $table->unique(['event_id', 'user_id'], 'uq_registrations_event_user');
        });

        Schema::create('tickets', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('registration_id')->unique();
            $table->char('qr_token', 64)->unique();
            $table->string('status', 30);
            $table->dateTime('checked_in_at')->nullable();
            $table->unsignedBigInteger('checked_in_by')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function ($table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_only_an_authenticated_admin_can_start_the_simulation(): void
    {
        $this->postJson('/api/v1/admin/concurrency-demo')->assertUnauthorized();

        $student = $this->createUser('mahasiswa', 'NIM-DEMO-NOT-ADMIN');
        $this->actingAs($student, 'sanctum')
            ->postJson('/api/v1/admin/concurrency-demo')
            ->assertForbidden();

        $this->assertSame(1, User::count());
        $this->assertSame(0, \App\Models\Event::count());
    }

    public function test_admin_simulation_uses_pool_responses_and_cleans_only_its_fixtures(): void
    {
        $admin = $this->createUser('admin', 'admin-demo-test');
        $existingEvent = new \App\Models\Event();
        $existingEvent->name = 'Existing Event Must Remain';
        $existingEvent->description = 'Existing data';
        $existingEvent->organizer = 'Existing organizer';
        $existingEvent->location = 'Existing location';
        $existingEvent->starts_at = now()->addDay();
        $existingEvent->ends_at = now()->addDays(2);
        $existingEvent->quota = 20;
        $existingEvent->remaining_quota = 19;
        $existingEvent->status = 'aktif';
        $existingEvent->save();

        $responses = [];
        for ($run = 0; $run < 2; $run++) {
            for ($index = 0; $index < 8; $index++) {
                $responses[] = new Response(200, ['Content-Type' => 'application/json'], json_encode([
                    'success' => true,
                    'data' => [],
                ], JSON_THROW_ON_ERROR));
            }
            for ($index = 0; $index < 5; $index++) {
                $responses[] = new Response(201, ['Content-Type' => 'application/json'], json_encode([
                    'success' => true,
                    'data' => ['ticket' => ['qr_token' => bin2hex(random_bytes(32))]],
                ], JSON_THROW_ON_ERROR));
            }
            for ($index = 0; $index < 95; $index++) {
                $responses[] = new Response(409, ['Content-Type' => 'application/json'], json_encode([
                    'success' => false,
                    'error_code' => 'QUOTA_EXHAUSTED',
                ], JSON_THROW_ON_ERROR));
            }
        }

        $client = new Client([
            'handler' => HandlerStack::create(new MockHandler($responses)),
            'http_errors' => false,
        ]);
        $service = new class($client) extends ConcurrencyDemoService
        {
            public function __construct(private readonly Client $client)
            {
            }

            protected function makeClient(): Client
            {
                return $this->client;
            }
        };
        $this->app->instance(ConcurrencyDemoService::class, $service);

        $result = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/concurrency-demo')
            ->assertOk()
            ->json('data');
        $secondResult = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/concurrency-demo')
            ->assertOk()
            ->json('data');

        $this->assertSame(100, $result['total_requests']);
        $this->assertSame(100, $result['requested_requests']);
        $this->assertSame(5, $result['successful'], json_encode($result, JSON_PRETTY_PRINT));
        $this->assertSame(95, $result['rejected']);
        $this->assertSame(100, count($result['responses']));
        $this->assertSame([8010, 8011, 8012, 8013, 8014, 8015, 8016, 8017], $result['worker_ports']);
        $this->assertSame([13, 13, 13, 13, 12, 12, 12, 12], array_values($result['requests_per_worker']));
        $this->assertSame(8010, $result['responses'][0]['worker_port']);
        $this->assertSame(8011, $result['responses'][1]['worker_port']);
        $this->assertTrue($result['cleanup']['success']);
        $this->assertSame(100, $result['cleanup']['temporary_users_removed']);
        $this->assertSame(100, $result['cleanup']['temporary_tokens_removed']);
        $this->assertSame(0, $result['cleanup']['temporary_registrations_removed']);
        $this->assertSame(0, $result['cleanup']['temporary_tickets_removed']);
        $this->assertSame(
            ['event_count' => 0, 'user_count' => 0, 'token_count' => 0, 'registration_count' => 0, 'ticket_count' => 0, 'other_event_registration_count' => 0],
            $result['cleanup']['remaining']
        );
        $this->assertNotSame($result['run_id'], $secondResult['run_id']);
        $this->assertSame(5, $secondResult['successful']);
        $this->assertSame(95, $secondResult['rejected']);
        $this->assertTrue($secondResult['cleanup']['success']);
        $this->assertSame(0, $secondResult['cleanup']['remaining']['event_count']);
        $this->assertFalse($result['passed'], 'A mocked HTTP run must not be reported as a successful database concurrency test.');

        $this->assertSame(1, User::count());
        $this->assertSame(1, \App\Models\Event::count());
        $this->assertSame('Existing Event Must Remain', \App\Models\Event::first()->name);
        $this->assertSame(0, \App\Models\Registration::count());
        $this->assertSame(0, \App\Models\Ticket::count());
        $this->assertSame(0, \Laravel\Sanctum\PersonalAccessToken::count());
    }

    public function test_second_direct_api_request_is_rejected_while_a_run_holds_the_lock(): void
    {
        $admin = $this->createUser('admin', 'admin-demo-lock');
        $lock = Cache::lock('campusevent:concurrency-demo', 300);
        $this->assertTrue($lock->get());

        try {
            $this->actingAs($admin, 'sanctum')
                ->postJson('/api/v1/admin/concurrency-demo')
                ->assertStatus(409)
                ->assertJsonPath('error_code', 'CONCURRENCY_DEMO_ALREADY_RUNNING');
        } finally {
            $lock->release();
        }

        $this->assertSame(1, User::count());
        $this->assertSame(0, \App\Models\Event::count());
        $this->assertSame(0, \App\Models\Registration::count());
        $this->assertSame(0, \App\Models\Ticket::count());
    }

    public function test_cleanup_failure_reports_run_id_and_does_not_delete_other_registrations(): void
    {
        $admin = $this->createUser('admin', 'admin-demo-cleanup-guard');
        $foreignRegistrationInserted = false;
        $handler = function ($request) use ($admin, &$foreignRegistrationInserted) {
            if ($request->getMethod() === 'GET') {
                return Create::promiseFor(new Response(200));
            }

            if (! $foreignRegistrationInserted) {
                preg_match('~/api/v1/events/(\d+)/registrations$~', $request->getUri()->getPath(), $matches);
                DB::table('registrations')->insert([
                    'event_id' => (int) $matches[1],
                    'user_id' => $admin->id,
                    'registered_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $foreignRegistrationInserted = true;
            }

            return Create::promiseFor(new Response(409, ['Content-Type' => 'application/json'], json_encode([
                'success' => false,
                'error_code' => 'QUOTA_EXHAUSTED',
            ], JSON_THROW_ON_ERROR)));
        };
        $client = new Client([
            'handler' => HandlerStack::create($handler),
            'http_errors' => false,
        ]);
        $service = new class($client) extends ConcurrencyDemoService
        {
            public function __construct(private readonly Client $client)
            {
            }

            protected function makeClient(): Client
            {
                return $this->client;
            }
        };
        $this->app->instance(ConcurrencyDemoService::class, $service);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/concurrency-demo')
            ->assertStatus(500)
            ->assertJsonPath('error_code', 'DEMO_CLEANUP_FAILED');
        $runId = $response->json('errors.run_id');

        $this->assertNotEmpty($runId);
        $this->assertStringContainsString($runId, $response->json('message'));
        $this->assertSame(1, $response->json('errors.remaining.other_event_registration_count'));
        $this->assertSame(1, $response->json('errors.remaining.event_count'));
        $this->assertSame(100, $response->json('errors.remaining.user_count'));
        $this->assertSame(100, $response->json('errors.remaining.token_count'));
        $this->assertSame(101, User::count());
        $this->assertSame(1, \App\Models\Event::count());
        $this->assertSame(1, \App\Models\Registration::count());
        $this->assertSame(0, \App\Models\Ticket::count());
        $this->assertSame(100, \Laravel\Sanctum\PersonalAccessToken::count());
    }

    public function test_unavailable_worker_returns_503_before_fixture_creation(): void
    {
        $admin = $this->createUser('admin', 'admin-demo-no-workers');
        $responses = array_fill(0, 7, new Response(200));
        $responses[] = new Response(503);
        $client = new Client([
            'handler' => HandlerStack::create(new MockHandler($responses)),
            'http_errors' => false,
        ]);
        $service = new class($client) extends ConcurrencyDemoService
        {
            public function __construct(private readonly Client $client)
            {
            }

            protected function makeClient(): Client
            {
                return $this->client;
            }
        };
        $this->app->instance(ConcurrencyDemoService::class, $service);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/concurrency-demo')
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'CONCURRENCY_WORKERS_UNAVAILABLE');
        $this->assertStringContainsString('8017', $response->json('message'));

        $this->assertSame(1, User::count());
        $this->assertSame(0, \App\Models\Event::count());
        $this->assertSame(0, \App\Models\Registration::count());
        $this->assertSame(0, \App\Models\Ticket::count());
        $this->assertSame(0, \Laravel\Sanctum\PersonalAccessToken::count());
    }

    private function createUser(string $role, string $identifier): User
    {
        $user = new User();
        $user->nim = $role === 'mahasiswa' ? $identifier : null;
        $user->username = $role === 'mahasiswa' ? null : $identifier;
        $user->name = $identifier;
        $user->password = 'test-password';
        $user->role = $role;
        $user->save();

        return $user;
    }
}
