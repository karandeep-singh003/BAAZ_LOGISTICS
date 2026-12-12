<?php

namespace App\Services\Integrations;

use App\Models\Lead;
use App\Models\Shipment;
use Illuminate\Support\Facades\Log;

/**
 * Integration seams for enterprise systems. Each method is called at the right moment by the
 * application already; switch the driver in .env (CRM_DRIVER, ERP_DRIVER, TMS_DRIVER) and
 * implement the matching branch to go live. With "none", calls are recorded to the log only.
 *
 *  CRM (Zoho / HubSpot / Salesforce): push every new lead with its score and UTM attribution.
 *  ERP (SAP / Tally / Oracle):        push invoices + payments for accounting.
 *  TMS / WMS:                         receive bookings, send status events back (see API webhooks).
 */
class Connectors
{
    public function pushLead(Lead $lead): void
    {
        $driver = config('baaz.integrations.crm_driver', 'none');
        match ($driver) {
            // 'zoho' => $this->zoho()->createLead($lead),
            // 'hubspot' => $this->hubspot()->upsertContactAndDeal($lead),
            // 'salesforce' => $this->salesforce()->createLead($lead),
            default => Log::info('[CRM:none] lead ready to sync', ['reference' => $lead->reference, 'grade' => $lead->grade]),
        };
    }

    public function pushBooking(Shipment $shipment): void
    {
        $driver = config('baaz.integrations.tms_driver', 'none');
        match ($driver) {
            default => Log::info('[TMS:none] booking ready to sync', ['awb' => $shipment->awb]),
        };
    }
}
