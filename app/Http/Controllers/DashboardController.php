<?php

namespace App\Http\Controllers;

use App\Actions\Analytics\BuildAnalyticsReport;
use App\Actions\DestinationHealth\DestinationHealthPayload;
use App\Actions\Domains\DomainPayload;
use App\Actions\InviteLinks\InviteLinkPayload;
use App\Actions\Members\MemberRows;
use App\Actions\ShortLinks\LinksQuery;
use App\Actions\Workspaces\CurrentWorkspace;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Dns\DomainDnsTarget;
use App\Services\InstanceSettings;
use App\Services\ShortLinks\SmartRouting;
use App\Services\UpdateStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function overview(Request $request, CurrentWorkspace $current, BuildAnalyticsReport $reporter, LinksQuery $links, DomainPayload $domains): Response
    {
        $workspace = $current->require();
        $filters = AnalyticsFilters::fromRequest($request);

        return Inertia::render('Dashboard', [
            'domains' => $domains->forWorkspace($workspace),
            'folders' => $workspace->folders()->orderBy('name')->get(),
            'linkCounts' => $links->counts($workspace),
            'recentLinks' => $links->recent($workspace, 6),
            'analytics' => [
                'range' => ['preset' => $filters->range, 'bucket' => $filters->bucketUnit()],
                'summary' => $reporter->summary($workspace, $filters),
                'timeseries' => $reporter->timeseries($workspace, $filters),
                'top_links' => $reporter->topLinks($workspace, $filters, 5),
            ],
        ]);
    }

    public function links(Request $request, CurrentWorkspace $current, LinksQuery $links, DomainPayload $domains, SmartRouting $routing, DestinationHealthPayload $health): Response
    {
        $workspace = $current->require();
        $filters = $request->validate([...LinksQuery::rules(), 'link' => ['nullable', 'integer', 'min:1']]);
        $page = $links->paginate($workspace, $filters);
        $inspected = $links->inspected($workspace, $request->integer('link') ?: null, $filters);

        return Inertia::render('links/Index', [
            'domains' => $domains->forWorkspace($workspace),
            'folders' => $workspace->folders()->orderBy('name')->get(),
            'tags' => $workspace->tags()->orderBy('name')->get(),
            'utmTemplates' => $workspace->utmTemplates()->orderBy('name')->get(),
            'links' => $page->items(),
            'inspectedLink' => Inertia::always($inspected),
            'linksPagination' => LinksQuery::pagination($page),
            'filters' => LinksQuery::filterState($filters),
            'routingSchema' => $routing->editorPayload(),
            'destinationHealth' => $health->forLinks($workspace, $inspected ? [...$page->items(), $inspected] : $page->items()),
        ]);
    }

    public function domains(CurrentWorkspace $current, DomainPayload $domains): Response
    {
        return Inertia::render('settings/domains/Index', [
            'domains' => $domains->forWorkspace($current->require()),
        ]);
    }

    public function members(Request $request, CurrentWorkspace $current): Response
    {
        $workspace = $current->require();

        return Inertia::render('settings/members/Index', [
            'members' => MemberRows::for($workspace),
            'inviteLinks' => $request->user()->can('manage', $workspace) ? InviteLinkPayload::active($workspace) : [],
        ]);
    }

    public function settings(Request $request, CurrentWorkspace $current, InstanceSettings $settings, UpdateStatus $updates, DomainDnsTarget $target): Response
    {
        $current->require();
        $isAdmin = $request->user()->can('administer-instance');

        return Inertia::render('settings/Index', [
            'settings' => $isAdmin ? $settings->all() : [],
            'updateStatus' => $isAdmin ? $updates->get() : null,
            'managedDnsTarget' => $isAdmin && $target->isManagedByEdge() ? $target->value() : null,
        ]);
    }
}
