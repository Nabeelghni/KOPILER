document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.querySelector('.intro-wrapper');
    const target = wrapper?.dataset.target || '/';
    const video = document.getElementById('intro-video');
    const MAX_DURATION = 7000;
    let redirected = false;
    let fallbackTimer = null;
    let closing = false;

    const goNext = () => {
        if (redirected) return;
        redirected = true;
        window.location.href = target;
    };

    const beginFadeOut = () => {
        if (closing) return;
        closing = true;
        if (wrapper) {
            wrapper.classList.add('closing');
        }
        setTimeout(goNext, 900);
    };

    const startFallbackTimer = () => {
        if (fallbackTimer) return;
        fallbackTimer = setTimeout(beginFadeOut, MAX_DURATION);
    };

    const revealVideo = () => {
        if (wrapper) {
            wrapper.classList.add('video-visible');
        }
    };

    const enableAudio = async () => {
        if (!video) return;
        try {
            video.muted = false;
            await video.play();
        } catch (err) {
            video.muted = true;
            await video.play().catch(() => {});
            const unlockAudio = () => {
                video.muted = false;
                video.play().catch(() => {});
                document.removeEventListener('click', unlockAudio);
                document.removeEventListener('touchstart', unlockAudio);
            };
            document.addEventListener('click', unlockAudio, { once: true });
            document.addEventListener('touchstart', unlockAudio, { once: true });
        }
    };

    if (video) {
        enableAudio();
        video.addEventListener('play', () => {
            revealVideo();
            startFallbackTimer();
        }, { once: true });
        video.addEventListener('ended', beginFadeOut);
        video.addEventListener('error', startFallbackTimer, { once: true });
    } else {
        startFallbackTimer();
    }
});
