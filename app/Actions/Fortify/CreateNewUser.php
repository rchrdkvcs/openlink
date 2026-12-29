<?php

namespace App\Actions\Fortify;

use App\Actions\InviteLinks\JoinWorkspaceViaInviteLink;
use App\Actions\Workspaces\CurrentWorkspace;
use App\Models\InviteLink;
use App\Models\User;
use App\Services\Registration\AccountRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private readonly AccountRegistration $registration,
        private readonly JoinWorkspaceViaInviteLink $joiner,
        private readonly CurrentWorkspace $current,
    ) {}

    public function create(array $input): User
    {
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'invite_token' => ['nullable', 'string'],
        ])->validate();

        $inviteLink = filled($data['invite_token'] ?? null)
            ? InviteLink::query()->where('token', $data['invite_token'])->first()
            : null;

        abort_if($inviteLink && ! $inviteLink->isUsable(), 410);
        abort_unless($this->registration->allowsNewUser($inviteLink), 403);

        return DB::transaction(function () use ($data, $inviteLink): User {
            $user = $this->registration->createUser([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            if ($inviteLink) {
                $this->current->select($this->joiner->handle($user, $inviteLink)->workspace);
            }

            return $user;
        });
    }
}
