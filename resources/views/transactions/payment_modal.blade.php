<div class="modal fade" id="modalPayment" tabindex="-1" aria-labelledby="modalPaymentLabel" data-backdrop="static" data-keyboard="false" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPaymentLabel">Transaction Payment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('transactions.saveData') }}" id="formPayment" method="POST">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="invoice" value="{{ $invoice }}">
                    <input type="hidden" name="cashier_id" value="{{ $cashier_id }}">
                    <input type="hidden" name="gross_total" id="gross_total" value="{{ $net_total }}">
                    <input type="hidden" name="invoiceDate" id="invoiceDate" value="{{ $invoiceDate }}">
                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label for="disc_percent">Disc(%)</label>
                                <input type="text" name="disc_percent" id="disc_percent" class="form-control">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label for="disc_idr">Disc(IDR)</label>
                                <input type="text" name="disc_idr" id="disc_idr" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="net_total">Total Payment</label>
                        <input type="text" class="form-control form-control-lg" name="net_total" id="net_total"
                            style="text-align: right; color:blue; font-weight : bold; font-size:30pt;" value="{{ $net_total }}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Payment</label>
                        <div class="btn-group d-flex mb-3">
                            <button type="button" id="btnCash" class="btn btn-outline-primary flex-fill active">Cash</button>
                            <button type="button" id="btnTransfer" class="btn btn-outline-success flex-fill">Transfer</button>
                        </div>

                        <div id="cash-form" style="display: block;">
                            <label for="cash_amount">Enter Cash Amount</label>
                            <input type="text" class="form-control form-control-lg"
                                name="cash_amount" id="cash_amount"
                                style="text-align: right; color:red; font-weight: bold; font-size: 26pt;"
                                autocomplete="off">
                        </div>
                    </div>
                    <div class="form-group" id="change-wrapper">
                        <label for="change">Change</label>
                        <input type="text" class="form-control form-control-lg" name="change" id="change"
                            style="text-align: right; color:blue; font-weight : bold; font-size:30;" readonly autocomplete="off">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" id="btnCancel" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" id="btnSave" class="btn btn-success">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    function paymentGateway() {
        $.ajax({
            type: "POST",
            url: "{{ route('transactions.paymentTransfer') }}",
            data: $('#formPayment').serialize(),
            dataType: "json",
            success: function(response) {
                if (response.error) {
                    Swal.fire({
                        icon: "warning",
                        title: "Error",
                        html: response.error
                    });
                } else {
                    snap.pay(response.snapToken, {
                        onSuccess: function(result) {
                            processTransaction(result, 'success', response);
                        },
                        onPending: function(result) {
                            processTransaction(result, 'pending', response);
                        },
                        onError: function(result) {
                            processTransaction(result, 'error', response);
                        }
                    });
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    function processTransaction(dataObj, status, serverResponse) {
        console.log(JSON.stringify(dataObj, null, 2));

        let va_number = '-';
        let bank = '-';

        if (dataObj.payment_type !== 'qris' && dataObj.va_numbers && dataObj.va_numbers.length > 0) {
            va_number = dataObj.va_numbers[0].va_number;
            bank = dataObj.va_numbers[0].bank;
        }

        let disc_idr = $('#disc_idr').val();
        let disc_percent = $('#disc_percent').val();

        $.ajax({
            type: "POST",
            url: "{{ route('transactions.saveData') }}",
            data: {
                invoice: serverResponse.invoice,
                invoiceDate: serverResponse.invoiceDate,
                cashier_id: serverResponse.cashier_id,
                gross_total: serverResponse.gross_total,
                net_total: serverResponse.net_total,
                order_id: dataObj.order_id,
                payment_type: dataObj.payment_type,
                transaction_status: dataObj.transaction_status,
                va_number: va_number,
                bank: bank,
                disc_idr: disc_idr,
                disc_percent: disc_percent
            },
            dataType: "json",
            success: function(saveResp) {
                if (saveResp.success) {
                    Swal.fire({
                        title: "Payment " + status.charAt(0).toUpperCase() + status.slice(1),
                        html: 'Transaction successfully recorded.',
                        icon: (status === 'success' || status === 'pending') ? 'success' : 'error'
                    }).then(() => {
                        // We skip printing for transfers for now, just reload
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', 'Could not save transaction: ' + saveResp.error, 'error');
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    $(document).ready(function() {
        $('#btnCash').click(function(e) {
            e.preventDefault();
            $(this).addClass('active');
            $('#btnTransfer').removeClass('active');
            $('#cash-form, #change-wrapper').show();
            $('#btnSave, #btnCancel').prop('disabled', false);
        });

        $('#btnTransfer').click(function(e) {
            e.preventDefault();
            $(this).addClass('active');
            $('#btnCash').removeClass('active');
            countDiscount(); // Apply discount first
            $('#cash-form, #change-wrapper').hide();
            $('#btnSave, #btnCancel').prop('disabled', true); // Disable buttons during Midtrans
            paymentGateway();
        });

        const Toast = Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        // Init autoNumeric
        $('#gross_total, #disc_percent, #disc_idr, #net_total, #cash_amount, #change').autoNumeric('init', {
            aSep: '.',
            aDec: ',',
            mDec: '0'
        });
        $('#disc_percent').autoNumeric('update', {
            mDec: '2'
        });
        $('#change').autoNumeric('update', {
            vMin: '-999999999'
        });
        
        $('#disc_percent, #disc_idr').keyup(function(e) {
            countDiscount();
            countChange();
        });
        $('#cash_amount').keyup(function(e) {
            countChange();
        });

        $('#formPayment').submit(function(e) {
            e.preventDefault();

            let cash_amount_val = $('#cash_amount').val();
            let change_val = $('#change').val();
            let cash_amount = (cash_amount_val == "") ? 0 : $('#cash_amount').autoNumeric('get');
            let change = (change_val == "") ? 0 : $('#change').autoNumeric('get');

            if (parseFloat(cash_amount) == 0 || cash_amount_val == "") {
                Toast.fire({
                    icon: "error",
                    title: "Please Input Payment Amount First",
                });
            } else if (parseFloat(change) < 0) {
                Toast.fire({
                    icon: "warning",
                    title: "The Payment Amount is Not Enough",
                });
            } else {
                $.ajax({
                    type: "POST",
                    url: $(this).attr('action'),
                    data: $(this).serialize(),
                    dataType: "json",
                    beforeSend: function() {
                        $('#btnSave').prop('disabled', true).html('<i class="fa fa-spin fa-spinner"></i>');
                    },
                    complete: function() {
                        $('#btnSave').prop('disabled', false).html('Save');
                    },
                    success: function(response) {
                        if (response.success == 'Success') {
                            Swal.fire({
                                title: "Print Invoice?",
                                text: "Transaction Saved!",
                                icon: "warning",
                                showCancelButton: true,
                                confirmButtonColor: "#3085d6",
                                cancelButtonColor: "#d33",
                                confirmButtonText: "Yes, Print!"
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    $.ajax({
                                        type: "POST",
                                        url: "{{ route('transactions.printInvoice') }}",
                                        data: {
                                            invoice: response.invoice
                                        },
                                        success: function(printResp) {
                                            Swal.fire("Printed!", 'Invoice printed successfully', "success").then(() => {
                                                window.location.reload();
                                            });
                                        }
                                    });
                                } else {
                                    window.location.reload();
                                }
                            });
                        } else {
                            Swal.fire('Error', 'Could not save transaction: ' + response.error, 'error');
                        }
                    },
                    error: function(xhr, thrownError) {
                        alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
                    }
                });
            }
            return false
        });
    });

    function countDiscount() {
        let gross_total = $('#gross_total').autoNumeric('get');
        let disc_percent = ($('#disc_percent').val() == "") ? 0 : $('#disc_percent').autoNumeric('get');
        let disc_idr = ($('#disc_idr').val() == "") ? 0 : $('#disc_idr').autoNumeric('get');

        let result;
        result = parseFloat(gross_total) - (parseFloat(gross_total) * parseFloat(disc_percent) / 100) - parseFloat(disc_idr)

        $('#net_total').autoNumeric('set', result);
    }

    function countChange() {
        let total_payment = $('#net_total').autoNumeric('get');
        let cash_amount = ($('#cash_amount').val() == "") ? 0 : $('#cash_amount').autoNumeric('get');

        change = parseFloat(cash_amount) - parseFloat(total_payment);
        $('#change').autoNumeric('set', change);
    }
</script>