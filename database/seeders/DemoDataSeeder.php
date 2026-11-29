<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintLog;
use App\Models\Flat;
use App\Models\Notice;
use App\Models\Society;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample bills, notices, complaints and one tenant contact for the Lotus Orchid demo society.
 * Safe to re-run: it only adds what is missing.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $society = Society::where('name', DemoSocietySeeder::DEMO_NAME)->first();

        if (! $society) {
            return;
        }

        $admin = User::where('email', 'admin@societymanager.org')->first();
        $staff = User::where('email', 'maintenance.lead@societymanager.org')->first();
        $ramesh = User::where('email', 'ramesh.patel@gmail.com')->first();
        $flats = Flat::where('society_id', $society->id)->whereNotNull('owner_id')->orderBy('id')->get();

        // Bills: two months ago (all paid), last month (mixed), this month (unpaid).
        foreach ([2, 1, 0] as $monthsAgo) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);

            foreach ($flats as $index => $flat) {
                if (Bill::where('flat_id', $flat->id)->whereDate('billing_month', $month)->exists()) {
                    continue;
                }

                $bill = new Bill([
                    'flat_id' => $flat->id,
                    'bill_number' => Bill::makeNumber($society->id, $flat->id, $month),
                    'billing_month' => $month,
                    'amount' => $flat->maintenance_amount,
                    'due_date' => $month->copy()->addDays(14),
                    'status' => Bill::STATUS_UNPAID,
                ]);
                $bill->society_id = $society->id;

                $paid = $monthsAgo === 2 || ($monthsAgo === 1 && $index % 3 !== 0);
                if ($paid) {
                    $bill->status = Bill::STATUS_PAID;
                    $bill->transaction_reference = 'UPI'.$month->format('ym').str_pad((string) $flat->id, 6, '0', STR_PAD_LEFT);
                    $bill->paid_at = $month->copy()->addDays(8 + $index % 5);
                    $bill->reviewed_by = $admin?->id;
                    $bill->reviewed_at = $bill->paid_at;
                } elseif ($monthsAgo === 1 && $index === 3) {
                    // One submission waiting for the Admin to review.
                    $bill->status = Bill::STATUS_PENDING_REVIEW;
                    $bill->transaction_reference = 'NEFT'.$month->format('ym').'000'.$flat->id;
                    $bill->proof_submitted_at = now()->subDays(2);
                }

                $bill->save();
            }
        }

        if (Notice::where('society_id', $society->id)->doesntExist()) {
            $notices = [
                ['Annual General Meeting on Sunday', 'meeting', 'important', true, 'The Annual General Meeting will be held in the clubhouse at 10:30 AM this Sunday. The agenda covers the audited accounts, the lift modernisation proposal and election of the new committee. All flat owners are requested to attend.', $admin, 2],
                ['Water tank cleaning - supply interruption', 'maintenance', 'urgent', true, 'Overhead and underground tanks will be cleaned on Thursday. Water supply will be unavailable from 10 AM to 4 PM. Please store water in advance.', $staff, 1],
                ['Maintenance bills for this month are generated', 'billing', 'normal', false, 'Monthly maintenance bills are now available in the portal. Please pay by the 15th and submit your transaction reference or a payment screenshot for review.', $admin, 4],
                ['Diwali celebration and rangoli competition', 'event', 'normal', false, 'Join us in the central lawn for the Diwali get-together. Children can register for the rangoli competition at the society office.', $admin, 9],
                ['Visitor entry through the app-enabled gate only', 'security', 'important', false, 'For everyone\'s safety, security staff will register all visitors at Gate 1. Please inform the gate in advance about expected guests and deliveries.', $staff, 14],
            ];

            foreach ($notices as [$title, $category, $priority, $pinned, $content, $author, $daysAgo]) {
                $notice = new Notice([
                    'user_id' => $author?->id,
                    'title' => $title,
                    'category' => $category,
                    'priority' => $priority,
                    'content' => $content,
                    'is_pinned' => $pinned,
                    'published_at' => now()->subDays($daysAgo),
                ]);
                $notice->society_id = $society->id;
                $notice->save();
            }
        }

        if ($ramesh && Complaint::where('society_id', $society->id)->doesntExist()) {
            $rameshFlat = $flats->firstWhere('owner_id', $ramesh->id);
            $other = $flats->firstWhere('owner_id', '!=', $ramesh->id);

            $complaints = [
                [$ramesh, $rameshFlat, 'plumbing', 'high', 'Leakage in bathroom ceiling', 'Water is seeping through the bathroom ceiling, probably from the flat above. It gets worse in the mornings.', [['submitted', 'Request submitted.', $ramesh], ['in_progress', 'Plumber scheduled for tomorrow morning.', $staff]]],
                [$ramesh, $rameshFlat, 'lift', 'medium', 'Lift in A wing stops between floors', 'The A-wing lift halted between the 2nd and 3rd floor twice this week.', [['submitted', 'Request submitted.', $ramesh], ['in_progress', 'Lift vendor informed.', $staff], ['resolved', 'Door sensor replaced by the vendor; lift tested.', $staff]]],
                [$other?->owner, $other, 'parking', 'low', 'Unknown vehicle in my parking slot', 'A white hatchback has been parked in my allotted slot for two days.', [['submitted', 'Request submitted.', $other?->owner]]],
            ];

            foreach ($complaints as [$resident, $flat, $category, $priority, $subject, $description, $logs]) {
                if (! $resident) {
                    continue;
                }

                $last = end($logs);
                $complaint = new Complaint([
                    'user_id' => $resident->id,
                    'flat_id' => $flat?->id,
                    'assigned_to' => count($logs) > 1 ? $staff?->id : null,
                    'category' => $category,
                    'priority' => $priority,
                    'subject' => $subject,
                    'description' => $description,
                    'status' => $last[0],
                    'resolution' => $last[0] === 'resolved' ? $last[1] : null,
                    'resolved_at' => $last[0] === 'resolved' ? now()->subDay() : null,
                ]);
                $complaint->society_id = $society->id;
                $complaint->save();

                foreach ($logs as [$status, $note, $by]) {
                    ComplaintLog::create(['complaint_id' => $complaint->id, 'user_id' => $by?->id, 'status' => $status, 'note' => $note]);
                }
            }
        }

        // One rented flat so the tenancy screens have a record to show.
        $rented = $flats->firstWhere('flat_number', '201');
        if ($rented && Tenant::where('flat_id', $rented->id)->doesntExist()) {
            $tenant = new Tenant([
                'flat_id' => $rented->id,
                'name' => 'Karan Malhotra',
                'email' => 'karan.malhotra@example.com',
                'phone' => '9811100011',
                'lease_start' => now()->subMonths(5)->startOfMonth(),
                'lease_end' => now()->addMonths(6)->endOfMonth(),
            ]);
            $tenant->society_id = $society->id;
            $tenant->save();
            $rented->update(['occupancy' => 'rented']);
        }
    }
}
