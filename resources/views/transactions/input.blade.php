@extends('templates.app')

@section('title', 'Cashier Input')
@section('page-title', 'Cashier Input')

@section('content')
<div class="card card-default color-palette-box">
    <div class="card-header">
        <h3 class="card-title">
            <button type="button" class="btn btn-warning btn-sm"
                onclick="window.location='{{ route('transactions.index') }}'"><i class="fa fa-backward"></i> Kembali</button>
        </h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="invoice">Invoice</label>
                    <input type="text" class="form-control form-control-sm" style="color:red;font-weight:bold;"
                        name="invoice" id="invoice" readonly>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="invoiceDate">Date</label>
                    <input type="datetime" class="form-control form-control-sm" name="invoiceDate" id="invoiceDate" readonly
                        value="{{ date('Y-m-d H:i:s') }}">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="cashier">Cashier</label>
                    {{-- This replaces the customer input as requested --}}
                    <input type="text" value="{{ Auth::user()->name }}" class="form-control form-control-sm" name="cashier" id="cashier" readonly>
                    <input type="hidden" name="user_id" id="user_id" value="{{ Auth::id() }}">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>Action</label>
                    <div class="input-group">
                        <button class="btn btn-danger" type="button" id="deleteTransactions">
                            <i class="fa fa-trash-alt"></i> Cancel
                        </button>&nbsp;
                        <button class="btn btn-success" type="button" id="saveTransactions">
                            <i class="fa fa-money-bill"></i> Payment
                        </button>&nbsp;
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="barcode">Product Barcode</label>
                    <input type="text" class="form-control form-control-sm" name="barcode" id="barcode"
                        autofocus>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="product">Product</label>
                    <input type="text" style="font-weight: bold;" class="form-control form-control-sm" name="product" id="product"
                        readonly>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label for="qty">Quantity</label>
                    <input type="number" class="form-control form-control-sm" name="qty" id="qty" value="1" min="1">
                </div>
            </div>
            <div class="col-md-1">
                <div class="form-group">
                    <label for="btnAdd">Input</label>
                    <button class="btn btn-primary form-control" onclick="inputItem()" id="btnAdd">+</button>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="total">Total</label>
                    <input type="text" class="form-control form-control-lg" name="total" id="total"
                        style="text-align: right; color:blue; font-weight : bold; font-size:30pt;" value="0" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12" id="detailTransactionsData">
            </div>
        </div>
    </div>
