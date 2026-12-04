@extends('layouts.header')

@section('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<style>
    .mega-page{padding:18px 0}.mega-head,.mega-stat,.mega-directory{background:#fff;border:1px solid #e8edf4;border-radius:16px;box-shadow:0 8px 24px rgba(31,41,55,.06)}
    .mega-head{padding:22px 24px;margin-bottom:18px;border-left:5px solid #1698bd}.mega-eyebrow{font-size:11px;font-weight:800;letter-spacing:.12em;color:#168eb5;text-transform:uppercase}.mega-head h1{font-size:28px;font-weight:800;color:#142a43;margin:5px 0}.mega-stat{padding:18px 20px;min-height:102px}.mega-stat strong{display:block;font-size:29px;line-height:1.1;color:#142a43}.mega-stat span{font-size:12px;color:#718198}.mega-directory{overflow:hidden}.mega-directory-head{padding:20px 22px;border-bottom:1px solid #edf1f6}.mega-directory-head h2{font-size:18px;font-weight:750;color:#18314f;margin:0}.mega-table-wrap{padding:0 18px 16px}.mega-table{margin:0!important}.mega-table thead th{background:#f5f8fb;color:#607087;font-size:11px;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap}.mega-table td{vertical-align:middle;font-size:13px}.dealer-ref{display:inline-flex;padding:5px 10px;border-radius:20px;background:#e6f6fc;color:#087ea6;font-weight:800}.dealer-link{color:#173554;text-decoration:none;font-weight:750}.dealer-status{display:inline-flex;padding:5px 10px;border-radius:20px;font-size:11px;font-weight:750}.dealer-status.active{color:#167348;background:#e5f7ef}.dealer-status.inactive{color:#a53b3b;background:#fff0f0}.dataTables_wrapper{padding-top:14px}
    .mega-filter-panel{margin:14px 18px 0;padding:15px 16px;border:1px solid #e3ebf3;border-radius:12px;background:linear-gradient(135deg,#f8fbfe,#f3f8fc)}
    .mega-filter-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:13px}
    .mega-filter-title{display:flex;align-items:center;gap:10px;color:#18314f}
    .mega-filter-title-icon{display:inline-grid;width:34px;height:34px;place-items:center;border-radius:10px;color:#087ea6;background:#e2f4fa;font-size:17px}
    .mega-filter-title strong,.mega-filter-title small{display:block}
    .mega-filter-title strong{font-size:13px;line-height:1.25}
    .mega-filter-title small{margin-top:2px;color:#718198;font-size:11px}
    .mega-filter-grid{display:grid;grid-template-columns:minmax(150px,1.1fr) minmax(190px,1.5fr) minmax(130px,.8fr) auto;align-items:end;gap:10px}
    .mega-filter-field{min-width:0;margin:0;color:#52657b;font-size:11px;font-weight:750}
    .mega-filter-field select{width:100%;min-height:40px;margin-top:5px;border-color:#d8e3ed;border-radius:8px;color:#273c53;font-size:12px}
    .mega-filter-field select:focus{border-color:#63acd0;box-shadow:0 0 0 3px rgba(66,160,199,.12)}
    .mega-filter-clear{min-height:40px;border-radius:8px;white-space:nowrap}
    @media(max-width:767px){.mega-head{padding:18px}.mega-head h1{font-size:23px}.mega-table-wrap{padding:0 10px 12px}.mega-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.mega-filter-clear{width:100%}}
    @media(max-width:575px){.mega-filter-panel{margin:12px 10px 0;padding:13px}.mega-filter-heading{align-items:flex-start;flex-wrap:wrap}.mega-filter-grid{grid-template-columns:1fr}.mega-filter-heading .mega-filter-clear{padding:6px 9px;font-size:11px}.mega-table{min-width:1050px}}
</style>
@endsection

@section('content')
<main class="mega-page">
    <section class="mega-head d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div><div class="mega-eyebrow">Partner network</div><h1>Mega Dealers</h1><div class="text-muted">Manage Mega Dealer accounts, territory, and business information.</div></div>
        @if(auth()->user()->role === 'Admin')
            <div class="d-flex flex-wrap gap-2">
                <a id="megaDealerExportLink" class="btn btn-outline-primary" href="{{ route('mega-dealers.export') }}"><i class="ti ti-download"></i> Export CSV</a>
                <button type="button" class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#new_dealer"><i class="ti ti-plus"></i> Add Mega Dealer</button>
            </div>
        @endif
    </section>

    <div class="row g-3 mb-3">
        @foreach([['Total Mega Dealers', $totalAds], ['Active', $activeAds], ['Inactive', $inactiveAds]] as $stat)
            <div class="col-12 col-sm-6 col-xl-4"><div class="mega-stat"><strong>{{ number_format($stat[1]) }}</strong><span>{{ $stat[0] }}</span></div></div>
        @endforeach
    </div>

    <section class="mega-directory">
        <div class="mega-directory-head d-flex justify-content-between align-items-center flex-wrap gap-2"><div><h2>Mega Dealer directory</h2><small class="text-muted">Search and manage Mega Dealer records.</small></div><span class="badge rounded-pill bg-info-subtle text-info">{{ number_format($totalAds) }} records</span></div>
        <div class="mega-filter-panel">
            <div class="mega-filter-heading">
                <div class="mega-filter-title">
                    <span class="mega-filter-title-icon"><i class="ti ti-adjustments-horizontal"></i></span>
                    <span><strong>Refine Mega Dealer list</strong><small>Filters update the table immediately.</small></span>
                </div>
                <button type="button" id="clearMegaFilters" class="btn btn-sm btn-outline-secondary mega-filter-clear"><i class="ti ti-refresh"></i> Clear filters</button>
            </div>
            <div class="mega-filter-grid">
                <label class="mega-filter-field" for="megaMfiFilter">MFI
                <select id="megaMfiFilter" class="form-select">
                    <option value="">All MFIs</option>
                    @foreach($mfis as $mfi)
                        <option value="{{ $mfi }}">{{ $mfi }}</option>
                    @endforeach
                </select>
                </label>
                <label class="mega-filter-field" for="megaAreaFilter">Sales territory
                <select id="megaAreaFilter" class="form-select">
                    <option value="">All territories</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->name }}">{{ $area->name }}</option>
                    @endforeach
                </select>
                </label>
                <label class="mega-filter-field" for="megaStatusFilter">Status
                <select id="megaStatusFilter" class="form-select">
                    <option value="">All statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
                </label>
            </div>
        </div>
        <div class="mega-table-wrap table-responsive">
            <table id="megaDealersTable" class="table table-hover mega-table w-100">
                <thead><tr><th>Partner code</th><th>Mega Dealer</th><th>MFI</th><th>Center</th><th>Business</th><th>Contact</th><th>Stock</th><th>Sold</th><th>Sales territory</th><th>Date Entry</th><th>Status</th><th>Actions</th></tr></thead>
            </table>
        </div>
    </section>
    @include('new_dealer')
</main>
@endsection

@section('javascript')
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function () {
    const megaDealersTable = $('#megaDealersTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        pageLength: 15,
        lengthMenu: [10, 15, 25, 50],
        order: [[1, 'asc']],
        ajax: {
            url: @json(route('mega-dealers.data')),
            data: function (data) {
                data.mfi = $('#megaMfiFilter').val() || '';
                data.area = $('#megaAreaFilter').val() || '';
                data.status = $('#megaStatusFilter').val() || '';
            }
        },
        columns: [
            {data: 'partner_code_display', name: 'partner_code'},
            {data: 'name_display', name: 'name'},
            {data: 'mfi', name: 'mfi'},
            {data: 'center_display', name: 'mega_dealers.center'},
            {data: 'store_name', name: 'store_name'},
            {data: 'contact', name: 'number', orderable: false},
            {data: 'stock_display', name: 'stock_qty', orderable: false, searchable: false},
            {data: 'sold_display', name: 'sold_qty', orderable: false, searchable: false},
            {data: 'territory', name: 'area'},
            {data: 'date_entry', name: 'mega_dealers.created_at'},
            {data: 'status_display', name: 'status'},
            {data: 'actions', orderable: false, searchable: false}
        ]
    });
    $('#megaMfiFilter, #megaAreaFilter, #megaStatusFilter').on('change', function () {
        megaDealersTable.ajax.reload();
    });
    $('#clearMegaFilters').on('click', function () {
        $('#megaMfiFilter, #megaAreaFilter, #megaStatusFilter').val('');
        megaDealersTable.ajax.reload();
    });
    $('#megaDealerExportLink').on('click', function () {
        const url = new URL(this.href, window.location.origin);
        const search = megaDealersTable.search().trim();
        if (search) url.searchParams.set('search', search); else url.searchParams.delete('search');
        [['mfi', '#megaMfiFilter'], ['area', '#megaAreaFilter'], ['status', '#megaStatusFilter']].forEach(function (filter) {
            const value = $(filter[1]).val();
            if (value) url.searchParams.set(filter[0], value); else url.searchParams.delete(filter[0]);
        });
        this.href = url.toString();
    });
});
</script>
@endsection
