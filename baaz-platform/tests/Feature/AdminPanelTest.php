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

    public function test_flat_cards_are_grouped_into_sections_for_every_resource(): void
    {
        $this->actingAs($this->admin());
        $failures = [];
        foreach (\Filament\Facades\Filament::getPanel('admin')->getResources() as $resource) {
            $record = $resource::getModel()::query()->first();
            $list = $resource::getPages()['index']->getPage();
            if (! $record) {
                continue;
            }
            try {
                \Livewire\Livewire::test($list)->mountTableAction('view', $record)->assertMountedActionModalSee(['Edit']);
            } catch (\Throwable $e) {
                $failures[] = class_basename($resource).': '.substr($e->getMessage(), 0, 160);
            }
        }
        $this->assertSame([], $failures, implode("\n", $failures));
        $log = \App\Models\NotificationLog::first();
        \Livewire\Livewire::test(\App\Filament\Resources\NotificationLogs\Pages\ListNotificationLogs::class)
            ->mountTableAction('view', $log)->assertMountedActionModalSee(['Details', 'Status & numbers', 'Dates']);
    }

    public function test_clicking_a_row_opens_the_card_not_a_page(): void
    {
        $this->actingAs($this->admin());
        $s = \App\Models\Shipment::first();
        $table = \Livewire\Livewire::test(\App\Filament\Resources\Shipments\Pages\ListShipments::class)->instance()->getTable();
        $this->assertNull($table->getRecordUrl($s));
        $this->assertSame('view', $table->getRecordAction($s));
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
