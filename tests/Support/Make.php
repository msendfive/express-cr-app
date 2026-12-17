<?php

namespace Tests\Support;

use App\Models\{Contact, Expedition, Sender, Shipment, User};
use App\Services\TransactionNumberGenerator;
use Database\Seeders\CoreSeeder;
use Spatie\Permission\Models\Role;

/** Pembantu pembuatan data uji. */
final class Make
{
    public static function seed(): void
    {
        (new CoreSeeder())->run();
    }

    public static function admin(): User
    {
        return User::where('username', 'ADMIN')->firstOrFail();
    }

    public static function eks(): User
    {
        $u = User::create(['username' => 'EKS1', 'name' => 'User Ekspedisi', 'password' => 'password123', 'is_active' => true]);
        $u->assignRole('EKS');

        return $u;
    }

    /**
     * Pengguna dengan grup sendiri yang hanya memegang izin yang disebut
     * (izin "Lihat" tidak ditambahkan otomatis, jadi tiap tes menentukan sendiri).
     *
     * @param  string[]  $permissions
     */
    public static function userWith(array $permissions, string $username = 'TES1'): User
    {
        $role = Role::create(['name' => 'GRUP-'.$username, 'guard_name' => 'web']);
        $role->givePermissionTo($permissions);

        $u = User::create(['username' => $username, 'name' => 'Pengguna '.$username, 'password' => 'password123', 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    /** Pengguna tanpa grup sama sekali. */
    public static function plain(): User
    {
        return User::create(['username' => 'NOROLE', 'name' => 'Tanpa Grup', 'password' => 'password123', 'is_active' => true]);
    }

    public static function expedition(string $code = 'E01', string $name = 'TIKI'): Expedition
    {
        return Expedition::create(['code' => $code, 'name' => $name, 'payment_method' => 'credit', 'is_active' => true]);
    }

    /** @return array{sender: Sender, expedition: Expedition, contact: Contact} */
    public static function master(): array
    {
        $sender = Sender::create(['code' => 'S01', 'name' => 'TEST/MKT', 'is_active' => true]);
        $contact = Contact::create([
            'code' => 'C01', 'name' => 'PT TEST', 'address' => 'Jl. Test 1', 'city' => 'Bandung',
            'area' => 'domestic', 'sender_id' => $sender->id, 'is_active' => true,
        ]);

        return ['sender' => $sender, 'expedition' => self::expedition(), 'contact' => $contact];
    }

    /** Data form untuk POST /shipments */
    public static function payload(array $m, array $over = []): array
    {
        return array_merge([
            'transaction_date' => today()->toDateString(), 'service_type' => 'domestic',
            'contact_id' => $m['contact']->id, 'recipient_name' => 'PT TEST', 'recipient_address' => 'Jl. Test 1',
            'sender_id' => $m['sender']->id, 'expedition_id' => $m['expedition']->id,
            'tracking_no' => 'RESI'.random_int(1000, 9999), 'payment_method' => 'credit', 'item_type' => 'package',
            'quantity' => 1, 'weight_kg' => 1.5, 'status' => 'sent',
        ], $over);
    }

    public static function shipment(array $m, array $over = []): Shipment
    {
        $data = self::payload($m, $over) + ['transaction_no' => app(TransactionNumberGenerator::class)->next('EXP')];

        return Shipment::unguarded(fn () => Shipment::create($data));
    }
}
