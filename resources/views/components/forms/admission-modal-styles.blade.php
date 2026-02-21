.intro-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.75); display: none; align-items: center; justify-content: center; z-index: 9999; padding: 1.25rem; }
.intro-modal { width: min(900px, 95vw); background: #0b1220; border: 1px solid rgba(148, 163, 184, 0.25); border-radius: 14px; overflow: hidden; box-shadow: 0 25px 60px rgba(0,0,0,0.35); }
.intro-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.9rem 1rem; background: rgba(2, 6, 23, 0.55); color: #e2e8f0; }
.intro-modal-title { font-weight: 700; font-size: 0.95rem; }
.intro-modal-sub { font-size: 0.8rem; color: rgba(226,232,240,0.8); }
.intro-modal-body { background: #000; }
.intro-video-wrap { position: relative; width: 100%; padding-top: 56.25%; }
.intro-video-wrap video,
.intro-video-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.intro-yt-shell { position: absolute; inset: 0; }
.intro-yt-shell #ytIntroPlayer { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 1; background: #000; }
.intro-yt-shell iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.intro-yt-loading {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    color: rgba(226, 232, 240, 0.92);
    font-size: 0.78rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    transition: opacity 0.22s ease, visibility 0.22s ease;
}
.intro-yt-shell[data-player-ready="1"] .intro-yt-loading {
    opacity: 0;
    visibility: hidden;
}
.intro-yt-shell,
.intro-yt-shell * {
    -webkit-touch-callout: none;
    user-select: none;
}
.intro-yt-top-overlay {
    position: absolute;
    inset: 0;
    z-index: 4;
    background: transparent;
    pointer-events: auto;
}
.intro-yt-controls {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 5;
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
    padding: 0.65rem;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.78), rgba(0, 0, 0, 0.35), rgba(0, 0, 0, 0));
}
.intro-yt-btn,
.intro-yt-speed {
    border: 1px solid #9ca3af;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.78);
    color: #111827;
    font-size: 0.82rem;
    font-weight: 600;
    line-height: 1;
    min-height: 34px;
    min-width: 84px;
    padding: 0.45rem 0.72rem;
    cursor: pointer;
}
.intro-yt-icon-btn {
    min-width: 44px;
    padding-inline: 0.6rem;
    font-size: 0.95rem;
}
.intro-yt-btn:hover,
.intro-yt-speed:hover { border-color: #6b7280; background: rgba(255, 255, 255, 0.94); }
.intro-yt-controls .spacer { flex: 1 1 auto; }
.intro-yt-action-buttons { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; }
.intro-yt-action-buttons.is-hidden { display: none; }
.intro-yt-volume-wrap {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0;
    border: 0;
    background: transparent;
    min-height: 34px;
}
.intro-yt-volume {
    width: 82px;
    accent-color: #0ea5e9;
    cursor: pointer;
}
.intro-yt-watermark-layer {
    position: absolute;
    inset: 0;
    z-index: 3;
    pointer-events: none;
    user-select: none;
    -webkit-user-select: none;
    overflow: hidden;
}
.intro-yt-watermark {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0.2;
    color: #f8fafc;
    font-size: clamp(0.62rem, 1.25vw, 0.82rem);
    font-weight: 700;
    letter-spacing: 0.06em;
    white-space: nowrap;
    text-shadow: 0 1px 2px rgba(15, 23, 42, 0.5);
    transform: translate3d(0, 0, 0);
}
.intro-yt-progress-container { width: 100%; display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.2rem; }
.intro-yt-progress-track {
    position: relative;
    flex: 1 1 auto;
    height: 7px;
    border-radius: 999px;
    background: rgba(148, 163, 184, 0.35);
    cursor: pointer;
    overflow: hidden;
}
.intro-yt-progress-fill {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 0%;
    border-radius: inherit;
    background: linear-gradient(90deg, #38bdf8, #0ea5e9);
}
.intro-yt-progress-handle {
    position: absolute;
    top: 50%;
    left: 0%;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #e2e8f0;
    border: 2px solid #0f172a;
    transform: translate(-50%, -50%);
    pointer-events: none;
    box-shadow: 0 1px 3px rgba(2, 6, 23, 0.35);
}
.intro-yt-time-display {
    flex-shrink: 0;
    min-width: 94px;
    text-align: right;
    font-size: 0.72rem;
    letter-spacing: 0.02em;
    color: #cbd5e1;
    font-variant-numeric: tabular-nums;
}

@media (max-width: 640px) {
    .intro-yt-controls { gap: 0.4rem; padding: 0.55rem; }
    .intro-yt-btn,
    .intro-yt-speed { font-size: 0.72rem; min-width: 70px; padding: 0.34rem 0.5rem; }
    .intro-yt-icon-btn { min-width: 42px; padding-inline: 0.5rem; font-size: 0.85rem; }
    .intro-yt-volume { width: 66px; }
    .intro-yt-progress-container { gap: 0.45rem; }
    .intro-yt-time-display { min-width: 86px; font-size: 0.68rem; }
}

@property --admission-pop-border-angle {
    syntax: '<angle>';
    inherits: false;
    initial-value: 0deg;
}

#admissionOverlay .intro-modal {
    --adm-gold: #E6C200;
    --adm-gold-muted: #d8bc5a;
    position: relative;
    background: #0b1220;
    border: 1px solid #111827;
    color: var(--adm-gold);
    overflow: hidden;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

#admissionOverlay .intro-modal::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    padding: 2px;
    background: conic-gradient(
        from var(--admission-pop-border-angle),
        rgba(255, 215, 0, 0) 0deg 125deg,
        rgba(255, 215, 0, 0.26) 136deg,
        #FFD700 146deg 154deg,
        rgba(255, 215, 0, 0.24) 164deg,
        rgba(255, 215, 0, 0) 180deg 305deg,
        rgba(255, 215, 0, 0.26) 316deg,
        #FFD700 326deg 334deg,
        rgba(255, 215, 0, 0.24) 344deg,
        rgba(255, 215, 0, 0) 360deg
    );
    -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    animation: admission-popup-border-run 4.8s linear infinite;
    pointer-events: none;
}

#admissionOverlay .intro-modal::after {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    box-shadow: inset 0 0 0 1px rgba(255, 215, 0, 0.14), 0 0 14px rgba(255, 215, 0, 0.12);
    pointer-events: none;
}

