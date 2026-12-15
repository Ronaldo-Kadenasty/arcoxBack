<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Udv;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiBillsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_bill_for_udv()
    {
        $user = User::factory()->create();
        $udv = Udv::create([
            'name' => 'UDV Norte',
            'travel_route' => 'Ruta 1',
            'car_registration_number' => 'ABC-123',
            'seller_id' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/bills', [
            'udv_id' => $udv->id,
            'details' => [
                [
                    'concept' => 'Gasolina',
                    'description' => 'Carga de combustible',
                    'amount' => 450.50,
                ],
                [
                    'concept' => 'Casetas',
                    'description' => 'Autopista ida y vuelta',
                    'amount' => 120.25,
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Bill created successfully.',
                'data' => [
                    'udv_id' => $udv->id,
                    'udv' => 'UDV Norte',
                    'total_expenses' => 570.75,
                ],
            ])
            ->assertJsonCount(2, 'data.details');

        $this->assertDatabaseHas('bills', [
            'udv_id' => $udv->id,
            'total_expenses' => 570.75,
        ]);

        $bill = Bill::first();
        $this->assertDatabaseHas('expense_details', [
            'bill_id' => $bill->id,
            'concept' => 'Gasolina',
            'description' => 'Carga de combustible',
            'amount' => 450.50,
        ]);
        $this->assertDatabaseHas('expense_details', [
            'bill_id' => $bill->id,
            'concept' => 'Casetas',
            'description' => 'Autopista ida y vuelta',
            'amount' => 120.25,
        ]);
    }

    public function test_authenticated_user_can_create_bill_for_almacen()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/bills', [
            'udv_id' => 'almacen',
            'details' => [
                [
                    'concept' => 'Papeleria',
                    'description' => 'Hojas para tickets',
                    'amount' => 180,
                ],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'udv_id' => null,
                    'total_expenses' => 180,
                ],
            ]);

        $this->assertDatabaseHas('bills', [
            'udv_id' => null,
            'total_expenses' => 180,
        ]);
    }

    public function test_validation_fails_with_invalid_udv_or_empty_details()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/bills', [
            'udv_id' => 9999,
            'details' => [],
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation Error.',
            ])
            ->assertJsonStructure([
                'data' => ['udv_id', 'details'],
            ]);
    }

    public function test_unauthenticated_request_is_rejected()
    {
        $response = $this->postJson('/api/bills', [
            'udv_id' => 1,
            'details' => [
                [
                    'concept' => 'Gasolina',
                    'description' => 'Carga',
                    'amount' => 100,
                ],
            ],
        ]);

        $response->assertStatus(401);
    }
}
