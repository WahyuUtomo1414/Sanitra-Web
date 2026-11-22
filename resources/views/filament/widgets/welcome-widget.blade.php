{{-- Banner sambutan dashboard: salam sesuai jam, nama, role, dan tanggal. Data dari WelcomeWidget::getViewData(). --}}
<x-filament-widgets::widget>
    <div class="sanitra-welcome">
        <img src="{{ asset('assets/auth-bg.jpg') }}" alt="" class="sanitra-welcome-bg">
        <div class="sanitra-welcome-overlay"></div>

        <div class="sanitra-welcome-body">
            <p class="sanitra-welcome-company">PT Sanitra Sapta Utama</p>
            <h2 class="sanitra-welcome-title">{{ $greeting }}, {{ $name }}</h2>
            <div class="sanitra-welcome-meta">
                @if ($role)
                    <span class="sanitra-welcome-role">{{ $role }}</span>
                @endif
                <span>{{ $date }}</span>
            </div>
        </div>
    </div>

    <style>
        .sanitra-welcome {
            position: relative;
            overflow: hidden;
            border-radius: 0.75rem;
            min-height: 200px;
            display: flex;
            align-items: center;
        }

        .sanitra-welcome-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 60%;
        }

        .sanitra-welcome-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(20, 83, 45, 0.96) 0%, rgba(22, 101, 52, 0.88) 45%, rgba(21, 128, 61, 0.35) 80%, rgba(0, 0, 0, 0) 100%);
        }

        .sanitra-welcome-body {
            position: relative;
            z-index: 1;
            padding: 2rem 2.25rem;
        }

        .sanitra-welcome-company {
            margin: 0 0 0.5rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.62);
        }

        .sanitra-welcome-title {
            margin: 0;
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.2;
            color: #fff;
        }

        .sanitra-welcome-meta {
            margin-top: 0.85rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.78);
        }

        .sanitra-welcome-role {
            padding: 0.2rem 0.75rem;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #fff;
            font-weight: 600;
            font-size: 0.8rem;
        }

        @media (max-width: 640px) {
            .sanitra-welcome {
                min-height: 170px;
            }

            .sanitra-welcome-body {
                padding: 1.25rem 1.25rem;
            }

            .sanitra-welcome-title {
                font-size: 1.35rem;
            }

            .sanitra-welcome-overlay {
                background: rgba(20, 83, 45, 0.9);
            }
        }
    </style>
</x-filament-widgets::widget>
