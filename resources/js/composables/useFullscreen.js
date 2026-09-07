import { ref, onMounted, onUnmounted } from 'vue';

export function useFullscreen() {
    const isFullscreen = ref(false);
    const isSupported = ref(false);
    const showInstallGuide = ref(false);

    const updateState = () => {
        isFullscreen.value = Boolean(
            document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.mozFullScreenElement ||
            document.msFullscreenElement
        );
    };

    const enterFullscreen = async () => {
        const docEl = document.documentElement;
        try {
            if (docEl.requestFullscreen) {
                await docEl.requestFullscreen();
            } else if (docEl.webkitRequestFullscreen) {
                await docEl.webkitRequestFullscreen();
            } else if (docEl.mozRequestFullScreen) {
                await docEl.mozRequestFullScreen();
            } else if (docEl.msRequestFullscreen) {
                await docEl.msRequestFullscreen();
            } else {
                showInstallGuide.value = true;
            }
        } catch (err) {
            console.warn('Fullscreen request failed, opening install guide:', err);
            showInstallGuide.value = true;
        }
    };

    const exitFullscreen = async () => {
        try {
            if (document.exitFullscreen) {
                await document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                await document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                await document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                await document.msExitFullscreen();
            }
        } catch (err) {
            console.warn('Exit fullscreen failed:', err);
        }
    };

    const toggleFullscreen = () => {
        // If device does not support Fullscreen API (e.g. iPhone iOS Safari), show PWA guide
        if (!isSupported.value) {
            showInstallGuide.value = true;
            return;
        }

        if (isFullscreen.value) {
            exitFullscreen();
        } else {
            enterFullscreen();
        }
    };

    onMounted(() => {
        isSupported.value = Boolean(
            document.fullscreenEnabled ||
            document.webkitFullscreenEnabled ||
            document.mozFullScreenEnabled ||
            document.msFullscreenEnabled
        );

        document.addEventListener('fullscreenchange', updateState);
        document.addEventListener('webkitfullscreenchange', updateState);
        document.addEventListener('mozfullscreenchange', updateState);
        document.addEventListener('MSFullscreenChange', updateState);
        updateState();
    });

    onUnmounted(() => {
        document.removeEventListener('fullscreenchange', updateState);
        document.removeEventListener('webkitfullscreenchange', updateState);
        document.removeEventListener('mozfullscreenchange', updateState);
        document.removeEventListener('MSFullscreenChange', updateState);
    });

    return {
        isFullscreen,
        isSupported,
        showInstallGuide,
        enterFullscreen,
        exitFullscreen,
        toggleFullscreen,
    };
}
