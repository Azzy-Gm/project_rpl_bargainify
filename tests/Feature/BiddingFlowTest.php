<?php

use App\Models\Bid;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeActiveProduct(User $seller, array $overrides = []): Product
{
    return Product::create(array_merge([
        'seller_id' => $seller->user_id,
        'nama' => 'Kamera Mirrorless X1',
        'deskripsi' => 'Kondisi sangat mulus lengkap dengan kotak.',
        'harga' => 5000000,
        'kondisi' => 'Bekas - Seperti Baru',
        'kategori' => 'Elektronik',
        'opsi_nego' => true,
        'sts_prod' => 'active',
    ], $overrides));
}

test('buyer can place a valid bid and seller receives notification', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $product = makeActiveProduct($seller);

    $response = $this->actingAs($buyer)->post(route('bids.store', $product->prod_id), [
        'nominal' => 4500000,
    ]);

    $response->assertRedirect(route('products.show', $product->prod_id));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('bids', [
        'prod_id' => $product->prod_id,
        'buyer_id' => $buyer->user_id,
        'nominal' => 4500000,
        'sts_bid' => 'pending',
    ]);

    $this->assertDatabaseHas('notifications', [
        'user_id' => $seller->user_id,
        'tipe_ntf' => 'bid',
        'is_read' => false,
    ]);
});

test('bid validation rejects zero, negative, non-numeric, and above product price', function (mixed $nominal) {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $product = makeActiveProduct($seller, ['harga' => 1000000]);

    $this->actingAs($buyer)
        ->post(route('bids.store', $product->prod_id), ['nominal' => $nominal])
        ->assertSessionHasErrors('nominal');
})->with([0, -50000, 'abc', 1500000]);

test('seller cannot bid on own product and buyer cannot bid on non-negotiable or sold product', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $activeProduct = makeActiveProduct($seller);
    $fixedProduct = makeActiveProduct($seller, ['opsi_nego' => false]);
    $soldProduct = makeActiveProduct($seller, ['sts_prod' => 'sold']);

    $this->actingAs($seller)
        ->post(route('bids.store', $activeProduct->prod_id), ['nominal' => 4000000])
        ->assertForbidden();

    $this->actingAs($buyer)
        ->post(route('bids.store', $fixedProduct->prod_id), ['nominal' => 4000000])
        ->assertSessionHas('error');

    $this->actingAs($buyer)
        ->post(route('bids.store', $soldProduct->prod_id), ['nominal' => 4000000])
        ->assertSessionHas('error');

    expect(Bid::count())->toBe(0);
});

test('buyer can update and cancel their own pending bid while others are forbidden', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $product = makeActiveProduct($seller, ['harga' => 2000000]);

    $bid = Bid::create([
        'prod_id' => $product->prod_id,
        'buyer_id' => $buyer->user_id,
        'nominal' => 1500000,
        'sts_bid' => 'pending',
    ]);

    $this->actingAs($otherBuyer)
        ->put(route('bids.update', $bid->bid_id), ['nominal' => 1600000])
        ->assertForbidden();

    $this->actingAs($otherBuyer)
        ->patch(route('bids.cancel', $bid->bid_id))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->put(route('bids.update', $bid->bid_id), ['nominal' => 1750000])
        ->assertSessionHas('success');

    expect((float) $bid->fresh()->nominal)->toBe(1750000.0);
    expect(Notification::where('user_id', $seller->user_id)->count())->toBe(1);

    $this->actingAs($buyer)
        ->patch(route('bids.cancel', $bid->bid_id))
        ->assertSessionHas('success');

    expect($bid->fresh()->sts_bid)->toBe('cancelled');
});

