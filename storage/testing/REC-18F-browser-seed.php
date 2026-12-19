<?php

use App\Models\Foundation;
use App\Models\Membership;
use App\Models\PaymentInvoice;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$foundation = Foundation::query()->firstOrCreate(
    ['code' => 'REC18F-TEST'],
    ['name' => 'REC-18F Testing Foundation', 'is_active' => true],
);

$schoolA = School::query()->firstOrCreate(
    ['npsn' => '91818001'],
    ['foundation_id' => $foundation->getKey(), 'name' => 'REC-18F Madrasah A', 'school_level' => 'MI', 'is_active' => true],
);

$schoolB = School::query()->firstOrCreate(
    ['npsn' => '91818002'],
    ['foundation_id' => $foundation->getKey(), 'name' => 'REC-18F Madrasah B', 'school_level' => 'MI', 'is_active' => true],
);

$makeUser = static function (string $email, string $name): User {
    $user = User::query()->updateOrCreate(
        ['email' => $email],
        ['name' => $name, 'password' => Hash::make('Testing!2026'), 'is_active' => true],
    );
    $user->syncRoles([User::ROLE_ADMIN_SEKOLAH_MADRASAH]);

    return $user;
};

$adminA = $makeUser('admin.a.rec18f@example.test', 'REC-18F Admin Madrasah A');
$adminB = $makeUser('admin.b.rec18f@example.test', 'REC-18F Admin Madrasah B');

foreach ([[$adminA, $schoolA], [$adminB, $schoolB]] as [$user, $school]) {
    Membership::query()->updateOrCreate(
        ['user_id' => $user->getKey(), 'school_id' => $school->getKey()],
        ['foundation_id' => $foundation->getKey(), 'status' => 'active'],
    );
}

foreach ([[$schoolA, 'REC18F-A-001'], [$schoolB, 'REC18F-B-001']] as [$school, $number]) {
    PaymentInvoice::query()->updateOrCreate(
        ['invoice_number' => $number],
        [
            'foundation_id' => $foundation->getKey(),
            'school_id' => $school->getKey(),
            'academic_year' => '2026/2027',
            'description' => 'Invoice browser testing',
            'amount' => 150000,
            'status' => PaymentInvoice::STATUS_UNPAID,
            'payment_method' => PaymentInvoice::METHOD_QRIS,
        ],
    );
}

echo "ADMIN_A=admin.a.rec18f@example.test\nADMIN_B=admin.b.rec18f@example.test\nPASSWORD=Testing!2026\nSCHOOL_A={$schoolA->getKey()}\nSCHOOL_B={$schoolB->getKey()}\n";
