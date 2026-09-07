<template>
    <svg
        viewBox="0 0 100 100"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        class="transition-transform duration-300 group-hover:scale-105"
    >
        <defs>
            <!-- The Synergy Spectrum: Learn (Cyan) -> Play (Violet) -> Master (Rose/Flame) -->
            <linearGradient id="vocabSynergyGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#06B6D4" />
                <stop offset="50%" stop-color="#8B5CF6" />
                <stop offset="100%" stop-color="#F43F5E" />
            </linearGradient>

            <linearGradient id="vocabInnerGlow" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#38BDF8" stop-opacity="0.8" />
                <stop offset="100%" stop-color="#FB7185" stop-opacity="0.8" />
            </linearGradient>

            <filter id="vocabGlowFilter" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="4" result="blur" />
                <feComposite in="SourceGraphic" in2="blur" operator="over" />
            </filter>
        </defs>

        <!-- Ambient Glow behind logo -->
        <path
            d="M22 18 L44 76 C47 84, 53 84, 56 76 L78 18 C82 9, 74 6, 68 14 L50 60 L32 14 C26 6, 18 9, 22 18 Z"
            fill="url(#vocabSynergyGradient)"
            opacity="0.35"
            filter="url(#vocabGlowFilter)"
        />

        <!-- Dynamic Prism V Monogram -->
        <path
            d="M22 18 L44 76 C47 84, 53 84, 56 76 L78 18 C82 9, 74 6, 68 14 L50 60 L32 14 C26 6, 18 9, 22 18 Z"
            fill="url(#vocabSynergyGradient)"
        />

        <!-- High-tech Inner Accent Stroke -->
        <path
            d="M32 20 L50 62 L68 20"
            stroke="url(#vocabInnerGlow)"
            stroke-width="3"
            stroke-linecap="round"
            stroke-linejoin="round"
            opacity="0.9"
        />
    </svg>
</template>
