<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RayonKita</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(110deg, #ddfff0, #f0efff);
            color: #172033;
        }

        .container {    
            min-height: 100vh;
            display: flex;
            align-items: stretch;
            padding: 0 7%;
        }

        .left-panel {
            width: 64%;
            min-height: 100vh;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px;
}

        .school-badge {
            position: absolute;
            top: 18px;
            left: 0;
            background: white;
            color: #07875f;
            border: 1px solid #dceee6;
            border-radius: 20px;
            padding: 7px 15px;
            font-size: 10px;
            font-weight: bold;
        }

        .brand {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 16px;
        }

        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            background: #07966a;
            color: white;
            border-radius: 8px;
            margin-right: 5px;
        }

        .brand span {
            color: #07966a;
        }

        .left-panel h1 {
            max-width: 570px;
            font-size: 30px;
            line-height: 1.3;
            margin-bottom: 14px;
        }

        .description {
            max-width: 480px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .features {
            width: 100%;
            max-width: 570px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .feature {
            background: rgba(255,255,255,0.85);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px 12px;
            text-align: left;
            min-height: 95px;
        }

        .feature-icon {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e6f8ef;
            color: #07966a;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .feature strong {
            display: block;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .feature small {
            display: block;
            color: #64748b;
            font-size: 9px;
        }

        .copyright {
            position: absolute;
            bottom: -25px;
            font-size: 9px;
            color: #64748b;
        }

        /* BAGIAN KANAN */
        .right-panel {
            width: 36%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            width: 100%;
            max-width: 360px;
            padding: 22px;
            background: white;
            border: 1px solid #e5eaf0;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(30,50,70,0.05);
        }

        .tag {
            display: inline-block;
            background: #e8fff3;
            color: #07875f;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 10px;
            margin-bottom: 12px;
        }

        .login-card h2 {
            font-size: 21px;
            margin-bottom: 7px;
        }

        .subtitle {
            color: #64748b;
            font-size: 11px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 11px;
            border: 1px solid #dce3eb;
            border-radius: 6px;
            font-size: 11px;
            outline: none;
        }

        input:focus {
            border-color: #07966a;
        }

        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10px;
            margin-bottom: 20px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .remember label {
            margin: 0;
            font-weight: normal;
        }

        .options a,
        .help a {
            color: #07966a;
            text-decoration: none;
        }

        .login-button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 6px;
            background: #07966a;
            color: white;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-button:hover {
            background: #067c58;
        }

        .help {
            border-top: 1px solid #e5eaf0;
            margin-top: 18px;
            padding-top: 13px;
            color: #64748b;
            font-size: 9px;
            line-height: 1.6;
        }

        @media (max-width: 800px) {
            .container {
                flex-direction: column;
                padding: 25px 15px;
                gap: 25px;
            }

            .left-panel,
            .right-panel {
                width: 100%;
            }

            .left-panel {
                padding: 55px 10px 20px;
            }

            .school-badge {
                top: 5px;
                left: 10px;
            }

            .copyright {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .left-panel h1 {
                font-size: 24px;
            }

            .features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <main class="container">
        <section class="left-panel">
            <div class="school-badge">SMK WIKRAMA BOGOR</div>
            <div class="brand">
    <span class="brand-icon">
        <svg viewBox="0 0 24 24" width="20" height="20"
                fill="none" stroke="white" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3L19 6V11C19 15.5 16 19 12 21C8 19 5 15.5 5 11V6L12 3Z"/>
            <path d="M9 12L11 14L15 10"/>
        </svg>
    </span>
    Rayon<span>Kita</span>
</div>

            <h1>
                Sistem Manajemen Kegiatan Rayon & Karakter Siswa Terpadu
            </h1>

            <p class="description">
                Platform digital terpadu untuk mencatat, memantau, dan
                memverifikasi kegiatan serta perkembangan karakter siswa
                SMK Wikrama Bogor.
            </p>

            <div class="features">

                <div class="feature">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <strong>Multi-Role Terintegrasi</strong>
                    <small>Siswa, Pembimbing, Admin</small>
                </div>

                <div class="feature">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <path d="m9 14 2 2 4-4"/>
                        </svg>
                    </div>
                    <strong>Monitoring Kegiatan</strong>
                    <small>Aktivitas piket & infak harian</small>
                </div>

                <div class="feature">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="6"/>
                            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                        </svg>
                    </div>
                    <strong>Karakter & Disiplin</strong>
                    <small>Membangun karakter Wikrama</small>
                </div>

            </div>
        </section>

        <section class="right-panel">

            <div class="login-card">

                <span class="tag">Selamat Datang!</span>

                <h2>Masuk ke RayonKita</h2>

                <p class="subtitle">
                    Gunakan akun yang telah disediakan oleh Pembimbing
                    Siswa atau Admin.
                </p>

                @if(session('success'))
                    <div class="alert alert-success" style="background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:14px;">{{ session('success') }}</div>
                @endif
                @if(session('logout'))
                    <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:14px;">{{ session('logout') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:14px;">{{ session('error') }}</div>
                @endif

<form action="{{ route('login.authenticate') }}" method="POST">
    @csrf

    <div class="form-group">
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            placeholder="namasiswa@smkwikrama.sch.id"
            value="{{ old('email') }}"
            required
        >
    </div>

    <div class="form-group">
        <label for="password">Kata Sandi</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Masukkan kata sandi"
            required
        >
    </div>

    @error('email')
        <p style="color: red; font-size: 12px; margin-bottom: 10px;">
            {{ $message }}
        </p>
    @enderror

    <div class="options">
        <div class="remember">
            <input
                type="checkbox"
                id="remember"
                name="remember"
                value="1"
            >
            <label for="remember">Ingat saya</label>
        </div>
    </div>

    <button type="submit" class="login-button">
        Masuk →
    </button>
</form>


                <div class="help">
                        lupa kata sandi? silahkan
                    <a href="#">Unit Center</a> untuk bantuan.
                </div>

            </div>

        </section>

    </main>

</body>
</html>