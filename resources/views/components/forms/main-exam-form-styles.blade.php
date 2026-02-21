@property --exam-border-angle {
    syntax: '<angle>';
    inherits: false;
    initial-value: 0deg;
}

.main {
    background: linear-gradient(180deg, #3E2723 0%, #5D4037 100%) !important;
}

.exam-form-page {
    --exam-gold: #E6C200;
    --exam-gold-muted: #d8bc5a;
    max-width: 1000px;
    margin: 0 auto;
    position: relative;
    background: #0b1220;
    border: 1px solid #111827;
    border-radius: var(--radius);
    color: var(--exam-gold);
    overflow: hidden;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.exam-form-page::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: inherit;
    padding: 2px;
    background: conic-gradient(
        from var(--exam-border-angle),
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
    animation: exam-border-run 4.8s linear infinite;
    pointer-events: none;
}

.exam-form-page::after {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: inherit;
    box-shadow: inset 0 0 0 1px rgba(255, 215, 0, 0.14), 0 0 14px rgba(255, 215, 0, 0.12);
    opacity: 0.9;
    pointer-events: none;
}

@keyframes exam-border-run {
    from { --exam-border-angle: 0deg; }
    to { --exam-border-angle: 360deg; }
}

.exam-form-title {
    margin-bottom: 8px;
    color: var(--exam-gold);
    font-weight: 700;
}

.exam-form-subtitle {
    color: var(--exam-gold-muted);
    font-size: 13px;
    font-weight: 600;
}

.exam-error-banner {
    margin-top: 12px;
}

.exam-form {
    margin-top: 14px;
    max-width: 760px;
}

.exam-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
}

.exam-panel {
    border: 1px solid #1f2937;
    border-radius: 10px;
    padding: 14px;
    background: #111827;
    color: var(--exam-gold);
}

.exam-panel-title {
    font-weight: 700;
    color: var(--exam-gold);
    margin-bottom: 10px;
}

.exam-mode-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 10px;
}

.exam-mode-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px 20px;
    border: 1px solid #1f2937;
    border-radius: 12px;
    cursor: pointer;
    background: #0b1220;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.exam-mode-card:hover {
    border-color: rgba(230, 194, 0, 0.4);
    background: rgba(230, 194, 0, 0.04);
    transform: translateY(-1px);
}

.exam-mode-card.is-active {
    border-color: #FFD700;
    background: rgba(255, 215, 0, 0.1);
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.1), inset 0 0 0 1px rgba(255, 215, 0, 0.2);
}

.exam-mode-card:has(input[type='radio']:checked) {
    border-color: #FFD700;
    background: rgba(255, 215, 0, 0.1);
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.1), inset 0 0 0 1px rgba(255, 215, 0, 0.2);
}

.exam-mode-card input[type='radio'] {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0;
    width: 0;
}

.exam-mode-radio-circle {
    height: 22px;
    width: 22px;
    background-color: transparent;
    border: 2px solid #1f2937;
    border-radius: 50%;
    display: block;
    position: relative;
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.exam-mode-card:hover .exam-mode-radio-circle {
    border-color: var(--exam-gold-muted);
}

.exam-mode-card.is-active .exam-mode-radio-circle {
    border-color: #FFD700;
    box-shadow: 0 0 8px rgba(255, 215, 0, 0.4);
}

.exam-mode-card input[type='radio']:checked + .exam-mode-radio-circle {
    border-color: #FFD700;
    box-shadow: 0 0 8px rgba(255, 215, 0, 0.4);
}

.exam-mode-radio-circle:after {
    content: "";
    position: absolute;
    display: none;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(0);
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #FFD700;
    box-shadow: 0 0 5px #FFD700;
    transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.exam-mode-card.is-active .exam-mode-radio-circle:after {
    display: block;
    transform: translate(-50%, -50%) scale(1);
}

.exam-mode-card input[type='radio']:checked + .exam-mode-radio-circle:after {
    display: block;
    transform: translate(-50%, -50%) scale(1);
}

.exam-mode-content {
    flex: 1;
}

.exam-mode-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.exam-mode-heading {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--exam-gold);
}

.exam-mode-price {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--exam-gold);
    display: flex;
    align-items: center;
}

.exam-mode-note {
    color: var(--exam-gold-muted);
    font-size: 13.5px;
    margin-top: 4px;
    font-weight: 500;
    opacity: 0.85;
}

.exam-validation {
    color: #fca5a5;
    font-size: 0.85rem;
    margin-top: 8px;
}

.exam-fields {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
}

.exam-label {
    color: var(--exam-gold);
    font-weight: 700;
}

.exam-input {
    background: #0b1220;
    border: 1px solid #1f2937;
    color: var(--exam-gold);
    font-weight: 600;
}

.exam-form-title,
.exam-form-subtitle,
.exam-panel-title,
.exam-mode-heading,
.exam-mode-price,
.exam-mode-note,
.exam-label,
.exam-input {
    text-shadow: 0 0 1px rgba(0,0,0,0.6);
    letter-spacing: 0.3px;
}

.exam-input:focus {
    border-color: #FFD700;
    box-shadow: 0 0 0 1px rgba(255, 215, 0, 0.2);
}

.exam-signature-preview-wrap {
    margin-top: 10px;
    display: none;
}

.exam-signature-preview-box {
    width: 240px;
    height: 90px;
    border: 1px solid rgba(255, 215, 0, 0.22);
    border-radius: 10px;
    background: rgba(15, 23, 42, 0.4);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.exam-signature-preview {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}

.exam-signature-note {
    color: var(--exam-gold-muted);
    font-size: 12px;
    margin-top: 6px;
    font-weight: 600;
}

.exam-submit-wrap {
    margin-top: 18px;
}

.exam-submit-btn {
    background: #FFD700;
    color: #3E2723;
    border: 1px solid #FFD700;
    font-weight: 700;
}

.exam-submit-btn:hover {
    background: #f3cf45;
    border-color: #f3cf45;
    color: #3E2723;
}

