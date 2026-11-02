import { ref } from 'vue';

/**
 * Petits sons synthétisés à la volée (Web Audio) : aucun fichier audio à fournir ni à licencier.
 * Le choix « muet » est mémorisé par navigateur.
 */
const STORAGE_KEY = 'manoir.muted';

function readMuted(): boolean {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

const muted = ref(typeof window !== 'undefined' ? readMuted() : true);
let context: AudioContext | null = null;

function audio(): AudioContext | null {
    if (
        muted.value ||
        typeof window === 'undefined' ||
        !('AudioContext' in window)
    ) {
        return null;
    }

    context ??= new AudioContext();
    if (context.state === 'suspended') {
        void context.resume();
    }

    return context;
}

/** Une note : fréquence de départ, d'arrivée, durée, forme d'onde, volume. */
function tone(
    from: number,
    to: number,
    duration: number,
    type: OscillatorType = 'sine',
    volume = 0.15,
    delay = 0,
) {
    const ctx = audio();
    if (!ctx) return;

    const start = ctx.currentTime + delay;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = type;
    osc.frequency.setValueAtTime(from, start);
    osc.frequency.exponentialRampToValueAtTime(
        Math.max(1, to),
        start + duration,
    );
    gain.gain.setValueAtTime(volume, start);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
    osc.connect(gain).connect(ctx.destination);
    osc.start(start);
    osc.stop(start + duration + 0.05);
}

/** Bruit blanc court (dés, pas). */
function burst(duration: number, volume = 0.12, delay = 0) {
    const ctx = audio();
    if (!ctx) return;

    const length = Math.floor(ctx.sampleRate * duration);
    const buffer = ctx.createBuffer(1, length, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < length; i++) {
        data[i] = (Math.random() * 2 - 1) * (1 - i / length);
    }

    const source = ctx.createBufferSource();
    const gain = ctx.createGain();
    source.buffer = buffer;
    gain.gain.value = volume;
    source.connect(gain).connect(ctx.destination);
    source.start(ctx.currentTime + delay);
}

export const sounds = {
    noise: () => tone(880, 440, 0.35, 'triangle', 0.12),
    step: () => {
        burst(0.06, 0.08);
        burst(0.06, 0.06, 0.28);
    },
    dice: () => {
        for (let i = 0; i < 5; i++) burst(0.04, 0.1, i * 0.07);
    },
    wound: () => tone(220, 70, 0.6, 'sawtooth', 0.12),
    repel: () => {
        tone(330, 660, 0.18, 'square', 0.08);
        tone(495, 990, 0.25, 'square', 0.06, 0.12);
    },
    fear: () => tone(140, 110, 0.9, 'sine', 0.18),
    win: () =>
        [523, 659, 784, 1047].forEach((f, i) =>
            tone(f, f, 0.35, 'triangle', 0.1, i * 0.15),
        ),
    lose: () =>
        [392, 330, 262, 196].forEach((f, i) =>
            tone(f, f * 0.98, 0.45, 'sine', 0.12, i * 0.22),
        ),
};

export function useGameSounds() {
    function toggle() {
        muted.value = !muted.value;
        try {
            window.localStorage.setItem(STORAGE_KEY, muted.value ? '1' : '0');
        } catch {
            // stockage indisponible (navigation privée…) : le choix vaut pour la session
        }
    }

    return { muted, toggle, sounds };
}
