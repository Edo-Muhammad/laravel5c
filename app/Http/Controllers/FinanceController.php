<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Models\User;
use App\Services\OwnerFinance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private OwnerFinance $finance) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('finance.index', [
            'payouts' => Payout::visibleTo($user)->with('owner')
                ->when($request->status, fn ($query, $status) => $query->where('status', $status))
                ->latest('id')->paginate(10)->withQueryString(),
            'summary' => $user->isOwner() ? $this->finance->summary($user) : null,
            'owners' => $user->isAdmin()
                ? User::where('role', 'owner')->orderBy('name')->get()->map(fn (User $owner) => [$owner, $this->finance->summary($owner)])
                : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);
        $this->finance->request($request->user(), $request->validate([
            'amount' => ['required', 'integer', 'min:'.config('courtside.min_payout')],
            'bank_name' => ['required', 'string', 'max:60'],
            'account_number' => ['required', 'regex:/^[0-9]{6,30}$/'],
            'account_name' => ['required', 'string', 'max:100'],
        ]));

        return back()->with('success', 'Permintaan pencairan dikirim ke admin.');
    }

    /** Admin mencatat hasil; transfer uangnya dilakukan di luar aplikasi. */
    public function update(Request $request, Payout $payout): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(['transferred', 'rejected'])],
            'note' => ['nullable', 'required_if:status,rejected', 'string', 'max:255'],
        ]);
        $this->finance->process($payout, $request->user(), $data['status'], $data['note'] ?? null);

        return back()->with('success', 'Status pencairan diperbarui.');
    }
}
