<?php

namespace Tests\Feature;

use App\Center;
use App\CenterChief;
use App\Client;
use App\Dealer;
use App\DealerStockRequest;
use App\MegaDealer;
use App\OrderDetail;
use App\RaffleEntry;
use App\RedeemedHistory;
use App\Stove;
use App\TransactionDetail;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MfiAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.mfi_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('mfi_test');
        foreach (['dealers', 'mega_dealers', 'clients', 'centers', 'center_chiefs'] as $table) {
            Schema::create($table, function (Blueprint $columns) use ($table) {
                $columns->increments('id');
                $columns->integer('user_id')->nullable();
                $columns->string('mfi')->nullable();
                if ($table === 'centers' || $table === 'mega_dealers') {
                    $columns->softDeletes();
                }
            });
        }
        foreach (['transaction_details', 'dealer_stock_requests', 'order_details'] as $table) {
            Schema::create($table, function (Blueprint $columns) use ($table) {
                $columns->increments('id');
                $columns->integer('dealer_id')->nullable();
                if ($table === 'transaction_details') {
                    $columns->integer('client_id')->nullable();
                }
            });
        }
        Schema::create('stoves', function (Blueprint $columns) {
            $columns->increments('id');
            $columns->integer('client_id')->nullable();
        });
        foreach (['raffle_entries', 'redeemed_histories'] as $table) {
            Schema::create($table, function (Blueprint $columns) {
                $columns->increments('id');
                $columns->integer('user_id')->nullable();
            });
        }

        foreach (['dealers', 'mega_dealers', 'clients', 'centers', 'center_chiefs'] as $table) {
            DB::table($table)->insert([
                ['id' => 1, 'user_id' => 11, 'mfi' => ' Alpha '],
                ['id' => 2, 'user_id' => 22, 'mfi' => 'Beta'],
                ['id' => 3, 'user_id' => 33, 'mfi' => null],
            ]);
        }
        foreach (['transaction_details', 'dealer_stock_requests', 'order_details'] as $table) {
            DB::table($table)->insert([
                ['id' => 1, 'dealer_id' => 11],
                ['id' => 2, 'dealer_id' => 22],
                ['id' => 3, 'dealer_id' => null],
            ]);
        }
        DB::table('transaction_details')->insert(['id' => 4, 'dealer_id' => 11, 'client_id' => 2]);
        DB::table('stoves')->insert([
            ['id' => 1, 'client_id' => 1],
            ['id' => 2, 'client_id' => 2],
            ['id' => 3, 'client_id' => null],
        ]);
        foreach (['raffle_entries', 'redeemed_histories'] as $table) {
            DB::table($table)->insert([
                ['id' => 1, 'user_id' => 11],
                ['id' => 2, 'user_id' => 22],
                ['id' => 3, 'user_id' => null],
            ]);
        }
    }

    private function asUser($role, $mfis)
    {
        $user = new User();
        $user->role = $role;
        $user->assigned_mfis = $mfis;
        $this->app['auth']->guard()->setUser($user);
    }

    public function test_assigned_admin_only_sees_matching_records_and_available_serials()
    {
        $this->asUser('Admin', ['alpha']);

        foreach ([Dealer::class, Client::class, Center::class, CenterChief::class, TransactionDetail::class, DealerStockRequest::class, OrderDetail::class, RaffleEntry::class, RedeemedHistory::class] as $model) {
            $this->assertSame([1], $model::orderBy('id')->pluck('id')->all(), $model);
        }
        $this->assertSame([1], MegaDealer::on('mfi_test')->orderBy('id')->pluck('id')->all());
        $this->assertSame([1, 3], Stove::orderBy('id')->pluck('id')->all());
        $this->assertNull(Dealer::find(2));
    }

    public function test_multiple_assignments_and_unassigned_or_non_admin_users()
    {
        $this->asUser('Admin', ['alpha', 'BETA']);
        $this->assertSame([1, 2], Dealer::orderBy('id')->pluck('id')->all());
        $this->assertSame([1, 2, 4], TransactionDetail::orderBy('id')->pluck('id')->all());

        $this->asUser('Admin', []);
        $this->assertSame([1, 2, 3], Dealer::orderBy('id')->pluck('id')->all());
        $this->asUser('Dealer', ['alpha']);
        $this->assertSame([1, 2, 3], Dealer::orderBy('id')->pluck('id')->all());
    }

    public function test_assigned_admin_cannot_save_a_record_to_another_mfi()
    {
        $this->asUser('Admin', ['alpha']);
        $dealer = Dealer::findOrFail(1);
        $dealer->mfi = 'Beta';
        $this->expectException(HttpException::class);
        $dealer->save();
    }

    public function test_assigned_admin_cannot_remove_their_own_access_restrictions()
    {
        $user = new User();
        $user->id = 100;
        $user->role = 'Admin';
        $user->can_edit = 'on';
        $user->assigned_mfis = ['Alpha'];

        $this->withoutMiddleware()->actingAs($user)->postJson('/users/access-update', [
            'id' => 100,
            'mfi_selection_submitted' => 1,
            'assigned_mfis' => [],
        ])->assertStatus(403);
    }
}
