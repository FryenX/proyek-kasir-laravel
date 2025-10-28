<form action="{{ route('products.restock.submit') }}" method="POST">
    @csrf

    <div class="container-fluid">
        <div class="mb-3">
            <input type="text" id="productSearch" class="form-control"
                placeholder="Cari produk berdasarkan nama atau barcode...">
        </div>

        <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
            <table class="table table-striped table-hover">
                <thead class="table-light" style="position: sticky; top: 0;">
                    <tr>
                        <th>Produk</th>
                        <th style="width: 120px;">Stok Saat Ini</th>
                        <th style="width: 150px;">Tambah Stok</th>
                    </tr>
                </thead>
                <tbody id="productTableBody">
                    @forelse($products as $product)
                    <tr class="product-row">
                        <td class="product-info">
                            <h6 class="mb-0">{{ $product->name }}</h6>
                            <small class="text-muted">Barcode: {{ $product->barcode }}</small>
                            <input type="hidden" name="barcode[]" value="{{ $product->barcode }}">
                        </td>
                        <td>{{ $product->stocks }}</td>
                        <td>
                            <input type="number" name="add_stock[]" class="form-control"
                                min="0" placeholder="0">
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="text-center">Tidak ada produk ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-footer mt-3">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-success">
            <i class="fas fa-save"></i> Simpan Restock
        </button>
    </div>
</form>

<script>
    $(document).ready(function() {
        // Product search
        $('#productSearch').on('keyup', function() {
            let filter = $(this).val().toLowerCase();
            $('#productTableBody tr.product-row').each(function() {
                let text = $(this).find('.product-info').text().toLowerCase();
                $(this).toggle(text.indexOf(filter) > -1);
            });
        });
    });
</script>