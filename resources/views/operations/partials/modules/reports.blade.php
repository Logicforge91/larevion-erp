<main id="main-content" class="content operations-content operations-content--reports">
    <div class="operations-page operations-report-center" data-report-center>
        <div class="operations-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><strong>Report Center</strong></div>

        <section class="operations-page-heading">
            <div>
                <span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-chart"/></svg>{{ $moduleConfig['label'] }} management</span>
                <h1>{{ $screen === 'categories' ? 'Report Center' : $screenConfig['title'] }}</h1>
                <p>Explore academic, administrative and financial reports with consistent filters, visual summaries and permission-aware exports.</p>
            </div>
            <div class="operations-heading-actions">
                <button class="ui-button ui-button--outline" type="button" data-report-preview><svg class="icon icon-sm"><use href="#icon-report"/></svg>Preview</button>
                <button class="ui-button ui-button--outline" type="button" data-report-print><svg class="icon icon-sm"><use href="#icon-download"/></svg>Print</button>
                <button class="ui-button ui-button--primary" type="button" data-report-export="PDF"><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export report</button>
            </div>
        </section>

        <section class="operations-stat-grid" aria-label="Report center summary">
            @foreach ($stats as $stat)
                <article class="operations-stat-card"><div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>
            @endforeach
        </section>

        <section class="module-card operations-report-categories">
            <div class="module-card__heading"><div><h2>Available report categories</h2><p>Choose a reporting area to open its saved reports and output options.</p></div><span class="operations-report-count">{{ $screenConfig['title'] }} · {{ count($reportCategories) }} categories</span></div>
            <div class="operations-report-category-grid">
                @foreach ($reportCategories as $category)
                    <a class="operations-report-category operations-report-category--{{ $category['tone'] }} {{ $screen === $category['key'] ? 'is-selected' : '' }}" href="{{ route('school-admin.operations.screen', ['module' => 'reports', 'screen' => $category['key']]) }}"><span class="operations-report-category__icon"><svg class="icon"><use href="#icon-{{ $category['icon'] }}"/></svg></span><span class="operations-report-category__copy"><strong>{{ $category['title'] }}</strong><small>{{ $category['description'] }}</small><em>{{ $category['count'] }} <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></em></span></a>
                @endforeach
            </div>
        </section>

        <section class="module-card operations-report-filter-card" aria-labelledby="report-filters-heading">
            <div class="module-card__heading"><div><h2 id="report-filters-heading">Report filters</h2><p>Every report respects the selected date range, school scope and access permissions.</p></div><span class="operations-required-note">Use Apply to refresh preview data</span></div>
            <form class="operations-report-filters" data-report-filters>
                <label class="operations-field"><span>Date from <em>*</em></span><input type="date" value="2026-10-01" required data-report-filter="date_from"></label>
                <label class="operations-field"><span>Date to <em>*</em></span><input type="date" value="2026-10-21" required data-report-filter="date_to"></label>
                @foreach ($reportFilters as $filter)
                    <label class="operations-field"><span>{{ $filter['label'] }}</span><select data-report-filter="{{ $filter['key'] }}"><option value="">All {{ strtolower($filter['label']) }}</option>@foreach ($filter['options'] as $option)<option {{ $loop->first ? 'selected' : '' }}>{{ $option }}</option>@endforeach</select></label>
                @endforeach
                <div class="operations-report-filter-actions"><button class="ui-button ui-button--primary" type="submit"><svg class="icon icon-sm"><use href="#icon-check"/></svg>Apply filters</button><button class="ui-button ui-button--quiet" type="button" data-report-reset>Reset</button></div>
            </form>
            <div class="operations-report-active-filters" data-report-active-filters aria-live="polite"><span>Active filters</span><b data-filter-count>7 filters</b><button type="button" data-report-reset>Clear all</button></div>
        </section>

        <section class="operations-report-output-grid">
            <article class="module-card operations-report-chart-card"><div class="module-card__heading"><div><h2>Report visualization</h2><p>Attendance and collection trends · October 2026</p></div><select aria-label="Visualization type"><option>Bar chart</option><option>Line chart</option><option>Table</option></select></div><div class="operations-report-chart" role="img" aria-label="Monthly report values from June to November 2026"><div class="operations-report-chart__axis"><span>100%</span><span>75%</span><span>50%</span><span>25%</span><span>0%</span></div><div class="operations-report-chart__plot"><div class="operations-report-chart__grid"><i></i><i></i><i></i><i></i><i></i></div><div class="operations-report-bars"><span style="--value: 52%"><b>Jun</b></span><span style="--value: 67%"><b>Jul</b></span><span style="--value: 61%"><b>Aug</b></span><span style="--value: 78%"><b>Sep</b></span><span style="--value: 72%"><b>Oct</b></span><span style="--value: 86%"><b>Nov</b></span></div></div></div><div class="operations-report-chart-footer"><span><i class="operations-report-dot operations-report-dot--primary"></i>Selected report value</span><strong>86% <small>+8.4% vs last period</small></strong></div></article>
            <article class="module-card operations-report-output-card"><div class="module-card__heading"><div><h2>Output options</h2><p>Prepare a shareable report for authorized users.</p></div><svg class="icon operations-report-output-icon"><use href="#icon-download"/></svg></div><div class="operations-report-output-list"><button type="button" data-report-export="PDF"><span class="operations-report-output-list__icon operations-report-output-list__icon--red">PDF</span><span><strong>Portable document</strong><small>Branded print-ready report</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button><button type="button" data-report-export="CSV"><span class="operations-report-output-list__icon operations-report-output-list__icon--green">CSV</span><span><strong>Comma-separated values</strong><small>Filtered data for analysis</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button><button type="button" data-report-export="Excel"><span class="operations-report-output-list__icon operations-report-output-list__icon--blue">XLS</span><span><strong>Excel workbook</strong><small>Formatted sheets and totals</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div><div class="operations-report-access-note"><svg class="icon icon-sm"><use href="#icon-check"/></svg><span>Exports include only records visible to your school, branch and role scope.</span></div></article>
        </section>

        <section class="module-card operations-report-table-card"><div class="module-card__heading"><div><h2>Recent and saved reports</h2><p><span data-report-row-count>{{ count($rows) }}</span> reports match the current scope.</p></div><button class="ui-button ui-button--outline" type="button" data-report-save><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Save report view</button></div><div class="operations-report-table-wrap"><table class="data-table operations-report-table"><thead><tr><th>Report</th><th>Category / owner</th><th>Format</th><th>Last run</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>@foreach ($rows as $row)<tr data-report-row data-report-search="{{ strtolower(implode(' ', $row)) }}"><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td><x-ui.badge :status="$row['tone']">{{ $row['status'] }}</x-ui.badge></td><td><button class="operations-row-button" type="button" data-report-preview>Preview</button></td></tr>@endforeach</tbody></table><div class="operations-empty" data-report-empty hidden><strong>No saved reports found</strong><span>Adjust the filters or save this report view for later.</span></div></div><div class="operations-list-footer"><span>Showing <b data-report-footer-count>{{ count($rows) }}</b> of {{ count($rows) }} reports</span><div><button class="operations-page-button" type="button" disabled>‹</button><button class="operations-page-button is-current" type="button">1</button><button class="operations-page-button" type="button" disabled>›</button></div></div></section>

        <div class="operations-report-modal" data-report-modal hidden role="dialog" aria-modal="true" aria-labelledby="report-preview-title"><div class="operations-report-modal__backdrop" data-report-close></div><div class="operations-report-modal__dialog"><div class="module-card__heading"><div><span class="operations-eyebrow">Report preview</span><h2 id="report-preview-title">Student attendance summary</h2><p>Northbridge Academy · 01 Oct 2026 – 21 Oct 2026</p></div><button class="operations-icon-button" type="button" data-report-close aria-label="Close report preview"><svg class="icon icon-sm"><use href="#icon-close"/></svg></button></div><div class="operations-report-preview-sheet"><div><strong>86%</strong><span>Average attendance</span></div><div><strong>1,240</strong><span>Students in scope</span></div><div><strong>4</strong><span>Branches included</span></div></div><div class="operations-report-modal__actions"><button class="ui-button ui-button--outline" type="button" data-report-close>Close</button><button class="ui-button ui-button--primary" type="button" data-report-export="PDF">Download PDF</button></div></div></div>
    </div>
</main>
