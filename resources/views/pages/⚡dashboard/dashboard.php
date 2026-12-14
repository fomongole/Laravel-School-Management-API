<?php

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.admin')] class extends Component
{
    public function render()
    {
        $user = auth()->user();

        // Super-admins have no school_id. Counting with `where('school_id', null)` would
        // silently return zero for every tile, so they get platform-wide totals instead.
        $scope = fn ($query) => $user->role === UserRole::SUPER_ADMIN
            ? $query
            : $query->where('school_id', $user->school_id);

        return $this->view([
            'totalStudents' => $scope(User::where('role', UserRole::STUDENT))->count(),
            'totalTeachers' => $scope(User::where('role', UserRole::TEACHER))->count(),
            'totalClasses' => $scope(SchoolClass::query())->count(),
            'totalSubjects' => $scope(Subject::query())->count(),
            'studentGrowth' => $this->studentGrowth($user),
            'attendanceSummary' => $this->attendanceSummary($user),
            'feeCollection' => $this->feeCollection($user),
            'studentDistribution' => $this->studentDistribution($user),
        ]);
    }

    /**
     * New student accounts per month for the last six months.
     *
     * @return array{labels: array<int, string>, values: array<int, int>, added: int}
     */
    private function studentGrowth(User $user): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        $counts = $this->scopeToSchool(
            User::query()
                ->where('role', UserRole::STUDENT)
                ->where('created_at', '>=', $start),
            $user,
        )
            ->get(['created_at'])
            ->groupBy(fn (User $student) => $student->created_at->format('Y-m'))
            ->map(fn (Collection $students) => $students->count());

        $labels = [];
        $values = [];

        for ($monthsAgo = 5; $monthsAgo >= 0; $monthsAgo--) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $labels[] = $month->format('M');
            $values[] = (int) $counts->get($month->format('Y-m'), 0);
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'added' => array_sum($values),
        ];
    }

    /**
     * Attendance mix for the last 30 days.
     *
     * @return array{total: int, rate: int, segments: array<int, array{label: string, value: int, color: string}>}
     */
    private function attendanceSummary(User $user): array
    {
        $query = AttendanceRecord::query()
            ->where('date', '>=', now()->subDays(29)->startOfDay());

        if ($user->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $user->school_id);
        }

        $counts = $query
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn (AttendanceRecord $record) => [
                $record->status->value => (int) $record->total,
            ]);

        $present = $counts->get('present', 0);
        $late = $counts->get('late', 0);
        $absent = $counts->get('absent', 0);
        $excused = $counts->get('excused', 0);
        $total = $present + $late + $absent + $excused;

        return [
            'total' => $total,
            'rate' => $total > 0 ? (int) round((($present + $late) / $total) * 100) : 0,
            'segments' => [
                ['label' => 'Present', 'value' => $present, 'color' => 'var(--color-brand-600)'],
                ['label' => 'Late', 'value' => $late, 'color' => 'var(--color-warning-500)'],
                ['label' => 'Absent', 'value' => $absent, 'color' => 'var(--color-danger-500)'],
                ['label' => 'Excused', 'value' => $excused, 'color' => 'var(--color-gray-300)'],
            ],
        ];
    }

    /**
     * Invoiced versus collected amounts per month for the last six months.
     *
     * @return array{labels: array<int, string>, series: array<int, array{label: string, color: string, values: array<int, float>}>, invoiced: float, collected: float, outstanding: float, hasData: bool}
     */
    private function feeCollection(User $user): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        $invoices = Invoice::query()->where('created_at', '>=', $start);
        $payments = Payment::query()->where('paid_at', '>=', $start);

        if ($user->role !== UserRole::SUPER_ADMIN) {
            $invoices->where('school_id', $user->school_id);
            $payments->whereHas('invoice', fn (Builder $query) => $query->where('school_id', $user->school_id));
        }

        $invoicedByMonth = $invoices
            ->get(['created_at', 'total_amount'])
            ->groupBy(fn (Invoice $invoice) => $invoice->created_at->format('Y-m'))
            ->map(fn (Collection $invoices) => (float) $invoices->sum('total_amount'));

        $collectedByMonth = $payments
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (Payment $payment) => $payment->paid_at->format('Y-m'))
            ->map(fn (Collection $payments) => (float) $payments->sum('amount'));

        $labels = [];
        $invoiced = [];
        $collected = [];

        for ($monthsAgo = 5; $monthsAgo >= 0; $monthsAgo--) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $key = $month->format('Y-m');
            $labels[] = $month->format('M');
            $invoiced[] = (float) $invoicedByMonth->get($key, 0);
            $collected[] = (float) $collectedByMonth->get($key, 0);
        }

        $outstandingQuery = Invoice::query()->whereIn('status', [
            InvoiceStatus::UNPAID->value,
            InvoiceStatus::PARTIAL->value,
        ]);

        if ($user->role !== UserRole::SUPER_ADMIN) {
            $outstandingQuery->where('school_id', $user->school_id);
        }

        $outstanding = (float) $outstandingQuery
            ->selectRaw('coalesce(sum(total_amount - amount_paid), 0) as balance')
            ->value('balance');

        return [
            'labels' => $labels,
            'series' => [
                ['label' => 'Invoiced', 'color' => 'var(--color-brand-200)', 'values' => $invoiced],
                ['label' => 'Collected', 'color' => 'var(--color-brand-600)', 'values' => $collected],
            ],
            'invoiced' => array_sum($invoiced),
            'collected' => array_sum($collected),
            'outstanding' => $outstanding,
            'hasData' => array_sum($invoiced) > 0 || array_sum($collected) > 0,
        ];
    }

    /**
     * Student counts per class (school admin) or per school (super admin).
     *
     * @return array{title: string, caption: string, items: array<int, array{label: string, value: int}>}
     */
    private function studentDistribution(User $user): array
    {
        if ($user->role === UserRole::SUPER_ADMIN) {
            $rows = User::query()
                ->join('schools', 'schools.id', '=', 'users.school_id')
                ->where('users.role', UserRole::STUDENT->value)
                ->selectRaw('schools.name as label, count(*) as total')
                ->groupBy('schools.id', 'schools.name')
                ->orderByDesc('total')
                ->limit(6)
                ->get();

            return [
                'title' => 'Students by school',
                'caption' => 'Largest schools by student count',
                'items' => $this->rankRows($rows),
            ];
        }

        $rows = DB::table('enrollments')
            ->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
            ->where('school_classes.school_id', $user->school_id)
            ->where('enrollments.status', 'active')
            ->selectRaw('school_classes.name as label, count(*) as total')
            ->groupBy('school_classes.id', 'school_classes.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return [
            'title' => 'Students by class',
            'caption' => 'Active enrollments per class',
            'items' => $this->rankRows($rows),
        ];
    }

    private function scopeToSchool(Builder $query, User $user): Builder
    {
        if ($user->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $user->school_id);
        }

        return $query;
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    private function rankRows(Collection $rows): array
    {
        return $rows
            ->map(fn ($row) => ['label' => (string) $row->label, 'value' => (int) $row->total])
            ->all();
    }
};
