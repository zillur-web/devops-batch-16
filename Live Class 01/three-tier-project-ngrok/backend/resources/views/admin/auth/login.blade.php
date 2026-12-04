<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — StudyAid</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background:
                radial-gradient(circle at 10% 20%, rgba(31,138,112,.18), transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(15,42,61,.18), transparent 45%),
                #eef3f6;
        }
        .login-card {
            width: min(420px, 92vw);
            background: #fff;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 12px 40px rgba(15,42,61,.08);
        }
        .brand { font-weight: 800; font-size: 1.6rem; color: #0f2a3d; }
        .brand span { color: #1f8a70; }
    </style>
    @flasher_render
</head>
<body>
    <div class="login-card">
        <div class="mb-4 text-center">
            <div class="brand">Study<span>Aid</span></div>
            <p class="text-muted mb-0">Admin Panel</p>
        </div>

        @if (isset($errors) && $errors->any())
            <div class="alert alert-danger py-2">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email', 'admin@studyaid.test') }}" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            <button class="btn btn-success w-100" type="submit" style="background:#1f8a70;border:0;">Sign in</button>
        </form>
        <p class="small text-muted mt-3 mb-0 text-center">Default: admin@studyaid.test / password</p>
    </div>
</body>
</html>
