import type { LucideIcon } from 'lucide-react';
import {
    Crown,
    Dna,
    Monitor,
    Moon,
    Rocket,
    Sun,
    Sunset,
    Zap,
} from 'lucide-react';
import type { Appearance } from '@/hooks/use-appearance';

export type AppearanceOption = {
    value: Appearance;
    icon: LucideIcon;
    label: string;
};

/** Every appearance the user can pick, in the order the selectors show them. */
export const APPEARANCE_OPTIONS: AppearanceOption[] = [
    { value: 'light', icon: Sun, label: 'Claro' },
    { value: 'dark', icon: Moon, label: 'Escuro' },
    { value: 'system', icon: Monitor, label: 'Sistema' },
    { value: 'dune', icon: Sunset, label: 'Duna' },
    { value: 'neo-tokyo', icon: Zap, label: 'Neo-Tóquio' },
    { value: 'mutant', icon: Dna, label: 'X-Men' },
    { value: 'fantastic', icon: Rocket, label: 'Quarteto' },
    { value: 'doom', icon: Crown, label: 'Doom' },
];

export const BASIC_APPEARANCES = APPEARANCE_OPTIONS.slice(0, 3);
export const THEMED_APPEARANCES = APPEARANCE_OPTIONS.slice(3);
