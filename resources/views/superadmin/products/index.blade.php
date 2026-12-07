@extends('layouts.superadmin.app')

@section('title','Products')

@section('content')
    <!--start page wrapper -->
    <div class="page-wrapper">
        <div class="page-content">
            <!--breadcrumb-->
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Products</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboards') }}"><i class="bx bx-home-alt"></i></a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">Products</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <!--end breadcrumb-->

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card mb-0">
                <div class="card-body">
                    <div class="products-toolbar">
                        <a href="{{ route('superadmin.products.index') }}" class="btn btn-sm {{ request('status') === 'pending' ? 'btn-outline-secondary' : 'btn-primary' }}">All</a>
                        <a href="{{ route('superadmin.products.index', ['status' => 'pending']) }}" class="btn btn-sm {{ request('status') === 'pending' ? 'btn-primary' : 'btn-outline-secondary' }}">Pending Approval</a>
                        <a href="{{ route('superadmin.products.create') }}" class="btn btn-sm btn-primary radius-30 products-add-btn">
                            <i class="bx bxs-plus-square"></i> Add Product
                        </a>
                    </div>

                    <table id="example" class="table table-striped table-bordered" style="width:100%">
                        <thead class="table-light">
                        <tr>
                            <th>Serial#</th>
                            <th>Thumbnail</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>View Details</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($products as $product)
                            <tr id="product-{{ $product->id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div>
                                            <input class="form-check-input me-3" type="checkbox" value="{{ $product->id }}" aria-label="...">
                                        </div>
                                        <div class="ms-2">
                                            <h6 class="mb-0 font-14">#{{ str_pad((string) $product->serial_no, 2, '0', STR_PAD_LEFT) }}</h6>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($product->thumbnail)
                                        <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" width="50" height="50" style="object-fit:cover;border-radius:6px;">
                                    @else
                                        <span class="text-muted">No image</span>
                                    @endif
                                </td>
                                <td class="product-name-cell">{{ $product->name }}
                                    @if($product->model_number)<div class="small text-muted">Model: {{ $product->model_number }}</div>@endif
                                    @if($product->sku)<div class="small text-muted">SKU: {{ $product->sku }}</div>@endif
                                </td>
                                <td>{{ $product->category->name ?? '—' }}</td>
                                <td>{{ $product->brand->name ?? '—' }}</td>
                                <td>
                                    @if ($product->discount_price)
                                        <span class="text-decoration-line-through text-muted">৳{{ number_format($product->price, 2) }}</span>
                                        <span class="text-success ms-1">৳{{ number_format($product->discount_price, 2) }}</span>
                                    @else
                                        ৳{{ number_format($product->price, 2) }}
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $badge = ['published' => 'success', 'pending' => 'warning', 'rejected' => 'danger', 'draft' => 'secondary'][$product->status] ?? 'secondary';
                                    @endphp
                                    <div class="badge rounded-pill text-{{ $badge }} bg-light-{{ $badge }} p-2 text-uppercase px-3">
                                        <i class='bx bxs-circle me-1'></i>{{ $product->status }}
                                    </div>
                                </td>
                                <td>{{ $product->created_at->format('M d, Y') }}</td>
                                <td>
                                    <a href="{{ route('superadmin.products.show', $product->id) }}" class="btn btn-primary radius-30" style="font-size:12px; padding:4px 12px;">View</a>
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:row; align-items:center; gap:14px;">
                                        @if ($product->status === 'pending')
                                            <form action="{{ route('superadmin.products.approve', $product->id) }}" method="POST" style="margin:0;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success" style="padding:2px 10px;">Approve</button>
                                            </form>
                                            <form action="{{ route('superadmin.products.reject', $product->id) }}" method="POST" style="margin:0;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" style="padding:2px 10px;">Reject</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('superadmin.products.edit', $product->id) }}" style="display:flex; align-items:center; line-height:1;">
                                            <i class='bx bxs-edit' style="font-size:20px; color:#6c5ce7;"></i>
                                        </a>
                                        <form action="{{ route('superadmin.products.destroy', $product->id) }}" method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this product?');" style="margin:0; display:flex; align-items:center;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="border-0 bg-transparent p-0" style="display:flex; align-items:center; line-height:1;">
                                                <i class='bx bxs-trash' style="font-size:20px; color:#e74c3c;"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4">No products found.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!--end page wrapper -->

    <style>
        tr.row-highlight td {
            background-color: #fff3cd !important;
            transition: background-color 1s ease;
        }
        /* Card ar footer er majkhane kono gap thakbe na */
        .wrapper { min-height: 100vh; display: flex; flex-direction: column; }
        .page-wrapper { flex: 1 0 auto; height: auto !important; padding-bottom: 0 !important; margin-bottom: 0 !important; min-height: 0 !important; }
        .page-wrapper .page-content { padding-bottom: 0 !important; margin-bottom: 0 !important; }
        .page-wrapper .page-content > .card { margin-bottom: 0 !important; }
        .page-footer { position: static !important; flex-shrink: 0; margin: auto 0 0 250px !important; }
        .wrapper.toggled .page-footer { margin-left: 70px !important; }
        @media (max-width: 1024px) {
            .page-footer { margin-left: 0 !important; }
        }
        

        /* Top buttons: ek line e pasa pasi */
        .products-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
        }
        .products-toolbar .products-add-btn { margin-left: auto; white-space: nowrap; }

        /* DataTables top: Show entries (left) + Search (right) */
        #example_wrapper .dt-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }
        #example_wrapper .dataTables_length,
        #example_wrapper .dataTables_filter { margin: 0; float: none; text-align: left; }
        #example_wrapper .dataTables_length label,
        #example_wrapper .dataTables_filter label {
            display: flex; align-items: center; gap: 6px; margin: 0; white-space: nowrap;
        }
        #example_wrapper .dataTables_length select { width: auto; min-width: 64px; }
        #example_wrapper .dataTables_filter input { margin: 0; width: 180px; max-width: 100%; }

        /* Table scroll box: height kombiye dilam, tai aro 2ta product dekha jabe */
          #example_wrapper .products-table-wrap {
            max-height: calc(100vh - 250px);
            min-height: 240px;
            overflow: auto;
            -webkit-overflow-scrolling: touch;
            border-bottom: 1px solid #dee2e6;
        }
        #example_wrapper .products-table-wrap #example {
            margin: 0 !important;
            min-width: 1100px;
            width: 100% !important;
        }

        /* Header sticky, vertical scroll korleo upore thake */
        #example_wrapper .products-table-wrap thead th {
            position: sticky;
            top: 0;
            z-index: 3;
            background: #f8f9fa;
            box-shadow: 0 1px 0 #dee2e6;
        }

        /* Scrollbar mota, easily dhora jay */
        #example_wrapper .products-table-wrap::-webkit-scrollbar { height: 12px; width: 12px; }
        #example_wrapper .products-table-wrap::-webkit-scrollbar-thumb { background: #a0a4ab; border-radius: 8px; }
        #example_wrapper .products-table-wrap::-webkit-scrollbar-track { background: #eef0f3; }

        /* Column gulo kete na jay, product name ektu choura thake */
            #example td, #example th { vertical-align: middle; white-space: nowrap; padding-top: 6px; padding-bottom: 6px; }

       
        #example td.product-name-cell { white-space: normal; min-width: 240px; }

        /* DataTables bottom: info (left) + pagination (right) */
        #example_wrapper .dt-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        #example_wrapper .dataTables_info { padding: 0; }
        #example_wrapper .dataTables_paginate { margin: 0; padding: 0; }
        #example_wrapper .dataTables_paginate .pagination { margin: 0; flex-wrap: wrap; }

        html.dark-theme #example_wrapper .products-table-wrap thead th { background: #262a34; color: #fff; box-shadow: 0 1px 0 rgb(255 255 255 / 14%); }
        html.dark-theme #example_wrapper .products-table-wrap::-webkit-scrollbar-track { background: #1c1f27; }
        html.dark-theme #example_wrapper .products-table-wrap { border-bottom-color: rgb(255 255 255 / 14%); }

        @media (max-width: 767.98px) {
            .products-toolbar { gap: 6px; flex-wrap: nowrap; }
            .products-toolbar .btn { font-size: 12px; padding: 5px 10px; white-space: nowrap; }

            #example_wrapper .dt-top { gap: 8px; }
            #example_wrapper .dataTables_length label,
            #example_wrapper .dataTables_filter label { font-size: 13px; }
            #example_wrapper .dataTables_filter input { width: 120px; }

            #example_wrapper .products-table-wrap { max-height: calc(100vh - 300px); min-height: 220px; }
            
            #example_wrapper .dt-bottom { flex-direction: column; align-items: center; }
            #example_wrapper .dataTables_info { font-size: 12px; text-align: center; }
            #example_wrapper .dataTables_paginate .page-link { padding: 4px 9px; font-size: 13px; }
        }

        @media (max-width: 399.98px) {
            .products-toolbar .btn { font-size: 11px; padding: 4px 8px; }
        }
    </style>

    <script>
        // window load: template-এর সব script (jQuery, DataTable) load হওয়ার পর চলবে
        window.addEventListener('load', function () {
            if (typeof $ === 'undefined' || !$.fn.DataTable) return;

            // template আগে init করে থাকলে destroy করে নতুন করে init
            if ($.fn.DataTable.isDataTable('#example')) {
                $('#example').DataTable().destroy();
            }

            var isMobile = window.innerWidth < 768;

            // Mobile e pagination e kom number, jate ek line e ashe
            if ($.fn.dataTable && $.fn.dataTable.ext && $.fn.dataTable.ext.pager) {
                $.fn.dataTable.ext.pager.numbers_length = isMobile ? 5 : 7;
            }

            var table = $('#example').DataTable({
                order: [],                       // নিজে sort করবে না, Laravel-এর order (নতুন আগে) থাকবে
                autoWidth: false,
                pageLength: 10,
                lengthMenu: [[10, 20, 30], [10, 20, 30]],
                // Table ta products-table-wrap box er vitor, Show/Search/pagination box er baire
                dom: "<'dt-top'lf><'products-table-wrap't><'dt-bottom'ip>",
                language: {
                    lengthMenu: 'Show _MENU_',
                    search: '',
                    searchPlaceholder: 'Search...'
                },
                columnDefs: [
                    { orderable: false, targets: [0, 1, 8, 9] }
                ]
            });

            // update-এর পর ওই product-এর row-এর page-এ যাও, scroll + highlight
            var hash = window.location.hash;
            if (hash && hash.indexOf('#product-') === 0) {
                var rowId = hash.substring(1);
                var nodes = table.rows({ order: 'current', search: 'applied' }).nodes().toArray();
                var index = nodes.findIndex(function (n) { return n.id === rowId; });

                if (index !== -1) {
                    table.page(Math.floor(index / table.page.len())).draw('page');

                    var row = document.getElementById(rowId);
                    if (row) {
                        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        row.classList.add('row-highlight');
                        setTimeout(function () {
                            row.classList.remove('row-highlight');
                        }, 3000);
                    }
                }
            }
        });
    </script>
@endsection
