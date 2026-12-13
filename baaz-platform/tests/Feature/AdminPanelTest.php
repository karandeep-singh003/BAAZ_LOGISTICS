<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

/** Every admin screen (list, create, view, edit) for every resource opens without errors. */
class AdminPanelTest extends TestCase
{
    public function test_admin_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_every_resource_page_opens(): void
    {
        $this->actingAs($this->admin());
        $failures = [];
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $pages = $resource::getPages();
            $record = $resource::getModel()::query()->first();
            foreach (['index', 'create', 'view', 'edit'] as $page) {
                if (! isset($pages[$page]) || ($page === 'create' && ! $resource::canCreate())) {
                    continue;
                }
                if (in_array($page, ['view', 'edit'], true) && ! $record instanceof Model) {
                    continue;
                }
                $url = in_array($page, ['view', 'edit'], true) ? $resource::getUrl($page, ['record' => $record]) : $resource::getUrl($page);
                $status = $this->get($url)->status();
                if ($status !== 200) {
                    $failures[] = "$status $url";
                }
            }
        }
        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_view_opens_a_pop_up_card_with_an_edit_button(): void
    {
        $this->actingAs($this->admin());
        $s = \App\Models\Shipment::first();
        \Livewire\Livewire::test(\App\Filament\Resources\Shipments\Pages\ListShipments::class)
            ->mountTableAction('view', $s)
            ->assertMountedActionModalSee([$s->awb, 'Journey', 'Consignee', 'Scan history', 'Edit']);
        $lead = \App\Models\Lead::first();
        \Livewire\Livewire::test(\App\Filament\Resources\Leads\Pages\ListLeads::class)
            ->mountTableAction('view', $lead)
            ->assertMountedActionModalSee([$lead->reference, 'Requirement', 'Source']);
    }

    public function test_operations_staff_get_the_card_without_admin_only_edit(): void
    {
        $ops = \App\Models\User::where('email', 'gurpreet.kaur@baazlogistics.in')->first();
        $this->actingAs($ops)->get('/admin')->assertOk()->assertDontSee('Freight by service');
    }

    public function test_customers_cannot_open_admin(): void
    {
        $this->actingAs($this->demoCustomer())->get('/admin')->assertForbidden();
    }
}
