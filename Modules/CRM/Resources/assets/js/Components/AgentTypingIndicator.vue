<script setup>
const props = defineProps({
    animationType: {
        type: String,
        default: 'puntos',
    },
});

const animationTypes = ['puntos', 'rebote', 'onda', 'cursor', 'pulso'];

const activeAnimation = () => animationTypes.includes(props.animationType)
    ? props.animationType
    : 'puntos';
</script>

<template>
    <span
        class="agent-typing-indicator"
        role="status"
        aria-live="polite"
        aria-label="El agente está escribiendo"
    >
        <span v-if="activeAnimation() === 'puntos'" class="typing-dots" aria-hidden="true"></span>
        <span v-else-if="activeAnimation() === 'rebote'" class="typing-bounce" aria-hidden="true">
            <span></span><span></span><span></span>
        </span>
        <span v-else-if="activeAnimation() === 'onda'" class="typing-wave" aria-hidden="true">
            <span></span><span></span><span></span>
        </span>
        <span v-else-if="activeAnimation() === 'cursor'" class="typing-cursor" aria-hidden="true">
            Escribiendo<span class="typing-caret"></span>
        </span>
        <span v-else class="typing-pulse" aria-hidden="true">
            <span></span><span></span><span></span>
        </span>
    </span>
</template>

<style scoped>
.agent-typing-indicator {
    display: inline-flex;
    min-height: 1.5rem;
    align-items: center;
    color: currentColor;
}

.typing-dots {
    display: inline-block;
    min-width: 1.4em;
    font-size: 1.5rem;
    font-weight: 700;
    line-height: 1;
    text-align: left;
}

.typing-dots::after {
    content: '.';
    animation: typing-dots 1.2s steps(1, end) infinite;
}

.typing-bounce,
.typing-wave,
.typing-pulse {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.typing-bounce span,
.typing-pulse span {
    width: 0.42rem;
    height: 0.42rem;
    border-radius: 9999px;
    background: currentColor;
}

.typing-bounce span { animation: typing-bounce 0.9s infinite ease-in-out; }
.typing-bounce span:nth-child(2) { animation-delay: 0.12s; }
.typing-bounce span:nth-child(3) { animation-delay: 0.24s; }

.typing-wave span {
    width: 0.2rem;
    height: 0.85rem;
    border-radius: 9999px;
    background: currentColor;
    animation: typing-wave 0.9s infinite ease-in-out;
}

.typing-wave span:nth-child(2) { animation-delay: 0.12s; }
.typing-wave span:nth-child(3) { animation-delay: 0.24s; }

.typing-cursor {
    font-size: 0.875rem;
    font-weight: 500;
}

.typing-caret {
    display: inline-block;
    width: 1px;
    height: 1em;
    margin-left: 0.2rem;
    vertical-align: -0.12em;
    background: currentColor;
    animation: typing-caret 0.9s steps(2, start) infinite;
}

.typing-pulse span { animation: typing-pulse 1.2s infinite ease-in-out; }
.typing-pulse span:nth-child(2) { animation-delay: 0.18s; }
.typing-pulse span:nth-child(3) { animation-delay: 0.36s; }

@keyframes typing-dots {
    0%, 25% { content: '.'; }
    50% { content: '..'; }
    75%, 100% { content: '...'; }
}

@keyframes typing-bounce {
    0%, 60%, 100% { transform: translateY(0); opacity: 0.55; }
    30% { transform: translateY(-0.22rem); opacity: 1; }
}

@keyframes typing-wave {
    0%, 60%, 100% { transform: scaleY(0.45); opacity: 0.55; }
    30% { transform: scaleY(1); opacity: 1; }
}

@keyframes typing-caret {
    to { visibility: hidden; }
}

@keyframes typing-pulse {
    0%, 60%, 100% { transform: scale(0.72); opacity: 0.4; }
    30% { transform: scale(1); opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
    .agent-typing-indicator *,
    .agent-typing-indicator *::before,
    .agent-typing-indicator *::after {
        animation: none !important;
    }

    .typing-dots::after,
    .typing-bounce span,
    .typing-wave span,
    .typing-pulse span {
        opacity: 1;
        transform: none;
    }
}
</style>
