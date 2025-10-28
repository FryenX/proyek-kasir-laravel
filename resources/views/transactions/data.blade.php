@extends('templates.app')

@section('title', 'Data Transactions')
@section('page-title', 'Data Transactions')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">

<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-4">
                <h3 class="card-title">
                    <button type="button" class="btn btn-warning btn-sm mb-3"
                        onclick="window.location='{{ route('transactions.index') }}'"><i class="fa fa-backward"></i> Kembali</button>
                    <br />
                    <i class="fa fa-file-invoice"></i> Transactions
                </h3>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="startDate">Starting Date</label>
                    <input type="date" id="startDate" class="form-control" value="{{ date('Y-m-d') }}">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="endDate">Ending Date</label>
                    <input type="date" id="endDate" class="form-control" value="{{ date('Y-m-d') }}">
                </div>
            </div>
             <div class="col-md-2 d-flex justify-content-end">
                <button class="btn btn-success" id="printBtn"><i class="fa fa-file-csv"></i> Print Csv</button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <table id="transactionsData" class="table table-bordered table-hover display" style="width: 100%">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Cashier</th>
                    <th>Net Total</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    @if(in_array(Auth::user()->level_info ?? 'User', ['Admin', 'Manager']))
                        <th>#</th>
                    @endif
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
<script>
    var table;
    $(document).ready(function() {
        showTransactionsData();

        $('#printBtn').click(function(e) {
            e.preventDefault();
            var startDate = $('#startDate').val();
            var endDate = $('#endDate').val();
            var url = "{{ route('transactions.exportToCSV') }}?startDate=" + startDate + "&endDate=" + endDate;
            window.location.href = url;
        });

        $('#startDate, #endDate').on('change', function() {
            var startDate = $('#startDate').val();
            var endDate = $('#endDate').val();

            if (startDate && endDate && new Date(startDate) > new Date(endDate)) {
                alert('Start date cannot be greater than end date.');
                $('#endDate').val(startDate);
            }
            table.ajax.reload();
        });
    });

    function showTransactionsData() {
        table = $('#transactionsData').DataTable({
            "processing": true,
            "serverSide": true,
            "autoWidth": false,
            "responsive": true,
            "order": [[ 1, "desc" ]],
            "ajax": {
                "url": "{{ route('transactions.showTransactionsData') }}",
                "type": "POST",
                "data": function(d) {
                    d.startDate = $('#startDate').val();
                    d.endDate = $('#endDate').val();
                }
            },
            "columns": [
                { data: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'invoice', name: 'invoice' },
                { data: 'created_at', name: 'created_at' },
                { data: 'customer', name: 'user.name' },
                { data: 'net_total', name: 'net_total' },
                { data: 'payment_method_label', name: 'payment_method' },
                { data: 'status', name: 'status' },
                @if(in_array(Auth::user()->level_info ?? 'User', ['Admin', 'Manager']))
                { data: 'action', name: 'action', orderable: false, searchable: false }
                @endif
            ]
        });
    }

    function deleteData(invoice) {
        Swal.fire({
            title: "Delete this transaction?",
            html: `Are you sure want to delete <strong>${invoice}</strong>? This action cannot be undone.`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes!",
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: "DELETE",
                    url: "{{ route('transactions.delete') }}",
                    data: {
                        invoice: invoice
                    },
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: "Success!",
                                text: response.success,
                                icon: "success"
                            }).then(() => {
                                table.ajax.reload();
                            });
                        }
                    },
                    error: function(xhr, thrownError) {
                        Swal.fire('Error!', 'Could not delete transaction.', 'error');
                    }
                });
            }
        });
    }
</script>
@endpush