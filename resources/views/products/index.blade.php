@extends('templates.app')

@section('title', 'Halaman Produk')
@section('page-title', 'Data Produk')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-boxes"></i> Data Products
                </h3>
                <div class="card-tools">
                    <a href="{{ route('products.create') }}" id="addButton" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Product
                    </a>
                    <button id="restock-selected" class="btn btn-warning">
                        <i class="fas fa-boxes"></i> Restock Terpilih
                    </button>
                    <button id="delete-selected" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Hapus Terpilih
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table id="products-table" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th width="5%">
                                <input type="checkbox" id="select-all">
                            </th>
                            <th>No</th>
                            <th>Barcode</th>
                            <th>Nama</th>
                            <th>Unit</th>
                            <th>Category</th>
                            <th>Stocks</th>
                            <th>Purchase Price</th>
                            <th>Sell Price</th>
                            <th>Image</th>
                            <th width="15%">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="restockLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="restockLabel">Restock Produk Terpilih</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="restock-modal-body">
                <!-- Content loaded dynamically from restock.blade.php -->
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function() {
        var table = $('#products-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('products.index') }}",
            columns: [{
                    data: 'barcode',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        return `<input type="checkbox" class="row-checkbox" value="${data}">`;
                    }
                },
                {
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'barcode',
                    name: 'barcode'
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'unit',
                    name: 'unit'
                },
                {
                    data: 'category',
                    name: 'category'
                },
                {
                    data: 'stocks',
                    name: 'stocks'
                },
                {
                    data: 'purchase_price',
                    name: 'purchase_price'
                },
                {
                    data: 'sell_price',
                    name: 'sell_price'
                },
                {
                    data: 'image',
                    name: 'image',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, full, meta) {
                        if (data) {
                            return `<img src="/storage/${data}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">`;
                        }
                        return '<span class="text-muted">No Image</span>';
                    }
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                },
            ],
            language: {
                processing: "Sedang memproses...",
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                infoFiltered: "(disaring dari _MAX_ total entri)",
                zeroRecords: "Tidak ditemukan data yang sesuai",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                },
            }
        });

        // Select/Deselect all checkboxes
        $('#select-all').on('click', function() {
            $('.row-checkbox').prop('checked', this.checked);
        });

        // Delete selected
        $('#delete-selected').on('click', function() {
            let selectedIds = [];
            $('.row-checkbox:checked').each(function() {
                selectedIds.push($(this).val());
            });

            if (selectedIds.length === 0) {
                Swal.fire('Peringatan', 'Silakan pilih produk yang ingin dihapus.', 'warning');
                return;
            }

            let token = $('meta[name="csrf-token"]').attr('content');

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Produk terpilih akan dihapus secara permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '/products/delete-selected',
                        type: 'POST',
                        data: {
                            _token: token,
                            ids: selectedIds
                        },
                        success: function() {
                            table.ajax.reload();
                            Swal.fire('Berhasil!', 'Produk terpilih telah dihapus.', 'success');
                        },
                        error: function() {
                            Swal.fire('Gagal!', 'Terjadi kesalahan saat menghapus.', 'error');
                        }
                    });
                }
            });
        });

        // Delete product
        $('#products-table').on('click', '.delete-btn', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let url = '/products/' + id;
            let token = $('meta[name="csrf-token"]').attr('content');

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data produk akan dihapus secara permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: token
                        },
                        success: function() {
                            table.ajax.reload();
                            Swal.fire('Berhasil!', 'Produk telah dihapus.', 'success');
                        },
                        error: function() {
                            Swal.fire('Gagal!', 'Terjadi kesalahan saat menghapus.', 'error');
                        }
                    });
                }
            });
        });
    });

    $('#restock-selected').on('click', function() {
        let selectedIds = [];
        $('.row-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if (selectedIds.length === 0) {
            Swal.fire('Peringatan', 'Silakan pilih produk yang ingin direstock.', 'warning');
            return;
        }

        $.ajax({
            url: '/products/restock',
            type: 'GET',
            data: {
                barcode: selectedIds
            },
            success: function(response) {
                $('#restock-modal-body').html(response);
                $('#viewModal').modal('show');
                console.log(selectedIds);
            },
            error: function() {
                Swal.fire('Gagal!', 'Tidak dapat memuat data restock.', 'error');
                console.log(selectedIds);
            }
        });
    });
</script>
@if(session('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: "{{ session('success') }}",
        confirmButtonText: 'OK'
    });
</script>
@endif
@endpush