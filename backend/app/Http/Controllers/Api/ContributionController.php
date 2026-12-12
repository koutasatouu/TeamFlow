<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ContributionReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ContributionController extends Controller
{
    /** Every member's contribution. Optional period: ?from=YYYY-MM-DD&to=YYYY-MM-DD (inclusive). */
    public function index(Request $request, Project $project, ContributionReport $report): JsonResponse
    {
        Gate::authorize('view', $project);

        $period = $request->validate([
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = isset($period['from']) ? CarbonImmutable::parse($period['from']) : null;
        $to = isset($period['to']) ? CarbonImmutable::parse($period['to']) : null;

        return response()->json(['data' => $report->build($project, $from, $to)]);
    }
}
