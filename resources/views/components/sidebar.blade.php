<nav class="mt-2">
    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        <!-- Add icons to the links using the .nav-icon class
                with font-awesome or any other icon font library -->
        <li class="nav-item">
            <a href="{{ url('/') }}" class="nav-link">
                <i class="nav-icon fas fa-tachometer-alt"></i>
                <p>
                    Dashboard
                </p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ url('/products') }}" class="nav-link">
                <i class="nav-icon fa fa-table"></i>
                <p>
                    Products
                </p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ url('/transactions') }}" class="nav-link">
                <i class="nav-icon fa fa-table"></i>
                <p>
                    Transactions
                </p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('usersales.index') }}" class="nav-link">
                <i class="nav-icon fa fa-table"></i>
                <p>
                    Penjualan Pegawai
                </p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ url('/categories') }}" class="nav-link">
                <i class="nav-icon fa fa-list"></i>
                <p>
                    Categories
                </p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ url('/users') }}" class="nav-link">
                <i class="nav-icon fa fa-users"></i>
                <p>
                    Users
                </p>
            </a>
        </li>
    </ul>
</nav>