<link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
<script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>

<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalLabel">All Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="keyword" id="keyword" value="{{ $keyword ?? '' }}">
                <table id="productData" class="table table-bordered table-striped dataTable dtr-inline" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Barcode</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Price</th>
                            <th>#</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        var table = $('#productData').DataTable({
            "processing": true,
            "serverSide": true,
            "order": [],
            "ajax": {
                "url": "{{ route('transactions.productDataList') }}",
                "type": "POST",
                "data": {
                    keyword: $('#keyword').val()
                }
            },
            "lengthMenu": [
                [5, 10, 25],
                [5, 10, 25]
            ],
            "columns": [{
                    data: 'DT_RowIndex',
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
                    data: 'category',
                    name: 'category.name',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'stocks',
                    name: 'stocks'
                },
                {
                    data: 'sell_price',
                    name: 'sell_price'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                }
            ]
        })
    })

    function selectItem(barcode, name) {
        $('#barcode').val(barcode);
        $('#product').val(name);
        $('#productModal').on('hidden.bs.modal', function(event) {
            $('#qty').focus().select();
        })
        $('#productModal').modal('hide')
    }
</script>