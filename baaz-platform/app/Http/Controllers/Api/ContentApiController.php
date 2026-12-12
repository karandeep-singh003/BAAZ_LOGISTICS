<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CaseStudy;
use App\Models\Certification;
use App\Models\Industry;
use App\Models\JobOpening;
use App\Models\Leader;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Headless CMS read API: the same content the website renders, as JSON, in any language
 * (?lang=hi). Marketing edits it in the admin panel; apps and other front-ends read it here.
 */
class ContentApiController extends Controller
{
    public function index(Request $request, string $type): JsonResponse
    {
        $lang = in_array($request->query('lang'), array_keys(config('baaz.locales')), true) ? $request->query('lang') : 'en';
        app()->setLocale($lang);

        $rows = match ($type) {
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'industries' => Industry::where('is_active', true)->orderBy('sort')->get(),
            'case-studies' => CaseStudy::with('industry:id,slug')->where('is_active', true)->latest('published_on')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('city')->get(),
            'certifications' => Certification::where('is_active', true)->orderBy('sort')->get(),
            'leaders' => Leader::orderBy('sort')->get(),
            'jobs' => JobOpening::where('is_active', true)->latest('posted_on')->get(),
        };

        $data = $rows->map(function ($m) {
            $arr = $m->toArray();
            foreach ($m->translatable ?? [] as $attr) {
                $arr[$attr] = $m->getTranslation($attr, app()->getLocale(), true);
            }

            return $arr;
        });

        return response()->json(['lang' => $lang, 'count' => $data->count(), 'data' => $data])
            ->setPublic()->setMaxAge(300);
    }
}
