<div class="soma-dashboard">
    <div class="soma-dashboard-intro">
        <div>
            <h2>Dashboard Overview</h2>
            <p>Students, attendance and finance at a glance.</p>
        </div>
        <span class="soma-dashboard-stamp">Updated {{ now()->format('M j, Y') }}</span>
    </div>

    <dl class="soma-stat-grid grid grid-cols-2 lg:grid-cols-4">
        <div>
            <dt>Total Students</dt>
            <dd>{{ $totalStudents }}</dd>
        </div>
        <div>
            <dt>Total Teachers</dt>
            <dd>{{ $totalTeachers }}</dd>
        </div>
        <div>
            <dt>Total Classes</dt>
            <dd>{{ $totalClasses }}</dd>
        </div>
        <div>
            <dt>Total Subjects</dt>
            <dd>{{ $totalSubjects }}</dd>
        </div>
    </dl>

    <div class="soma-dashboard-grid">
        <section class="soma-panel soma-panel-wide" aria-labelledby="dashboard-growth-heading">
            <div class="soma-panel-heading">
                <div>
                    <h3 id="dashboard-growth-heading">Student growth</h3>
                    <p>New student accounts over the last 6 months</p>
                </div>
                @if ($studentGrowth['added'] > 0)
                    <span class="soma-panel-badge">+{{ number_format($studentGrowth['added']) }} new</span>
                @endif
            </div>

            <x-charts.line-chart
                :labels="$studentGrowth['labels']"
                :values="$studentGrowth['values']"
                aria-label="New student accounts per month"
                empty-message="No students have been added in the last 6 months."
            />
        </section>

        <section class="soma-panel" aria-labelledby="dashboard-attendance-heading">
            <div class="soma-panel-heading">
                <div>
                    <h3 id="dashboard-attendance-heading">Attendance</h3>
                    <p>Attendance mix for the last 30 days</p>
                </div>
            </div>

            <x-charts.donut-chart
                :segments="$attendanceSummary['segments']"
                :center-value="$attendanceSummary['total'] > 0 ? $attendanceSummary['rate'].'%' : null"
                center-label="attended"
                empty-message="No attendance recorded in the last 30 days."
            />
        </section>

        <section class="soma-panel soma-panel-wide" aria-labelledby="dashboard-finance-heading">
            <div class="soma-panel-heading">
                <div>
                    <h3 id="dashboard-finance-heading">Fee collection</h3>
                    <p>Invoiced versus collected over the last 6 months</p>
                </div>
                @if ($feeCollection['hasData'])
                    <span class="soma-panel-badge">{{ number_format($feeCollection['collected']) }} collected</span>
                @endif
            </div>

            <x-charts.bar-chart
                :labels="$feeCollection['labels']"
                :series="$feeCollection['series']"
                aria-label="Invoiced and collected amounts per month"
                empty-message="No invoices or payments have been recorded yet."
            />

            <dl class="soma-panel-stats">
                <div>
                    <dt>Collected (6 mo)</dt>
                    <dd>{{ number_format($feeCollection['collected']) }}</dd>
                </div>
                <div>
                    <dt>Invoiced (6 mo)</dt>
                    <dd>{{ number_format($feeCollection['invoiced']) }}</dd>
                </div>
                <div>
                    <dt>Outstanding</dt>
                    <dd>{{ number_format($feeCollection['outstanding']) }}</dd>
                </div>
            </dl>
        </section>

        <section class="soma-panel" aria-labelledby="dashboard-distribution-heading">
            <div class="soma-panel-heading">
                <div>
                    <h3 id="dashboard-distribution-heading">{{ $studentDistribution['title'] }}</h3>
                    <p>{{ $studentDistribution['caption'] }}</p>
                </div>
            </div>

            <x-charts.rank-list
                :items="$studentDistribution['items']"
                empty-message="No enrollments have been recorded yet."
            />
        </section>
    </div>
</div>
