<table class="table table-striped table-sm table-bordered">
    <thead>
        <tr>
            <th>No</th>
            <th>Barcode</th>
            <th>Product</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Sub Total</th>
            <th>#</th>
        </tr>
    </thead>
    <tbody>
        @if($dataDetail->isEmpty())
        <tr>
            <td colspan="7" class="text-center">No items added.</td>
        </tr>
        @else
        @foreach ($dataDetail as $index => $row)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>{{ $row->barcode }}</td>
            <td>{{ $row->product->name }}</td>
            <td>{{ $row->qty }}</td>
            <td style="text-align: right;">{{ number_format($row->sell_price, 0, ",", ".") }}</td>
            <td style="text-align: right;">{{ number_format($row->sub_total, 0, ",", ".") }}</td>
            <td>
                <button type="button" class="btn btn-danger btn-sm" onclick="deleteItem('{{ $row->id }}', '{{ $row->product_name }}')">
                    <i class="fa fa-trash-alt"></i>
                </button>
            </td>
        </tr>
        @endforeach
        @endif
    </tbody>
</table>

<script>
    function deleteItem(id, name) {
        Swal.fire({
            title: "Delete this Item?",
            html: `Are you sure want to delete <strong>${name}</strong>`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes!"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: "POST",
                    url: "{{ route('transactions.deleteItem') }}",
                    data: {
                        id: id,
                    },
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: "Success!",
                                html: response.success,
                                icon: "success",
                                timer: 1500,
                                showConfirmButton: false
                            });
                            detailTransactionsData();
                            sumTotal();
                            empty();
                        }
                    }
                });
            }
        });
    }
</script>