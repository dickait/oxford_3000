/**
 * 8-Bit Web Audio API Chiptune Synthesizer for Vocab Adventure
 * Generates classic retro sound effects in real-time.
 */

class TowerAudioSynthesizer {
    constructor() {
        this.ctx = null;
        this.isMuted = false;
    }

    init() {
        if (!this.ctx && typeof window !== 'undefined') {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (AudioContext) {
                this.ctx = new AudioContext();
            }
        }
    }

    ensureContext() {
        this.init();
        if (this.ctx && this.ctx.state === 'suspended') {
            this.ctx.resume();
        }
    }

    playTone(freq, type, duration, startVol = 0.15, endVol = 0.01) {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        try {
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = type;
            osc.frequency.setValueAtTime(freq, this.ctx.currentTime);

            gain.gain.setValueAtTime(startVol, this.ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(endVol, this.ctx.currentTime + duration);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start();
            osc.stop(this.ctx.currentTime + duration);
        } catch (e) {
            // Audio context silently ignored if blocked
        }
    }

    /**
     * Type blip (when typing a letter)
     */
    playTypeBlip() {
        this.playTone(520, 'triangle', 0.04, 0.08, 0.01);
    }

    /**
     * Spell Cast / Shoot Projectile
     */
    playSpellCast() {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        try {
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(220, this.ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(880, this.ctx.currentTime + 0.15);

            gain.gain.setValueAtTime(0.12, this.ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, this.ctx.currentTime + 0.15);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start();
            osc.stop(this.ctx.currentTime + 0.15);
        } catch (e) {}
    }

    /**
     * Monster Hit Impact
     */
    playHitImpact(isCritical = false) {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        try {
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = 'square';
            const baseFreq = isCritical ? 900 : 450;
            osc.frequency.setValueAtTime(baseFreq, this.ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(110, this.ctx.currentTime + 0.2);

            gain.gain.setValueAtTime(isCritical ? 0.25 : 0.15, this.ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, this.ctx.currentTime + 0.2);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start();
            osc.stop(this.ctx.currentTime + 0.2);
        } catch (e) {}
    }

    /**
     * Player Takes Damage (Hurt)
     */
    playPlayerHurt() {
        this.playTone(180, 'sawtooth', 0.25, 0.2, 0.01);
    }

    /**
     * Health Potion Drink
     */
    playHeal() {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        const notes = [330, 440, 550, 660];
        notes.forEach((freq, idx) => {
            setTimeout(() => {
                this.playTone(freq, 'sine', 0.1, 0.15, 0.01);
            }, idx * 60);
        });
    }

    /**
     * Chrono Freeze Item
     */
    playFreeze() {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        const notes = [800, 600, 400];
        notes.forEach((freq, idx) => {
            setTimeout(() => {
                this.playTone(freq, 'triangle', 0.15, 0.12, 0.01);
            }, idx * 80);
        });
    }

    /**
     * ATB Warning Tick (Timer critical)
     */
    playWarningTick() {
        this.playTone(700, 'square', 0.05, 0.1, 0.01);
    }

    /**
     * Victory Fanfare
     */
    playVictory() {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        const melody = [
            { f: 523, d: 100 },
            { f: 659, d: 100 },
            { f: 784, d: 100 },
            { f: 1046, d: 350 },
        ];

        let time = 0;
        melody.forEach(note => {
            setTimeout(() => {
                this.playTone(note.f, 'triangle', note.d / 1000, 0.2, 0.01);
            }, time);
            time += note.d + 30;
        });
    }

    /**
     * Defeat Sound
     */
    playDefeat() {
        if (this.isMuted) return;
        this.ensureContext();
        if (!this.ctx) return;

        const melody = [
            { f: 440, d: 150 },
            { f: 415, d: 150 },
            { f: 392, d: 150 },
            { f: 370, d: 400 },
        ];

        let time = 0;
        melody.forEach(note => {
            setTimeout(() => {
                this.playTone(note.f, 'sawtooth', note.d / 1000, 0.18, 0.01);
            }, time);
            time += note.d + 30;
        });
    }
}

export const towerAudio = new TowerAudioSynthesizer();
