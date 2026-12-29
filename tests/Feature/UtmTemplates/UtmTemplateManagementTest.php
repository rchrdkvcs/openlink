<?php

namespace Tests\Feature\UtmTemplates;

use App\Models\User;
use App\Models\UtmTemplate;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesWorkspaces;
use Tests\TestCase;

class UtmTemplateManagementTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_owner_can_create_rename_update_and_delete_a_template(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();

        $this->actingInWorkspace($owner, $workspace)
            ->post(route('utm-templates.store'), [
                'name' => 'Newsletter',
                'utm_source' => 'Newsletter',
                'utm_medium' => 'email',
                'utm_campaign' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $template = UtmTemplate::query()->sole();
        $this->assertSame($workspace->id, $template->workspace_id);
        $this->assertSame('Newsletter', $template->utm_source);
        $this->assertSame('email', $template->utm_medium);
        $this->assertNull($template->utm_campaign);

        $this->actingInWorkspace($owner, $workspace)
            ->patch(route('utm-templates.update', $template), [
                'name' => 'Weekly newsletter',
                'utm_source' => 'newsletter',
                'utm_campaign' => 'weekly',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $template->refresh();
        $this->assertSame('Weekly newsletter', $template->name);
        $this->assertSame('newsletter', $template->utm_source);
        $this->assertNull($template->utm_medium);
        $this->assertSame('weekly', $template->utm_campaign);

        $this->actingInWorkspace($owner, $workspace)
            ->delete(route('utm-templates.destroy', $template))
            ->assertRedirect();

        $this->assertDatabaseCount('utm_templates', 0);
    }

    public function test_admin_can_manage_templates(): void
    {
        [$workspace] = $this->workspaceWithOwner();
        $admin = $this->memberOf($workspace, WorkspaceMember::ROLE_ADMIN);

        $this->actingInWorkspace($admin, $workspace)
            ->post(route('utm-templates.store'), ['name' => 'Ads', 'utm_source' => 'google'])
            ->assertSessionHasNoErrors();

        $template = UtmTemplate::query()->sole();

        $this->actingInWorkspace($admin, $workspace)
            ->patch(route('utm-templates.update', $template), ['name' => 'Paid search', 'utm_source' => 'google'])
            ->assertSessionHasNoErrors();

        $this->actingInWorkspace($admin, $workspace)
            ->delete(route('utm-templates.destroy', $template))
            ->assertRedirect();

        $this->assertDatabaseCount('utm_templates', 0);
    }

    #[DataProvider('nonManagerRoles')]
    public function test_editors_and_viewers_cannot_mutate_templates(string $role): void
    {
        [$workspace] = $this->workspaceWithOwner();
        $member = $this->memberOf($workspace, $role);
        $template = $this->template($workspace, 'Newsletter', ['utm_source' => 'newsletter']);

        $this->actingInWorkspace($member, $workspace)
            ->post(route('utm-templates.store'), ['name' => 'Hijack', 'utm_source' => 'x'])
            ->assertForbidden();

        $this->actingInWorkspace($member, $workspace)
            ->patch(route('utm-templates.update', $template), ['name' => 'Hijacked', 'utm_source' => 'x'])
            ->assertForbidden();

        $this->actingInWorkspace($member, $workspace)
            ->delete(route('utm-templates.destroy', $template))
            ->assertForbidden();

        $this->assertDatabaseCount('utm_templates', 1);
        $this->assertDatabaseHas('utm_templates', ['id' => $template->id, 'name' => 'Newsletter', 'utm_source' => 'newsletter']);
    }

    public static function nonManagerRoles(): array
    {
        return [
            'editor' => [WorkspaceMember::ROLE_EDITOR],
            'viewer' => [WorkspaceMember::ROLE_VIEWER],
        ];
    }

    public function test_viewer_is_forbidden_before_validation_runs(): void
    {
        [$workspace] = $this->workspaceWithOwner();
        $viewer = $this->memberOf($workspace, WorkspaceMember::ROLE_VIEWER);

        $this->actingInWorkspace($viewer, $workspace)
            ->post(route('utm-templates.store'), [])
            ->assertForbidden();
    }

    public function test_templates_of_another_workspace_cannot_be_changed(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();
        $other = $this->workspaceFor(User::factory()->create(), 'Other');
        $foreign = $this->template($other, 'Foreign', ['utm_source' => 'foreign']);

        $this->actingInWorkspace($owner, $workspace)
            ->patch(route('utm-templates.update', $foreign), ['name' => 'Mine', 'utm_source' => 'mine'])
            ->assertForbidden();

        $this->actingInWorkspace($owner, $workspace)
            ->delete(route('utm-templates.destroy', $foreign))
            ->assertForbidden();

        $this->assertDatabaseHas('utm_templates', ['id' => $foreign->id, 'name' => 'Foreign', 'utm_source' => 'foreign']);
    }

    public function test_a_manager_of_both_workspaces_still_needs_the_template_workspace_selected(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();
        $other = $this->workspaceFor($owner, 'Second');
        $template = $this->template($other, 'Second only', ['utm_source' => 'second']);

        $this->actingInWorkspace($owner, $workspace)
            ->delete(route('utm-templates.destroy', $template))
            ->assertForbidden();

        $this->actingInWorkspace($owner, $other)
            ->delete(route('utm-templates.destroy', $template))
            ->assertRedirect();

        $this->assertDatabaseCount('utm_templates', 0);
    }

    public function test_templates_are_listed_only_in_their_own_workspace(): void
    {
        [$workspace, $domain, $owner] = $this->workspaceWithActiveDomain();
        $editor = $this->memberOf($workspace, WorkspaceMember::ROLE_EDITOR);
        $this->template($workspace, 'Social', ['utm_source' => 'social']);
        $this->template($workspace, 'Email', ['utm_medium' => 'email']);
        $this->template($this->workspaceFor(User::factory()->create(), 'Other'), 'Foreign', ['utm_source' => 'foreign']);

        $this->actingInWorkspace($editor, $workspace)
            ->get(route('links.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('utmTemplates', 2)
                ->where('utmTemplates.0.name', 'Email')
                ->where('utmTemplates.0.utm_medium', 'email')
                ->where('utmTemplates.0.utm_source', null)
                ->missing('utmTemplates.0.workspace_id')
                ->where('utmTemplates.1.name', 'Social'));

        $this->actingInWorkspace($owner, $workspace)
            ->get(route('utm-templates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('utm-templates/Index')
                ->has('templates', 2)
                ->where('templates.0.name', 'Email')
                ->where('templates.1.utm_source', 'social'));

        $this->actingInWorkspace($owner, $workspace)
            ->get(route('settings.workspace'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->missing('utmTemplates'));
    }

    #[DataProvider('nonManagerRoles')]
    public function test_non_managers_cannot_open_the_template_section(string $role): void
    {
        [$workspace] = $this->workspaceWithOwner();
        $member = $this->memberOf($workspace, $role);

        $this->actingInWorkspace($member, $workspace)
            ->get(route('utm-templates.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_template_section_and_switch_workspaces(): void
    {
        [$workspace] = $this->workspaceWithOwner();
        $admin = $this->memberOf($workspace, WorkspaceMember::ROLE_ADMIN);
        $other = $this->workspaceFor($admin, 'Second');
        $this->template($other, 'Second only', ['utm_source' => 'second']);

        $this->actingInWorkspace($admin, $workspace)
            ->get(route('utm-templates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('templates', 0));

        $this->actingInWorkspace($admin, $workspace)
            ->post(route('workspaces.switch', $other), ['destination' => 'utm-templates.index'])
            ->assertRedirect(route('utm-templates.index'));

        $this->get(route('utm-templates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('templates', 1)
                ->where('templates.0.name', 'Second only'));
    }

    #[DataProvider('managerToNonManagerRoles')]
    public function test_switching_to_a_non_manager_workspace_uses_an_accessible_destination(string $sourceRole, string $targetRole): void
    {
        [$source, $owner] = $this->workspaceWithOwner('Source');
        $user = $sourceRole === WorkspaceMember::ROLE_OWNER ? $owner : $this->memberOf($source, $sourceRole);
        [$target] = $this->workspaceWithOwner('Target');
        WorkspaceMember::create(['workspace_id' => $target->id, 'user_id' => $user->id, 'role' => $targetRole]);
        $sourceTemplate = $this->template($source, 'Source only', ['utm_source' => 'source']);
        $this->template($target, 'Target only', ['utm_source' => 'target']);

        $this->actingInWorkspace($user, $source)
            ->get(route('utm-templates.index'))
            ->assertOk();

        $this->from(route('utm-templates.index'))
            ->post(route('workspaces.switch', $target), ['destination' => 'utm-templates.index'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('workspace_id', $target->id);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('currentWorkspace.id', $target->id)
                ->where('role', $targetRole)
                ->where('canManageWorkspace', false)
                ->missing('templates'));

        $this->get(route('utm-templates.index'))->assertForbidden();
        $this->delete(route('utm-templates.destroy', $sourceTemplate))->assertForbidden();

        $this->get(route('links.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('utmTemplates', 1)
                ->where('utmTemplates.0.name', 'Target only'));

        $this->assertDatabaseHas('utm_templates', ['id' => $sourceTemplate->id, 'utm_source' => 'source']);
    }

    public static function managerToNonManagerRoles(): array
    {
        return [
            'owner to editor' => [WorkspaceMember::ROLE_OWNER, WorkspaceMember::ROLE_EDITOR],
            'owner to viewer' => [WorkspaceMember::ROLE_OWNER, WorkspaceMember::ROLE_VIEWER],
            'admin to editor' => [WorkspaceMember::ROLE_ADMIN, WorkspaceMember::ROLE_EDITOR],
            'admin to viewer' => [WorkspaceMember::ROLE_ADMIN, WorkspaceMember::ROLE_VIEWER],
        ];
    }

    public function test_template_names_are_unique_within_a_workspace_only(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();
        $this->template($workspace, 'Newsletter', ['utm_source' => 'newsletter']);
        $other = $this->workspaceFor($owner, 'Second');
        $existing = $this->template($other, 'Social', ['utm_source' => 'social']);

        $this->actingInWorkspace($owner, $workspace)
            ->post(route('utm-templates.store'), ['name' => 'Newsletter', 'utm_source' => 'again'])
            ->assertSessionHasErrors('name');

        $this->actingInWorkspace($owner, $other)
            ->post(route('utm-templates.store'), ['name' => 'Newsletter', 'utm_source' => 'newsletter'])
            ->assertSessionHasNoErrors();

        $this->actingInWorkspace($owner, $other)
            ->patch(route('utm-templates.update', $existing), ['name' => 'Social', 'utm_source' => 'updated'])
            ->assertSessionHasNoErrors();

        $this->actingInWorkspace($owner, $other)
            ->patch(route('utm-templates.update', $existing), ['name' => 'Newsletter', 'utm_source' => 'updated'])
            ->assertSessionHasErrors('name');
    }

    public function test_a_concurrent_duplicate_name_is_reported_as_a_name_error_on_create(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();
        $this->insertDuplicateWhileSaving($workspace, 'Newsletter');

        $this->actingInWorkspace($owner, $workspace)
            ->post(route('utm-templates.store'), ['name' => 'Newsletter', 'utm_source' => 'mine'])
            ->assertRedirect()
            ->assertSessionHasErrors(['name' => 'This name is already in use.']);

        $this->assertDatabaseMissing('utm_templates', ['utm_source' => 'mine']);
    }

    public function test_a_concurrent_duplicate_name_is_reported_as_a_name_error_on_update(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();
        $template = $this->template($workspace, 'Draft', ['utm_source' => 'draft']);
        $this->insertDuplicateWhileSaving($workspace, 'Newsletter');

        $this->actingInWorkspace($owner, $workspace)
            ->patch(route('utm-templates.update', $template), ['name' => 'Newsletter', 'utm_source' => 'mine'])
            ->assertRedirect()
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('utm_templates', ['id' => $template->id, 'name' => 'Draft', 'utm_source' => 'draft']);
    }

    public function test_template_input_is_validated(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();

        $this->actingInWorkspace($owner, $workspace)
            ->post(route('utm-templates.store'), ['name' => '', 'utm_source' => ''])
            ->assertSessionHasErrors(['name', 'parameters']);

        $this->actingInWorkspace($owner, $workspace)
            ->post(route('utm-templates.store'), [
                'name' => str_repeat('n', 121),
                'utm_campaign' => str_repeat('c', 251),
                'utm_term' => ['array'],
            ])
            ->assertSessionHasErrors(['name', 'utm_campaign', 'utm_term']);

        $this->assertDatabaseCount('utm_templates', 0);
    }

    public function test_deleting_a_workspace_deletes_its_templates(): void
    {
        [$workspace, $owner] = $this->workspaceWithOwner();
        $this->workspaceFor($owner, 'Second');
        $this->template($workspace, 'Newsletter', ['utm_source' => 'newsletter']);

        $this->actingInWorkspace($owner, $workspace)
            ->delete(route('workspaces.destroy', $workspace))
            ->assertRedirect();

        $this->assertDatabaseCount('utm_templates', 0);
    }

    private function insertDuplicateWhileSaving(Workspace $workspace, string $name): void
    {
        UtmTemplate::saving(function () use ($workspace, $name): void {
            UtmTemplate::withoutEvents(fn () => UtmTemplate::create([
                'workspace_id' => $workspace->id,
                'name' => $name,
                'utm_source' => 'concurrent',
            ]));
        });
    }

    private function template(Workspace $workspace, string $name, array $values): UtmTemplate
    {
        return UtmTemplate::create(['workspace_id' => $workspace->id, 'name' => $name, ...$values]);
    }
}