test('seller accepting a bid atomically rejects others, marks product sold, creates transaction, and notifies buyers', function () {
    $seller = User::factory()->create();
    $winner = User::factory()->create();
    $loser = User::factory()->create();
    $product = makeActiveProduct($seller, ['harga' => 3000000]);

    $winningBid = Bid::create([
        'prod_id' => $product->prod_id,
        'buyer_id' => $winner->user_id,
        'nominal' => 2800000,
        'sts_bid' => 'pending',
    ]);

    $losingBid = Bid::create([
        'prod_id' => $product->prod_id,
        'buyer_id' => $loser->user_id,
        'nominal' => 2500000,
        'sts_bid' => 'pending',
    ]);

    $this->actingAs($loser)
        ->patch(route('bids.accept', $winningBid->bid_id))
        ->assertForbidden();

    $this->actingAs($seller)
        ->patch(route('bids.accept', $winningBid->bid_id))
        ->assertSessionHas('success');

    expect($winningBid->fresh()->sts_bid)->toBe('accepted');
    expect($losingBid->fresh()->sts_bid)->toBe('rejected');
    expect($product->fresh()->sts_prod)->toBe('active');
    expect($product->fresh()->hasActiveTransaction())->toBeTrue();

    $transaction = Transaction::where('bid_id', $winningBid->bid_id)->first();
    expect($transaction)->not->toBeNull();
    expect($transaction->buyer_id)->toBe($winner->user_id);
    expect($transaction->seller_id)->toBe($seller->user_id);
    expect((float) $transaction->total_byr)->toBe(2800000.0);
    expect($transaction->sts_trans)->toBe('unpaid');
    expect($transaction->wkt_trans)->toBeNull();
    expect($transaction->no_va)->toStartWith('8800');
    expect($transaction->batas_byr)->not->toBeNull();

    $this->assertDatabaseHas('notifications', [
        'user_id' => $winner->user_id,
        'trans_id' => $transaction->trans_id,
        'tipe_ntf' => 'payment',
    ]);

    $this->assertDatabaseHas('notifications', [
        'user_id' => $loser->user_id,
        'tipe_ntf' => 'bid',
    ]);
});

test('seller can reject a pending bid and buyer receives notification', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $product = makeActiveProduct($seller);

    $bid = Bid::create([
        'prod_id' => $product->prod_id,
        'buyer_id' => $buyer->user_id,
        'nominal' => 3000000,
        'sts_bid' => 'pending',
    ]);

    $this->actingAs($seller)
        ->patch(route('bids.reject', $bid->bid_id))
        ->assertSessionHas('success');

    expect($bid->fresh()->sts_bid)->toBe('rejected');
    expect($product->fresh()->sts_prod)->toBe('active');
    $this->assertDatabaseHas('notifications', [
        'user_id' => $buyer->user_id,
        'tipe_ntf' => 'bid',
    ]);
});

test('product show page renders correct states for buyer, fixed price, sold product, and seller bids page', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $negoProduct = makeActiveProduct($seller, ['opsi_nego' => true, 'sts_prod' => 'active']);
    $fixedProduct = makeActiveProduct($seller, ['opsi_nego' => false, 'sts_prod' => 'active']);
    $soldProduct = makeActiveProduct($seller, ['opsi_nego' => true, 'sts_prod' => 'sold']);

    $this->actingAs($buyer)
        ->get(route('products.show', $negoProduct->prod_id))
        ->assertOk()
        ->assertSee('Ajukan Penawaran (Bid)');

    $this->actingAs($buyer)
        ->get(route('products.show', $fixedProduct->prod_id))
        ->assertOk()
        ->assertSee('Harga Pas (Tidak dapat dinego)')
        ->assertDontSee('Ajukan Penawaran (Bid)');

    $this->actingAs($buyer)
        ->get(route('products.show', $soldProduct->prod_id))
        ->assertOk()
        ->assertSee('Produk Sudah Terjual')
        ->assertDontSee('Ajukan Penawaran (Bid)');

    $this->actingAs($buyer)
        ->get(route('product.bids', $negoProduct->prod_id))
        ->assertForbidden();

    $this->actingAs($seller)
        ->get(route('product.bids', $negoProduct->prod_id))
        ->assertOk()
        ->assertSee('Daftar Bid Masuk');
});
