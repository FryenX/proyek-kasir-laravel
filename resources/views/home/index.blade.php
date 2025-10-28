@extends('templates.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="container-fluid py-3">

    <!-- Summary Cards -->
    <div class="row text-center mb-4" id="summary-cards">
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-3 bg-primary text-white">
                <div class="card-body">
                    <h5>Total Sales</h5>
                    <h3 id="totalSales">Rp 0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-3 bg-success text-white">
                <div class="card-body">
                    <h5>Total Transactions</h5>
                    <h3 id="totalTransactions">0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-3 bg-warning text-white">
                <div class="card-body">
                    <h5>Total Products</h5>
                    <h3 id="totalProducts">0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-3 bg-info text-white">
                <div class="card-body">
                    <h5>Total Users</h5>
                    <h3 id="totalUsers">0</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales Chart -->
    <div class="card mb-4 shadow-sm border-0 rounded-3">
        <div class="card-header bg-white fw-bold">Monthly Sales ({{ now()->year }})</div>
        <div class="card-body">
            <canvas id="salesChart" height="100"></canvas>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white fw-bold">Recent Transactions</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Invoice</th>
                            <th>User</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody id="recentTransactions"></tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="{{ url('assets') }}/plugins/chart.js/Chart.js"></script>
<script>
    $(document).ready(function() {
        $.ajax({
            url: "{{ url('/home/data') }}",
            method: "GET",
            dataType: "json",
            success: function(data) {
                $("#totalSales").text("Rp " + Number(data.totalSales).toLocaleString("id-ID"));
                $("#totalTransactions").text(data.totalTransactions);
                $("#totalProducts").text(data.totalProducts);
                $("#totalUsers").text(data.totalUsers);

                const ctx = document.getElementById("salesChart").getContext("2d");
                new Chart(ctx, {
                    type: "bar",
                    data: {
                        labels: data.salesLabels,
                        datasets: [{
                            label: "Sales (Rp)",
                            data: data.salesData,
                            backgroundColor: "#36A2EB",
                            borderColor: "#1E88E5",
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return "Rp " + value.toLocaleString("id-ID");
                                    }
                                }
                            }
                        }
                    }
                });

                const tbody = $("#recentTransactions");
                tbody.empty();

                if (data.recentTransactions.length > 0) {
                    $.each(data.recentTransactions, function(index, trx) {
                        tbody.append(`
                        <tr>
                            <td>${trx.date}</td>
                            <td>${trx.invoice_number}</td>
                            <td>${trx.user}</td>
                            <td>Rp ${parseFloat(trx.total).toLocaleString("id-ID")}</td>
                        </tr>
                    `);
                    });
                } else {
                    tbody.html('<tr><td colspan="4" class="text-center text-muted">No transactions found</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error("Error loading dashboard data:", error);
                alert("Failed to load dashboard data. Please check console for details.");
            }
        });
    });
</script>
@endpush