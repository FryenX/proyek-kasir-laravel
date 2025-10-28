@extends('templates.app')

@section('title', 'Laporan Penjualan Pengguna')
@section('page-title', 'Laporan Penjualan per Pengguna')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body">
                <table id="userSalesTable" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pengguna</th>
                            <th>Tanggal</th>
                            <th>Total Transaksi</th>
                            <th>Total Penjualan</th>
                            <th>Total Diskon</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function() {
        $('#userSalesTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('usersales.index') }}",
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'user_name',
                    name: 'user_name'
                },
                {
                    data: 'date',
                    name: 'date'
                },
                {
                    data: 'total_transactions',
                    name: 'total_transactions'
                },
                {
                    data: 'total_sales',
                    name: 'total_sales'
                },
                {
                    data: 'total_discounts',
                    name: 'total_discounts'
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
    });
</script>
@endpush