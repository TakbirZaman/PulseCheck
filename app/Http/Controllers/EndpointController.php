<?php

namespace App\Http\Controllers;

use App\Models\Endpoint;
use App\Support\PublicUrlValidator;
use Illuminate\Http\Request;
use InvalidArgumentException;

class EndpointController extends Controller
{
    private function authorizeOwner(Request $request, Endpoint $endpoint): void
    {
        abort_unless((int) $endpoint->user_id === (int) $request->user()->id, 404);
    }

    private function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255', function ($attribute, $value, $fail) {
                try {
                    PublicUrlValidator::assertSafe($value);
                } catch (InvalidArgumentException $exception) {
                    $fail($exception->getMessage());
                }
            }],
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE,HEAD,OPTIONS'],
            'expected_status_code' => ['required', 'integer', 'min:100', 'max:599'],
            'timeout' => ['required', 'integer', 'min:1', 'max:30'],
            'interval_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function index(Request $request)
    {
        $endpoints = $request->user()->endpoints()
            ->with('latestPingLog')->orderBy('name')->get();
        return view('endpoints.index', compact('endpoints'));
    }

    public function create()
    {
        return view('endpoints.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $request->user()->endpoints()->create($validated);

        return redirect()->route('endpoints.index')->with('success', 'Endpoint created successfully.');
    }

    public function show(Request $request, Endpoint $endpoint)
    {
        $this->authorizeOwner($request, $endpoint);
        $endpoint->load('latestPingLog');
        $pingLogs = $endpoint->pingLogs()->orderByDesc('pinged_at')->paginate(20);

        $latest = $endpoint->latestPingLog;
        $isUp = $latest && $latest->is_success;
        $recentLogs = $endpoint->pingLogs()->orderByDesc('pinged_at')->limit(30)->get()->reverse()->values();
        $avgResponseTime = $recentLogs->where('is_success', true)->pluck('response_time_ms')->avg();
        $uptimePercentage = $recentLogs->isNotEmpty()
            ? round($recentLogs->where('is_success', true)->count() / $recentLogs->count() * 100, 1)
            : 0;

        return view('endpoints.show', compact('endpoint', 'pingLogs', 'latest', 'isUp', 'avgResponseTime', 'uptimePercentage', 'recentLogs'));
    }

    public function edit(Request $request, Endpoint $endpoint)
    {
        $this->authorizeOwner($request, $endpoint);
        return view('endpoints.edit', compact('endpoint'));
    }

    public function update(Request $request, Endpoint $endpoint)
    {
        $this->authorizeOwner($request, $endpoint);
        $validated = $request->validate($this->validationRules());
        $validated['is_active'] = $request->boolean('is_active');
        $endpoint->update($validated);

        return redirect()->route('endpoints.index')->with('success', 'Endpoint updated successfully.');
    }

    public function destroy(Request $request, Endpoint $endpoint)
    {
        $this->authorizeOwner($request, $endpoint);
        $endpoint->delete();
        return redirect()->route('endpoints.index')->with('success', 'Endpoint deleted successfully.');
    }

    public function toggle(Request $request, Endpoint $endpoint)
    {
        $this->authorizeOwner($request, $endpoint);
        $endpoint->update(['is_active' => !$endpoint->is_active]);
        $status = $endpoint->is_active ? 'activated' : 'deactivated';
        return redirect()->back()->with('success', "Endpoint {$status} successfully.");
    }
}