</div>
<div id="viewModal" style="display: none;"></div>
<div id="viewModalPayment" style="display: none;"></div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        createInvoice();
        sumTotal();

        $('#barcode').keydown(function(e) {
            if (e.keyCode == 13) {
                e.preventDefault();
                checkCode();
            }
        });

        $('#barcode').on('input', function() {
            let barcode = $(this).val().trim();
            if (barcode.length > 0) {
                $('#qty').off('keydown').on('keydown', function(e) {
                    if (e.keyCode == 13) {
                        e.preventDefault();
                        inputItem();
                    }
                });
            } else {
                $('#qty').off('keydown');
            }
        });

        $('#qty').autoNumeric('init', {
            aSep: ',',
            aDec: '.',
            mDec: '2',
            vMin: '1',
        });

        $('#total').autoNumeric('init', {
            aSep: '.',
            aDec: ',',
            mDec: '0',
        });
    });

    function createInvoice() {
        $.ajax({
            type: "POST",
            url: "{{ route('transactions.createInvoice') }}",
            dataType: "json",
            success: function(response) {
                if (response.invoice) {
                    $('#invoice').val(response.invoice);
                    detailTransactionsData(); // Load empty detail table
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    function detailTransactionsData() {
        $.ajax({
            type: "POST",
            url: "{{ route('transactions.dataDetail') }}",
            data: {
                invoice: $('#invoice').val()
            },
            dataType: "json",
            beforeSend: function() {
                $('#detailTransactionsData').html('<i class="fa fa-spin fa-spinner"></i>')
            },
            success: function(response) {
                if (response.data) {
                    $('#detailTransactionsData').html(response.data);
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    function checkCode() {
        let barcode = $('#barcode').val();

        if (barcode.length == 0) {
            $.ajax({
                url: "{{ route('transactions.viewProductData') }}",
                dataType: "json",
                success: function(response) {
                    $('#viewModal').html(response.modal).show();
                    $('#productModal').modal('show');
                },
                error: function(xhr, thrownError) {
                    alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
                }
            });
        } else {
            $.ajax({
                type: "POST",
                url: "{{ route('transactions.checkCode') }}",
                data: {
                    barcode: barcode,
                },
                dataType: "json",
                success: function(response) {
                    if (response.Data == 'Many') {
                        $.ajax({
                            url: "{{ route('transactions.viewProductData') }}",
                            dataType: "json",
                            data: {
                                keyword: barcode
                            },
                            type: "GET",
                            success: function(response) {
                                $('#viewModal').html(response.modal).show();
                                $('#productModal').modal('show');
                            },
                            error: function(xhr, thrownError) {
                                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
                            }
                        });
                    }
                    if (response.success == 'Success') {
                        $('#barcode').val(response.data.barcode)
                        $('#product').val(response.data.product)
                        $('#qty').select();
                    }
                    if (response.error) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            html: response.error
                        });
                        empty();
                    }
                },
                error: function(xhr, thrownError) {
                    alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
                }
            });
        }
    }

    function inputItem() {
        $.ajax({
            type: "POST",
            url: "{{ route('transactions.saveTemp') }}",
            data: {
                invoice: $('#invoice').val(),
                barcode: $('#barcode').val(),
                product: $('#product').val(),
                qty: $('#qty').val()
            },
            dataType: "json",
            success: function(response) {
                if (response.success == 'Success') {
                    detailTransactionsData();
                    empty();
                    sumTotal();
                }
                if (response.error) {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        html: response.error
                    });
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    function empty() {
        $('#barcode').val('');
        $('#product').val('');
        $('#qty').val('1');
        $('#barcode').focus();
    }

    function sumTotal() {
        $.ajax({
            url: "{{ route('transactions.sumTotal') }}",
            dataType: "json",
            data: {
                invoice: $('#invoice').val()
            },
            type: "POST",
            success: function(response) {
                if (response.total) {
                    $('#total').autoNumeric('set', response.total);
                } else {
                    $('#total').autoNumeric('set', '0');
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    function cancelTransactions() {
        let invoice = $('#invoice').val();
        Swal.fire({
            title: "Delete this Transaction?",
            html: `Are you sure want to delete <strong>${invoice}</strong>`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: "POST",
                    url: "{{ route('transactions.cancel') }}",
                    data: {
                        invoice: invoice
                    },
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: "Success!",
                                html: response.success,
                                icon: "success"
                            }).then((result) => {
                                window.location.reload();
                            });
                        }
                    },
                    error: function(xhr, thrownError) {
                        alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
                    }
                });
            }
        });
    }

    $('#deleteTransactions').click(function(e) {
        e.preventDefault();
        cancelTransactions();
    });

    $('#saveTransactions').click(function(e) {
        e.preventDefault();
        payment();
    });

    $(this).keydown(function(e) {
        if (e.keyCode == 27) { // F4
            e.preventDefault();
            $('#barcode').focus();
        }
        if (e.keyCode == 115) { // F4
            e.preventDefault();
            cancelTransactions();
        }
        if (e.keyCode == 119) { // F8
            e.preventDefault();
            payment();
        }
    });

    function payment() {
        let invoice = $('#invoice').val();
        $.ajax({
            type: "POST",
            url: "{{ route('transactions.payment') }}",
            data: {
                invoice: invoice,
                invoiceDate: $('#invoiceDate').val()
            },
            dataType: "json",
            success: function(response) {
                if (response.error) {
                    Swal.fire({
                        icon: "warning",
                        title: "Error",
                        html: response.error
                    });
                } else if (response.data) {
                    $('#viewModalPayment').html(response.data).show();
                    $('#modalPayment').on('shown.bs.modal', function(event) {
                        $('#cash_amount').focus();
                    })
                    $('#modalPayment').modal('show')
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }
</script>
@endpush