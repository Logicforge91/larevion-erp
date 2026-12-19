<?php

use App\Models\User;

it('covers order placement flow for authenticated buyer', function (): void {
    $buyer = User::factory()->create(['role' => 'buyer']);

    $response = actingAs($buyer)
        ->postJson('/api/orders', [
            'items' => [['product_id' => 1, 'quantity' => 2]],
        ]);

    $response->assertCreated();
    expect($buyer->fresh()->orders()->exists())->toBeTrue();
});
