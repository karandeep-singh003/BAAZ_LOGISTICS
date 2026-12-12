<?php

namespace App\Services;

use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * WhatsApp + SMS alerts.
 *
 * NOTIFY_DRIVER=log  (default) every message is written to notification_logs and nothing leaves the server.
 * NOTIFY_DRIVER=live the WhatsApp Cloud API / SMS gateway is called with the keys from .env.
 *
 * Templates must be pre-approved in WhatsApp Business Manager and registered on the DLT portal for SMS
 * (India); the template names below are the ones to register.
 */
class Notifier
{
    public const TEMPLATES = [
        'shipment_booked' => 'Your BAAZ shipment {awb} from {origin} to {destination} is booked. Track: {link}',
        'shipment_picked_up' => 'Shipment {awb} has been picked up and is on its way to {destination}.',
        'shipment_out_for_delivery' => 'Shipment {awb} is out for delivery today. Please keep the invoice ready.',
        'shipment_delivered' => 'Shipment {awb} was delivered on {date}. POD is available in your BAAZ portal.',
        'pickup_confirmed' => 'Pickup {reference} is confirmed for {date} ({slot}). Our executive will call before arrival.',
        'lead_received' => 'Thank you {name}. Your BAAZ enquiry {reference} is with our sales team; we will call you within 2 working hours.',
        'application_received' => 'Namaste {name}, BAAZ ne aapki application {reference} receive kar li hai. Hum jald call karenge.',
    ];

    public function whatsapp(string $to, string $template, array $vars = [], ?Model $about = null): NotificationLog
    {
        return $this->dispatch('whatsapp', $to, $template, $vars, $about);
    }

    public function sms(string $to, string $template, array $vars = [], ?Model $about = null): NotificationLog
    {
        return $this->dispatch('sms', $to, $template, $vars, $about);
    }

    public static function render(string $template, array $vars): string
    {
        $text = self::TEMPLATES[$template] ?? $template;
        foreach ($vars as $k => $v) {
            $text = str_replace('{'.$k.'}', (string) $v, $text);
        }

        return $text;
    }

    private function dispatch(string $channel, string $to, string $template, array $vars, ?Model $about): NotificationLog
    {
        $driver = config('baaz.integrations.notify_driver', 'log');
        $log = new NotificationLog([
            'channel' => $channel,
            'recipient' => $to,
            'template' => $template,
            'payload' => ['vars' => $vars, 'text' => self::render($template, $vars)],
            'driver' => $driver,
            'status' => 'logged',
        ]);
        if ($about) {
            $log->notifiable()->associate($about);
        }

        if ($driver === 'live') {
            try {
                $channel === 'whatsapp' ? $this->sendWhatsapp($to, $template, $vars) : $this->sendSms($to, $template, $vars);
                $log->status = 'sent';
            } catch (Throwable $e) {
                $log->status = 'failed';
                $log->error = $e->getMessage();
            }
        }

        $log->save();

        return $log;
    }

    /** WhatsApp Cloud API: template message. Requires an approved template with the same name. */
    private function sendWhatsapp(string $to, string $template, array $vars): void
    {
        $cfg = config('baaz.integrations.whatsapp');
        if (empty($cfg['token']) || empty($cfg['phone_number_id'])) {
            throw new \RuntimeException('WhatsApp keys are not configured.');
        }
        Http::withToken($cfg['token'])->post("https://graph.facebook.com/v20.0/{$cfg['phone_number_id']}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => preg_replace('/\D/', '', $to),
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => 'en'],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], array_values($vars)),
                ]],
            ],
        ])->throw();
    }

    /** MSG91 flow API (DLT-registered template). */
    private function sendSms(string $to, string $template, array $vars): void
    {
        $cfg = config('baaz.integrations.sms');
        if (empty($cfg['auth_key'])) {
            throw new \RuntimeException('SMS keys are not configured.');
        }
        Http::withHeaders(['authkey' => $cfg['auth_key']])->post('https://control.msg91.com/api/v5/flow/', [
            'template_id' => $template,
            'short_url' => 0,
            'recipients' => [array_merge(['mobiles' => preg_replace('/\D/', '', $to)], $vars)],
        ])->throw();
    }
}
