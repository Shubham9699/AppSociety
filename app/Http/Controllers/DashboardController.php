<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureSocietyContext;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\Flat;
use App\Models\Notice;
use App\Models\Society;
use App\Models\User;
use App\Services\SocietyContext;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, SocietyContext $context)
    {
        $user = $request->user();
        $society = $context->society();

        if ($user->isSuperAdmin() && (! $society || ! $society->isActive())) {
            $request->session()->forget(SocietyContext::SESSION_KEY);

            return $this->platform();
        }

        // Society users on a suspended/pending society are signed out by the 'society' middleware
        // on their next workspace request; the dashboard applies the same rule.
        if (! $user->isSuperAdmin() && (! $society || ! $society->isActive() || $user->status !== 'active')) {
            return app(EnsureSocietyContext::class)->handle($request, fn () => abort(403));
        }

        return $user->isResident() ? $this->resident($user) : $this->team($user, $society);
    }

    protected function platform()
    {
        $societies = Society::withCount('users')->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('name')->get();

        return view('dashboard.super', [
            'societies' => $societies,
            'counts' => [
                'pending' => $societies->where('status', Society::STATUS_PENDING)->count(),
                'active' => $societies->where('status', Society::STATUS_ACTIVE)->count(),
                'suspended' => $societies->where('status', Society::STATUS_SUSPENDED)->count(),
                'users' => User::where('role', '!=', User::ROLE_SUPER_ADMIN)->count(),
            ],
            'activity' => ActivityLog::with(['user', 'society'])->latest('id')->limit(12)->get(),
        ]);
    }

    protected function team(User $user, Society $society)
    {
        $canSeeMoney = $user->isManager();
        $metrics = [
            'open_complaints' => Complaint::whereIn('status', ['submitted', 'in_progress'])->count(),
            'notices' => Notice::count(),
        ];

        if (! $user->isStaff()) {
            $metrics['residents'] = User::inSociety($society->id)->where('role', User::ROLE_RESIDENT)->count();
            $metrics['flats'] = Flat::count();
        }

        if ($canSeeMoney) {
            $metrics['outstanding'] = Bill::where('status', '!=', Bill::STATUS_PAID)->sum('amount');
            $metrics['collected_month'] = Bill::where('status', Bill::STATUS_PAID)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
            $metrics['pending_review'] = Bill::where('status', Bill::STATUS_PENDING_REVIEW)->count();
        }

        return view('dashboard.society', [
            'society' => $society,
            'metrics' => $metrics,
            'canSeeMoney' => $canSeeMoney,
            'notices' => Notice::with('author')->orderByDesc('is_pinned')->latest('published_at')->limit(5)->get(),
            'complaints' => Complaint::with(['resident', 'flat'])->latest('id')->limit(6)->get(),
            'pendingBills' => $canSeeMoney
                ? Bill::with('flat.owner')->where('status', Bill::STATUS_PENDING_REVIEW)->latest('proof_submitted_at')->limit(6)->get()
                : collect(),
        ]);
    }

    protected function resident(User $user)
    {
        $flats = Flat::with('tenant')->where('owner_id', $user->id)->orderBy('wing')->orderBy('flat_number')->get();
        $bills = Bill::with('flat')->whereIn('flat_id', $flats->pluck('id'))->orderByDesc('billing_month')->get();

        return view('dashboard.resident', [
            'flats' => $flats,
            'dueBills' => $bills->where('status', '!=', Bill::STATUS_PAID)->values(),
            'outstanding' => $bills->where('status', '!=', Bill::STATUS_PAID)->sum('amount'),
            'paidCount' => $bills->where('status', Bill::STATUS_PAID)->count(),
            'complaints' => Complaint::where('user_id', $user->id)->latest('id')->limit(5)->get(),
            'openComplaints' => Complaint::where('user_id', $user->id)->whereIn('status', ['submitted', 'in_progress'])->count(),
            'notices' => Notice::with('author')->orderByDesc('is_pinned')->latest('published_at')->limit(5)->get(),
        ]);
    }
}
