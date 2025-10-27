<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ config('app.name') }}</title>

    <!-- Google Fonts -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?= url('assets') ?>/plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="<?= url('assets') ?>/dist/css/adminlte.min.css">

    <style>
        body {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            min-height: 100vh;
        }

        .login-card {
            margin-top: 5%;
        }

        .login-card .card-header {
            background-color: #fff;
            border-bottom: none;
        }

        .login-card .card-header h4 {
            color: #343a40;
        }

        .login-card .card-body {
            padding: 2rem;
        }

        .login-card .input-group-text {
            background-color: #f4f6f9;
        }

        .login-card .btn-primary {
            background-color: #4b6cb7;
            border-color: #4b6cb7;
        }

        .login-card .btn-primary:hover {
            background-color: #3a539b;
            border-color: #3a539b;
        }

        .login-logo {
            font-size: 2rem;
            font-weight: bold;
            text-align: center;
            margin-bottom: 1rem;
            color: #fff;
        }

        .login-footer {
            text-align: center;
            margin-top: 1rem;
            color: #ddd;
        }
    </style>
</head>

<body class="hold-transition login-page d-flex align-items-center">

    <div class="container">
        <div class="row justify-content-center login-card">
            <div class="col-md-5 col-lg-4">
                <div class="login-logo">
                    <i class="fas fa-user-shield"></i> {{ config('app.name') }}
                </div>
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header text-center">
                        <h4 class="mb-0"><i class="fas fa-sign-in-alt"></i> Login</h4>
                    </div>

                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <div class="card-body">

                            @if(session('error'))
                            <div class="alert alert-danger text-center">{{ session('error') }}</div>
                            @endif

                            <div class="form-group">
                                <label>Username</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    </div>
                                    <input type="text" name="username" class="form-control"
                                        placeholder="Masukkan username" value="{{ old('username') }}">
                                </div>
                                @error('username') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            <div class="form-group position-relative">
                                <label>Password</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    </div>
                                    <input type="password" id="password" name="password" class="form-control"
                                        placeholder="Masukkan password">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            <div class="form-group form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">Remember Me</label>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </button>
                        </div>
                    </form>
                </div>

                <div class="login-footer">
                    &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?= url('assets') ?>/plugins/jquery/jquery.min.js"></script>
    <script src="<?= url('assets') ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?= url('assets') ?>/dist/js/adminlte.min.js"></script>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('password');
            const icon = this.querySelector('i');
            const isHidden = passwordField.type === 'password';
            passwordField.type = isHidden ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    </script>

</body>

</html>