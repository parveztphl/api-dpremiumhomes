<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VirtualTour;
use App\Services\ErpClientService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MissingDataFixesTest extends TestCase
{
    private string $bearerToken = '';

    protected function setUp(): void
    {
        parent::setUp();

        // Isolate erp_db to in-memory SQLite and prevent any real HTTP requests
        config()->set('database.connections.erp_db', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        Http::preventStrayRequests();

        foreach (['project_notice_reactions', 'project_notice_views', 'project_notices', 'virtual_tours', 'personal_access_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->string('name');
            $table->string('avatar', 500)->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('google_id', 191)->nullable()->unique();
            $table->string('facebook_id', 191)->nullable()->unique();
            $table->string('phone', 50)->nullable();
            $table->string('password')->nullable();
            $table->boolean('is_client')->default(false);
            $table->boolean('is_verified')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tokenable_type');
            $table->string('tokenable_id', 36);
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_notices', function (Blueprint $table) {
            $table->id();
            $table->integer('project_id')->index();
            $table->string('title')->nullable();
            $table->text('description');
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('project_notice_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_notice_id');
            $table->string('user_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        Schema::create('project_notice_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_notice_id');
            $table->string('user_id');
            $table->string('reaction_type');
            $table->timestamps();
        });

        Schema::create('virtual_tours', function (Blueprint $table) {
            $table->id();
            $table->string('tag')->nullable();
            $table->boolean('status')->default(true);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('btnLabel')->nullable();
            $table->string('link')->nullable();
            $table->boolean('reverse')->default(false);
            $table->timestamps();
        });

        // Execute our two new migrations directly against the in-memory schema
        $noticesMigration = require database_path('migrations/2026_12_10_190000_add_pinned_and_author_to_project_notices_table.php');
        $noticesMigration->up();

        $vrMigration = require database_path('migrations/2026_12_10_190100_add_project_and_location_to_virtual_tours_table.php');
        $vrMigration->up();

        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.local',
            'is_client' => false,
            'is_verified' => true,
            'email_verified_at' => now(),
        ]);
        $this->bearerToken = $user->createToken('test')->plainTextToken;
    }

    public function test_notices_support_pinned_flag_sorting_author_and_toggle_pin(): void
    {
        $regular = $this->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->postJson('/api/project-notices', [
                'project_id' => 45,
                'title' => 'Regular Update',
                'description' => 'Routine work update.',
                'is_pinned' => false,
                'author_name' => 'Site Engineer',
                'author_role' => 'Engineering',
            ]);
        $regular->assertStatus(201)
            ->assertJson([
                'success' => true,
                'notice' => [
                    'is_pinned' => false,
                    'author_name' => 'Site Engineer',
                    'author_role' => 'Engineering',
                    'author' => [
                        'name' => 'Site Engineer',
                        'role' => 'Engineering',
                    ],
                ],
            ]);

        $pinned = $this->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->postJson('/api/project-notices', [
                'project_id' => 45,
                'title' => 'Important Pinned Notice',
                'description' => 'AGM meeting scheduled.',
                'is_pinned' => true,
            ]);
        $pinned->assertStatus(201)
            ->assertJson([
                'success' => true,
                'notice' => [
                    'is_pinned' => true,
                    'author_name' => 'Test Admin',
                    'author' => ['name' => 'Test Admin'],
                ],
            ]);

        $list = $this->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->getJson('/api/projects/45/notices');
        $list->assertOk();
        $notices = $list->json('notices');
        $this->assertCount(2, $notices);
        $this->assertTrue($notices[0]['is_pinned']);
        $this->assertSame('Important Pinned Notice', $notices[0]['title']);

        // Toggle pin off
        $pinnedId = $pinned->json('notice.id');
        $this->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->patchJson("/api/project-notices/{$pinnedId}/pin")
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_pinned' => false,
            ]);
    }

    public function test_vr_tours_return_real_project_and_location_instead_of_tag(): void
    {
        VirtualTour::create([
            'project_id' => 60,
            'project_name' => 'The Premium Smart City',
            'location' => 'Bashundhara Residential Area, Dhaka',
            'tag' => 'Virtual Tour',
            'title' => 'Condominium Project - The Premium Smart City',
            'link' => 'https://kuula.co/share/collection/example',
        ]);

        $vrRes = $this->getJson('/api/vr-experiences');
        $vrRes->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    [
                        'project_id' => 60,
                        'project_name' => 'The Premium Smart City',
                        'location' => 'Bashundhara Residential Area, Dhaka',
                    ],
                ],
            ]);

        $listRes = $this->getJson('/api/virtual-tours');
        $listRes->assertOk()
            ->assertJsonPath('tours.0.project_id', 60)
            ->assertJsonPath('tours.0.project_name', 'The Premium Smart City')
            ->assertJsonPath('tours.0.location', 'Bashundhara Residential Area, Dhaka');
    }

    public function test_projects_and_erp_proxies_return_starting_price_rooms_handover_floor_plans_nearby_and_share_link(): void
    {
        Http::fake([
            '*/public/api-projects.php?action=all' => Http::response([
                'projects' => [
                    [
                        'id' => 60,
                        'name' => 'The Premium Grandeur',
                        'slug' => 'the-premium-grandeur',
                        'location' => ['id' => 1, 'name' => 'Bashundhara R/A'],
                        'image' => 'grandeur.jpg',
                        'price_range' => '65 Lac - 1.2 Crore BDT',
                        'expected_handover_date' => 'December 2028',
                        'floor_wise_unit_meta' => [
                            'typical' => [
                                [
                                    'unit_name' => 'Type A',
                                    'sqft' => 1600,
                                    'bedrooms' => 3,
                                    'baths' => 3,
                                    'balconies' => 2,
                                    'price' => '6500000',
                                    'floor_plan_image' => 'plan_a.png',
                                ],
                                [
                                    'unit_name' => 'Type B',
                                    'sqft' => 1950,
                                    'bedrooms' => 4,
                                    'bathrooms' => 4,
                                    'balcony' => 3,
                                    'price' => '8200000',
                                ],
                            ],
                        ],
                        'nearby_locations' => [
                            ['name' => 'Evercare Hospital', 'type' => 'Hospital', 'distance' => '5 mins'],
                        ],
                    ],
                ],
            ], 200),
            '*/public/api-projects.php?action=find-by-slug*' => Http::response([
                'project' => [
                    'id' => 60,
                    'name' => 'The Premium Grandeur',
                    'slug' => 'the-premium-grandeur',
                    'location' => ['id' => 1, 'name' => 'Bashundhara R/A'],
                    'image' => 'grandeur.jpg',
                    'expected_handover_date' => 'To be announced',
                    'floor_wise_unit_meta' => [
                        'typical' => [
                            [
                                'unit_name' => 'Type A',
                                'sqft' => 1600,
                                'bedrooms' => 3,
                                'baths' => 3,
                                'balconies' => 2,
                                'price' => '6500000',
                                'floor_plan_image' => 'plan_a.png',
                            ],
                            [
                                'unit_name' => 'Type B',
                                'sqft' => 1950,
                                'bedrooms' => 4,
                                'bathrooms' => 4,
                                'balcony' => 3,
                                'price' => '8200000',
                            ],
                        ],
                    ],
                    'nearby_locations' => [
                        ['name' => 'Evercare Hospital', 'type' => 'Hospital', 'distance' => '5 mins'],
                    ],
                ],
            ], 200),
            '*/api-single-project.php*' => Http::response([
                'success' => true,
                'message' => 'Project retrieved successfully',
                'data' => [
                    'id' => 60,
                    'name' => 'The Premium Grandeur',
                    'slug' => 'the-premium-grandeur',
                    'price_range' => '65 Lac - 1.2 Crore BDT',
                    'expected_handover_date' => 'To be announced',
                    'units' => [
                        ['name' => 'Type A', 'sqft' => 1600, 'beds' => 3, 'baths' => 3, 'balconies' => 2, 'price' => '6500000', 'floor_plan_image' => 'plan_a.png'],
                    ],
                    'nearby_locations' => [
                        ['name' => 'NSU', 'distance' => '4 mins'],
                    ],
                ],
            ], 200),
        ]);

        // 1. GET /api/projects
        $list = $this->getJson('/api/projects');
        $list->assertOk()
            ->assertJsonPath('projects.0.starting_price', '6500000')
            ->assertJsonPath('projects.0.bathrooms', 3)
            ->assertJsonPath('projects.0.balcony', 2)
            ->assertJsonPath('projects.0.handover_date', 'December 2028')
            ->assertJsonPath('projects.0.share_link', 'https://dpremiumhomes.com/projects/the-premium-grandeur');

        // 2. GET /api/projects/{slug}
        $detail = $this->getJson('/api/projects/the-premium-grandeur');
        $detail->assertOk()
            ->assertJsonPath('project.starting_price', '6500000')
            ->assertJsonPath('project.handover_date', null) // "To be announced" normalized to null
            ->assertJsonPath('project.bathrooms', 3)
            ->assertJsonPath('project.balcony', 2)
            ->assertJsonPath('project.share_link', 'https://dpremiumhomes.com/projects/the-premium-grandeur')
            ->assertJsonPath('project.units.0.starting_price', '6500000')
            ->assertJsonPath('project.units.0.bathrooms', '3')
            ->assertJsonPath('project.units.0.balcony', '2')
            ->assertJsonPath('project.units.0.floor_plan_image', 'https://thepremiumhomesltd.com/TPHL-ERP/public/uploads/projects/plan_a.png')
            ->assertJsonPath('project.units.1.floor_plan_image', null) // Does NOT fake exterior photo!
            ->assertJsonCount(1, 'project.floor_plan_images')
            ->assertJsonPath('project.nearby_places.0.name', 'Evercare Hospital');

        // 3. GET /api/single-project proxy
        $proxy = $this->getJson('/api/single-project?id=60');
        $proxy->assertOk()
            ->assertJsonPath('data.starting_price', '6500000')
            ->assertJsonPath('data.handover_date', null)
            ->assertJsonPath('data.bathrooms', 3)
            ->assertJsonPath('data.balcony', 2)
            ->assertJsonPath('data.share_link', 'https://dpremiumhomes.com/projects/the-premium-grandeur')
            ->assertJsonPath('data.units.0.starting_price', '6500000')
            ->assertJsonPath('data.nearby_places.0.name', 'NSU');
    }

    public function test_owned_flat_sizes_and_rooms_returned_from_erp_client_service(): void
    {
        $erpSchema = Schema::connection('erp_db');
        $erpSchema->create('lead_bookings', function (Blueprint $table) {
            $table->id();
            $table->integer('lead_id');
            $table->integer('project_id');
            $table->integer('flat_id');
            $table->string('booking_status')->default('completed');
            $table->string('payment_status')->default('paid');
            $table->decimal('agreement_value', 12, 2)->default(5000000);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->timestamp('deleted_at')->nullable();
        });
        $erpSchema->create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
        });
        $erpSchema->create('flats', function (Blueprint $table) {
            $table->id();
            $table->string('flat_name');
            $table->decimal('sqft', 10, 4)->nullable();
            $table->decimal('price_value', 12, 2)->default(5000000);
            $table->integer('bedrooms')->nullable();
            $table->integer('bathrooms')->nullable();
            $table->integer('balcony')->nullable();
        });
        $erpSchema->create('lead_payments', function (Blueprint $table) {
            $table->id();
            $table->integer('booking_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('payment_type')->default('booking_money');
            $table->string('payment_status')->default('paid');
            $table->string('verification_status')->nullable();
            $table->boolean('is_trashed')->nullable();
            $table->boolean('is_emi_discount')->nullable();
            $table->decimal('bulk_emi_discount', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
        });
        $erpSchema->create('onboard_clients', function (Blueprint $table) {
            $table->id();
            $table->integer('lead_id')->nullable();
            $table->integer('lead_booking_id')->nullable();
            $table->integer('flat_id')->nullable();
            $table->string('email')->nullable();
            $table->string('login_email')->nullable();
            $table->string('cameraLink1')->nullable();
            $table->string('cameraLink2')->nullable();
            $table->string('moneyReceiptLink')->nullable();
            $table->string('purchaseDetailsLink')->nullable();
        });

        DB::connection('erp_db')->table('projects')->insert([
            'id' => 21,
            'name' => 'The Premium Dream Palace',
            'slug' => 'the-premium-dream-palace',
            'image' => 'dream.jpg',
        ]);
        DB::connection('erp_db')->table('flats')->insert([
            'id' => 3046,
            'flat_name' => '9-A',
            'sqft' => 1630.0000,
            'price_value' => 5130000,
            'bedrooms' => 3,
            'bathrooms' => 3,
            'balcony' => 2,
        ]);
        DB::connection('erp_db')->table('lead_bookings')->insert([
            'id' => 2136,
            'lead_id' => 99999,
            'project_id' => 21,
            'flat_id' => 3046,
            'booking_status' => 'completed',
            'payment_status' => 'paid',
            'agreement_value' => 5130000,
            'discount_amount' => 0,
        ]);

        $props = ErpClientService::buildDynamicSavedProperties(99999);
        $this->assertCount(1, $props);
        $this->assertSame('1630 sqft', $props[0]['flatSize']);
        $this->assertSame(1630, $props[0]['size_sqft']);
        $this->assertSame(1630, $props[0]['sqft']);
        $this->assertSame(3, $props[0]['bedrooms']);
        $this->assertSame(3, $props[0]['bathrooms']);
        $this->assertSame(2, $props[0]['balcony']);
    }

    public function test_api_error_shapes_are_unified_json(): void
    {
        // Validation error (422) via $request->validate() returns { success: false, message, errors }
        $this->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->postJson('/api/project-notices', ['project_id' => 45])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
            ])
            ->assertJsonStructure(['success', 'message', 'errors' => ['description']]);

        // 404 on unknown API route returns { success: false, message }
        $this->getJson('/api/non-existent-endpoint-check')
            ->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Resource not found.',
            ]);
    }
}
