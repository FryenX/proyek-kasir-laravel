@extends('templates.app')

@section('title', 'Edit Produk')
@section('page-title', 'Edit Produk')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Form Edit Produk</h3>
            </div>
            <form action="{{ route('products.update', $product->barcode) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Barcode</label>
                                <input type="text" name="barcode" class="form-control" value="{{ $product->barcode }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nama Produk</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}">
                                @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Unit</label>
                                <select name="unit" class="form-control">
                                    <option value="">-- Pilih Unit --</option>
                                    <option value="PCS" @selected(old('unit', $product->unit) == 'PCS')>PCS</option>
                                    <option value="BOX" @selected(old('unit', $product->unit) == 'BOX')>BOX</option>
                                    <option value="KG" @selected(old('unit', $product->unit) == 'KG')>KG</option>
                                    <option value="LTR" @selected(old('unit', $product->unit) == 'LTR')>LTR</option>
                                </select>
                                @error('unit') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category_id" class="form-control">
                                    <option value="">-- Pilih Category --</option>
                                    @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Stocks</label>
                                <input type="number" step="0.01" name="stocks" class="form-control" value="{{ old('stocks', $product->stocks) }}">
                                @error('stocks') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Purchase Price</label>
                                <input type="number" step="0.01" name="purchase_price" class="form-control" value="{{ old('purchase_price', $product->purchase_price) }}">
                                @error('purchase_price') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Sell Price</label>
                                <input type="number" step="0.01" name="sell_price" class="form-control" value="{{ old('sell_price', $product->sell_price) }}">
                                @error('sell_price') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Image</label>
                                <input type="file" name="image" class="form-control" id="imageInput">
                                @error('image') <small class="text-danger">{{ $message }}</small> @enderror
                                <div class="mt-2">
                                    <img id="imagePreview" src="{{ $product->image ? asset('storage/'.$product->image) : '#' }}"
                                        alt="Preview Image"
                                        style="max-width: 200px; border: 1px solid #ddd; padding: 5px; {{ $product->image ? '' : 'display:none;' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-end">
                    <a href="{{ route('products.index') }}" class="btn btn-secondary mr-2">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#imageInput').change(function(event) {
            const file = event.target.files[0];
            const preview = $('#imagePreview');

            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.attr('src', e.target.result);
                    preview.show();
                }
                reader.readAsDataURL(file);
            } else {
                preview.hide();
                preview.attr('src', '#');
            }
        });
    });
</script>
@endpush