<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\EditRecord;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\SchoolAdminMembershipService;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['password'] = null;
        $data['school_id'] = $this->getRecord()->memberships()
            ->active()
            ->whereNotNull('school_id')
            ->value('school_id');

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        $schoolId = filled($data['school_id'] ?? null) ? (int) $data['school_id'] : null;
        unset($data['school_id']);

        $this->selectedSchoolId = $schoolId;

        return $data;
    }

    private ?int $selectedSchoolId = null;

    protected function afterSave(): void
    {
        if ($this->getRecord()->is(auth()->user())) {
            $this->getRecord()->forceFill(['is_active' => true])->save();
            $this->getRecord()->syncRoles([User::ROLE_ADMIN_INDUK]);
        }

        app(SchoolAdminMembershipService::class)->sync(
            $this->getRecord(),
            $this->selectedSchoolId,
        );
    }
}