@keyframes admission-popup-border-run {
    from { --admission-pop-border-angle: 0deg; }
    to { --admission-pop-border-angle: 360deg; }
}

#admissionOverlay .intro-modal-head {
    background: rgba(2, 6, 23, 0.6);
    color: var(--adm-gold);
    border-bottom: 1px solid rgba(255, 215, 0, 0.16);
}

#admissionOverlay .intro-modal-title,
#admissionOverlay .intro-modal-sub,
#admissionOverlay .intro-modal-body,
#admissionOverlay .intro-modal-body div,
#admissionOverlay .intro-modal-body label,
#admissionOverlay .intro-modal-body input,
#admissionOverlay .intro-modal-body textarea {
    text-shadow: 0 0 1px rgba(0,0,0,0.6);
    letter-spacing: 0.3px;
}

#admissionOverlay .intro-modal-title { color: var(--adm-gold); font-weight: 700; }
#admissionOverlay .intro-modal-sub { color: var(--adm-gold-muted); font-weight: 600; }

#admissionOverlay .intro-modal-body {
    background: #0b1220 !important;
    color: var(--adm-gold);
}

#admissionOverlay .intro-modal-body > form > div > div {
    border-color: #1f2937 !important;
    background: #111827;
}

#admissionOverlay .intro-modal-body label,
#admissionOverlay .intro-modal-body div[style*="font-size:0.9rem"] {
    color: var(--adm-gold) !important;
    font-weight: 700;
}

#admissionOverlay .intro-modal-body input.form-control,
#admissionOverlay .intro-modal-body textarea.form-control,
#admissionOverlay .intro-modal-body select.form-control {
    background: #0b1220;
    border: 1px solid #1f2937;
    color: var(--adm-gold);
    font-weight: 600;
}

#admissionOverlay .intro-modal-body input.form-control:focus,
#admissionOverlay .intro-modal-body textarea.form-control:focus,
#admissionOverlay .intro-modal-body select.form-control:focus {
    border-color: #FFD700;
    box-shadow: 0 0 0 1px rgba(255, 215, 0, 0.2);
}

#admissionOverlay #admissionSubmitBtn {
    background: #FFD700 !important;
    color: #3E2723 !important;
    border: 1px solid #FFD700 !important;
    font-weight: 700;
}
