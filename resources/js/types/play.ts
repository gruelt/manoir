export type Side = 'killer' | 'survivors';

export type BoardLocation = {
    code: string;
    name: string;
    zone: 'red' | 'blue' | 'green';
    is_item_location: boolean;
    is_radio: boolean;
    exit_type: 'main' | 'hidden' | null;
    x: number;
    y: number;
};

export type BoardLink = {
    from: string;
    to: string;
    type: 'open' | 'door' | 'secret_1' | 'secret_2';
};

export type BoardData = {
    width: number;
    height: number;
    locations: BoardLocation[];
    links: BoardLink[];
};

export type LobbyPlayer = {
    id: number;
    user_id: number;
    name: string | null;
    side: Side | null;
    survivor_slots: string[];
    characters: Record<string, string>;
    ready: boolean;
    host: boolean;
};

export type SurvivorCharacter = {
    code: string;
    name: string;
    description: string | null;
    ability_code: string | null;
    ability_description: string | null;
};
export type KillerCharacter = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    base_strength: number;
    levels: { level: number; description: string }[] | null;
};
export type CharacterCatalog = {
    survivors: SurvivorCharacter[];
    killers: KillerCharacter[];
};

export type LobbyGame = {
    id: number;
    name: string;
    join_code: string;
    status: 'lobby' | 'playing' | 'finished';
    version: number;
    turn_timer_seconds: number | null;
    killer_character_id?: number | null;
    winner_side: Side | null;
    win_reason: string | null;
    map?: { id: number; name: string; code: string };
    players?: LobbyPlayer[];
};

export type SurvivorView = {
    character: string | null;
    location: string | null;
    health: number;
    fear: number;
    items?: string[];
    acted?: boolean;
    revealed?: boolean;
    ability?: string | null;
};

export type KillerCard = {
    code: string;
    name?: string;
    effect: string | null;
    speed: string | null;
    cost: number;
};

export type GameView = {
    side: Side;
    round: number;
    phase: string;
    winner: Side | null;
    win_reason: string | null;
    keys: number;
    repair: number;
    rescue: number | null;
    blocks: string[];
    search_deck_size: number;
    discover_deck_size: number;
    sequence: number;
    trap?: string | null;
    firecrackers?: string[];
    secret_map?: boolean;
    discovering?: { survivor: string; cards: string[] } | null;
    items?: Record<
        string,
        { name?: string | null; effect: string | null; permanent: boolean }
    >;
    killer: {
        location: string | null;
        stealth: boolean;
        level: number;
        strength: number;
        actions_left: number;
        attack_bonus?: number;
        hand?: KillerCard[];
        hand_size?: number;
        deck_size: number;
        discard_size?: number;
    };
    survivors: Record<string, SurvivorView>;
    noise: string[];
    encounter: {
        location: string;
        remaining: string[];
        defender: string | null;
        escaping?: string[];
        escaping_count?: number;
    } | null;
};

export type GameAction = {
    type: string;
    survivor?: string;
    destinations?: string[];
    item?: string;
    effect?: string | null;
    targets?: string[];
    card?: string;
    speed?: string | null;
    cost?: number;
    zones?: string[];
    cards?: string[];
    choices?: number[];
    items?: string[];
};

export type DomainEvent = {
    type: string;
    visibility: 'public' | Side;
    payload: Record<string, unknown> & { seq: number };
};

export type PlayState = {
    version: number;
    status: LobbyGame['status'];
    deadline: string | null;
    side: Side | null;
    slots: string[];
    view: GameView | null;
    actions: GameAction[];
};
